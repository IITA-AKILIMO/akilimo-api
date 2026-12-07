<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Http\Controllers\Web;

use App\Models\PhoneTestRun;
use App\Models\PhoneTestScreenshot;
use App\Repositories\PhoneTestRunRepo;
use App\Repositories\PhoneTestScreenshotRepo;
use App\Support\PhoneTestChecklist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The phone test page that testers open on their phone, and the calls it makes to save what they enter. There is no
 * sign-in: a run is found by its random token, which the page keeps in the browser and which only the tester has.
 */
class PhoneTestController extends Controller
{
    /** Most pictures on one check, and on a whole run */
    private const MAX_PER_CHECK = 6;

    private const MAX_PER_RUN = 60;

    public function __construct(private readonly PhoneTestRunRepo $runs, private readonly PhoneTestScreenshotRepo $shots) {}

    public function show(): View
    {
        return view('phone-test', ['checks' => PhoneTestChecklist::CHECKS]);
    }

    /** A fresh CSRF token (and session) for a page whose own token has expired */
    public function csrf(): JsonResponse
    {
        return response()->json(['token' => csrf_token()]);
    }

    /** Start a run. The answer carries the token the page keeps to come back to it. */
    public function create(): JsonResponse
    {
        $run = $this->runs->start();

        return response()->json(data: ['token' => $run->token], status: 201);
    }

    public function state(string $token): JsonResponse
    {
        return response()->json($this->payload($this->run($token)));
    }

    public function save(Request $request, string $token): JsonResponse
    {
        $run = $this->run($token);

        $resultKeys = array_values(array_unique(array_merge(...array_map([PhoneTestChecklist::class, 'keys'], array_keys(PhoneTestChecklist::COUNTRIES)))));

        $data = $request->validate([
            'who' => ['sometimes', 'array'],
            'who.name' => ['nullable', 'string', 'max:120'],
            'who.phone' => ['nullable', 'string', 'max:120'],
            'who.android' => ['nullable', 'string', 'max:40'],
            'who.app' => ['nullable', 'string', 'max:40'],
            'who.date' => ['nullable', 'date'],
            'results' => ['sometimes', 'array'],
            'results.*' => ['string', Rule::in(['pass', 'fail'])],
            'notes' => ['sometimes', 'array'],
            'notes.*' => ['nullable', 'string', 'max:1000'],
        ]);

        // Keys the page never sends are refused, so a client cannot store anything else
        $results = array_filter($data['results'] ?? $run->results ?? [], fn ($v, $k) => in_array($k, $resultKeys, true), ARRAY_FILTER_USE_BOTH);
        $notes = array_filter($data['notes'] ?? $run->notes ?? [], fn ($v, $k) => in_array($k, PhoneTestChecklist::checkKeys(), true) && $v !== null && $v !== '', ARRAY_FILTER_USE_BOTH);
        $who = $data['who'] ?? [];

        $run->fill([
            'tester_name' => $who['name'] ?? $run->tester_name,
            'phone_model' => $who['phone'] ?? $run->phone_model,
            'android_version' => $who['android'] ?? $run->android_version,
            'app_version' => $who['app'] ?? $run->app_version,
            'tested_on' => $who['date'] ?? $run->tested_on,
            'results' => $results,
            'notes' => $notes,
        ])->save();

        return response()->json(['saved' => true]);
    }

    public function upload(Request $request, string $token): JsonResponse
    {
        $run = $this->run($token);

        $data = $request->validate([
            'check' => ['required', 'string', Rule::in(PhoneTestChecklist::checkKeys())],
            'image' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
        ]);

        $file = $request->file('image');
        $disk = Storage::disk($this->disk());

        // The run row is locked while the counts are read and the picture is added, so two uploads cannot both pass the limit
        $shot = $this->shots->addWithinLimits(
            run: $run,
            checkKey: $data['check'],
            maxPerCheck: self::MAX_PER_CHECK,
            maxPerRun: self::MAX_PER_RUN,
            store: function () use ($disk, $run, $file) {
                $path = $disk->putFile(path: 'phone-test/' . $run->token, file: $file);

                return $path === false ? null : ['path' => $path, 'mime' => $file->getMimeType(), 'size_bytes' => $file->getSize()];
            },
            discard: fn (string $path) => $disk->delete($path),
        );

        if ($shot === false) {
            return response()->json(data: ['message' => 'There are too many pictures here already. Remove one to add another.'], status: 422);
        }
        if ($shot === null) {
            return response()->json(data: ['message' => 'The picture could not be saved. Please try again.'], status: 500);
        }

        return response()->json(data: ['id' => $shot->id, 'check' => $shot->check_key], status: 201);
    }

    public function image(string $token, int $id): StreamedResponse
    {
        $shot = $this->shot(run: $this->run($token), id: $id);

        return Storage::disk($this->disk())->response($shot->path, null, ['Content-Type' => $shot->mime, 'Cache-Control' => 'private, max-age=3600']);
    }

    public function remove(string $token, int $id): JsonResponse
    {
        $shot = $this->shot(run: $this->run($token), id: $id);

        Storage::disk($this->disk())->delete($shot->path);
        $shot->delete();

        return response()->json(['removed' => true]);
    }

    private function disk(): string
    {
        return (string)config('phone-test.disk', 'local');
    }

    private function run(string $token): PhoneTestRun
    {
        return $this->runs->forToken($token);
    }

    private function shot(PhoneTestRun $run, int $id): PhoneTestScreenshot
    {
        return $this->shots->forRun(runId: $run->id, id: $id);
    }

    private function payload(PhoneTestRun $run): array
    {
        return [
            'who' => [
                'name' => $run->tester_name,
                'phone' => $run->phone_model,
                'android' => $run->android_version,
                'app' => $run->app_version,
                'date' => $run->tested_on?->toDateString(),
            ],
            'results' => (object)($run->results ?? []),
            'notes' => (object)($run->notes ?? []),
            'shots' => $this->shots->listFor($run->id)
                ->map(fn (PhoneTestScreenshot $s) => ['id' => $s->id, 'check' => $s->check_key])->all(),
        ];
    }
}
