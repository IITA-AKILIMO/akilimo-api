<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Http\Controllers\Admin;

use App\Models\PhoneTestRun;
use App\Support\PhoneTestChecklist;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * What testers entered on the phone test page: one row per run, then the detail of a run with its pictures. Plain pages
 * for admins; the testers' own page is Web\PhoneTestController.
 */
class PhoneTestController extends Controller
{
    public function index(): View
    {
        $runs = PhoneTestRun::withCount('screenshots')->latest()->get()->map(function (PhoneTestRun $run) {
            $results = collect($run->results ?? []);

            return [
                'run' => $run,
                'passed' => $results->filter(fn ($v) => $v === 'pass')->count(),
                'failed' => $results->filter(fn ($v) => $v === 'fail')->count(),
            ];
        });

        return view('admin.phone-tests-index', ['runs' => $runs]);
    }

    public function show(int $id): View
    {
        $run = PhoneTestRun::with('screenshots')->findOrFail($id);
        $names = ['en' => 'English', 'sw' => 'Kiswahili', 'rw' => 'Kinyarwanda'];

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
                'country' => PhoneTestChecklist::COUNTRIES[$m[1]] ?? $m[1],
                'language' => $names[$m[3]] ?? $m[3],
                'check' => $check,
                'note' => ($run->notes ?? [])[$checkKey] ?? null,
                'shots' => $run->screenshots->where('check_key', $checkKey),
            ];
        }

        return view('admin.phone-tests-show', ['run' => $run, 'failed' => $failed]);
    }

    public function image(int $id, int $shot): StreamedResponse
    {
        $screenshot = PhoneTestRun::findOrFail($id)->screenshots()->whereKey($shot)->firstOrFail();

        return Storage::disk('local')->response($screenshot->path, null, ['Content-Type' => $screenshot->mime]);
    }
}
