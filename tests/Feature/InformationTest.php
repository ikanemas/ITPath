<?php

use App\Models\Career;
use App\Models\Information;
use App\Models\User;
use Database\Seeders\CareerSeeder;
use Database\Seeders\InformationSeeder;
use Database\Seeders\MapSeeder;
use Database\Seeders\OIPSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;

uses(LazilyRefreshDatabase::class);

test('guests must log in to view assessment information', function () {
    $this->get(route('information'))->assertRedirect(route('login'));
});

test('the information page explains all six interest areas and provides the eMASCO section', function () {
    $this->seed(InformationSeeder::class);
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('information'))
        ->assertSee('More Information')
        ->assertSee('<details id="riasec"', false)
        ->assertSee('<details id="emasco"', false)
        ->assertDontSee('aria-label="Information sections"', false)
        ->assertSeeInOrder(['Realistic (R)', 'Investigative (I)', 'Artistic (A)', 'Social (S)', 'Enterprising (E)', 'Conventional (C)'])
        ->assertSee('Understanding your ITPath results')
        ->assertSee('id="emasco"', false)
        ->assertSee('Malaysia Standard Classification of Occupations')
        ->assertSee('href="https://emasco.mohr.gov.my/"', false)
        ->assertSee('href="'.route('dashboard').'"', false);
});

test('the directory filters career and occupation titles and codes and restores all careers when cleared', function (): void {
    $this->seed([CareerSeeder::class, MapSeeder::class]);

    $directory = Livewire::actingAs(User::factory()->create())->test('information')
        ->assertSee('Search jobs, occupations and skills');

    foreach ([' web dev ', 'WEBSITE DEV', '15-1254', '2513-01'] as $search) {
        $directory->set('careerSearch', $search)
            ->assertSee('Web Developers')
            ->assertDontSee('Software Developers');
    }

    $directory->set('careerSearch', 'nonexistent job')
        ->assertSee('No matching careers')
        ->set('careerSearch', '')
        ->assertSee('Software Developers')
        ->assertSee('Web Developers');
});

test('the career directory displays every career with its saved job scope codes and profile', function () {
    $this->seed([CareerSeeder::class, OIPSeeder::class, MapSeeder::class, InformationSeeder::class]);
    $career = Career::where('onet_soc_code', '15-1252.00')->firstOrFail();
    $career->update(['description' => 'Build applications and maintain existing software.']);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('information'));

    $response->assertSee('IT career directory')
        ->assertSee('id="career-'.$career->id.'"', false)
        ->assertSee('Build applications and maintain existing software.')
        ->assertSee('href="https://emasco.mohr.gov.my/masco/2512-01"', false)
        ->assertSee('href="https://www.onetonline.org/link/summary/15-1252.00"', false)
        ->assertSee('Career interest profile')
        ->assertSee('6.05')
        ->assertDontSee('Job scope not available yet.');

    foreach (Career::all() as $listedCareer) {
        $response->assertSee($listedCareer->name);
    }
});

test('the career directory escapes job scopes and handles careers without supplementary data', function () {
    $this->seed(CareerSeeder::class);
    $career = Career::where('onet_soc_code', '15-1252.00')->firstOrFail();
    $career->update(['description' => '<script>jobScope()</script>']);
    Career::where('onet_soc_code', '15-1254.00')->update(['description' => null]);
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('information'))
        ->assertSee('<script>jobScope()</script>')
        ->assertDontSee('<script>jobScope()</script>', false)
        ->assertSee('eMASCO mapping not available.')
        ->assertSee('Job scope not available yet.');
});

test('information content from the model is displayed as escaped text', function () {
    $user = User::factory()->create();
    $section = Information::factory()->create([
        'title' => '<script>title()</script>',
        'body' => '<script>body()</script>',
        'items' => [['title' => '<script>item()</script>', 'body' => '<script>description()</script>']],
    ]);

    $this->actingAs($user)->get(route('information'))
        ->assertSee($section->title)
        ->assertSee($section->body)
        ->assertSee($section->items[0]['title'])
        ->assertSee($section->items[0]['body'])
        ->assertDontSee($section->title, false)
        ->assertDontSee($section->body, false);
});

test('seeding assessment information again preserves one record per section', function () {
    $this->seed(InformationSeeder::class);

    $this->seed(InformationSeeder::class);

    $this->assertDatabaseCount('information', 3);
    $this->assertDatabaseHas('information', ['slug' => 'emasco']);
});
