<?php

declare(strict_types=1);

namespace Bazarche\Controllers\admin;

use Bazarche\Models\Category;
use BaseController;
use Database;
use Lang;
use Logger;
use Request;
use Response;
use Validator;
use View;

/**
 * مدیریت دسته‌بندی‌ها.
 *
 * @package Bazarche\Controllers\admin
 * @version 0.1.0
 * @security-level security
 */
final class AdminCategoryController extends BaseController
{
    public function index(): void
    {
        $categoryModel = new Category($this->db);
        $this->renderAdmin('admin/categories/index', [
            'categories' => $categoryModel->allWithCounts(),
            'pageTitle'  => Lang::t('categories') . ' — ' . Lang::t('admin_panel'),
            'activeNav'  => 'categories',
        ]);
    }

    public function create(): void
    {
        $slug = Request::string('slug');
        $nameFa = Request::string('name_fa');
        $nameEn = Request::string('name_en');
        $parentId = Request::int('parent_id');
        $sort = Request::int('sort_order', 0);

        $v = new Validator(compact('slug', 'nameFa', 'nameEn'));
        $v->required('slug')->length('slug', 2, 120)
          ->required('nameFa')->length('nameFa', 2, 120)
          ->required('nameEn')->length('nameEn', 2, 120);
        if ($v->fails()) {
            $this->flash(implode(' ', $v->errors()), 'error');
            Response::redirect('/admin/categories');
            return;
        }
        $categoryModel = new Category($this->db);
        $categoryModel->create($slug, $nameFa, $nameEn, $parentId > 0 ? $parentId : null, $sort);
        $this->logger->info('category created', ['slug' => $slug]);
        $this->flash(Lang::t('category_created'), 'success');
        Response::redirect('/admin/categories');
    }

    public function delete(int $id): void
    {
        $categoryModel = new Category($this->db);
        $categoryModel->delete($id);
        $this->logger->info('category deleted', ['category_id' => $id]);
        $this->flash(Lang::t('category_deleted'), 'success');
        Response::redirect('/admin/categories');
    }
}
