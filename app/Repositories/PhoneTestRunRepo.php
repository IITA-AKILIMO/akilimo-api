<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Repositories;

use App\Models\PhoneTestRun;

/**
 * @extends BaseRepo<PhoneTestRun>
 */
class PhoneTestRunRepo extends BaseRepo
{
    protected function model(): string
    {
        return PhoneTestRun::class;
    }

    /** A new, empty run with its own random token */
    public function start(): PhoneTestRun
    {
        return $this->model->newQuery()->create(['token' => (string)\Illuminate\Support\Str::uuid(), 'results' => [], 'notes' => []]);
    }

    /** The run of a token (throws a 404 when there is none) */
    public function forToken(string $token): PhoneTestRun
    {
        return $this->query()->where('token', $token)->firstOrFail();
    }
}
