<?php

declare(strict_types=1);

namespace Bazarche\Controllers\admin;

use Bazarche\Models\User;
use BaseController;
use Database;
use Lang;
use Logger;
use Request;
use Response;
use View;

/**
 * مدیریت کاربران: لیست + تغییر نقش.
 *
 * @package Bazarche\Controllers\admin
 * @version 0.1.0
 * @security-level security
 */
final class AdminUserController extends BaseController
{
    public function index(): void
    {
        $userModel = new User($this->db);
        $users = $this->db->query("SELECT id, name, email, role, phone, created_at FROM users ORDER BY id DESC");
        $this->renderAdmin('admin/users/index', [
            'users'     => $users,
            'pageTitle' => Lang::t('users') . ' — ' . Lang::t('admin_panel'),
            'activeNav' => 'users',
        ]);
    }

    public function updateRole(int $id): void
    {
        $role = Request::string('role');
        $userModel = new User($this->db);
        $updated = $userModel->updateRole($id, $role);
        if ($updated === 0) {
            $this->flash(Lang::t('invalid_role'), 'error');
        } else {
            $this->logger->info('user role changed', ['user_id' => $id, 'role' => $role]);
            $this->flash(Lang::t('user_role_updated'), 'success');
        }
        Response::redirect('/admin/users');
    }
}
