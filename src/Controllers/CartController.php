<?php

declare(strict_types=1);

namespace Bazarche\Controllers;

use Bazarche\Models\Product;
use BaseController;
use Cart;
use Database;
use Lang;
use Logger;
use Request;
use Response;
use View;

/**
 * کنترلر سبد خرید.
 *
 * @package Bazarche\Controllers
 * @version 0.1.0
 * @security-level core
 */
final class CartController extends BaseController
{
    public function index(): void
    {
        $items = Cart::items();
        $productModel = new Product($this->db);
        $rows = [];
        if ($items !== []) {
            $ids = array_column($items, 'product_id');
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $rows = $this->db->query(
                "SELECT id, slug, title_fa, title_en, price_irr, stock, image_url FROM products WHERE id IN ({$placeholders})",
                $ids
            );
        }
        $productsById = [];
        foreach ($rows as $row) {
            $productsById[(int) $row['id']] = $row;
        }
        $cartItems = [];
        foreach ($items as $item) {
            $p = $productsById[$item['product_id']] ?? null;
            if ($p === null) {
                continue;
            }
            $cartItems[] = [
                'product_id' => $item['product_id'],
                'qty'        => $item['qty'],
                'title'      => $p['title_' . Lang::current()] ?? $p['title_fa'],
                'slug'       => $p['slug'],
                'price_irr'  => (int) $p['price_irr'],
                'image_url'  => $p['image_url'],
                'stock'      => (int) $p['stock'],
                'line_total' => (int) $p['price_irr'] * $item['qty'],
            ];
        }
        $subtotal = Cart::subtotalIrr($this->db);

        $this->render('cart/index', [
            'cartItems' => $cartItems,
            'subtotal'  => $subtotal,
            'pageTitle' => Lang::t('cart') . ' — ' . Lang::t('store_name'),
            'activeNav' => 'cart',
        ]);
    }

    public function add(): void
    {
        $productId = Request::int('product_id');
        $qty = max(1, Request::int('qty', 1));
        if ($productId <= 0) {
            $this->flash(Lang::t('invalid_product'), 'error');
            Response::redirect('/products');
            return;
        }
        $productModel = new Product($this->db);
        $p = $productModel->find($productId);
        if ($p === null || (int) $p['is_active'] !== 1) {
            $this->flash(Lang::t('invalid_product'), 'error');
            Response::redirect('/products');
            return;
        }
        if ((int) $p['stock'] < $qty) {
            $this->flash(Lang::t('out_of_stock', ['stock' => (int) $p['stock']]), 'error');
            Response::redirect('/product/' . $p['slug']);
            return;
        }
        Cart::add($productId, $qty);
        $this->flash(Lang::t('added_to_cart'), 'success');
        Response::redirect('/cart');
    }

    public function update(int $productId): void
    {
        $qty = max(0, Request::int('qty', 1));
        Cart::update($productId, $qty);
        $this->flash(Lang::t('cart_updated'), 'success');
        Response::redirect('/cart');
    }

    public function remove(int $productId): void
    {
        Cart::remove($productId);
        $this->flash(Lang::t('item_removed'), 'success');
        Response::redirect('/cart');
    }
}
