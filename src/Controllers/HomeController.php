<?php

declare(strict_types=1);

namespace Bazarche\Controllers;

use Bazarche\Models\Category;
use Bazarche\Models\Product;
use BaseController;
use Database;
use Lang;
use Logger;
use View;

/**
 * کنترلر صفحه اصلی.
 *
 * @package Bazarche\Controllers
 * @version 0.1.0
 * @security-level core
 */
final class HomeController extends BaseController
{
    public function index(): void
    {
        $productModel = new Product($this->db);
        $categoryModel = new Category($this->db);

        $featured = $productModel->featured(8);
        $latest = $productModel->latest(8);
        $categories = $categoryModel->allWithCounts();

        $this->render('home/index', [
            'featured'  => $featured,
            'latest'    => $latest,
            'categories'=> $categories,
            'pageTitle' => Lang::t('home') . ' — ' . Lang::t('store_name'),
            'activeNav' => 'home',
        ]);
    }
}
