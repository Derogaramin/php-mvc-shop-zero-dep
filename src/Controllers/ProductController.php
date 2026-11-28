<?php

declare(strict_types=1);

namespace Shop\Controllers;

use Auth;
use RecentlyViewed;
use Wishlist;
use Shop\Models\Category;
use Shop\Models\Product;
use Shop\Models\Review;
use BaseController;
use Database;
use Lang;
use Logger;
use Request;
use View;

/**
 * کنترلر محصولات: لیست، جزئیات، دسته، جستجو.
 *
 * @package Shop\Controllers
 * @version 0.1.0
 * @security-level core
 */
final class ProductController extends BaseController
{
    public function index(): void
    {
        $page = max(1, Request::int('page', 1));
        $perPage = 12;
        $productModel = new Product($this->db);
        $categoryModel = new Category($this->db);

        $items = $productModel->paginate($page, $perPage);
        $total = $productModel->countActive();
        $totalPages = (int) ceil($total / $perPage);

        $this->render('products/index', [
            'products'    => $items,
            'categories'  => $categoryModel->allWithCounts(),
            'page'        => $page,
            'totalPages'  => $totalPages,
            'currentCat'  => null,
            'pageTitle'   => Lang::t('all_products') . ' — ' . Lang::t('store_name'),
            'activeNav'   => 'products',
        ]);
    }

    public function show(string $slug): void
    {
        $productModel = new Product($this->db);
        $categoryModel = new Category($this->db);
        $reviewModel = new Review($this->db);

        $product = $productModel->findBySlug($slug);
        if ($product === null) {
            http_response_code(404);
            $this->render('errors/404', ['pageTitle' => '404', 'activeNav' => '']);
            return;
        }
        $related = $productModel->paginate(1, 4, (int) $product['category_id']);
        $reviews = $reviewModel->forProduct((int) $product['id']);
        $ratingSummary = $reviewModel->ratingSummary((int) $product['id']);

        // ثبت در محصولات اخیراً مشاهده‌شده
        RecentlyViewed::record((int) $product['id']);
        $recentlyViewed = RecentlyViewed::products($this->db, (int) $product['id']);

        // آیا کاربر این محصول را در علاقه‌مندی‌ها دارد؟
        $inWishlist = Auth::check() && Wishlist::has((int) $product['id']);

        // آیا کاربر اجازه ثبت نظر دارد؟ (محصول را خریده باشد و قبلاً نظر نداده)
        $canReview = false;
        if (Auth::check()) {
            $user = Auth::user();
            $canReview = $reviewModel->findUserReview((int) $product['id'], (int) $user['id']) === null
                && $reviewModel->userPurchasedProduct((int) $user['id'], (int) $product['id']);
        }

        $this->render('products/show', [
            'product'        => $product,
            'related'        => $related,
            'categories'     => $categoryModel->allWithCounts(),
            'reviews'        => $reviews,
            'ratingSummary'  => $ratingSummary,
            'recentlyViewed' => $recentlyViewed,
            'inWishlist'     => $inWishlist,
            'canReview'      => $canReview,
            'pageTitle'      => ($product['title_' . Lang::current()] ?? $product['title_fa']) . ' — ' . Lang::t('store_name'),
            'activeNav'      => 'products',
        ]);
    }

    public function category(string $slug): void
    {
        $categoryModel = new Category($this->db);
        $productModel = new Product($this->db);

        $cat = $categoryModel->findBySlug($slug);
        if ($cat === null) {
            http_response_code(404);
            $this->render('errors/404', ['pageTitle' => '404', 'activeNav' => '']);
            return;
        }
        $page = max(1, Request::int('page', 1));
        $perPage = 12;
        $items = $productModel->paginate($page, $perPage, (int) $cat['id']);
        $total = $productModel->countActive((int) $cat['id']);
        $totalPages = (int) ceil($total / $perPage);

        $this->render('products/index', [
            'products'    => $items,
            'categories'  => $categoryModel->allWithCounts(),
            'page'        => $page,
            'totalPages'  => $totalPages,
            'currentCat'  => $cat,
            'pageTitle'   => ($cat['name_' . Lang::current()] ?? $cat['name_fa']) . ' — ' . Lang::t('store_name'),
            'activeNav'   => 'products',
        ]);
    }

    public function search(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $productModel = new Product($this->db);
        $categoryModel = new Category($this->db);

        $items = $q === '' ? [] : $productModel->search($q, 30);

        $this->render('products/search', [
            'q'          => $q,
            'products'   => $items,
            'categories' => $categoryModel->allWithCounts(),
            'pageTitle'  => Lang::t('search') . ': ' . $q . ' — ' . Lang::t('store_name'),
            'activeNav'  => 'products',
        ]);
    }
}
