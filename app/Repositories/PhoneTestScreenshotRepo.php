<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Repositories;

use App\Models\PhoneTestScreenshot;
use Illuminate\Database\Eloquent\Collection;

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
