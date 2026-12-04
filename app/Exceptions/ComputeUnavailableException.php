<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * The compute service could not be reached for a request that is already logged (connection error, timeout or a 5xx answer),
 * and the fallback is on: RecommendationService::compute() turns it into a queued request. Never reaches a client.
 */
final class ComputeUnavailableException extends RuntimeException
{
    public function __construct(public readonly string $requestId, public readonly int $logId, string $reason, public readonly string $lang = 'en', ?Throwable $previous = null)
    {
        parent::__construct($reason, 0, $previous);
    }
}
