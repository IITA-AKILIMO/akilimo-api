<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Enums;

/** Where a recommendation request stands when the compute service was unreachable (api_requests.compute_status); null for a request answered at once. */
enum ComputeStatus: string
{
    /** Saved; a queue job is retrying the compute call */
    case Queued = 'queued';

    /** The job got a result and stored it */
    case Completed = 'completed';

    /** All attempts used, or the service rejected the request */
    case Failed = 'failed';
}
