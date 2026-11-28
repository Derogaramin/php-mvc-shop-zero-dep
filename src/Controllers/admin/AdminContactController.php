<?php

declare(strict_types=1);

namespace Shop\Controllers\admin;

use Auth;
use BaseController;
use Database;
use Lang;
use Logger;
use Request;
use Response;
use Shop\Models\AuditLog;
use Shop\Models\ContactMessage;
use View;

/**
 * کنترلر پیام‌های تماس در پنل مدیریت.
 *
 * @package Shop\Controllers\admin
 * @version 0.3.0
 * @security-level security
 */
final class AdminContactController extends BaseController
{
    public function index(): void
    {
        $contactModel = new ContactMessage($this->db);
        $messages = $contactModel->allRecent(50);
        $unreadCount = $contactModel->unreadCount();
        $this->renderAdmin('admin/contact/index', [
            'messages'    => $messages,
            'unreadCount' => $unreadCount,
            'pageTitle'   => Lang::t('contact_messages') . ' — ' . Lang::t('admin_panel'),
            'activeNav'   => 'contact',
        ]);
    }

    public function markRead(int $id): void
    {
        $contactModel = new ContactMessage($this->db);
        $contactModel->markRead($id);
        $user = Auth::user();
        AuditLog::record($this->db, (int) ($user['id'] ?? 0), (string) ($user['name'] ?? 'admin'), 'contact.mark_read', "message:{$id}");
        Response::redirect('/admin/contact');
    }
}
