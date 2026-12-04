<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecommendationResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'request_id' => $this->resource['request_id'] ?? null,
            'status' => $this->resource['status'] ?? 'success',
            // Never null: the mobile app reads `version` as a non-null string (a queued or failed fallback answer has no engine version)
            'version' => $this->resource['version'] ?? (string)config('scramble.info.version', '1.0.0'),
            // An empty result is a JSON object, not a list, like the filled one
            'data' => $this->resource['data'] ?: (object)[],
            // Signed, expiring download link of the PDF report ({url, expires_at, files}), or null
            'report' => $this->resource['report'] ?? null,
            // Only for a request that went through the fallback (compute service unreachable): queued, completed or failed
            'compute_status' => $this->when(isset($this->resource['compute_status']), fn () => $this->resource['compute_status']),
            'message' => $this->when(isset($this->resource['message']), fn () => $this->resource['message']),
            // Queued: seconds to wait before polling `GET /v1/recommendations/{request_id}` again (a push also arrives)
            'retry_after' => $this->when(($this->resource['queued'] ?? false) === true, fn () => (int)(config('compute-fallback.backoff_seconds')[0] ?? 30)),
        ];
    }
}
