<?php

declare(strict_types=1);

namespace Shop\Controllers;

use Auth;
use Wishlist;
use BaseController;
use Database;
use Lang;
use Logger;
use Request;
use Response;
use View;

/**
 * کنترلر لیست علاقه‌مندی‌ها.
 *
 * @package Shop\Controllers
 * @version 0.2.0
 * @security-level core
 */
final class WishlistController extends BaseController
{
    public function index(): void
    {
        $products = Wishlist::products($this->db);
        $this->render('wishlist/index', [
            'products'  => $products,
            'pageTitle' => Lang::t('wishlist') . ' — ' . Lang::t('store_name'),
            'activeNav' => 'wishlist',
        ]);
    }

    public function add(): void
    {
        $productId = Request::int('product_id');
        if ($productId <= 0) {
            $this->flash(Lang::t('invalid_product'), 'error');
            Response::redirect('/products');
            return;
        }
        Wishlist::add($productId);
        $this->flash(Lang::t('added_to_wishlist'), 'success');
        // بازگشت به صفحه جزئیات محصول یا referer
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '/products');
        Response::redirect($referer);
    }

    public function remove(int $productId): void
    {
        Wishlist::remove($productId);
        $this->flash(Lang::t('removed_from_wishlist'), 'success');
        Response::redirect('/wishlist');
    }
}
