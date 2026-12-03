<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

use App\Auth\TokenAbility;
use App\Enums\EnumUserRole;
use App\Models\ApiKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function legacyKey(User $owner, ?array $abilities): ApiKey
{
    $raw = 'ak_' . bin2hex(random_bytes(16));

    return $owner->apiKeys()->create([
        'name' => 'legacy',
        'key_prefix' => substr($raw, 0, 12),
        'key_hash' => hash('sha256', $raw),
        'abilities' => $abilities,
        'is_active' => true,
    ]);
}

it('rewrites legacy abilities on existing keys', function () {
    $owner = User::factory()->create(['role' => EnumUserRole::Partner, 'username' => 'legacy_' . str()->random(6)]);
    $admin = legacyKey($owner, ['admin']);
    $write = legacyKey($owner, ['write', TokenAbility::MCP_USE]);
    $read = legacyKey($owner, ['read']);
    $plain = legacyKey($owner, [TokenAbility::PRICES_WRITE]);

    (require database_path('migrations/2026_12_03_000002_replace_legacy_abilities_on_keys_and_tokens.php'))->up();

    expect($admin->refresh()->abilities)->toBeNull()
        ->and($write->refresh()->abilities)->toBe([
            TokenAbility::RECOMMENDATIONS_COMPUTE, TokenAbility::PRICES_WRITE, TokenAbility::FEEDBACK_WRITE, TokenAbility::MCP_USE,
        ])
        ->and($read->refresh()->abilities)->toBe([
            TokenAbility::RECOMMENDATIONS_READ, TokenAbility::FEEDBACK_READ, TokenAbility::TRANSLATIONS_READ,
        ])
        ->and($plain->refresh()->abilities)->toBe([TokenAbility::PRICES_WRITE]);
});
