<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Paginator;

/** In-app notifications. Users only ever see and change their own. */
final class NotificationController extends Controller
{
    public function index(): void
    {
        $unreadOnly = query('filter') === 'unread';
        $page = Paginator::query(
            'SELECT * FROM notifications WHERE user_id = ?' . ($unreadOnly ? ' AND is_read = 0' : '') . ' ORDER BY created_at DESC, id DESC',
            'SELECT COUNT(*) FROM notifications WHERE user_id = ?' . ($unreadOnly ? ' AND is_read = 0' : ''),
            [Auth::id()],
            20
        );
        $this->view('notifications/index', ['title' => 'Notifications', 'page' => $page, 'unreadOnly' => $unreadOnly, 'breadcrumbs' => ['Notifications' => null]]);
    }

    /** Mark as read and go to the linked page. */
    public function open(int $id): void
    {
        $n = $this->orFail(DB::one('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [$id, Auth::id()]), 'Notification');
        DB::update('notifications', ['is_read' => 1], 'id = ?', [$id]);
        redirect($n['link'] ?: 'notifications');
    }

    public function readAll(): void
    {
        DB::run('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [Auth::id()]);
        flash_success('All notifications marked as read.');
        redirect('notifications');
    }
}
