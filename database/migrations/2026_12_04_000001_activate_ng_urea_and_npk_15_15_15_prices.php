<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Nigerian Urea and NPK 15:15:15 were draft prices, so the fertilizer list left both out (a fertilizer is listed only
 * when it has an active price). Testers in the November 2026 feedback could not find them. This activates the two rows
 * with a history entry, as an admin activation would, but without a reviewer (changed_by is empty).
 *
 * Only an untouched seed row changes: a draft with no history entry of an edit, so a price an admin has edited (an edit
 * returns it to draft for review) or activated is left alone. Rolling back puts a row back to draft only while this
 * migration's activation is still the last entry of its history, so a later edit or approval is never undone.
 *
 * Source quality, for the next review: Urea is IFDC wholesale, 2 Jun 2026 (medium confidence). NPK 15:15:15 is an
 * undated Indorama price list (low confidence). Check both against a supplier.
 */
return new class extends Migration {
    private const string COUNTRY = 'NG';

    private const array ITEMS = ['urea', 'NPK151515'];

    private const string NOTE_UP = 'Activated so the fertilizer is listed in Nigeria (November 2026 tester feedback). Check the price against a supplier.';

    private const string NOTE_DOWN = 'Returned to draft by rolling back the Nigeria Urea and NPK 15:15:15 activation.';

    public function up(): void
    {
        DB::transaction(function () {
            foreach (self::ITEMS as $item) {
                $row = DB::table('price_catalogue')
                    ->where('country', self::COUNTRY)
                    ->where('item', $item)
                    ->where('status', 'draft')
                    ->first();

                // An edited draft is waiting for review: leave it for the admins
                if ($row === null || $row->updated_by !== null || DB::table('price_catalogue_history')
                    ->where('price_catalogue_id', $row->id)
                    ->where('action', '<>', 'created')
                    ->exists()) {
                    continue;
                }

                DB::table('price_catalogue')->where('id', $row->id)->update([
                    'status' => 'active',
                    'effective_from' => $row->effective_from ?? now()->toDateString(),
                    'updated_at' => now(),
                ]);

                $this->history($row->id, $item, 'activated', 'draft', 'active', self::NOTE_UP);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            foreach (self::ITEMS as $item) {
                // Only a row that this migration activated and nobody has touched since: the last history entry is ours.
                $row = DB::table('price_catalogue')
                    ->where('country', self::COUNTRY)
                    ->where('item', $item)
                    ->where('status', 'active')
                    ->first();

                if ($row === null) {
                    continue;
                }

                $last = DB::table('price_catalogue_history')
                    ->where('price_catalogue_id', $row->id)
                    ->orderByDesc('id')
                    ->first();

                if ($last === null || $last->action !== 'activated' || $last->note !== self::NOTE_UP) {
                    continue;
                }

                DB::table('price_catalogue')->where('id', $row->id)->update([
                    'status' => 'draft',
                    'updated_at' => now(),
                ]);

                $this->history($row->id, $item, 'deactivated', 'active', 'draft', self::NOTE_DOWN);
            }
        });
    }

    private function history(int $id, string $item, string $action, string $from, string $to, string $note): void
    {
        DB::table('price_catalogue_history')->insert([
            'price_catalogue_id' => $id,
            'country' => self::COUNTRY,
            'item' => $item,
            'action' => $action,
            'old_values' => json_encode(['status' => $from]),
            'new_values' => json_encode(['status' => $to]),
            'note' => $note,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
