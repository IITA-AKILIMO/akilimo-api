<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

use App\Enums\EnumUserRole;
use App\Models\PhoneTestRun;
use App\Models\User;
use App\Support\PhoneTestChecklist;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    config(['playground.enabled' => true]);
});

function phoneTestAdmin(): User
{
    return User::create([
        'name' => 'Phone Test Admin',
        'username' => 'admin_' . Str::random(6),
        'email' => 'admin_' . Str::random(6) . '@example.com',
        'password' => Hash::make('secret123'),
        'role' => EnumUserRole::Admin,
    ]);
}

it('shows the page without signing in', function () {
    $this->get('/phone-test')->assertOk()->assertSee('AKILIMO phone test');
});

it('answers 404 when the playground is switched off', function () {
    config(['playground.enabled' => false]);

    $this->get('/phone-test')->assertNotFound();
});

it('starts a run and saves what the tester enters', function () {
    $token = $this->postJson('/phone-test/runs')->assertCreated()->json('token');

    $this->putJson("/phone-test/runs/{$token}", [
        'who' => ['name' => 'Ada', 'phone' => 'Samsung A12', 'android' => '13', 'app' => '2.1', 'date' => '2026-12-04'],
        'results' => ['TZ.0.en' => 'pass', 'TZ.0.sw' => 'fail'],
        'notes' => ['TZ.0' => 'The map did not load'],
    ])->assertOk();

    $this->getJson("/phone-test/runs/{$token}")->assertOk()
        ->assertJsonPath('who.name', 'Ada')
        ->assertJsonPath('results', ['TZ.0.en' => 'pass', 'TZ.0.sw' => 'fail'])
        ->assertJsonPath('notes', ['TZ.0' => 'The map did not load']);
});

it('refuses a result that is not pass or fail, and drops keys the checklist does not have', function () {
    $token = $this->postJson('/phone-test/runs')->json('token');

    $this->putJson("/phone-test/runs/{$token}", ['results' => ['TZ.0.en' => 'maybe']])->assertUnprocessable();

    $this->putJson("/phone-test/runs/{$token}", ['results' => ['TZ.0.en' => 'pass', 'ZZ.99.xx' => 'pass']])->assertOk();
    expect(PhoneTestRun::where('token', $token)->first()->results)->toBe(['TZ.0.en' => 'pass']);
});

it('does not find a run with the wrong token', function () {
    $this->getJson('/phone-test/runs/' . Str::uuid())->assertNotFound();
    $this->getJson('/phone-test/runs/not-a-token')->assertNotFound();
});

it('keeps a picture, serves it back, and removes it', function () {
    $token = $this->postJson('/phone-test/runs')->json('token');

    $id = $this->postJson("/phone-test/runs/{$token}/screenshots", [
        'check' => 'NG.0',
        'image' => UploadedFile::fake()->image('shot.jpg', 200, 200),
    ])->assertCreated()->json('id');

    $this->getJson("/phone-test/runs/{$token}")->assertJsonPath('shots.0.id', $id)->assertJsonPath('shots.0.check', 'NG.0');
    $this->get("/phone-test/runs/{$token}/screenshots/{$id}")->assertOk();

    // Another run cannot see it
    $other = $this->postJson('/phone-test/runs')->json('token');
    $this->get("/phone-test/runs/{$other}/screenshots/{$id}")->assertNotFound();

    $this->deleteJson("/phone-test/runs/{$token}/screenshots/{$id}")->assertOk();
    $this->get("/phone-test/runs/{$token}/screenshots/{$id}")->assertNotFound();
});

it('refuses a file that is not a picture', function () {
    $token = $this->postJson('/phone-test/runs')->json('token');

    $this->postJson("/phone-test/runs/{$token}/screenshots", [
        'check' => 'NG.0',
        'image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
    ])->assertUnprocessable();
});

it('limits the pictures on one check', function () {
    $token = $this->postJson('/phone-test/runs')->json('token');

    foreach (range(1, 6) as $i) {
        $this->postJson("/phone-test/runs/{$token}/screenshots", ['check' => 'NG.0', 'image' => UploadedFile::fake()->image("s{$i}.jpg")])->assertCreated();
    }

    $this->postJson("/phone-test/runs/{$token}/screenshots", ['check' => 'NG.0', 'image' => UploadedFile::fake()->image('seventh.jpg')])
        ->assertUnprocessable();
});

it('keeps the admin results to signed-in admins and lists what failed', function () {
    $token = $this->postJson('/phone-test/runs')->json('token');
    $this->putJson("/phone-test/runs/{$token}", ['who' => ['name' => 'Ada'], 'results' => ['TZ.0.sw' => 'fail', 'TZ.0.en' => 'pass']]);
    $run = PhoneTestRun::where('token', $token)->first();

    $this->get('/admin/phone-tests')->assertRedirect();

    $this->actingAs(phoneTestAdmin())->get('/admin/phone-tests')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('PhoneTests/Index')->where('runs.0.tester_name', 'Ada')->where('runs.0.failed', 1)->where('runs.0.passed', 1));

    $this->actingAs(phoneTestAdmin())->get("/admin/phone-tests/{$run->id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('PhoneTests/Show')->has('failed', 1)->where('failed.0.language', 'Kiswahili')->where('failed.0.country', 'Tanzania'));
});

it('saves results for every country in the app', function () {
    $token = $this->postJson('/phone-test/runs')->json('token');
    $results = [];
    foreach (array_keys(PhoneTestChecklist::COUNTRIES) as $c) {
        $results[PhoneTestChecklist::keys($c)[0]] = 'pass';
    }

    $this->putJson("/phone-test/runs/{$token}", ['results' => $results])->assertOk();
    expect(PhoneTestRun::where('token', $token)->first()->results)->toBe($results)->and(array_keys(PhoneTestChecklist::COUNTRIES))->toBe(['NG', 'TZ', 'GH', 'RW', 'BI']);
});

it('returns results and notes as objects even when empty', function () {
    $token = $this->postJson('/phone-test/runs')->json('token');

    expect($this->getJson("/phone-test/runs/{$token}")->getContent())->toContain('"results":{}')->toContain('"notes":{}');
});

it('only accepts the languages a country is tested in', function () {
    $token = $this->postJson('/phone-test/runs')->json('token');

    $this->putJson("/phone-test/runs/{$token}", ['results' => ['NG.0.sw' => 'pass', 'NG.0.en' => 'pass', 'TZ.0.sw' => 'pass']])->assertOk();

    expect(PhoneTestRun::where('token', $token)->first()->results)->toBe(['NG.0.en' => 'pass', 'TZ.0.sw' => 'pass']);
});

it('shows notes and pictures on checks that did not fail', function () {
    $token = $this->postJson('/phone-test/runs')->json('token');
    $this->putJson("/phone-test/runs/{$token}", ['who' => ['name' => 'Ada'], 'results' => ['NG.0.en' => 'pass'], 'notes' => ['NG.0' => 'Looked slow']]);
    $this->postJson("/phone-test/runs/{$token}/screenshots", ['check' => 'NG.1', 'image' => UploadedFile::fake()->image('a.jpg')])->assertSuccessful();
    $run = PhoneTestRun::where('token', $token)->first();

    $this->actingAs(phoneTestAdmin())->get("/admin/phone-tests/{$run->id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('PhoneTests/Show')->has('failed', 0)->has('attached', 2)->where('attached.0.note', 'Looked slow'));
});

it('keeps picture reads off the saving limit', function () {
    config(['rate-limits.phone-test' => 1, 'rate-limits.read' => 50]);
    $token = $this->postJson('/phone-test/runs')->json('token');
    $this->getJson("/phone-test/runs/{$token}")->assertOk();
    $this->getJson("/phone-test/runs/{$token}")->assertStatus(429);
    $this->get("/phone-test/runs/{$token}/screenshots/999999")->assertNotFound();
});

it('answers 422 for a note over 1000 characters without saving anything', function () {
    $token = $this->postJson('/phone-test/runs')->json('token');

    $this->putJson("/phone-test/runs/{$token}", ['notes' => ['NG.0' => str_repeat('a', 1001)]])->assertUnprocessable();
    expect(PhoneTestRun::where('token', $token)->first()->notes)->toBe([]);
});

it('hands out a fresh CSRF token for a page whose session expired', function () {
    $this->getJson('/phone-test/csrf')->assertOk()->assertJsonStructure(['token']);
});

it('keeps pictures on the configured disk, never the public one', function () {
    config(['phone-test.disk' => 'other']);
    Storage::fake('other');
    $token = $this->postJson('/phone-test/runs')->json('token');

    $id = $this->postJson("/phone-test/runs/{$token}/screenshots", ['check' => 'NG.0', 'image' => UploadedFile::fake()->image('a.jpg')])->assertCreated()->json('id');

    expect(Storage::disk('other')->allFiles())->toHaveCount(1);
    $this->get("/phone-test/runs/{$token}/screenshots/{$id}")->assertOk();
});

it('does not create a picture row when the file could not be written', function () {
    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('putFile')->andReturn(false);
    Storage::shouldReceive('disk')->andReturn($disk);
    $token = $this->postJson('/phone-test/runs')->json('token');

    $this->postJson("/phone-test/runs/{$token}/screenshots", ['check' => 'NG.0', 'image' => UploadedFile::fake()->image('a.jpg')])
        ->assertStatus(500)->assertJsonPath('message', 'The picture could not be saved. Please try again.');
    expect(PhoneTestRun::where('token', $token)->first()->screenshots()->count())->toBe(0);
});
