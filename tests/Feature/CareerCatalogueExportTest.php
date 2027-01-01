<?php

use App\Models\Career;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Artisan;

uses(LazilyRefreshDatabase::class);

test('the catalogue export can be reassembled and verified without exposing student records', function () {
    $user = User::factory()->create();
    $savedUser = $user->fresh()->getAttributes();
    $career = Career::create(['name' => 'Software Developers', 'onet_soc_code' => '15-1252.00', 'is_active' => true]);
    $career->interestProfile()->create(['realistic' => 3.61, 'investigative' => 6.05, 'artistic' => 2.37, 'social' => 1.81, 'enterprising' => 1.87, 'conventional' => 5.62]);

    expect(Artisan::call('careers:export-catalogue', ['--tag' => 'before-skills']))->toBe(0);
    $output = Artisan::output();
    preg_match('/ITPATH_CATALOGUE_BEGIN\|before-skills\|([a-f0-9]+)\|(\d+)/', $output, $header);
    preg_match_all('/ITPATH_CATALOGUE_PART\|before-skills\|(\d+)\|([^\r\n]+)/', $output, $parts);
    $json = base64_decode(implode('', $parts[2]), true);
    $snapshot = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

    expect(hash('sha256', $json))->toBe($header[1]);
    expect(count($parts[2]))->toBe((int) $header[2]);
    expect($snapshot['catalogue']['careers'][0]['id'])->toBe($career->id);
    expect($snapshot['catalogue']['oip'][0]['investigative'])->toBe('6.05');
    expect($snapshot['student_tables']['users']['count'])->toBe(1);
    expect($json)->not->toContain($user->email, $user->password, 'password');
    expect($user->fresh()->getAttributes())->toBe($savedUser);
    $this->assertDatabaseCount('careers', 1);
    $this->assertDatabaseCount('users', 1);
});

test('the summary export contains counts and checksums without catalogue payloads', function () {
    expect(Artisan::call('careers:export-catalogue', ['--tag' => 'after-skills', '--summary-only' => true]))->toBe(0);
    expect(Artisan::output())->toContain('ITPATH_CATALOGUE_SUMMARY|after-skills|', '"career_skills":0')->not->toContain('ITPATH_CATALOGUE_PART');
});
