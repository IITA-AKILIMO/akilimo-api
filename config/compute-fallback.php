<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

/**
 * What happens when POST /v1/recommendations/compute cannot reach the Akilimo Compute service (connection error, timeout or a
 * 5xx answer; never a 4xx): the request is saved as queued, the client gets 202 with its request_id, a queue job retries the
 * call and the farmer is told by push when the advice is ready or all attempts failed. See docs/COMPUTE_FALLBACK.md.
 */
return [
    // Off: an unreachable service answers the client with an error, as before
    'enabled' => filter_var(env('COMPUTE_FALLBACK_ENABLED', true), FILTER_VALIDATE_BOOL),

    // Attempts of the queue job in all (each one is a full call, with its own HTTP retries)
    'max_attempts' => max(1, (int)env('COMPUTE_FALLBACK_MAX_ATTEMPTS', 5)),

    // Seconds to wait before each retry, comma separated; the last value repeats when there are fewer than attempts - 1
    'backoff_seconds' => array_values(array_filter(
        array_map('intval', explode(',', (string)env('COMPUTE_FALLBACK_BACKOFF_SECONDS', '30,60,120,300'))),
        fn (int $s) => $s >= 0,
    )) ?: [30],

    // Seconds one attempt may run before the worker stops it; keep it below the queue's retry_after (REDIS_QUEUE_RETRY_AFTER, 90)
    'job_timeout' => (int)env('COMPUTE_FALLBACK_JOB_TIMEOUT', 85),

    // Push notification to the farmer (one message per request, sent with MessageService::publishPrivate)
    'notify' => filter_var(env('COMPUTE_FALLBACK_NOTIFY', true), FILTER_VALIDATE_BOOL),

    // Days the push message stays in the sync (GET /v1/messages)
    'message_expires_days' => (int)env('COMPUTE_FALLBACK_MESSAGE_EXPIRES_DAYS', 14),

    // Languages the push text exists in (lang/<code>/compute_fallback.php); anything else gets English
    'languages' => ['en', 'sw', 'rw'],
];
