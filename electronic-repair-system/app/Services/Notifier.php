<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * In-application notifications (the bell icon in the top bar).
 * SMS / WhatsApp delivery is a documented future enhancement; the same calls
 * could later also send an SMS without changing the rest of the system.
 */
final class Notifier
{
    /** Notify every active user holding one of the given roles (optionally except one user). */
    public static function roles(array $roles, string $type, string $title, string $message, ?string $link = null, ?int $exceptUserId = null): void
    {
        $in = implode(',', array_fill(0, count($roles), '?'));
        $users = DB::all(
            "SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE u.is_active = 1 AND r.slug IN ($in)",
            $roles
        );
        foreach ($users as $u) {
            if ((int) $u['id'] !== $exceptUserId) {
                self::user((int) $u['id'], $type, $title, $message, $link);
            }
        }
    }

    public static function user(int $userId, string $type, string $title, string $message, ?string $link = null): void
    {
        DB::insert('notifications', [
            'user_id' => $userId,
            'type'    => $type,
            'title'   => mb_substr($title, 0, 120),
            'message' => mb_substr($message, 0, 255),
            'link'    => $link,
        ]);
    }

    public static function technician(?int $technicianId, string $type, string $title, string $message, ?string $link = null, ?int $exceptUserId = null): void
    {
        if (!$technicianId) {
            return;
        }
        $userId = DB::value('SELECT user_id FROM technicians WHERE id = ?', [$technicianId]);
        if ($userId && (int) $userId !== $exceptUserId) {
            self::user((int) $userId, $type, $title, $message, $link);
        }
    }
}
