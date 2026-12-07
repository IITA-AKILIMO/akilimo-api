<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

use Illuminate\Support\Facades\DB;

function ngActivationMigration(): object
{
    return require database_path('migrations/2026_12_04_000001_activate_ng_urea_and_npk_15_15_15_prices.php');
}

function ngPrice(string $item): object
{
    return DB::table('price_catalogue')->where(['country' => 'NG', 'item' => $item])->first();
}

it('activates an untouched draft but leaves an edited draft for review', function () {
    DB::table('price_catalogue')->insert([
        ['country' => 'NG', 'item' => 'urea', 'price' => 100, 'status' => 'draft'],
        ['country' => 'NG', 'item' => 'NPK151515', 'price' => 200, 'status' => 'draft'],
    ]);
    DB::table('price_catalogue_history')->insert([
        'price_catalogue_id' => ngPrice('NPK151515')->id, 'country' => 'NG', 'item' => 'NPK151515', 'action' => 'updated',
        'old_values' => '{}', 'new_values' => '{}', 'created_at' => now(), 'updated_at' => now(),
    ]);

    ngActivationMigration()->up();

    expect(ngPrice('urea')->status)->toBe('active')
        ->and(ngPrice('NPK151515')->status)->toBe('draft');
});

it('rolls back only a price nobody has touched since the activation', function () {
    DB::table('price_catalogue')->insert([
        ['country' => 'NG', 'item' => 'urea', 'price' => 100, 'status' => 'draft'],
        ['country' => 'NG', 'item' => 'NPK151515', 'price' => 200, 'status' => 'draft'],
    ]);
    ngActivationMigration()->up();

    // An admin later edits and approves NPK151515: its newest history entry is no longer the migration's
    DB::table('price_catalogue_history')->insert([
        'price_catalogue_id' => ngPrice('NPK151515')->id, 'country' => 'NG', 'item' => 'NPK151515', 'action' => 'activated',
        'old_values' => '{}', 'new_values' => '{}', 'note' => 'Approved by an admin', 'created_at' => now(), 'updated_at' => now(),
    ]);

    ngActivationMigration()->down();

    expect(ngPrice('urea')->status)->toBe('draft')
        ->and(ngPrice('NPK151515')->status)->toBe('active');
});
