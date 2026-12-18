<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;

/**
 * Writes the audit trail: who did what, to which record, when and from where.
 * Audit records are only ever inserted, never edited or deleted by the application.
 */
final class AuditLog
{
    public static function record(
        string $action,
        string $description,
        ?string $entityType = null,
        ?int $entityId = null,
        ?int $userId = -1          // -1 = "use the logged-in user"
    ): void {
        if ($userId === -1) {
            $userId = PHP_SAPI === 'cli' ? (self::$cliUser ?? null) : Auth::id();
        }
        DB::insert('audit_logs', [
            'user_id'     => $userId,
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'description' => mb_substr($description, 0, 500),
            'ip_address'  => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent'  => isset($_SERVER['HTTP_USER_AGENT']) ? mb_substr($_SERVER['HTTP_USER_AGENT'], 0, 255) : null,
        ]);
    }

    /** Used by command-line scripts (tests, demo data) that have no web session. */
    public static ?int $cliUser = null;
}
