<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Repositories;

use App\Models\PhoneTestRun;
use App\Models\PhoneTestScreenshot;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * @extends BaseRepo<PhoneTestScreenshot>
 */
class PhoneTestScreenshotRepo extends BaseRepo
{
    protected function model(): string
    {
        return PhoneTestScreenshot::class;
    }

    /** How many pictures a run has, on one check or on the whole run */
    public function countFor(int $runId, ?string $checkKey = null): int
    {
        $query = $this->query()->where('phone_test_run_id', $runId);
        if ($checkKey !== null) {
            $query->where('check_key', $checkKey);
        }

        return $query->count();
    }

    /**
     * Add a picture while holding a lock on the run, so concurrent uploads cannot exceed the limits.
     *
     * @param callable():(array{path: string, mime: ?string, size_bytes: int|false}|null) $store writes the file; null when it could not
     * @param callable(string):mixed $discard removes a written file again when the row could not be created
     * @return PhoneTestScreenshot|false|null false when a limit is reached, null when the file could not be written
     */
    public function addWithinLimits(PhoneTestRun $run, string $checkKey, int $maxPerCheck, int $maxPerRun, callable $store, callable $discard): PhoneTestScreenshot|false|null
    {
        return DB::transaction(function () use ($run, $checkKey, $maxPerCheck, $maxPerRun, $store, $discard) {
            $run->newQuery()->whereKey($run->getKey())->lockForUpdate()->first();

            if ($this->countFor($run->id, $checkKey) >= $maxPerCheck || $this->countFor($run->id) >= $maxPerRun) {
                return false;
            }

            $file = $store();
            if ($file === null) {
                return;
            }

            try {
                return $run->screenshots()->create(['check_key' => $checkKey] + $file);
            } catch (\Throwable $e) {
                $discard($file['path']);
                throw $e;
            }
        });
    }

    /** One picture of a run (throws a 404 when it is not in this run) */
    public function forRun(int $runId, int $id): PhoneTestScreenshot
    {
        return $this->query()->where('phone_test_run_id', $runId)->where('id', $id)->firstOrFail();
    }

    /**
     * The pictures of a run, oldest first
     *
     * @return Collection<int, PhoneTestScreenshot>
     */
    public function listFor(int $runId): Collection
    {
        return $this->query()->where('phone_test_run_id', $runId)->orderBy('id')->get(['id', 'check_key']);
    }
}
