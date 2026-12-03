<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Auth;

final class TokenAbility
{
    /**
     * Everything, including the admin API. Stored as `null` on API keys and `['*']` on tokens;
     * it is the only way to grant all abilities, and what the admin routes require.
     */
    const WILDCARD = '*';

    // ── Granular abilities ────────────────────────────────────────────────────
    const API_KEYS_MANAGE = 'api-keys:manage';

    const RECOMMENDATIONS_COMPUTE = 'recommendations:compute';

    const RECOMMENDATIONS_READ = 'recommendations:read';

    /** A farmer reads and deletes only their own saved advice (GET /v1/account/history). */
    const HISTORY_OWN = 'history:own';

    /** New download links for a stored PDF report (GET /v1/recommendations/reports/{id}); the MCP server's own key */
    const REPORTS_READ = 'reports:read';

    const PRICES_WRITE = 'prices:write';

    const FEEDBACK_READ = 'feedback:read';

    const FEEDBACK_WRITE = 'feedback:write';

    const TRANSLATIONS_READ = 'translations:read';

    // ── AKILIMO MCP server (akilimo-mcp-agent) ────────────────────────────────
    /** A user's key for calling the AKILIMO MCP tools from their own MCP client. */
    const MCP_USE = 'mcp:use';

    /** The MCP server's own key, for checking users' MCP keys at POST /v1/mcp/verify-key. */
    const MCP_VERIFY_KEYS = 'mcp:verify-keys';

    // ── CI / release automation ───────────────────────────────────────────────
    /** The Android release workflow's key: reads and sets the app version gate (GET and PUT /v1/admin/app/version), nothing else. */
    const APP_VERSIONS_WRITE = 'app-versions:write';

    // ── Role presets ──────────────────────────────────────────────────────────

    /** MCP keys users create for themselves: the MCP tools only. */
    const MCP_ABILITIES = [
        self::MCP_USE,
    ];

    /** Playground users: compute recommendations only. */
    const PLAYGROUND_ABILITIES = [
        self::RECOMMENDATIONS_COMPUTE,
    ];

    /** Farmers with an account: compute, and read or delete their own saved advice only. */
    const FARMER_ABILITIES = [
        self::RECOMMENDATIONS_COMPUTE,
        self::HISTORY_OWN,
    ];

    /** Partners: compute + read history, submit prices & feedback, read translations. */
    const PARTNER_ABILITIES = [
        self::RECOMMENDATIONS_COMPUTE,
        self::RECOMMENDATIONS_READ,
        self::PRICES_WRITE,
        self::FEEDBACK_WRITE,
        self::TRANSLATIONS_READ,
    ];

    /** All selectable abilities shown in the admin UI. */
    const ALL = [
        self::RECOMMENDATIONS_COMPUTE,
        self::RECOMMENDATIONS_READ,
        self::HISTORY_OWN,
        self::REPORTS_READ,
        self::PRICES_WRITE,
        self::FEEDBACK_READ,
        self::FEEDBACK_WRITE,
        self::TRANSLATIONS_READ,
        self::MCP_USE,
        self::MCP_VERIFY_KEYS,
        self::APP_VERSIONS_WRITE,
        self::API_KEYS_MANAGE,
    ];

    /** Human-readable labels for the admin UI. */
    const LABELS = [
        self::RECOMMENDATIONS_COMPUTE => 'Compute recommendations',
        self::RECOMMENDATIONS_READ => 'Read recommendation history',
        self::HISTORY_OWN => 'Read and delete own saved advice (farmer accounts)',
        self::REPORTS_READ => 'Renew PDF report links (MCP server)',
        self::PRICES_WRITE => 'Submit price updates',
        self::FEEDBACK_READ => 'Read user feedback',
        self::FEEDBACK_WRITE => 'Submit user feedback',
        self::TRANSLATIONS_READ => 'Read translations',
        self::MCP_USE => 'Use the AKILIMO MCP tools',
        self::MCP_VERIFY_KEYS => 'Verify MCP keys (MCP server only)',
        self::APP_VERSIONS_WRITE => 'Read and set the app version gate (release workflow only)',
        self::API_KEYS_MANAGE => 'Manage own API keys',
        self::WILDCARD => 'Wildcard: every ability, including the admin API',
    ];

    /**
     * Resolve whether a set of granted abilities satisfies a requested one.
     * Single source of truth used by both ApiKey and PersonalAccessToken.
     */
    public static function check(array $granted, string $requested): bool
    {
        foreach ($granted as $ability) {
            if ($ability === self::WILDCARD || $ability === $requested) {
                return true;
            }
        }

        return false;
    }

    /** Grouped for the admin UI ability picker. */
    const GROUPS = [
        'Recommendations' => [
            self::RECOMMENDATIONS_COMPUTE,
            self::RECOMMENDATIONS_READ,
            self::HISTORY_OWN,
            self::REPORTS_READ,
        ],
        'Prices' => [
            self::PRICES_WRITE,
        ],
        'Feedback' => [
            self::FEEDBACK_READ,
            self::FEEDBACK_WRITE,
        ],
        'Translations' => [
            self::TRANSLATIONS_READ,
        ],
        'MCP' => [
            self::MCP_USE,
            self::MCP_VERIFY_KEYS,
        ],
        'Releases' => [
            self::APP_VERSIONS_WRITE,
        ],
        'Keys' => [
            self::API_KEYS_MANAGE,
        ],
    ];
}
