<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Models\Base;

use App\Core\Models\BaseModel;
use App\Models\PhoneTestRun;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class PhoneTestScreenshot
 *
 * @property string $check_key
 * @property Carbon|null $created_at
 * @property int $id
 * @property string $mime
 * @property string $path
 * @property int $phone_test_run_id
 * @property int $size_bytes
 * @property Carbon|null $updated_at
 * @property PhoneTestRun $phoneTestRun
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestScreenshot newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestScreenshot newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestScreenshot query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestScreenshot whereCheckKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestScreenshot whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestScreenshot whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestScreenshot whereMime($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestScreenshot wherePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestScreenshot wherePhoneTestRunId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestScreenshot whereSizeBytes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestScreenshot whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class PhoneTestScreenshot extends BaseModel
{
    protected $table = 'phone_test_screenshots';

    protected $casts = [
        'phone_test_run_id' => 'int',
        'size_bytes' => 'int',
    ];

    protected $fillable = [
        'phone_test_run_id',
        'check_key',
        'path',
        'mime',
        'size_bytes',
    ];

    public function phoneTestRun(): BelongsTo
    {
        return $this->belongsTo(PhoneTestRun::class);
    }
}
