<?php

declare(strict_types=1);

namespace Shop\Controllers;

use BaseController;
use Shop\Models\Category;
use Shop\Models\Product;
use Database;
use Lang;
use Logger;
use Response;
use View;

/**
 * کنترلر SEO: sitemap.xml و robots.txt.
 *
 * @package Shop\Controllers
 * @version 0.2.0
 * @security-level core
 */
final class SeoController extends BaseController
{
    public function sitemap(): void
    {
        $productModel = new Product($this->db);
        $categoryModel = new Category($this->db);

        $products = $productModel->all(500, 0);
        $categories = $categoryModel->allWithCounts();
        $staticPages = [
            ['loc' => '/', 'changefreq' => 'daily', 'priority' => '1.0'],
            ['loc' => '/products', 'changefreq' => 'daily', 'priority' => '0.9'],
            ['loc' => '/login', 'changefreq' => 'monthly', 'priority' => '0.3'],
            ['loc' => '/register', 'changefreq' => 'monthly', 'priority' => '0.3'],
        ];

        $base = 'http' . (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                ? 's' : ''
        ) . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');

        header('Content-Type: application/xml; charset=UTF-8');
        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($staticPages as $p) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars($base . $p['loc'], ENT_QUOTES, 'UTF-8') . "</loc>\n";
            $xml .= "    <changefreq>{$p['changefreq']}</changefreq>\n";
            $xml .= "    <priority>{$p['priority']}</priority>\n";
            $xml .= "  </url>\n";
        }
        foreach ($categories as $c) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars($base . '/category/' . $c['slug'], ENT_QUOTES, 'UTF-8') . "</loc>\n";
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= "    <priority>0.7</priority>\n";
            $xml .= "  </url>\n";
        }
        foreach ($products as $p) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars($base . '/product/' . $p['slug'], ENT_QUOTES, 'UTF-8') . "</loc>\n";
            $xml .= "    <lastmod>" . date('Y-m-d', strtotime((string) $p['updated_at'])) . "</lastmod>\n";
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= "    <priority>0.8</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>\n";
        echo $xml;
        exit;
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=UTF-8');
        $base = 'http' . (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                ? 's' : ''
        ) . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        echo "User-agent: *\n";
        echo "Allow: /\n";
        echo "Disallow: /admin\n";
        echo "Disallow: /account\n";
        echo "Disallow: /cart\n";
        echo "Disallow: /checkout\n";
        echo "Disallow: /payment\n";
        echo "Disallow: /wishlist\n";
        echo "\n";
        echo "Sitemap: {$base}/sitemap.xml\n";
        exit;
    }
}
