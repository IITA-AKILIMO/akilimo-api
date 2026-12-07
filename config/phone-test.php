<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

use App\Service\RecommendationReportService;

return [
    // Disk for the testers' screenshots (private; never `public`). PHONE_TEST_DISK if set, otherwise the app's default
    // disk (FILESYSTEM_DISK, so s3 works), otherwise `local` (storage/app/private), which needs a persistent volume in
    // Docker or the pictures are lost with the container while their database rows remain.
    'disk' => RecommendationReportService::resolveDisk(env('PHONE_TEST_DISK'), env('FILESYSTEM_DISK')),
];
