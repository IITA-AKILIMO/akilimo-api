<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

use App\Enums\ComputeStatus;
use App\Enums\EnumUserRole;
use App\Jobs\ProcessQueuedCompute;
use App\Jobs\PushMessage;
use App\Models\ApiRequest;
use App\Models\Message;
use App\Models\PersonalAccessToken;
use App\Models\PushDevice;
use App\Models\User;
use App\Service\ComputeFallbackService;
use Database\Seeders\FertilizerSeeder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

/** Stands in for the compute service: $service['mode'] is 'down' (503), 'refused' (no connection), 'reject' (422) or 'up'. */
function fakeComputeService(string $mode = 'down'): ArrayObject
{
    $service = new ArrayObject(['mode' => $mode]);
    Http::fake(fn () => match ($service['mode']) {
        'refused' => throw new ConnectionException('Connection refused'),
        'reject' => Http::response(['status' => 'error', 'data' => ['message' => 'Bad input', 'code' => 'bad_input']], 422),
        'up' => Http::response(plumberSuccessResponse(), 200),
        default => Http::response(['error' => 'down'], 503),
    });

    return $service;
}

/** The farmer's phone, registered for push, and a compute payload sent from it. */
function fallbackPayload(string $deviceToken): array
{
    $payload = validComputePayload();
    $payload['user_info']['device_token'] = $deviceToken;

    return $payload;
}

function fallbackPhone(string $deviceToken, ?int $userId = null): PushDevice
{
    return PushDevice::create(['device_token' => $deviceToken, 'fcm_token' => 'fcm-' . Str::random(20), 'user_id' => $userId]);
}

function fallbackFarmer(): array
{
    $user = User::create([
        'name' => 'Amina Farmer',
        'username' => 'farmer_' . Str::random(8),
        'email' => 'farmer_' . Str::random(8) . '@example.com',
        'password' => bcrypt('password'),
        'role' => EnumUserRole::User,
        'consent_at' => now(),
    ]);
    $raw = bin2hex(random_bytes(32));
    PersonalAccessToken::create([
        'tokenable_type' => User::class,
        'tokenable_id' => $user->id,
        'name' => 'farmer',
        'token' => hash('sha256', $raw),
        'abilities' => ['recommendations:compute', 'history:own'],
        'expires_at' => now()->addDay(),
    ]);

    return [$user, $raw];
}

/** Runs one attempt of the queue job the way a worker does; returns the exception when the attempt failed. */
function runFallbackAttempt(string $requestId): ?Throwable
{
    try {
        (new ProcessQueuedCompute($requestId))->handle(app(ComputeFallbackService::class));
    } catch (Throwable $e) {
        return $e;
    }

    return null;
}

/** Switches push on (a placeholder service account), so a message is queued for each registered phone. */
function enableFallbackFcm(): void
{
    // The push jobs are faked in these tests, so the key is never used to sign anything
    config(['fcm.enabled' => true, 'fcm.project_id' => 'p', 'fcm.credentials' => json_encode(['client_email' => 'a@b.c', 'private_key' => 'not-a-real-key'])]);
    cache()->forget('fcm.access_token');
}

beforeEach(function () {
    enableFallbackFcm();
    $this->seed(FertilizerSeeder::class);
    Cache::flush();
    Queue::fake();
    $this->actingAsApiUser();
});

// ── Queueing ─────────────────────────────────────────────────────────────────

it('queues the request and answers 503 saying so when the compute service answers 5xx', function () {
    fakeComputeService('down');

    $response = $this->postJson('/api/v1/recommendations/compute', fallbackPayload('00000000-0000-4000-8000-000000000001'))
        ->assertStatus(503)
        ->assertJsonPath('queued', true)
        ->assertJsonMissingPath('error')
        ->assertJsonPath('retry_after', 30)
        ->assertHeader('Retry-After', '30');

    expect($response->json('message'))->toBe('Your request has been queued. We will notify you when your advice is ready.')
        ->not->toContain('503')->not->toContain('unreachable');

    $requestId = $response->json('request_id');
    $row = ApiRequest::where('request_id', $requestId)->sole();
    expect($row->compute_status)->toBe(ComputeStatus::Queued)
        ->and($row->compute_attempts)->toBe(0)
        ->and($row->compute_last_error)->not->toBeNull()
        ->and($row->completed_at)->toBeNull();

    Queue::assertPushed(ProcessQueuedCompute::class, fn (ProcessQueuedCompute $job) => $job->requestId === $requestId);
});

it('queues the request when the compute service cannot be reached at all', function () {
    fakeComputeService('refused');

    $this->postJson('/api/v1/recommendations/compute', fallbackPayload('00000000-0000-4000-8000-000000000002'))->assertStatus(503)->assertJsonPath('queued', true);

    Queue::assertPushed(ProcessQueuedCompute::class, 1);
});

it('does not queue a request the compute service rejects with a 4xx', function () {
    fakeComputeService('reject');

    $this->postJson('/api/v1/recommendations/compute', fallbackPayload('00000000-0000-4000-8000-000000000003'))->assertStatus(422);

    Queue::assertNothingPushed();
    expect(ApiRequest::where('device_token', '00000000-0000-4000-8000-000000000003')->sole()->compute_status)->toBeNull();
});

it('answers the old error when the fallback is switched off', function () {
    config(['compute-fallback.enabled' => false]);
    fakeComputeService('down');

    $this->postJson('/api/v1/recommendations/compute', fallbackPayload('00000000-0000-4000-8000-000000000004'))->assertStatus(503);

    Queue::assertNothingPushed();
    expect(ApiRequest::where('device_token', '00000000-0000-4000-8000-000000000004')->sole()->compute_status)->toBeNull();
});

it('retries five times with backoff by default', function () {
    $job = new ProcessQueuedCompute((string)Str::uuid());

    expect($job->tries)->toBe(5)->and($job->maxExceptions)->toBe(5)->and($job->backoff)->toBe([30, 60, 120, 300]);

    config(['compute-fallback.max_attempts' => 3, 'compute-fallback.backoff_seconds' => [5, 10]]);
    $job = new ProcessQueuedCompute((string)Str::uuid());

    expect($job->tries)->toBe(3)->and($job->backoff)->toBe([5, 10]);
});

// ── The job ──────────────────────────────────────────────────────────────────

it('retries, then stores the result like a normal compute and pushes to the phone', function () {
    $service = fakeComputeService('down');
    $phone = fallbackPhone('00000000-0000-4000-8000-000000000005');
    $requestId = $this->postJson('/api/v1/recommendations/compute', fallbackPayload('00000000-0000-4000-8000-000000000005'))->assertStatus(503)->json('request_id');

    // Two attempts find the service still down: the request stays queued, the attempts and the reason are kept
    expect(runFallbackAttempt($requestId))->not->toBeNull();
    expect(runFallbackAttempt($requestId))->not->toBeNull();
    $row = ApiRequest::where('request_id', $requestId)->sole();
    expect($row->compute_status)->toBe(ComputeStatus::Queued)->and($row->compute_last_error)->not->toBeNull();
    expect(Message::count())->toBe(0);

    // The third finds it back
    $service['mode'] = 'up';
    expect(runFallbackAttempt($requestId))->toBeNull();

    $row->refresh();
    expect($row->compute_status)->toBe(ComputeStatus::Completed)
        ->and($row->completed_at)->not->toBeNull()
        ->and($row->compute_last_error)->toBeNull()
        ->and($row->plumber_response['data']['rec_type'] ?? null)->not->toBeNull()
        ->and($row->request_duration_ms)->toBeInt();

    $message = Message::sole();
    expect($message->request_id)->toBe($requestId)
        ->and($message->recipient_device_token)->toBe('00000000-0000-4000-8000-000000000005')
        ->and($message->title)->toBe('Your advice is ready')
        ->and($message->target)->toBe('recommendations');
    Queue::assertPushed(PushMessage::class, fn (PushMessage $job) => $job->messageId === $message->id && $job->deviceId === $phone->id);

    // The client fetches the finished result with the id it was given
    $this->getJson("/api/v1/recommendations/{$requestId}")
        ->assertOk()
        ->assertJsonPath('request_id', $requestId)
        ->assertJsonPath('compute_status', 'completed')
        ->assertJsonStructure(['status', 'version', 'data' => ['rec_type', 'recommendation', 'data', 'fertilizer_rates']]);

    // A second run of the same job changes nothing and tells nobody again
    expect(runFallbackAttempt($requestId))->toBeNull();
    expect(Message::count())->toBe(1);
});

it('feeds the result cache so the same inputs are answered without calling the service', function () {
    $service = fakeComputeService('down');
    $payload = fallbackPayload('00000000-0000-4000-8000-000000000006');
    $requestId = $this->postJson('/api/v1/recommendations/compute', $payload)->assertStatus(503)->json('request_id');

    $service['mode'] = 'up';
    runFallbackAttempt($requestId);
    $service['mode'] = 'refused'; // a call to the service would now queue again and answer 503

    $this->postJson('/api/v1/recommendations/compute', $payload)->assertOk()->assertJsonPath('status', 'success');
});

it('tells the farmer when all five attempts failed', function () {
    fakeComputeService('down');
    $phone = fallbackPhone('00000000-0000-4000-8000-000000000007');
    $requestId = $this->postJson('/api/v1/recommendations/compute', fallbackPayload('00000000-0000-4000-8000-000000000007'))->assertStatus(503)->json('request_id');

    $last = null;
    foreach (range(1, 5) as $attempt) {
        $last = (new ProcessQueuedCompute($requestId));
        try {
            $last->handle(app(ComputeFallbackService::class));
        } catch (Throwable $e) {
            $error = $e;
        }
    }
    // The worker calls failed() after the last attempt threw
    $last->failed($error);

    $row = ApiRequest::where('request_id', $requestId)->sole();
    expect($row->compute_status)->toBe(ComputeStatus::Failed)->and($row->completed_at)->not->toBeNull()->and($row->compute_last_error)->not->toBeNull();

    $message = Message::sole();
    expect($message->request_id)->toBe($requestId)
        ->and($message->title)->toBe('We could not prepare your advice')
        ->and($message->recipient_device_token)->toBe('00000000-0000-4000-8000-000000000007');
    Queue::assertPushed(PushMessage::class, fn (PushMessage $job) => $job->messageId === $message->id && $job->deviceId === $phone->id);

    // The job failing again (or running late) does not notify twice
    $last->failed($error);
    expect(Message::count())->toBe(1);

    $this->getJson("/api/v1/recommendations/{$requestId}")
        ->assertOk()
        ->assertJsonPath('compute_status', 'failed')
        ->assertJsonPath('status', 'failed')
        ->assertJsonPath('data', []);
});

it('settles a request the service rejects during a retry at once, without more attempts', function () {
    $service = fakeComputeService('down');
    fallbackPhone('00000000-0000-4000-8000-000000000008');
    $requestId = $this->postJson('/api/v1/recommendations/compute', fallbackPayload('00000000-0000-4000-8000-000000000008'))->assertStatus(503)->json('request_id');

    $service['mode'] = 'reject';
    expect(runFallbackAttempt($requestId))->toBeNull();

    expect(ApiRequest::where('request_id', $requestId)->sole()->compute_status)->toBe(ComputeStatus::Failed);
    expect(Message::sole()->title)->toBe('We could not prepare your advice');
});

it('writes the push in the language of the request', function () {
    $service = fakeComputeService('down');
    fallbackPhone('00000000-0000-4000-8000-000000000009');
    $payload = fallbackPayload('00000000-0000-4000-8000-000000000009');
    $payload['compute_request']['recommendations']['lang'] = 'sw';
    $requestId = $this->postJson('/api/v1/recommendations/compute', $payload)->assertStatus(503)->json('request_id');

    $service['mode'] = 'up';
    runFallbackAttempt($requestId);

    expect(Message::sole()->title)->toBe('Ushauri wako uko tayari');
});

it('stores the message for the sync even when the phone has no push registered', function () {
    $service = fakeComputeService('down');
    $requestId = $this->postJson('/api/v1/recommendations/compute', fallbackPayload('00000000-0000-4000-8000-000000000010'))->assertStatus(503)->json('request_id');

    $service['mode'] = 'up';
    runFallbackAttempt($requestId);

    Queue::assertNotPushed(PushMessage::class);
    $this->getJson('/api/v1/messages?device_token=00000000-0000-4000-8000-000000000010')->assertOk()->assertJsonPath('data.0.request_id', $requestId);
    $this->getJson('/api/v1/messages?device_token=someone-else')->assertOk()->assertJsonCount(0, 'data');
});

// ── A farmer's account ───────────────────────────────────────────────────────

it('notifies the farmer account and shows the result only to that account', function () {
    $service = fakeComputeService('down');
    [$farmer, $token] = fallbackFarmer();
    $phone = fallbackPhone('00000000-0000-4000-8000-000000000011', $farmer->id);

    $requestId = $this->flushHeaders()->withToken($token)
        ->postJson('/api/v1/recommendations/compute', fallbackPayload('00000000-0000-4000-8000-000000000011'))
        ->assertStatus(503)->json('request_id');
    expect(ApiRequest::where('request_id', $requestId)->value('user_id'))->toBe($farmer->id);

    $service['mode'] = 'up';
    runFallbackAttempt($requestId);

    $message = Message::sole();
    expect($message->recipient_user_id)->toBe($farmer->id)->and($message->recipient_device_token)->toBeNull();
    Queue::assertPushed(PushMessage::class, fn (PushMessage $job) => $job->deviceId === $phone->id);

    // An advice that belongs to an account is not shown to a caller without that account
    $this->flushHeaders()->getJson("/api/v1/recommendations/{$requestId}")->assertNotFound();
    $this->flushHeaders()->withToken($token)->getJson("/api/v1/recommendations/{$requestId}")->assertOk()->assertJsonPath('compute_status', 'completed');

    // ... and the farmer's history carries the state
    $this->flushHeaders()->withToken($token)->getJson("/api/v1/account/history/{$requestId}")
        ->assertOk()->assertJsonPath('data.compute_status', 'completed');
});

// ── Fetching ─────────────────────────────────────────────────────────────────

it('answers a queued request with its state and 404 for requests that never needed the fallback', function () {
    $service = fakeComputeService('down');
    $requestId = $this->postJson('/api/v1/recommendations/compute', fallbackPayload('00000000-0000-4000-8000-000000000012'))->assertStatus(503)->json('request_id');

    $this->getJson("/api/v1/recommendations/{$requestId}")
        ->assertOk()->assertJsonPath('status', 'queued')->assertJsonPath('compute_status', 'queued')->assertJsonPath('retry_after', 30);

    // An ordinary, answered request is not served here, nor is an unknown id
    $service['mode'] = 'up';
    Cache::flush();
    $normalId = $this->postJson('/api/v1/recommendations/compute', fallbackPayload('00000000-0000-4000-8000-000000000013'))->assertOk()->json('request_id');
    $this->getJson("/api/v1/recommendations/{$normalId}")->assertNotFound();
    $this->getJson('/api/v1/recommendations/' . Str::uuid())->assertNotFound();
});
