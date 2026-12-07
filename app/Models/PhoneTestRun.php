<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Models;

use App\Models\Base\PhoneTestRun as BasePhoneTestRun;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One tester's run of the phone test, found by its `token`.
 *
 * @property string $token A random uuid kept in the tester's browser (the generated model's `uuid` cast does not exist in Laravel)
 * @property array<string, string>|null $results Result of each check, keyed like N4S: "pass" or "fail"
 * @property array<string, string>|null $notes What went wrong, per check, keyed like N4
 */
class PhoneTestRun extends BasePhoneTestRun
{
    // Casts the generated base model gets wrong or does not know (see CLAUDE.md, "Models")
    public function __construct(array $attributes = [])
    {
        $this->mergeCasts(['token' => 'string', 'tested_on' => 'date', 'results' => 'array', 'notes' => 'array']);
        parent::__construct($attributes);
    }

    /**
     * The pictures the tester attached (the generated relation is phoneTestScreenshots)
     *
     * @return HasMany<PhoneTestScreenshot, $this>
     */
    public function screenshots(): HasMany
    {
        return $this->phoneTestScreenshots();
    }
}
