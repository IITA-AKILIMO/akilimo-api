<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The broad `read`, `write` and `admin` abilities are gone. A key or token that holds one is
 * rewritten: `admin` becomes the wildcard (`null` on API keys, `*` on tokens), `read` and `write`
 * become the granular abilities they used to imply.
 */
return new class extends Migration {
    private const IMPLIED = [
        'read' => ['recommendations:read', 'feedback:read', 'translations:read'],
        'write' => ['recommendations:compute', 'prices:write', 'feedback:write'],
    ];

    public function up(): void
    {
        $this->rewrite('api_keys', null);
        $this->rewrite('personal_access_tokens', ['*']);
    }

    public function down(): void
    {
        // The legacy abilities are not restored: the granular ones they became still work.
    }

    /** @param array<int, string>|null $wildcard what a holder of `admin` becomes */
    private function rewrite(string $table, ?array $wildcard): void
    {
        DB::table($table)->whereNotNull('abilities')->orderBy('id')->each(function ($row) use ($table, $wildcard) {
            $abilities = json_decode((string)$row->abilities, true);
            if (!is_array($abilities) || array_intersect($abilities, ['read', 'write', 'admin']) === []) {
                return;
            }

            if (in_array('admin', $abilities, true) || in_array('*', $abilities, true)) {
                $new = $wildcard === null ? null : json_encode($wildcard);
            } else {
                $expanded = [];
                foreach ($abilities as $ability) {
                    array_push($expanded, ...(self::IMPLIED[$ability] ?? [$ability]));
                }
                $new = json_encode(array_values(array_unique($expanded)));
            }

            DB::table($table)->where('id', $row->id)->update(['abilities' => $new]);
        });
    }
};
