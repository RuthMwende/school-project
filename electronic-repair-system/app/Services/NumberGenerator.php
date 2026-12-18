<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Generates unique, human-friendly document numbers:
 *   REP-2026-0001 (repair job)   QUO-2026-0001 (quotation)   INV-2026-0001 (invoice)
 *   RCT-2026-0001 (receipt)      PUR-2026-0001 (purchase)    CUS-00001     (customer)
 *
 * The counter row is locked with SELECT ... FOR UPDATE inside the caller's
 * transaction, so two receptionists saving at the same instant can never
 * receive the same number. The UNIQUE keys in the schema are a second safety net.
 */
final class NumberGenerator
{
    public static function next(string $prefix): string
    {
        $yearly = $prefix !== 'CUS';
        $year = $yearly ? (int) date('Y') : 0;

        return DB::transaction(function () use ($prefix, $year, $yearly) {
            DB::run('INSERT IGNORE INTO sequences (name, year, current_value) VALUES (?, ?, 0)', [$prefix, $year]);
            $current = (int) DB::value('SELECT current_value FROM sequences WHERE name = ? AND year = ? FOR UPDATE', [$prefix, $year]);
            $next = $current + 1;
            DB::run('UPDATE sequences SET current_value = ? WHERE name = ? AND year = ?', [$next, $prefix, $year]);

            return $yearly
                ? sprintf('%s-%d-%04d', $prefix, $year, $next)
                : sprintf('%s-%05d', $prefix, $next);
        });
    }
}
