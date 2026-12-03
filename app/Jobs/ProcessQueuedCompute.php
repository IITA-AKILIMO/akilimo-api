<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Jobs;

use App\Jobs\Core\AbstractJob;
use App\Service\ComputeFallbackService;
use Throwable;

/**
 * Retries the compute call of a request that was queued because the compute service was unreachable. Attempts, backoff and
 * timeout come from config/compute-fallback.php (5 attempts by default). The result is stored and the farmer notified by
 * {@see ComputeFallbackService}; when the last attempt fails, {@see failed()} settles the request as failed and notifies too.
 */
class ProcessQueuedCompute extends AbstractJob
{
    protected string $failureLevel = 'warning';

    protected string $failureMessage = 'Queued recommendation failed';

    public function __construct(public string $requestId)
    {
        $this->tries = $this->maxExceptions = (int)config('compute-fallback.max_attempts');
        $this->backoff = (array)config('compute-fallback.backoff_seconds');
        $this->timeout = (int)config('compute-fallback.job_timeout');
    }

    public function handle(ComputeFallbackService $fallback): void
    {
        $fallback->process($this->requestId, $this->attempts());
    }

    public function failed(Throwable $exception): void
    {
        app(ComputeFallbackService::class)->giveUp($this->requestId, $exception->getMessage());

        parent::failed($exception);
    }

    protected function failureContext(): array
    {
        return ['request_id' => $this->requestId];
    }
}
