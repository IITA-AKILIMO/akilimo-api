<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Models\Base;

use App\Core\Models\BaseModel;
use App\Models\PhoneTestScreenshot;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class PhoneTestRun
 *
 * @property string|null $android_version
 * @property string|null $app_version
 * @property Carbon|null $created_at
 * @property int $id
 * @property string|null $notes
 * @property string|null $phone_model
 * @property string|null $results
 * @property Carbon|null $tested_on
 * @property string|null $tester_name
 * @property uuid $token
 * @property Carbon|null $updated_at
 * @property Collection|PhoneTestScreenshot[] $phoneTestScreenshots
 * @property-read int|null $phone_test_screenshots_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestRun newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestRun newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestRun query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestRun whereAndroidVersion($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestRun whereAppVersion($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestRun whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestRun whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestRun whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestRun wherePhoneModel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestRun whereResults($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestRun whereTestedOn($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestRun whereTesterName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestRun whereToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PhoneTestRun whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class PhoneTestRun extends BaseModel
{
    protected $table = 'phone_test_runs';

    protected $casts = [
        'token' => 'uuid',
        'tested_on' => 'datetime',
    ];

    protected $hidden = [
        'token',
    ];

    protected $fillable = [
        'token',
        'tester_name',
        'phone_model',
        'android_version',
        'app_version',
        'tested_on',
        'results',
        'notes',
    ];

    public function phoneTestScreenshots(): HasMany
    {
        return $this->hasMany(PhoneTestScreenshot::class);
    }
}
