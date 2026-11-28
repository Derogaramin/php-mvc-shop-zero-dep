<?php

declare(strict_types=1);

/**
 * Seed دمو — admin، ۵ دسته، ۲۰ محصول، ۲ کوپن.
 *
 * @package Bazarche\Scripts
 * @version 0.1.0
 * @security-level data
 */

$dispatch = false;
require __DIR__ . '/../config/bootstrap.php';

echo "Seeding Bazarche demo data...\n";

// --- Admin ---
$adminEmail = 'admin@bazarche.local';
$existingAdmin = $db->queryOne('SELECT id FROM users WHERE email = ?', [$adminEmail]);
if ($existingAdmin === null) {
    $db->execute(
        'INSERT INTO users (name, email, password_hash, role, phone, is_active, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, 1, ?, ?)',
        ['مدیر فروشگاه', $adminEmail, password_hash('admin1234', PASSWORD_ARGON2ID), 'admin', '09000000000', date('c'), date('c')]
    );
    echo "  + admin user created: {$adminEmail} / admin1234\n";
} else {
    echo "  = admin exists\n";
}

// --- Customer demo ---
$customerEmail = 'customer@bazarche.local';
if ($db->queryOne('SELECT id FROM users WHERE email = ?', [$customerEmail]) === null) {
    $db->execute(
        'INSERT INTO users (name, email, password_hash, role, phone, is_active, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, 1, ?, ?)',
        ['کاربر نمونه', $customerEmail, password_hash('customer1234', PASSWORD_ARGON2ID), 'customer', '09111111111', date('c'), date('c')]
    );
    echo "  + customer user created: {$customerEmail} / customer1234\n";
}

// --- Categories ---
$categories = [
    ['slug' => 'electronics', 'fa' => 'الکترونیک', 'en' => 'Electronics', 'sort' => 1],
    ['slug' => 'home-kitchen', 'fa' => 'خانه و آشپزخانه', 'en' => 'Home & Kitchen', 'sort' => 2],
    ['slug' => 'books', 'fa' => 'کتاب', 'en' => 'Books', 'sort' => 3],
    ['slug' => 'fashion', 'fa' => 'مد و پوشاک', 'en' => 'Fashion', 'sort' => 4],
    ['slug' => 'sports', 'fa' => 'ورزشی', 'en' => 'Sports', 'sort' => 5],
];

foreach ($categories as $cat) {
    if ($db->queryOne('SELECT id FROM categories WHERE slug = ?', [$cat['slug']]) === null) {
        $db->execute(
            'INSERT INTO categories (slug, name_fa, name_en, sort_order, created_at)
             VALUES (?, ?, ?, ?, ?)',
            [$cat['slug'], $cat['fa'], $cat['en'], $cat['sort'], date('c')]
        );
        echo "  + category: {$cat['slug']}\n";
    }
}
$catIds = [];
foreach ($db->query('SELECT id, slug FROM categories') as $row) {
    $catIds[$row['slug']] = (int) $row['id'];
}

// --- Products (20) ---
$products = [
    ['electronics', 'wireless-headphones', 'هدفون بی‌سیم نویزکنسلینگ', 'Wireless Noise-Cancelling Headphones', 1850000, 24, 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=600', true],
    ['electronics', 'smartwatch-pro',     'ساعت هوشمند پرو',                    'Smart Watch Pro',                       2350000, 18, 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=600', true],
    ['electronics', 'bluetooth-speaker',  'اسپیکر بلوتوثی قابل حمل',         'Portable Bluetooth Speaker',             890000,  35, 'https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?w=600', false],
    ['electronics', 'mechanical-keyboard','کیبورد مکانیکی RGB',                 'RGB Mechanical Keyboard',                1490000, 12, 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?w=600', false],
    ['electronics', '4k-webcam',          'وب‌کم 4K',                            '4K Webcam',                              1290000, 22, 'https://images.unsplash.com/photo-1587051650920-5c0d2d3a0b9c?w=600', false],

    ['home-kitchen', 'french-press',     'قوری فرانسوی قهوه',                 'French Press Coffee Maker',              320000,  40, 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?w=600', false],
    ['home-kitchen', 'cast-iron-skillet','تابه چدنی',                          'Cast Iron Skillet',                      540000,  15, 'https://images.unsplash.com/photo-1593618998160-e34014e67546?w=600', false],
    ['home-kitchen', 'ceramic-bowl-set', 'ست کاسه سرامیکی',                    'Ceramic Bowl Set (6 pcs)',               280000,  50, 'https://images.unsplash.com/photo-1603199506016-9e5c1c5c5b5c?w=600', false],
    ['home-kitchen', 'aroma-diffuser',   'دیفیوزر معطر',                       'Aroma Diffuser',                         620000,  20, 'https://images.unsplash.com/photo-1602928166-3c0c5c0c0c0c?w=600', false],

    ['books', 'clean-code',             'کلین کد (انگلیسی)',                  'Clean Code (English)',                   380000,  60, 'https://images.unsplash.com/photo-1532012194069-27f1a11a3a12?w=600', false],
    ['books', 'pragmatic-programmer',   'برنامه‌نویس پراگماتیک',             'The Pragmatic Programmer',               420000,  45, 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?w=600', false],
    ['books', 'domain-driven-design',   'طراحی دامنه‌محور',                  'Domain-Driven Design',                   560000,  30, 'https://images.unsplash.com/photo-1544947950-fa07a98d237f?w=600', false],
    ['books', 'persian-poetry',         'دیوان حافظ',                         'Divan of Hafez',                         150000,  80, 'https://images.unsplash.com/photo-1488190213958-9a7168f75ca6?w=600', false],

    ['fashion', 'leather-jacket',       'جکت چرمی مردانه',                  'Men Leather Jacket',                     2980000, 8,  'https://images.unsplash.com/photo-1551028719-166674530217?w=600', false],
    ['fashion', 'denim-jeans',          'شلوار جین',                          'Denim Jeans',                            980000,  25, 'https://images.unsplash.com/photo-1542272604-787c3835535d?w=600', false],
    ['fashion', 'sunglasses-classic',   'عینک آفتابی کلاسیک',                'Classic Sunglasses',                     450000,  40, 'https://images.unsplash.com/photo-1572635196237-14b3f281503f?w=600', true],
    ['fashion', 'cotton-tshirt',        'تی‌شرت پنبه‌ای',                    'Cotton T-Shirt',                         240000,  100,'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=600', false],

    ['sports', 'yoga-mat',              'تشک یوگا',                            'Yoga Mat',                               380000,  35, 'https://images.unsplash.com/photo-1601925260368-ae2f83cf8b7f?w=600', false],
    ['sports', 'dumbbell-set',          'ست دمبل',                             'Dumbbell Set',                           1290000, 18, 'https://images.unsplash.com/photo-1638536532686-d610adfc8e5c?w=600', false],
    ['sports', 'running-shoes',         'کفش دویدن',                          'Running Shoes',                          1790000, 28, 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=600', true],
];

$inserted = 0;
foreach ($products as [$catSlug, $slug, $titleFa, $titleEn, $priceIrr, $stock, $img, $featured]) {
    $catId = $catIds[$catSlug] ?? null;
    if ($catId === null) {
        continue;
    }
    if ($db->queryOne('SELECT id FROM products WHERE slug = ?', [$slug]) !== null) {
        continue;
    }
    $db->execute(
        'INSERT INTO products (category_id, slug, title_fa, title_en, description_fa, description_en, price_irr, stock, image_url, featured, is_active, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)',
        [
            $catId, $slug, $titleFa, $titleEn,
            'محصول باکیفیت با گارانتی رسمی و ارسال سریع.',
            'High-quality product with official warranty and fast shipping.',
            $priceIrr, $stock, $img, $featured ? 1 : 0, date('c'), date('c'),
        ]
    );
    $inserted++;
}
echo "  + {$inserted} products seeded\n";

// --- Coupons ---
$coupons = [
    ['WELCOME10', 'percent', 10, 0, null, null],
    ['FREESHIP',  'fixed',   45000, 1000000, null, 100],
];
foreach ($coupons as [$code, $type, $value, $min, $expires, $limit]) {
    if ($db->queryOne('SELECT id FROM coupons WHERE code = ?', [$code]) === null) {
        $db->execute(
            'INSERT INTO coupons (code, type, value, min_subtotal, expires_at, usage_limit, is_active, created_at)
             VALUES (?, ?, ?, ?, ?, ?, 1, ?)',
            [$code, $type, $value, $min, $expires, $limit, date('c')]
        );
        echo "  + coupon: {$code}\n";
    }
}

echo "Seed complete.\n";
echo "  Admin:    admin@bazarche.local / admin1234\n";
echo "  Customer: customer@bazarche.local / customer1234\n";
