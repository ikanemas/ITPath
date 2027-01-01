<?php

use App\Models\Attempt;
use App\Models\Career;
use App\Models\Recommendation;
use App\Models\Result;
use App\Models\User;
use App\Services\CareerRecommendationService;
use App\Services\CareerSeedData;
use App\Services\CareerSkillContext;
use App\Services\CareerSkillData;
use App\Services\GeminiService;
use App\Services\InformationContent;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(DatabaseMigrations::class);

function removalCareer(string $code, string $name, bool $active = true): Career
{
    $career = Career::create(['onet_soc_code' => $code, 'name' => $name, 'is_active' => $active]);
    $career->interestProfile()->create(['realistic' => 3.61, 'investigative' => 6.05, 'artistic' => 2.37, 'social' => 1.81, 'enterprising' => 1.87, 'conventional' => 5.62]);
    $career->skills()->create(['source_key' => 'software:python', 'kind' => 'software', 'element_id' => '2.E.5.d', 'name' => 'Python', 'source_version' => '31.1']);

    return $career;
}

function removalResult(Attempt $attempt): Result
{
    return Result::create(['attempt_id' => $attempt->id, 'r_score' => 10, 'i_score' => 35, 'a_score' => 10, 's_score' => 5, 'e_score' => 5, 'c_score' => 25, 'high_point_code' => 'ICR']);
}

test('the migration removes existing inactive careers while preserving historical results and active careers', function () {
    $active = removalCareer('15-1252.00', 'Software Developers');
    $excluded = removalCareer('27-4021.00', 'Photographers', false);
    $attempt = Attempt::factory()->completed()->create();
    removalResult($attempt);
    $recommendation = Recommendation::create(['attempt_id' => $attempt->id, 'career_id' => $excluded->id, 'rank' => 1, 'correlation_score' => 0.9, 'fit_category' => 'Best Fit']);
    $saved = $recommendation->fresh()->getAttributes();
    $migration = require database_path('migrations/2027_01_01_125228_add_soft_deletes_to_careers_table.php');
    $migration->down();
    $migration->up();

    expect(Career::find($excluded->id))->toBeNull();
    expect(Career::onlyTrashed()->findOrFail($excluded->id)->name)->toBe('Photographers');
    expect(Career::findOrFail($active->id)->is_active)->toBeTrue();
    expect($recommendation->fresh()->getAttributes())->toBe($saved);
    expect($recommendation->fresh()->career->name)->toBe('Photographers');
    $this->actingAs($attempt->user)->get(route('assessment.result', $attempt))->assertOk()
        ->assertSee('Photographers')->assertSee('Historical result')
        ->assertDontSee('href="'.route('information').'#career-'.$excluded->id.'"', false);
});

test('inactive and archived careers are excluded from the directory skill lookups and new recommendations', function () {
    $active = removalCareer('15-1252.00', 'Software Developers');
    removalCareer('27-4021.00', 'Photographers', false);
    $archived = removalCareer('27-1014.00', 'Special Effects Artists and Animators', false);
    $archived->delete();
    $names = array_column(app(InformationContent::class)->all()['careers'], 'name');
    expect($names)->toBe(['Software Developers']);
    expect(app(CareerSkillContext::class)->context('What skills do Photographers need?')['careers'])->toBe([]);
    $answer = app(CareerSkillContext::class)->answer('Which careers use Python?');
    expect($answer)->toContain('1 careers', 'Software Developers')->not->toContain('Photographers', 'Special Effects');
    Livewire::actingAs(User::factory()->create())->test('information')->set('careerSearch', 'Photographers')
        ->assertSee('No matching careers')->assertDontSee('Skills for Photographers');
    $attempt = Attempt::factory()->completed()->create();
    app(CareerRecommendationService::class)->generate($attempt, removalResult($attempt));
    expect(Recommendation::where('attempt_id', $attempt->id)->pluck('career_id')->all())->toBe([$active->id]);
});

test('imports preserve disabled status and do not restore archived careers profiles or skills', function () {
    Storage::fake('local');
    Storage::put('careers.csv', "O*NET-SOC Code,O*NET Occupation,eMASCO Code,eMASCO Career Title,R,I,A,S,E,C\n15-1252.00,Software Developers,,,3.61,6.05,2.37,1.81,1.87,5.62\n15-1254.00,Web Developers,,,2.98,5.01,3.13,2.22,2.96,5.03\n");
    $source = json_decode(file_get_contents(database_path('seeders/career-skills.json')), true);
    $source['careers'] = collect($source['careers'])->only(['15-1252.00', '15-1254.00'])->map(fn (array $skills): array => array_slice($skills, 0, 2))->all();
    Storage::put('skills.json', json_encode($source));
    app()->instance(CareerSeedData::class, new CareerSeedData(Storage::path('careers.csv')));
    app()->instance(CareerSkillData::class, new CareerSkillData(Storage::path('skills.json')));
    $this->artisan('careers:sync-catalogue')->assertSuccessful();
    $disabled = Career::where('onet_soc_code', '15-1252.00')->firstOrFail();
    $disabled->update(['is_active' => false]);
    $archived = Career::where('onet_soc_code', '15-1254.00')->firstOrFail();
    $archived->update(['name' => 'Historical web role', 'is_active' => false]);
    $archived->interestProfile()->update(['investigative' => 6.50]);
    $archived->delete();
    $profile = $archived->interestProfile->fresh()->getAttributes();
    $skills = $archived->skills()->get()->map->getAttributes()->all();

    $this->artisan('careers:sync-catalogue')->assertSuccessful();

    expect($disabled->fresh()->is_active)->toBeFalse();
    expect(Career::withTrashed()->findOrFail($archived->id)->trashed())->toBeTrue();
    expect(Career::withTrashed()->findOrFail($archived->id)->name)->toBe('Historical web role');
    expect($archived->interestProfile->fresh()->getAttributes())->toBe($profile);
    expect($archived->skills()->get()->map->getAttributes()->all())->toBe($skills);
    expect(Career::withTrashed()->count())->toBe(2);
});

test('catalogue exports distinguish active inactive and archived careers', function () {
    removalCareer('15-1252.00', 'Software Developers');
    removalCareer('27-4021.00', 'Photographers', false);
    removalCareer('27-1014.00', 'Special Effects Artists and Animators', false)->delete();
    Artisan::call('careers:export-catalogue', ['--summary-only' => true]);
    $summary = json_decode(explode('|', trim(Artisan::output()), 3)[2], true);
    expect($summary['catalogue_states'])->toBe(['active' => 1, 'inactive' => 1, 'archived' => 1]);
    expect($summary['active_career_skills'])->toBe(1);
});

test('chatbot references exclude removed careers while saved historical recommendations remain identifiable', function () {
    config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'test-model']);
    removalCareer('15-1252.00', 'Software Developers');
    $archived = removalCareer('27-4021.00', 'Photographers', false);
    $attempt = Attempt::factory()->completed()->create();
    $result = removalResult($attempt);
    Recommendation::create(['attempt_id' => $attempt->id, 'career_id' => $archived->id, 'rank' => 1, 'correlation_score' => 0.9, 'fit_category' => 'Best Fit']);
    $archived->delete();
    Http::fake(['*' => Http::response('data: '.json_encode(['candidates' => [['content' => ['parts' => [['text' => 'That historical career has been removed from the current catalogue.']]], 'finishReason' => 'STOP']]])."\n\n", 200, ['Content-Type' => 'text/event-stream'])]);

    app(GeminiService::class)->chat('Explain my saved recommendations.', studentResult: $result);

    Http::assertSent(function ($request): bool {
        $assessment = json_decode($request['systemInstruction']['parts'][1]['text'], true)['student_assessment'];
        $reference = json_decode($request['systemInstruction']['parts'][3]['text'], true)['more_information'];
        $skills = json_decode($request['systemInstruction']['parts'][4]['text'], true)['career_skills'];

        return $assessment['recommendations'][0]['career_name'] === 'Photographers'
            && array_column($reference['career_directory'], 'name') === ['Software Developers']
            && $skills['careers'] === []
            && str_contains($request['systemInstruction']['parts'][0]['text'], 'label it as removed from the current catalogue');
    });
});
