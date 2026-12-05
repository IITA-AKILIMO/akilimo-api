<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Http\Controllers\Web;

use App\Models\PhoneTestRun;
use App\Models\PhoneTestScreenshot;
use App\Support\PhoneTestChecklist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

    private const DISK = 'local';

    public function show(): View
    {
        return view('phone-test', ['checks' => PhoneTestChecklist::CHECKS]);
    }

    /** Start a run. The answer carries the token the page keeps to come back to it. */
    public function create(): JsonResponse
    {
        $run = PhoneTestRun::create(['token' => (string)Str::uuid(), 'results' => [], 'notes' => []]);

        return response()->json(['token' => $run->token], 201);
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

        $onCheck = $run->screenshots()->where('check_key', $data['check'])->count();
        if ($onCheck >= self::MAX_PER_CHECK || $run->screenshots()->count() >= self::MAX_PER_RUN) {
            return response()->json(['message' => 'There are too many pictures here already. Remove one to add another.'], 422);
        }

        $file = $request->file('image');
        $path = Storage::disk(self::DISK)->putFile('phone-test/' . $run->token, $file);

        $shot = $run->screenshots()->create([
            'check_key' => $data['check'],
            'path' => $path,
            'mime' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
        ]);

        return response()->json(['id' => $shot->id, 'check' => $shot->check_key], 201);
    }

    public function image(string $token, int $id): StreamedResponse
    {
        $shot = $this->shot($this->run($token), $id);

        return Storage::disk(self::DISK)->response($shot->path, null, ['Content-Type' => $shot->mime, 'Cache-Control' => 'private, max-age=3600']);
    }

    public function remove(string $token, int $id): JsonResponse
    {
        $shot = $this->shot($this->run($token), $id);

        Storage::disk(self::DISK)->delete($shot->path);
        $shot->delete();

        return response()->json(['removed' => true]);
    }

    private function run(string $token): PhoneTestRun
    {
        return PhoneTestRun::where('token', $token)->firstOrFail();
    }

    private function shot(PhoneTestRun $run, int $id): PhoneTestScreenshot
    {
        return $run->screenshots()->whereKey($id)->firstOrFail();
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
            'shots' => $run->screenshots()->orderBy('id')->get(['id', 'check_key'])
                ->map(fn (PhoneTestScreenshot $s) => ['id' => $s->id, 'check' => $s->check_key])->all(),
        ];
    }
}
