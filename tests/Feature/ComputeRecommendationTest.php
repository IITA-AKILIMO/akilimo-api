<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

use App\Models\ApiRequest;
use Database\Seeders\FertilizerSeeder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed(FertilizerSeeder::class);
    $this->actingAsApiUser();
});

it('returns a recommendation on a successful Plumbr response', function () {
    Http::fake([
        '*' => Http::response(plumberSuccessResponse(), 200),
    ]);

    $response = $this->postJson('/api/v1/recommendations/compute', validComputePayload());

    $response->assertOk()
        ->assertJsonStructure([
            'request_id',
            'status',
            'version',
            'data' => ['rec_type', 'recommendation', 'data', 'fertilizer_rates'],
        ]);
});

it('includes a server-generated request_id in the response', function () {
    Http::fake(['*' => Http::response(plumberSuccessResponse(), 200)]);

    $response = $this->postJson('/api/v1/recommendations/compute', validComputePayload());

    $response->assertOk();
    $requestId = $response->json('request_id');
    expect($requestId)->toBeString()->not->toBeEmpty();
    // Each call must produce a unique ID
    $response2 = $this->postJson('/api/v1/recommendations/compute', validComputePayload());
    expect($response2->json('request_id'))->not->toBe($requestId);
});

it('logs the request to api_requests with device_token and duration', function () {
    Http::fake(['*' => Http::response(plumberSuccessResponse(), 200)]);

    $payload = validComputePayload();
    $payload['user_info']['device_token'] = $deviceToken = fake()->uuid();

    $this->postJson('/api/v1/recommendations/compute', $payload)->assertOk();

    $this->assertDatabaseHas('api_requests', [
        'device_token' => $deviceToken,
    ]);

    $record = ApiRequest::where('device_token', $deviceToken)->first();
    expect($record)->not->toBeNull()
        ->and($record->request_duration_ms)->toBeInt()->toBeGreaterThanOrEqual(0);
});

it('sends the planting date and cultivar flag and crop to the compute service', function () {
    Http::fake(['*' => Http::response(plumberSuccessResponse(), 200)]);
    Cache::flush();

    $payload = validComputePayload();
    $payload['compute_request']['recommendations']['fertilizer_rec'] = false;
    $payload['compute_request']['recommendations']['planting_date_cultivar_rec'] = true;

    $this->postJson('/api/v1/recommendations/compute', $payload)->assertOk();

    Http::assertSent(fn ($request) => $request['PDC'] === true && $request['FR'] === false && $request['crop'] === 'maize');
});

it('leaves PDC off when the request does not ask for it', function () {
    Http::fake(['*' => Http::response(plumberSuccessResponse(), 200)]);
    Cache::flush();

    $this->postJson('/api/v1/recommendations/compute', validComputePayload())->assertOk();

    Http::assertSent(fn ($request) => $request['PDC'] === false && $request['crop'] === 'maize');
});

it('rejects a crop other than maize for planting date and cultivar', function () {
    $payload = validComputePayload();
    $payload['compute_request']['recommendations']['planting_date_cultivar_rec'] = true;
    $payload['compute_request']['recommendations']['crop'] = 'cassava';

    $this->postJson('/api/v1/recommendations/compute', $payload)->assertUnprocessable();
});

it('returns 503 when Plumbr is unreachable', function () {
    Http::fake(['*' => fn () => throw new ConnectionException('timeout')]);

    $this->postJson('/api/v1/recommendations/compute', validComputePayload())
        ->assertStatus(503);
});

it('returns an error when Plumbr responds with a non-2xx status', function () {
    Http::fake(['*' => Http::response(['message' => 'Bad input'], 422)]);

    $this->postJson('/api/v1/recommendations/compute', validComputePayload())
        ->assertStatus(422);
});

it('passes the compute service rejection reason and code on to the client', function () {
    Http::fake(['*' => Http::response([
        'status' => '400 - bad request',
        'version' => '1',
        'data' => [
            'message' => 'Planting date and cultivar (PDC) recommendations are not available for country: TZ',
            'code' => 'rec_type_unavailable',
        ],
    ], 400)]);
    Cache::flush();

    $this->postJson('/api/v1/recommendations/compute', validComputePayload())
        ->assertStatus(400)
        ->assertJsonPath('code', 'rec_type_unavailable')
        ->assertJsonPath('message', 'Planting date and cultivar (PDC) recommendations are not available for country: TZ');
});

it('does not retry a 400 and keeps the full engine message in the request log', function () {
    $message = 'Scheduled planting cannot be computed for PD=2026-12-25 and HD=2027-08-28 — the time from planting to harvest must be between 235 and 452 days';
    Http::fake(['*' => Http::response(['status' => '400 - bad request', 'version' => '1', 'data' => ['message' => $message, 'code' => 'invalid_input']], 400)]);
    Cache::flush();

    $this->postJson('/api/v1/recommendations/compute', validComputePayload())
        ->assertStatus(400)
        ->assertJsonPath('code', 'invalid_input')
        ->assertJsonPath('message', $message);

    Http::assertSentCount(1);
    expect(\App\Models\ApiRequest::query()->latest('id')->first()->plumber_response)->toContain($message);
});

it('returns 422 when required fields are missing', function () {
    $this->postJson('/api/v1/recommendations/compute', [])
        ->assertUnprocessable();
});

it('serves subsequent identical requests from cache without calling Plumbr again', function () {
    Http::fake(['*' => Http::response(plumberSuccessResponse(), 200)]);
    Cache::flush();

    $payload = validComputePayload();
    $this->postJson('/api/v1/recommendations/compute', $payload)->assertOk();
    $this->postJson('/api/v1/recommendations/compute', $payload)->assertOk();

    Http::assertSentCount(1);
});

it('does not share cache between requests with different fertilizer selections', function () {
    Http::fake(['*' => Http::response(plumberSuccessResponse(), 200)]);
    Cache::flush();

    $payload1 = validComputePayload();
    $payload2 = validComputePayload();
    $payload2['fertilizer_list'] = [
        [
            'name' => 'Urea',
            'fertilizer_type' => 'STRAIGHT',
            'key' => 'urea',
            'weight' => 50,
            'price' => 12000,
            'selected' => true,
        ],
    ];

    $this->postJson('/api/v1/recommendations/compute', $payload1)->assertOk();
    $this->postJson('/api/v1/recommendations/compute', $payload2)->assertOk();

    Http::assertSentCount(2);
});
