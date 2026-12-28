<?php

use App\Models\Attempt;
use App\Models\Career;
use App\Models\Information;
use App\Models\SFIP60;
use App\Models\User;
use Database\Seeders\CareerSeeder;
use Database\Seeders\InformationSeeder;
use Database\Seeders\OIPSeeder;
use Database\Seeders\SFIP60Seeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

uses(LazilyRefreshDatabase::class);

/** @return array<string, mixed> */
function adminCareerData(): array
{
    return [
        'name' => 'Software Developers',
        'onet_soc_code' => '15-1252.00',
        'description' => 'Design and maintain software.',
        'is_active' => '1',
        'realistic' => '3.61',
        'investigative' => '6.05',
        'artistic' => '2.37',
        'social' => '1.81',
        'enterprising' => '1.87',
        'conventional' => '5.62',
        'source_reference' => 'O*NET Interests dataset',
        'onet_version' => '30.0',
        'emasco_code' => '2512-01',
        'emasco_title' => 'Software Developer',
        'mapping_notes' => 'Verified occupation mapping.',
    ];
}

dataset('admin index pages', [
    'overview' => 'admin.dashboard',
    'users' => 'admin.users.index',
    'assessments' => 'admin.assessments.index',
    'careers' => 'admin.careers.index',
    'questions' => 'admin.questions.index',
    'information' => 'admin.information.index',
    'information preview' => 'admin.information.preview-page',
]);

test('guests must sign in before accessing admin pages', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with('admin index pages');

test('regular users cannot access admin pages', function (string $routeName) {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route($routeName))->assertForbidden();
})->with('admin index pages');

test('only administrators receive the admin ability', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    expect(Gate::forUser($admin)->allows('access-admin'))->toBeTrue();
    expect(Gate::forUser($user)->allows('access-admin'))->toBeFalse();
});

test('admin pages render their empty states for administrators', function (string $routeName) {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route($routeName))->assertOk();
})->with('admin index pages');

test('administrators and regular users have separate dashboards', function () {
    $user = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertDontSee(route('admin.dashboard'), false);
    $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    $this->get('/')->assertRedirect(route('admin.dashboard'));
    $this->get(route('admin.dashboard'))->assertDontSee(route('dashboard'), false);
});

test('administrators cannot use personal features even with their own attempts', function (): void {
    $admin = User::factory()->admin()->create();
    $active = Attempt::factory()->for($admin)->create();
    $completed = Attempt::factory()->for($admin)->completed()->create();

    $this->actingAs($admin);
    $this->get(route('chatbot'))->assertForbidden();
    $this->get(route('history'))->assertForbidden();
    $this->get(route('information'))->assertForbidden();
    $this->get(route('assessment.take', $active))->assertForbidden();
    $this->get(route('assessment.result', $completed))->assertForbidden();
    $this->post(route('assessment.start'))->assertForbidden();
    $this->assertDatabaseCount('attempts', 2);
});

test('new accounts cannot mass assign administrator access', function () {
    $attributes = User::factory()->raw(['is_admin' => true]);

    $user = User::query()->create($attributes);

    $this->assertDatabaseHas('users', ['id' => $user->id, 'is_admin' => false]);
});

test('administrators can open the user editor', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $this->actingAs($admin)->get(route('admin.users.edit', $user))
        ->assertSee($user->email)->assertSee('Save user');
});

test('administrators can open the new information section form', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.information.create'))
        ->assertDontSee('Section link identifier')->assertSee('Preview')->assertSee('Save section');
});

test('the RIASEC editor displays the six existing interest areas', function () {
    $this->seed(InformationSeeder::class);
    $admin = User::factory()->admin()->create();
    $section = Information::query()->where('slug', 'riasec')->firstOrFail();

    $this->actingAs($admin)->get(route('admin.information.edit', $section))
        ->assertSeeInOrder(['Area R', 'Realistic', 'Area I', 'Investigative', 'Area A', 'Artistic', 'Area S', 'Social', 'Area E', 'Enterprising', 'Area C', 'Conventional']);
});

test('the grant admin command promotes an existing account', function () {
    $user = User::factory()->create(['email' => 'admin@example.test']);

    $this->artisan('app:grant-admin', ['email' => $user->email])
        ->expectsOutput('Administrator access granted to admin@example.test.')
        ->assertSuccessful();

    $this->assertDatabaseHas('users', ['id' => $user->id, 'is_admin' => true]);
});

test('the grant admin command does not create an unknown account', function () {
    $this->artisan('app:grant-admin', ['email' => 'missing@example.test'])
        ->expectsOutput('No account found with that email. Register an account first.')
        ->assertFailed();

    $this->assertDatabaseCount('users', 0);
});

test('administrators can edit another users details and grant access without changing their password', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $passwordHash = $user->password;

    $this->actingAs($admin)->put(route('admin.users.update', $user), [
        'name' => 'Updated User', 'email' => 'updated@example.test', 'is_admin' => '1', 'password' => 'injected',
    ])->assertRedirect(route('admin.users.index'));

    $this->assertDatabaseHas('users', [
        'id' => $user->id, 'name' => 'Updated User', 'email' => 'updated@example.test',
        'is_admin' => true, 'email_verified_at' => null, 'password' => $passwordHash,
    ]);
});

test('administrators can remove another administrators access', function () {
    $admin = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('admin.users.update', $other), [
        'name' => $other->name, 'email' => $other->email, 'is_admin' => '0',
    ])->assertRedirect(route('admin.users.index'));

    $this->assertDatabaseHas('users', ['id' => $other->id, 'is_admin' => false]);
    $this->actingAs($other->fresh())->get(route('admin.dashboard'))->assertForbidden();
});

test('administrators cannot remove their own access', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('admin.users.update', $admin), [
        'name' => 'Changed', 'email' => $admin->email, 'is_admin' => '0',
    ])->assertSessionHasErrors(['is_admin' => 'You cannot remove your own administrator access.']);

    $this->assertDatabaseHas('users', ['id' => $admin->id, 'name' => $admin->name, 'is_admin' => true]);
});

test('regular users cannot promote themselves through an admin action', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('admin.users.update', $user), [
        'name' => $user->name, 'email' => $user->email, 'is_admin' => '1',
    ])->assertForbidden();

    $this->assertDatabaseHas('users', ['id' => $user->id, 'is_admin' => false]);
});

test('duplicate user emails are rejected without modifying the account', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $this->actingAs($admin)->put(route('admin.users.update', $user), [
        'name' => 'Changed', 'email' => $admin->email, 'is_admin' => '0',
    ])->assertSessionHasErrors('email');

    $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => $user->email, 'name' => $user->name]);
});

test('user search is filtered and escapes rendered names', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->create(['name' => '<script>alert(1)</script>', 'email' => 'needle@example.test']);
    User::factory()->create(['name' => 'Unrelated Person']);

    $this->actingAs($admin)->get(route('admin.users.index', ['search' => 'needle']))
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('Unrelated Person');
});

test('administrators can filter careers by a partial eMASCO code', function (): void {
    $this->seed(CareerSeeder::class);
    $admin = User::factory()->admin()->create();
    $career = Career::query()->where('onet_soc_code', '15-1252.00')->firstOrFail();
    $career->mapping()->create(['emasco_code' => '2512-01', 'emasco_title' => 'Software Developer']);

    $this->actingAs($admin)->get(route('admin.careers.index', ['search' => '2512-']))
        ->assertOk()
        ->assertViewHas('careers', fn (LengthAwarePaginator $careers): bool => $careers->total() === 1 && $careers->first()->is($career));
});

test('administrators can create careers with their profile and mapping', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.careers.store'), adminCareerData())
        ->assertSessionHasNoErrors()->assertRedirect();

    $career = Career::query()->sole();
    $this->assertDatabaseHas('careers', ['id' => $career->id, 'name' => 'Software Developers', 'is_active' => true]);
    $this->assertDatabaseHas('oip', ['career_id' => $career->id, 'investigative' => 6.05, 'source_reference' => 'O*NET Interests dataset']);
    $this->assertDatabaseHas('mappings', ['career_id' => $career->id, 'emasco_code' => '2512-01']);

    $this->get(route('admin.careers.edit', $career))->assertSee('15-1252.00')->assertSee('6.05');
    $this->actingAs(User::factory()->create())->get(route('information'))->assertSee('Design and maintain software.');
});

test('regular users cannot create careers', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('admin.careers.store'), adminCareerData())->assertForbidden();

    $this->assertDatabaseCount('careers', 0);
    $this->assertDatabaseCount('oip', 0);
});

test('invalid career input does not leave partially saved records', function (string $field, mixed $value) {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.careers.store'), array_replace(adminCareerData(), [$field => $value]))
        ->assertSessionHasErrors($field);

    $this->assertDatabaseCount('careers', 0);
    $this->assertDatabaseCount('oip', 0);
    $this->assertDatabaseCount('mappings', 0);
})->with([
    'missing name' => ['name', ''],
    'invalid occupation code' => ['onet_soc_code', 'bad-code'],
    'profile below minimum' => ['realistic', 0],
    'profile above maximum' => ['investigative', 8],
    'profile is not numeric' => ['artistic', 'high'],
    'source missing' => ['source_reference', ''],
    'mapping title missing' => ['emasco_title', ''],
    'invalid active status' => ['is_active', 'enabled'],
]);

test('administrators can deactivate careers and remove mappings while keeping saved recommendations', function () {
    $this->seed([CareerSeeder::class, OIPSeeder::class]);
    $admin = User::factory()->admin()->create();
    $career = Career::query()->where('onet_soc_code', '15-1252.00')->firstOrFail();
    $career->mapping()->create(['emasco_code' => '2512-01', 'emasco_title' => 'Software Developer']);
    $attempt = Attempt::factory()->completed()->create();
    $recommendation = $attempt->recommendations()->create([
        'career_id' => $career->id, 'correlation_score' => 0.8, 'rank' => 1, 'fit_category' => 'Best Fit',
    ]);

    $this->actingAs($admin)->put(route('admin.careers.update', $career), array_replace(adminCareerData(), [
        'name' => 'Updated developers', 'is_active' => '0', 'emasco_code' => '', 'emasco_title' => '',
    ]))->assertRedirect(route('admin.careers.edit', $career));

    $this->assertDatabaseHas('careers', ['id' => $career->id, 'name' => 'Updated developers', 'is_active' => false]);
    $this->assertDatabaseMissing('mappings', ['career_id' => $career->id]);
    $this->assertModelExists($recommendation);
});

test('duplicate O NET codes are rejected', function () {
    $this->seed(CareerSeeder::class);
    $admin = User::factory()->admin()->create();
    $count = Career::query()->count();

    $this->actingAs($admin)->post(route('admin.careers.store'), adminCareerData())->assertSessionHasErrors('onet_soc_code');

    $this->assertDatabaseCount('careers', $count);
    $this->assertDatabaseCount('oip', 0);
});

test('career forms render for creating a career', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.careers.create'))->assertSee('Career interest profile')->assertSee('Save career');
});

test('question wording can change without changing its interest area or active status', function () {
    $this->seed(SFIP60Seeder::class);
    $admin = User::factory()->admin()->create();
    $question = SFIP60::query()->firstOrFail();

    $this->actingAs($admin)->put(route('admin.questions.update', $question), [
        'question_text' => 'Build an application.', 'riasec_type' => 'C', 'is_active' => false,
    ])->assertRedirect(route('admin.questions.index', ['area' => $question->riasec_type]));

    $this->assertDatabaseHas('sfip60', [
        'id' => $question->id, 'question_text' => 'Build an application.',
        'riasec_type' => $question->riasec_type, 'is_active' => true,
    ]);
    $this->get(route('admin.questions.edit', $question))->assertSee('Build an application.');
});

test('blank question wording is rejected', function () {
    $this->seed(SFIP60Seeder::class);
    $admin = User::factory()->admin()->create();
    $question = SFIP60::query()->firstOrFail();

    $this->actingAs($admin)->put(route('admin.questions.update', $question), ['question_text' => ''])
        ->assertSessionHasErrors('question_text');

    $this->assertDatabaseHas('sfip60', ['id' => $question->id, 'question_text' => $question->question_text]);
});

test('regular users cannot update questions', function () {
    $this->seed(SFIP60Seeder::class);
    $user = User::factory()->create();
    $question = SFIP60::query()->firstOrFail();

    $this->actingAs($user)->put(route('admin.questions.update', $question), ['question_text' => 'Changed'])->assertForbidden();

    $this->assertDatabaseHas('sfip60', ['id' => $question->id, 'question_text' => $question->question_text]);
});

test('question filters reject unknown interest areas', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.questions.index', ['area' => 'X']))->assertSessionHasErrors('area');
});

test('the users table links assessment counts only for regular users', function (): void {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    Attempt::factory()->for($admin)->create();

    $this->actingAs($admin)->get(route('admin.users.index'))
        ->assertDontSee(route('admin.assessments.index', ['search' => $admin->email]), false)
        ->assertSee(route('admin.assessments.index', ['search' => $user->email]), false);
});

test('admins can publish a complete section order to both information pages', function (): void {
    $first = Information::factory()->create(['title' => 'Planning ahead']);
    $second = Information::factory()->create(['title' => 'Exploring interests']);
    $this->actingAs(User::factory()->admin()->create());
    $this->put(route('admin.information.reorder'), ['order' => [$second->id, $first->id]])
        ->assertRedirect(route('admin.information.index'));
    $this->get(route('admin.information.index'))->assertSeeInOrder([$second->title, $first->title]);
    $this->actingAs(User::factory()->create())->get(route('information'))->assertSeeInOrder([$second->title, $first->title]);
});

test('section ordering requires an administrator and all current sections', function (): void {
    $sections = Information::factory()->count(2)->create();
    $url = route('admin.information.reorder');
    $this->actingAs(User::factory()->create())->put($url, ['order' => $sections->modelKeys()])->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->put($url, ['order' => [$sections->last()->id]])
        ->assertSessionHasErrors('order');
    expect(Information::query()->inDisplayOrder()->pluck('id')->all())->toBe($sections->modelKeys());
});

test('admins can preview saved information and the career directory without user navigation', function (): void {
    Information::factory()->create(['body' => '**Saved guidance**']);
    $this->actingAs(User::factory()->admin()->create());
    $this->get(route('admin.information.index'))->assertSee(route('admin.information.preview-page'), false);
    $this->get(route('admin.information.preview-page'))
        ->assertOk()
        ->assertSee('<strong>Saved guidance</strong>', false)
        ->assertSee('IT career directory')
        ->assertSee('Back to sections')
        ->assertDontSee('Back to dashboard');
});

test('article previews and published content use safe formatting', function (): void {
    $body = "**Start here**\n\n- One\n- Two\n\n[Bad link](javascript:alert(1))\n\n<script>alert(1)</script>";
    $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.information.preview'), ['body' => $body])
        ->assertOk()->assertJsonPath('html', fn (string $html): bool => str_contains($html, '<strong>Start here</strong>') && ! str_contains($html, '<script>'));

    Information::factory()->create(['body' => $body, 'items' => [['title' => 'Example', 'body' => '*Details*']]]);
    $this->actingAs(User::factory()->create())->get(route('information'))
        ->assertSee('<strong>Start here</strong>', false)
        ->assertSee('<li>Two</li>', false)
        ->assertSee('<em>Details</em>', false)
        ->assertDontSee('href="javascript:', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('administrators can create information sections with optional details', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.information.store'), [
        'title' => 'Career planning', 'body' => 'Explore your next steps.',
        'items' => [['title' => 'Try a project', 'body' => 'Build something small.'], ['title' => '', 'body' => '']],
    ])->assertSessionHasNoErrors()->assertRedirect();

    $section = Information::query()->sole();
    expect($section->items)->toEqual([['title' => 'Try a project', 'body' => 'Build something small.']]);
    $this->get(route('admin.information.edit', $section))->assertSee('Build something small.');
    $this->actingAs(User::factory()->create())->get(route('information'))->assertSee('Explore your next steps.')->assertSee('Try a project');
});

test('administrators can update information content and clear optional details', function () {
    $admin = User::factory()->admin()->create();
    $section = Information::factory()->create(['items' => [['title' => 'Old detail', 'body' => 'Old body']]]);

    $this->actingAs($admin)->put(route('admin.information.update', $section), [
        'title' => 'Updated section', 'body' => 'Updated guidance.',
        'items' => [['title' => '', 'body' => '']],
    ])->assertRedirect(route('admin.information.edit', $section));

    $this->assertDatabaseHas('information', ['id' => $section->id, 'title' => 'Updated section', 'body' => 'Updated guidance.']);
    expect($section->fresh()->items)->toBe([]);
});

test('section identifiers cannot change after creation', function () {
    $admin = User::factory()->admin()->create();
    $section = Information::factory()->create();

    $this->actingAs($admin)->put(route('admin.information.update', $section), [
        'slug' => 'changed-identifier', 'title' => $section->title, 'body' => $section->body,
    ])->assertSessionHasErrors('slug');

    $this->assertDatabaseHas('information', ['id' => $section->id, 'slug' => $section->slug]);
});

test('information validation rejects reserved links and incomplete details', function (array $override, string $error) {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.information.store'), array_replace([
        'slug' => 'career-planning', 'title' => 'Planning', 'body' => 'Start with your interests.',
    ], $override))->assertSessionHasErrors($error);

    $this->assertDatabaseCount('information', 0);
})->with([
    'directory identifier' => [['slug' => 'careers'], 'slug'],
    'unsafe identifier' => [['slug' => 'a" onclick="alert(1)'], 'slug'],
    'missing body' => [['body' => ''], 'body'],
    'incomplete detail' => [['items' => [['title' => 'Title', 'body' => '']]], 'items.0.body'],
    'unexpected detail field' => [['items' => [['title' => 'Title', 'body' => 'Body', 'html' => '<script>']]], 'items.0'],
]);

test('core information sections cannot be deleted', function (string $slug) {
    $this->seed(InformationSeeder::class);
    $admin = User::factory()->admin()->create();
    $section = Information::query()->where('slug', $slug)->firstOrFail();

    $this->actingAs($admin)->delete(route('admin.information.destroy', $section))
        ->assertSessionHasErrors(['information' => 'Core information sections cannot be deleted.']);

    $this->assertModelExists($section);
})->with(['riasec', 'understanding-results', 'emasco']);

test('RIASEC names and descriptions can be edited while keeping the scoring codes', function () {
    $this->seed(InformationSeeder::class);
    $admin = User::factory()->admin()->create();
    $section = Information::query()->where('slug', 'riasec')->firstOrFail();
    $items = $section->items;
    $items[0]['title'] = 'Practical';
    $items[0]['body'] = 'Enjoy building practical projects.';

    $this->actingAs($admin)->put(route('admin.information.update', $section), [
        'slug' => $section->slug, 'title' => $section->title, 'body' => $section->body, 'items' => $items,
    ])->assertSessionHasNoErrors()->assertRedirect();

    expect($section->fresh()->items[0]['title'])->toBe('Practical (R)');
    expect($section->fresh()->items[0]['body'])->toBe('Enjoy building practical projects.');
});

test('RIASEC edits cannot remove an area or rename its code', function () {
    $this->seed(InformationSeeder::class);
    $admin = User::factory()->admin()->create();
    $section = Information::query()->where('slug', 'riasec')->firstOrFail();
    $items = $section->items;
    $items[0]['title'] = 'Changed area (I)';

    $this->actingAs($admin)->put(route('admin.information.update', $section), [
        'slug' => $section->slug, 'title' => $section->title, 'body' => $section->body, 'items' => $items,
    ])->assertSessionHasErrors('items.0.title');

    expect($section->fresh()->items[0]['title'])->toBe('Realistic (R)');
});

test('administrators can delete additional information sections', function () {
    $admin = User::factory()->admin()->create();
    $section = Information::factory()->create();

    $this->actingAs($admin)->delete(route('admin.information.destroy', $section))
        ->assertRedirect(route('admin.information.index'));

    $this->assertModelMissing($section);
});

test('regular users cannot delete information sections', function () {
    $user = User::factory()->create();
    $section = Information::factory()->create();

    $this->actingAs($user)->delete(route('admin.information.destroy', $section))->assertForbidden();

    $this->assertModelExists($section);
});

test('administrators can review another users completed scores and saved recommendations', function () {
    $this->seed(CareerSeeder::class);
    $admin = User::factory()->admin()->create();
    $attempt = Attempt::factory()->completed()->create();
    $attempt->result()->create(['r_score' => 30, 'i_score' => 28, 'a_score' => 24, 's_score' => 12, 'e_score' => 8, 'c_score' => 10]);
    $career = Career::query()->where('onet_soc_code', '15-1252.00')->firstOrFail();
    $attempt->recommendations()->create(['career_id' => $career->id, 'correlation_score' => 0.8, 'rank' => 1, 'fit_category' => 'Best Fit']);

    $this->actingAs($admin)->get(route('admin.assessments.show', $attempt))
        ->assertSee($attempt->user->email)
        ->assertSee('RIA')
        ->assertSee('Realistic: 30 out of 40', false)
        ->assertSee('Software Developers')
        ->assertSee('0.80000');
});

test('regular users cannot view another users assessment through the admin area', function () {
    $user = User::factory()->create();
    $attempt = Attempt::factory()->completed()->create();

    $this->actingAs($user)->get(route('admin.assessments.show', $attempt))->assertForbidden();
});

test('in progress assessment details explain that scores are not available yet', function () {
    $admin = User::factory()->admin()->create();
    $attempt = Attempt::factory()->create();

    $this->actingAs($admin)->get(route('admin.assessments.show', $attempt))
        ->assertSee('Scores will appear after submission.');
});

test('assessment filters combine the requested user and status', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create(['name' => 'Target Person', 'email' => 'target@example.test']);
    Attempt::factory()->for($user)->completed()->create();
    $inProgress = Attempt::factory()->for($user)->create();
    $other = Attempt::factory()->completed()->create();

    $this->actingAs($admin)->get(route('admin.assessments.index', ['search' => 'target@example.test', 'status' => 'completed']))
        ->assertSee('target@example.test')
        ->assertDontSee(route('admin.assessments.show', $inProgress), false)
        ->assertDontSee($other->user->email);
});

test('unknown assessment status filters are rejected', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.assessments.index', ['status' => 'invalid']))->assertSessionHasErrors('status');
});

test('admin edit pages return not found for missing records', function (string $routeName) {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route($routeName, 999))->assertNotFound();
})->with(['admin.users.edit', 'admin.careers.edit', 'admin.questions.edit', 'admin.information.edit', 'admin.assessments.show']);
