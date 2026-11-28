<?php

declare(strict_types=1);

namespace Shop\Controllers;

use BaseController;
use Database;
use Lang;
use Logger;
use Response;
use Shop\Models\Page;
use View;

/**
 * کنترلر صفحات استاتیک (About, FAQ, Terms, Privacy, Shipping, Returns).
 *
 * @package Shop\Controllers
 * @version 0.3.0
 * @security-level core
 */
final class PageController extends BaseController
{
    public function show(string $slug): void
    {
        $pageModel = new Page($this->db);
        $page = $pageModel->findBySlug($slug);
        if ($page === null) {
            http_response_code(404);
            $this->render('errors/404', ['pageTitle' => '404', 'activeNav' => '']);
            return;
        }
        $this->render('pages/show', [
            'page'      => $page,
            'pageTitle' => ($page['title_' . Lang::current()] ?? $page['title_fa']) . ' — ' . Lang::t('store_name'),
            'activeNav' => $slug,
        ]);
    }

    public function about(): void
    {
        $this->show('about');
    }

    public function faq(): void
    {
        $this->show('faq');
    }

    public function terms(): void
    {
        $this->show('terms');
    }

    public function privacy(): void
    {
        $this->show('privacy');
    }

    public function shippingPolicy(): void
    {
        $this->show('shipping-policy');
    }

    public function returnsPolicy(): void
    {
        $this->show('returns-policy');
    }
}
