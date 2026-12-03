<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Service;

use App\Enums\ComputeStatus;
use App\Exceptions\ComputeUnavailableException;
use App\Exceptions\RecommendationException;
use App\Jobs\ProcessQueuedCompute;
use App\Models\ApiRequest;
use App\Repositories\ApiRequestRepo;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * What happens when the compute service is down (config/compute-fallback.php, docs/COMPUTE_FALLBACK.md): the request is kept as
 * queued, a {@see ProcessQueuedCompute} job retries the call, and the farmer is told by push when the advice is ready or the
 * attempts ran out. The call itself, the caching and the stored result are RecommendationService's; this class only
 * decides, queues, settles and notifies.
 */
class ComputeFallbackService
{
    public function __construct(
        private readonly RecommendationService $recommendations,
        private readonly ApiRequestRepo $requests,
        private readonly MessageService $messages,
    ) {}

    public static function enabled(): bool
    {
        return (bool)config('compute-fallback.enabled');
    }

    /** The push and answer language: the request's when we have its texts, else English. */
    private static function language(string $lang): string
    {
        $lang = strtolower($lang);

        return in_array($lang, (array)config('compute-fallback.languages'), true) ? $lang : 'en';
    }

    /**
     * Whether a failure means the service cannot be reached (worth queueing and retrying): a connection error, a timeout or a
     * 5xx answer. A 4xx answer is the client's problem and is never queued.
     */
    public static function isUnreachable(Throwable $e): bool
    {
        return match (true) {
            $e instanceof ConnectionException => true,
            $e instanceof RequestException => $e->response->status() >= 500,
            $e instanceof RecommendationException => $e->getCode() >= 500,
            default => false,
        };
    }

    /**
     * Keeps a logged request as queued and queues the job that retries it. If the queue itself is down the request is settled
     * as failed and the client gets the usual 503.
     *
     * @return array<string, mixed> what the client is told: request_id, that it is queued, and when to ask again
     *
     * @throws RecommendationException when the job could not be queued
     */
    public function defer(ComputeUnavailableException $unavailable): array
    {
        $this->requests->update($unavailable->logId, [
            'compute_status' => ComputeStatus::Queued,
            'compute_attempts' => 0,
            'compute_last_error' => Str::limit($unavailable->getMessage(), 250, ''),
        ]);

        try {
            ProcessQueuedCompute::dispatch($unavailable->requestId);
        } catch (Throwable $e) {
            Log::error('A queued recommendation could not be queued', ['request_id' => $unavailable->requestId, 'error' => $e->getMessage()]);
            $this->requests->update($unavailable->logId, [
                'compute_status' => ComputeStatus::Failed,
                'completed_at' => now(),
                'compute_last_error' => 'The retry job could not be queued.',
            ]);

            throw RecommendationException::serviceUnavailable('Recommendation service is unreachable', previous: $e);
        }

        return [
            'request_id' => $unavailable->requestId,
            'status' => 'queued',
            'message' => __('compute_fallback.queued.body', [], self::language($unavailable->lang)),
            'compute_status' => ComputeStatus::Queued->value,
            'queued' => true,
            'data' => [],
            'report' => null,
        ];
    }

    /**
     * One attempt of the queue job. Done when the result is stored (the farmer is told) or the service rejected the request
     * (a 4xx: settled as failed, the farmer is told). An unreachable service rethrows so the job is retried with backoff.
     *
     * @throws Throwable when the service is still unreachable
     */
    public function process(string $requestId, int $attempt): void
    {
        $row = $this->requests->findByRequestId($requestId);
        if ($row === null || $row->compute_status !== ComputeStatus::Queued) {
            return; // deleted, or already settled by an earlier run
        }

        try {
            $this->recommendations->completeQueued($row);
        } catch (Throwable $e) {
            $this->requests->recordComputeAttempt($row->id, $attempt, $e->getMessage());
            if (self::isUnreachable($e)) {
                throw $e;
            }
            $this->giveUp($requestId, $e->getMessage());

            return;
        }

        $this->requests->recordComputeAttempt($row->id, $attempt, null);
        if ($this->requests->settleCompute($row->id, ComputeStatus::Completed)) {
            $this->notify($row, true);
        }
    }

    /** Settles a queued request as failed (attempts used up, or the service rejected it) and tells the farmer, once. */
    public function giveUp(string $requestId, string $reason): void
    {
        $row = $this->requests->findByRequestId($requestId);
        if ($row !== null && $this->requests->settleCompute($row->id, ComputeStatus::Failed, $reason)) {
            $this->notify($row, false);
        }
    }

    /**
     * One private push for the request: to the farmer's account when it has one (every phone signed in to it), otherwise to the
     * phone that asked (device_token). The message carries the request_id; it is stored first, so a phone with no push still finds it
     * in the sync. Never throws: a failed notice must not fail the job.
     */
    private function notify(ApiRequest $row, bool $ready): void
    {
        if (!config('compute-fallback.notify')) {
            return;
        }

        $device = trim((string)$row->device_token);
        $recipient = match (true) {
            $row->user_id !== null => ['type' => 'user', 'id' => $row->user_id],
            $device !== '' && $device !== 'NA' => ['type' => 'device', 'id' => $device],
            default => null,
        };
        if ($recipient === null) {
            return;
        }

        $lang = self::language((string)Arr::get($row->droid_request ?? [], 'compute_request.recommendations.lang', 'en'));
        $key = $ready ? 'ready' : 'failed';

        try {
            $this->messages->publishPrivate([
                'type' => 'advice',
                'title' => __("compute_fallback.{$key}.title", [], $lang),
                'body' => __("compute_fallback.{$key}.body", [], $lang),
                'target' => 'recommendations',
                'request_id' => $row->request_id,
                'expires_at' => now()->addDays((int)config('compute-fallback.message_expires_days')),
                'recipients' => [$recipient],
            ], null);
        } catch (Throwable $e) {
            Log::warning('The farmer could not be told about a queued recommendation', ['request_id' => $row->request_id, 'ready' => $ready, 'error' => $e->getMessage()]);
        }
    }
}
