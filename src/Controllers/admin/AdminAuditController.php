<?php

declare(strict_types=1);

namespace Shop\Controllers\admin;

use BaseController;
use Database;
use Lang;
use Logger;
use Response;
use Shop\Models\AuditLog;
use View;

/**
 * کنترلر لاگ فعالیت مدیران.
 *
 * @package Shop\Controllers\admin
 * @version 0.2.0
 * @security-level security
 */
final class AdminAuditController extends BaseController
{
    public function index(): void
    {
        $auditModel = new AuditLog($this->db);
        $entries = $auditModel->recent(100);
        $this->renderAdmin('admin/audit/index', [
            'entries'   => $entries,
            'pageTitle' => Lang::t('admin_actions_log') . ' — ' . Lang::t('admin_panel'),
            'activeNav' => 'audit',
        ]);
    }
}
