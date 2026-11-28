<?php

declare(strict_types=1);

namespace Bazarche\Controllers\admin;

use Auth;
use Bazarche\Models\Category;
use Bazarche\Models\Product;
use BaseController;
use Database;
use Lang;
use Logger;
use Request;
use Response;
use Validator;
use View;

/**
 * مدیریت محصولات (CRUD).
 *
 * @package Bazarche\Controllers\admin
 * @version 0.1.0
 * @security-level security
 */
final class AdminProductController extends BaseController
{
    public function index(): void
    {
        $productModel = new Product($this->db);
        $categoryModel = new Category($this->db);
        $products = $this->db->query(
            "SELECT p.*, c.name_fa AS category_name_fa
             FROM products p LEFT JOIN categories c ON c.id = p.category_id
             ORDER BY p.created_at DESC"
        );
        $this->renderAdmin('admin/products/index', [
            'products'   => $products,
            'categories' => $categoryModel->allWithCounts(),
            'pageTitle'  => Lang::t('products') . ' — ' . Lang::t('admin_panel'),
            'activeNav'  => 'products',
        ]);
    }

    public function createForm(): void
    {
        $categoryModel = new Category($this->db);
        $this->renderAdmin('admin/products/form', [
            'product'    => null,
            'categories' => $categoryModel->allWithCounts(),
            'pageTitle'  => Lang::t('new_product') . ' — ' . Lang::t('admin_panel'),
            'activeNav'  => 'products',
        ]);
    }

    public function create(): void
    {
        $data = $this->collectFormData();
        $v = $this->validateData($data);
        if ($v->fails()) {
            $this->flash(implode(' ', $v->errors()), 'error');
            Response::redirect('/admin/products/new');
            return;
        }
        $productModel = new Product($this->db);
        $id = $productModel->create($data);
        $this->logger->info('product created', ['product_id' => $id, 'admin' => Auth::id()]);
        $this->flash(Lang::t('product_created'), 'success');
        Response::redirect('/admin/products');
    }

    public function editForm(int $id): void
    {
        $productModel = new Product($this->db);
        $categoryModel = new Category($this->db);
        $product = $productModel->find($id);
        if ($product === null) {
            Response::abort(404, 'product not found');
        }
        $this->renderAdmin('admin/products/form', [
            'product'    => $product,
            'categories' => $categoryModel->allWithCounts(),
            'pageTitle'  => Lang::t('edit_product') . ' — ' . Lang::t('admin_panel'),
            'activeNav'  => 'products',
        ]);
    }

    public function update(int $id): void
    {
        $data = $this->collectFormData();
        $v = $this->validateData($data);
        if ($v->fails()) {
            $this->flash(implode(' ', $v->errors()), 'error');
            Response::redirect('/admin/products/' . $id . '/edit');
            return;
        }
        $productModel = new Product($this->db);
        $productModel->update($id, $data);
        $this->logger->info('product updated', ['product_id' => $id]);
        $this->flash(Lang::t('product_updated'), 'success');
        Response::redirect('/admin/products');
    }

    public function delete(int $id): void
    {
        $productModel = new Product($this->db);
        $productModel->delete($id);
        $this->logger->info('product deleted', ['product_id' => $id]);
        $this->flash(Lang::t('product_deleted'), 'success');
        Response::redirect('/admin/products');
    }

    private function collectFormData(): array
    {
        return [
            'category_id'    => Request::int('category_id'),
            'slug'           => Request::string('slug'),
            'title_fa'       => Request::string('title_fa'),
            'title_en'       => Request::string('title_en'),
            'description_fa' => Request::string('description_fa'),
            'description_en' => Request::string('description_en'),
            'price_irr'      => Request::int('price_irr'),
            'stock'          => Request::int('stock', 0),
            'image_url'      => Request::string('image_url'),
            'featured'       => Request::string('featured', '0'),
        ];
    }

    private function validateData(array $data): Validator
    {
        $v = new Validator($data);
        $v->required('title_fa')->length('title_fa', 2, 200)
          ->required('title_en')->length('title_en', 2, 200)
          ->required('slug')->length('slug', 2, 160)
          ->required('category_id')->int('category_id', 1)
          ->required('price_irr')->int('price_irr', 100, 100000000000);
        if ($data['image_url'] !== '') {
            $v->url('image_url');
        }
        return $v;
    }
}
