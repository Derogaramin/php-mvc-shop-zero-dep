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
use Shop\Models\Page;
use View;

/**
 * کنترلر مدیریت صفحات استاتیک (CRUD).
 *
 * @package Shop\Controllers\admin
 * @version 0.3.0
 * @security-level security
 */
final class AdminPageController extends BaseController
{
    public function index(): void
    {
        $pageModel = new Page($this->db);
        $pages = $this->db->query("SELECT * FROM pages ORDER BY id");
        $this->renderAdmin('admin/pages/index', [
            'pages'     => $pages,
            'pageTitle' => Lang::t('pages') . ' — ' . Lang::t('admin_panel'),
            'activeNav' => 'pages',
        ]);
    }

    public function createForm(): void
    {
        $this->renderAdmin('admin/pages/form', [
            'page'      => null,
            'pageTitle' => Lang::t('new_page') . ' — ' . Lang::t('admin_panel'),
            'activeNav' => 'pages',
        ]);
    }

    public function create(): void
    {
        $data = [
            'slug'        => Request::string('slug'),
            'title_fa'    => Request::string('title_fa'),
            'title_en'    => Request::string('title_en'),
            'content_fa'  => Request::string('content_fa'),
            'content_en'  => Request::string('content_en'),
            'is_published'=> 1,
        ];
        $pageModel = new Page($this->db);
        $id = $pageModel->create($data);
        $user = Auth::user();
        AuditLog::record($this->db, (int) ($user['id'] ?? 0), (string) ($user['name'] ?? 'admin'), 'page.create', "page:{$id}");
        $this->flash(Lang::t('page_created'), 'success');
        Response::redirect('/admin/pages');
    }
}
