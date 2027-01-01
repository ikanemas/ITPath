<?php

use App\Models\Attempt;
use App\Models\Career;
use App\Models\Recommendation;
use App\Models\Result;
use App\Models\User;
use App\Services\CareerSeedData;
use App\Services\CareerSkillContext;
use App\Services\CareerSkillData;
use App\Services\GeminiService;
use Database\Seeders\CareerSeeder;
use Database\Seeders\MapSeeder;
use Database\Seeders\OIPSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(LazilyRefreshDatabase::class);

/** @return array<string, mixed> */
function sampleCareerSkill(string $name = 'Programming', array $overrides = []): array
{
    return [...[
        'source_key' => 'onet:2.B.3.e', 'kind' => 'transferable', 'element_id' => '2.B.3.e',
        'name' => $name, 'description' => 'Writing computer programs for various purposes.', 'category' => null,
        'importance' => 4.5, 'level' => 5.0, 'importance_suppressed' => false,
        'level_suppressed' => false, 'level_not_relevant' => false,
        'hot_technology' => false, 'in_demand' => false,
        'date_updated' => '08/2023', 'domain_source' => 'Analyst', 'source_version' => '31.1',
    ], ...$overrides];
}

function careerWithSkills(string $code = '15-1252.00', string $name = 'Software Developers'): Career
{
    $career = Career::create(['name' => $name, 'onet_soc_code' => $code, 'is_active' => true]);
    $career->skills()->create(sampleCareerSkill());
    $career->skills()->create(sampleCareerSkill('Python', [
        'source_key' => 'software:python', 'kind' => 'software', 'element_id' => '2.E.5.d',
        'description' => null, 'category' => 'Development software', 'importance' => null, 'level' => null,
        'in_demand' => true, 'hot_technology' => true,
    ]));

    return $career;
}

test('the full import is idempotent and every one of the 66 careers can answer a skill question without Gemini', function () {
    Http::preventStrayRequests();
    $this->seed([CareerSeeder::class, OIPSeeder::class, MapSeeder::class]);
    $career = Career::where('onet_soc_code', '15-1252.00')->firstOrFail();
    $attempt = Attempt::factory()->completed()->create();
    $recommendation = Recommendation::create(['attempt_id' => $attempt->id, 'career_id' => $career->id, 'rank' => 1, 'correlation_score' => 0.9, 'fit_category' => 'Best Fit']);
    $saved = $recommendation->fresh()->getAttributes();

    $this->artisan('careers:sync-catalogue')->assertSuccessful();
    $this->artisan('careers:sync-catalogue')->assertSuccessful();

    $this->assertDatabaseCount('careers', 66);
    $this->assertDatabaseCount('oip', 66);
    $this->assertDatabaseCount('mappings', 23);
    $this->assertDatabaseCount('career_skills', 10512);
    expect($recommendation->fresh()->getAttributes())->toBe($saved);
    expect(Career::where('catalogue_group', 'Digital technology')->count())->toBe(37);
    expect(Career::where('catalogue_group', 'Related field')->count())->toBe(29);

    $source = json_decode(file_get_contents(database_path('seeders/career-skills.json')), true);
    foreach (Career::with('skills')->get() as $occupation) {
        $expected = collect($source['careers'][$occupation->onet_soc_code])->keyBy('source_key');
        expect($occupation->skills)->toHaveCount($expected->count());
        foreach ($occupation->skills as $skill) {
            foreach ($expected[$skill->source_key] as $field => $value) {
                expect($skill->getAttribute($field))->toEqual($value);
            }
        }
        $answer = app(GeminiService::class)->chat('What skills and software are associated with '.$occupation->onet_soc_code.'?');
        expect($answer)->toContain($occupation->name, 'O*NET 31.1', 'Software examples:');
    }
    expect(app(GeminiService::class)->chat('What skills does 29-9021.00 use?'))->toContain('General skill ratings are unavailable');
    expect(app(GeminiService::class)->chat('Which careers use Python?'))->toContain('Python', 'careers', 'not a ranking');
    $this->actingAs($attempt->user)->get(route('information'))->assertOk()->assertSee('Skills associated with this career')->assertSee('O*NET 31.1')->assertSee('Related field')->assertSee('eMASCO mapping not available.');
    Http::assertNothingSent();
});

test('dry run validates data without writing records', function () {
    $this->artisan('careers:sync-catalogue --dry-run')->expectsOutputToContain('66 careers; 10512 skill links')->assertSuccessful();
    $this->assertDatabaseCount('careers', 0);
    $this->assertDatabaseCount('career_skills', 0);
});

test('a later invalid skills record prevents the combined import from writing careers', function () {
    Storage::fake('local');
    $skill = sampleCareerSkill();
    unset($skill['source_version']);
    Storage::put('invalid-skills.json', json_encode(['version' => '31.1', 'careers' => ['15-1252.00' => [$skill], '15-1254.00' => [[...$skill, 'importance' => 6]]]]));
    app()->instance(CareerSkillData::class, new CareerSkillData(Storage::path('invalid-skills.json')));
    expect(fn () => $this->artisan('careers:sync-catalogue'))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('careers', 0);
});

test('unmapped careers are imported while an incomplete mapping is rejected', function () {
    Storage::fake('local');
    $header = 'O*NET-SOC Code,O*NET Occupation,eMASCO Code,eMASCO Career Title,R,I,A,S,E,C';
    Storage::put('careers.csv', $header."\n15-1252.00,Software Developers,,,3.61,6.05,2.37,1.81,1.87,5.62\n");
    app()->instance(CareerSeedData::class, new CareerSeedData(Storage::path('careers.csv')));
    $this->seed([CareerSeeder::class, OIPSeeder::class, MapSeeder::class]);
    $this->assertDatabaseCount('careers', 1);
    $this->assertDatabaseCount('mappings', 0);
    Storage::put('careers.csv', $header."\n15-1252.00,Software Developers,2512-01,,3.61,6.05,2.37,1.81,1.87,5.62\n");
    expect(fn () => app(CareerSeedData::class)->rows())->toThrow(ValidationException::class);
});

test('the information directory searches software and escapes imported descriptions', function () {
    $career = careerWithSkills();
    careerWithSkills('27-1024.00', 'Graphic Designers')->skills()->where('kind', 'software')->delete();
    $career->skills()->where('kind', '!=', 'software')->update(['description' => '<script>unsafeSkill()</script>']);
    Livewire::actingAs(User::factory()->create())->test('information')->set('careerSearch', 'python')
        ->assertSee('Software Developers')->assertSee('Python')->assertDontSee('Graphic Designers')
        ->assertSee('<script>unsafeSkill()</script>')->assertDontSee('<script>unsafeSkill()</script>', false);
});

test('skill questions use stored records without an API key and preserve follow up context', function () {
    config(['services.gemini.key' => null]);
    Http::preventStrayRequests();
    careerWithSkills();
    expect(app(GeminiService::class)->chat('What skills does a software engineer need?'))->toContain('Programming', 'Python', '4.50/5', 'O*NET 31.1');
    expect(app(GeminiService::class)->chat('What software does it use?', [['role' => 'user', 'content' => 'Tell me about Software Developers']]))->toContain('Python');
    $career = Career::firstOrFail();
    $career->skills()->create(sampleCareerSkill('Microsoft Visual Studio Code', ['source_key' => 'software:vscode', 'kind' => 'software', 'importance' => null, 'level' => null]));
    expect(app(GeminiService::class)->chat('Which careers use Visual Studio Code software?'))->toContain('Microsoft Visual Studio Code', 'Software Developers');
    Http::assertNothingSent();
});

test('suppressed and not relevant ratings are never presented as zero or a student score', function () {
    $career = careerWithSkills();
    $career->skills()->where('kind', '!=', 'software')->update(['importance_suppressed' => true, 'level_not_relevant' => true]);
    $record = app(CareerSkillContext::class)->context('Explain the skills of Software Developers')['careers'][0]['occupational_skills'][0];
    expect($record['importance'])->toBeNull()->and($record['level'])->toBeNull();
    expect(app(CareerSkillContext::class)->answer('What skills do Software Developers use?'))->not->toContain('0.00/5', '4.50/5');
});

test('explanation requests receive bounded source records while gaps and safety requests do not use a factual shortcut', function () {
    careerWithSkills();
    $context = app(CareerSkillContext::class);
    expect($context->answer('Explain why Software Developers use Python'))->toBeNull();
    expect($context->answer('What skills do I lack for Software Developers?'))->toBeNull();
    expect($context->answer('I want to die. What skills do Software Developers need?'))->toBeNull();
    expect($context->context('Explain Python skills for Software Developers')['careers'][0]['software_examples'][0]['name'])->toBe('Python');
    expect($context->context('Skills for an unknown occupation')['careers'])->toBe([]);
});

test('a student skill question retrieves only that students saved recommendation careers', function () {
    $mine = careerWithSkills();
    $other = careerWithSkills('27-1024.00', 'Graphic Designers');
    $attempt = Attempt::factory()->completed()->create();
    $otherAttempt = Attempt::factory()->completed()->create();
    $result = Result::create(['attempt_id' => $attempt->id, 'r_score' => 10, 'i_score' => 30, 'a_score' => 10, 's_score' => 10, 'e_score' => 10, 'c_score' => 20, 'high_point_code' => 'ICR']);
    foreach ([[$attempt, $mine], [$otherAttempt, $other]] as [$savedAttempt, $career]) {
        Recommendation::create(['attempt_id' => $savedAttempt->id, 'career_id' => $career->id, 'rank' => 1, 'correlation_score' => 0.9, 'fit_category' => 'Best Fit']);
    }
    $answer = app(GeminiService::class)->chat('What skills are associated with my recommended careers?', studentResult: $result);
    expect($answer)->toContain('Software Developers')->not->toContain('Graphic Designers');
    Recommendation::where('attempt_id', $attempt->id)->delete();
    $answer = app(GeminiService::class)->chat('What skills are associated with my recommended careers?', [['role' => 'user', 'content' => 'Tell me about Software Developers']], $result);
    expect($answer)->toContain('No suitable career recommendations')->not->toContain('Programming', 'Python');
});

test('skill explanations send relevant source records to the provider with bounded software examples', function () {
    config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'test-model']);
    $career = careerWithSkills();
    $other = careerWithSkills('27-1024.00', 'Graphic Designers');
    Http::fake(['*' => Http::response('data: '.json_encode(['candidates' => [['content' => ['parts' => [['text' => 'Programming helps developers build software.']]], 'finishReason' => 'STOP']]])."\n\n", 200, ['Content-Type' => 'text/event-stream'])]);

    expect(app(GeminiService::class)->chat('Explain why Software Developers use Programming skills.'))->toContain('Programming');
    Http::assertSent(function ($request) use ($career): bool {
        $context = json_decode($request['systemInstruction']['parts'][4]['text'], true)['career_skills'];
        $information = json_decode($request['systemInstruction']['parts'][3]['text'], true)['more_information'];

        return count($context['careers']) === 1
            && $context['careers'][0]['onet_soc_code'] === $career->onet_soc_code
            && $context['careers'][0]['occupational_skills'][0]['importance'] === 4.5
            && $context['careers'][0]['software_examples'][0]['name'] === 'Python'
            && count($information['career_directory']) === 2
            && count($information['careers']) === 1
            && str_contains($request['systemInstruction']['parts'][0]['text'], 'not student scores');
    });
});
