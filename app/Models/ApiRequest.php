<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Models;

use App\Enums\ComputeStatus;
use App\Models\Base\ApiRequest as BaseApiRequest;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property ComputeStatus|null $compute_status null for a request answered at once (no fallback needed)
 * @property int $compute_attempts
 * @property string|null $compute_last_error
 * @property Carbon|null $completed_at
 */
class ApiRequest extends BaseApiRequest
{
    // Columns the generated base model does not know yet (see CLAUDE.md, "Models"): the compute fallback state
    public function __construct(array $attributes = [])
    {
        $this->mergeFillable(['compute_status', 'compute_attempts', 'compute_last_error', 'completed_at']);
        $this->mergeCasts([
            'compute_status' => ComputeStatus::class,
            'compute_attempts' => 'int',
            'completed_at' => 'datetime',
        ]);
        parent::__construct($attributes);
    }

    /** The farmer account this saved recommendation belongs to; null for anonymous requests. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
