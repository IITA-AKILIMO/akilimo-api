<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Http\Controllers\Admin;

use App\Models\PhoneTestRun;
use App\Support\PhoneTestChecklist;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * What testers entered on the phone test page: one row per run, then the detail of a run with its pictures. The testers'
 * own page is Web\PhoneTestController.
 */
class PhoneTestController extends AdminController
{
    /** Most runs listed at once; the newest come first */
    private const MAX_RUNS = 200;

    public function index(): Response
    {
        $runs = PhoneTestRun::withCount('screenshots')->latest()->limit(self::MAX_RUNS)->get()->map(function (PhoneTestRun $run) {
            $results = collect($run->results ?? []);

            return [
                'id' => $run->id,
                'tester_name' => $run->tester_name,
                'phone_model' => $run->phone_model,
                'android_version' => $run->android_version,
                'app_version' => $run->app_version,
                'tested_on' => $run->tested_on?->toDateString(),
                'passed' => $results->filter(fn ($v) => $v === 'pass')->count(),
                'failed' => $results->filter(fn ($v) => $v === 'fail')->count(),
                'screenshots' => $run->screenshots_count,
                'updated_at' => $run->updated_at?->toIso8601String(),
            ];
        });

        return Inertia::render('PhoneTests/Index', [
            'runs' => $runs,
            'test_url' => route('phone-test.show'),
        ]);
    }

    public function show(int $id): Response
    {
        $run = PhoneTestRun::with('screenshots')->findOrFail($id);
        $names = ['en' => 'English', 'sw' => 'Kiswahili', 'rw' => 'Kinyarwanda'];
        $results = collect($run->results ?? []);

        // The failed checks first, with what the tester wrote and their pictures
        $failed = [];
        foreach ($run->results ?? [] as $key => $value) {
            if ($value !== 'fail' || !preg_match('/^([A-Z]{2})\.(\d+)\.([a-z]{2})$/', $key, $m)) {
                continue;
            }
            $check = PhoneTestChecklist::CHECKS[(int)$m[2]] ?? null;
            if ($check === null) {
                continue;
            }
            $checkKey = $m[1] . '.' . $m[2];
            $failed[] = [
                'check_key' => $checkKey,
                'country' => PhoneTestChecklist::COUNTRIES[$m[1]] ?? $m[1],
                'language' => $names[$m[3]] ?? $m[3],
                'section' => $check['section'],
                'todo' => $check['todo'],
                'see' => $check['see'],
                'note' => ($run->notes ?? [])[$checkKey] ?? null,
                'screenshots' => $run->screenshots->where('check_key', $checkKey)->map(fn ($s) => [
                    'id' => $s->id,
                    'url' => route('admin.phone-tests.image', [$run->id, $s->id]),
                ])->values()->all(),
            ];
        }

        // Notes and pictures on checks that did not fail (passed or not answered) would otherwise never be seen
        $failedKeys = collect($failed)->pluck('check_key')->all();
        $attached = [];
        foreach (array_unique(array_merge(array_keys($run->notes ?? []), $run->screenshots->pluck('check_key')->all())) as $checkKey) {
            if (in_array($checkKey, $failedKeys, true) || !preg_match('/^([A-Z]{2})\.(\d+)$/', $checkKey, $m)) {
                continue;
            }
            $check = PhoneTestChecklist::CHECKS[(int)$m[2]] ?? null;
            $note = ($run->notes ?? [])[$checkKey] ?? null;
            $shots = $run->screenshots->where('check_key', $checkKey);
            if ($check === null || (($note === null || $note === '') && $shots->isEmpty())) {
                continue;
            }
            $attached[] = [
                'country' => PhoneTestChecklist::COUNTRIES[$m[1]] ?? $m[1],
                'section' => $check['section'],
                'todo' => $check['todo'],
                'note' => $note,
                'screenshots' => $shots->map(fn ($s) => [
                    'id' => $s->id,
                    'url' => route('admin.phone-tests.image', [$run->id, $s->id]),
                ])->values()->all(),
            ];
        }

        return Inertia::render('PhoneTests/Show', [
            'run' => [
                'id' => $run->id,
                'tester_name' => $run->tester_name,
                'phone_model' => $run->phone_model,
                'android_version' => $run->android_version,
                'app_version' => $run->app_version,
                'tested_on' => $run->tested_on?->toDateString(),
                'passed' => $results->filter(fn ($v) => $v === 'pass')->count(),
                'failed' => count($failed),
                'screenshots' => $run->screenshots->count(),
            ],
            'failed' => array_map(fn ($f) => array_diff_key($f, ['check_key' => 1]), $failed),
            'attached' => $attached,
        ]);
    }

    public function image(int $id, int $shot): StreamedResponse
    {
        $screenshot = PhoneTestRun::findOrFail($id)->screenshots()->whereKey($shot)->firstOrFail();

        return Storage::disk((string)config('phone-test.disk', 'local'))->response($screenshot->path, null, ['Content-Type' => $screenshot->mime]);
    }
}
