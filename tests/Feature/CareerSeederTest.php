<?php

use App\Models\Career;
use App\Services\CareerSeedData;
use Database\Seeders\CareerSeeder;
use Database\Seeders\MapSeeder;
use Database\Seeders\OIPSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

uses(LazilyRefreshDatabase::class);

/**
 * @param  list<list<string>>  $rows
 */
function useCareerSeedCsv(array $rows, bool $includeJobScopes = false): void
{
    Storage::fake('local');
    $stream = fopen('php://temp', 'r+');
    $headers = ['O*NET-SOC Code', 'O*NET Occupation', 'eMASCO Code', 'eMASCO Career Title', 'R', 'I', 'A', 'S', 'E', 'C'];

    if ($includeJobScopes) {
        $headers[] = 'Job scope';
    }

    fputcsv($stream, $headers, ',', '"', '');

    foreach ($rows as $row) {
        fputcsv($stream, $row, ',', '"', '');
    }

    rewind($stream);
    Storage::disk('local')->put('careers.csv', $stream);
    fclose($stream);
    app()->instance(CareerSeedData::class, new CareerSeedData(Storage::disk('local')->path('careers.csv')));
}

test('the spreadsheet CSV seeds all fifteen careers with their interest profiles and mappings', function () {
    $this->seed([CareerSeeder::class, OIPSeeder::class, MapSeeder::class]);

    $this->assertDatabaseCount('careers', 15);
    $this->assertDatabaseCount('oip', 15);
    $this->assertDatabaseCount('mappings', 15);

    foreach (Career::with(['interestProfile', 'mapping'])->get() as $career) {
        expect($career->is_active)->toBeTrue()
            ->and($career->interestProfile)->not->toBeNull()
            ->and($career->mapping)->not->toBeNull()
            ->and($career->description)->toBeString()->not->toBeEmpty()
            ->toContain("\n\nTasks / duties\n- ");
    }

    $softwareDeveloper = Career::where('onet_soc_code', '15-1252.00')->firstOrFail();
    expect($softwareDeveloper->name)->toBe('Software Developers')
        ->and($softwareDeveloper->interestProfile->only(['realistic', 'investigative', 'artistic', 'social', 'enterprising', 'conventional']))
        ->toBe(['realistic' => '3.61', 'investigative' => '6.05', 'artistic' => '2.37', 'social' => '1.81', 'enterprising' => '1.87', 'conventional' => '5.62'])
        ->and($softwareDeveloper->mapping->emasco_code)->toBe('2512-01')
        ->and($softwareDeveloper->mapping->emasco_title)->toBe('Software Developer');
    expect($softwareDeveloper->description)->toContain(
        'Software Developer designs, develops, tests, and maintains a software application or IT system to meet organisational or client needs.',
        'Write, review, and optimise code using appropriate programming languages, frameworks, and development tools.',
    );

    $webDesigner = Career::where('onet_soc_code', '15-1255.00')->firstOrFail();
    expect($webDesigner->name)->toBe('Web and Digital Interface Designers')
        ->and($webDesigner->interestProfile->artistic)->toBe('4.48')
        ->and($webDesigner->mapping->emasco_code)->toBe('2543-01')
        ->and($webDesigner->mapping->emasco_title)->toBe('Web Designer');
});

test('CSV edits update the same linked records without duplicating or clearing unrelated data', function () {
    $this->seed([CareerSeeder::class, OIPSeeder::class, MapSeeder::class]);
    $career = Career::where('onet_soc_code', '15-1252.00')->firstOrFail();
    $profileId = $career->interestProfile->id;
    $mappingId = $career->mapping->id;
    $career->update(['description' => 'Keep this description.']);
    $career->interestProfile->update(['onet_version' => 'recorded version']);
    $career->mapping->update(['mapping_notes' => 'Keep these notes.']);
    useCareerSeedCsv([
        ['15-1252.00', 'Updated Software Developers', '2512-99', 'Updated Developer', '0', '6.10', '2.40', '1.90', '2.00', '5.70'],
    ]);

    $this->seed([CareerSeeder::class, OIPSeeder::class, MapSeeder::class]);
    $this->seed([CareerSeeder::class, OIPSeeder::class, MapSeeder::class]);

    $career->refresh();
    expect($career->name)->toBe('Updated Software Developers')
        ->and($career->description)->toBe('Keep this description.')
        ->and($career->interestProfile->id)->toBe($profileId)
        ->and($career->interestProfile->realistic)->toBe('0.00')
        ->and($career->interestProfile->investigative)->toBe('6.10')
        ->and($career->interestProfile->onet_version)->toBe('recorded version')
        ->and($career->mapping->id)->toBe($mappingId)
        ->and($career->mapping->emasco_code)->toBe('2512-99')
        ->and($career->mapping->emasco_title)->toBe('Updated Developer')
        ->and($career->mapping->mapping_notes)->toBe('Keep these notes.');
    $this->assertDatabaseCount('careers', 15);
    $this->assertDatabaseCount('oip', 15);
    $this->assertDatabaseCount('mappings', 15);
});

test('invalid later CSV rows are rejected before any career records are written', function (int $column, string $value) {
    $invalidRow = ['15-1254.00', 'Web Developers', '2513-01', 'Website Developer', '2.98', '5.01', '3.13', '2.22', '2.96', '5.03'];
    $invalidRow[$column] = $value;
    useCareerSeedCsv([
        ['15-1252.00', 'Software Developers', '2512-01', 'Software Developer', '3.61', '6.05', '2.37', '1.81', '1.87', '5.62'],
        $invalidRow,
    ]);

    expect(fn () => $this->seed(CareerSeeder::class))->toThrow(ValidationException::class, 'CSV row');

    $this->assertDatabaseCount('careers', 0);
    $this->assertDatabaseCount('oip', 0);
    $this->assertDatabaseCount('mappings', 0);
})->with([
    'duplicate O*NET code' => [0, '15-1252.00'],
    'invalid O*NET code' => [0, '15-1254'],
    'missing career name' => [1, ''],
    'invalid eMASCO code' => [2, '2513'],
    'missing interest score' => [4, ''],
    'nonnumeric interest score' => [4, 'unknown'],
    'score exceeds database precision' => [4, '1000'],
]);

test('Excel CSV exports support BOMs reordered headers quoted text and blank rows', function () {
    Storage::fake('local');
    Storage::disk('local')->put('careers.csv', "\xEF\xBB\xBF".'C,E,S,A,I,R,O*NET Occupation,O*NET-SOC Code,eMASCO Career Title,eMASCO Code'."\n\n"
        .'5.62,1.87,1.81,2.37,6.05,0,"Software, Developers",15-1252.00,"Developer ""Specialist""",2512-01'."\n,,,,,,,,,\n");
    $this->app->instance(CareerSeedData::class, new CareerSeedData(Storage::disk('local')->path('careers.csv')));

    $this->seed([CareerSeeder::class, OIPSeeder::class, MapSeeder::class]);

    $career = Career::firstOrFail();
    expect($career->name)->toBe('Software, Developers')
        ->and($career->interestProfile->realistic)->toBe('0.00')
        ->and($career->interestProfile->investigative)->toBe('6.05')
        ->and($career->mapping->emasco_title)->toBe('Developer "Specialist"');
    $this->assertDatabaseCount('careers', 1);
});

test('missing CSV columns produce an actionable error before seeding', function () {
    Storage::fake('local');
    Storage::disk('local')->put('careers.csv', 'O*NET-SOC Code,O*NET Occupation');
    $this->app->instance(CareerSeedData::class, new CareerSeedData(Storage::disk('local')->path('careers.csv')));

    expect(fn () => $this->seed(CareerSeeder::class))->toThrow(RuntimeException::class, 'Missing career seed CSV headers: eMASCO Code');

    $this->assertDatabaseCount('careers', 0);
});

test('the optional Job scope column updates career descriptions and supports clearing them', function () {
    useCareerSeedCsv([
        ['15-1252.00', 'Software Developers', '2512-01', 'Software Developer', '3.61', '6.05', '2.37', '1.81', '1.87', '5.62', "Build applications, review code, and test changes.\nMaintain existing software."],
    ], includeJobScopes: true);

    $this->seed(CareerSeeder::class);

    $this->assertDatabaseHas('careers', [
        'onet_soc_code' => '15-1252.00',
        'description' => "Build applications, review code, and test changes.\nMaintain existing software.",
    ]);
    $this->assertDatabaseCount('careers', 1);

    useCareerSeedCsv([
        ['15-1252.00', 'Software Developers', '2512-01', 'Software Developer', '3.61', '6.05', '2.37', '1.81', '1.87', '5.62', ''],
    ], includeJobScopes: true);

    $this->seed(CareerSeeder::class);

    $this->assertDatabaseHas('careers', ['onet_soc_code' => '15-1252.00', 'description' => null]);
    $this->assertDatabaseCount('careers', 1);
});
