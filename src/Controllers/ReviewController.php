<?php

declare(strict_types=1);

namespace Shop\Controllers;

use Auth;
use BaseController;
use Shop\Models\Product;
use Shop\Models\Review;
use Database;
use Lang;
use Logger;
use Request;
use Response;
use Validator;
use View;

/**
 * کنترلر نظرات محصولات — تنها مشتریانی که محصول را خریده‌اند می‌توانند نظر ثبت کنند.
 *
 * @package Shop\Controllers
 * @version 0.2.0
 * @security-level security
 */
final class ReviewController extends BaseController
{
    public function store(string $slug): void
    {
        $productModel = new Product($this->db);
        $product = $productModel->findBySlug($slug);
        if ($product === null) {
            Response::abort(404, 'product not found');
        }
        $user = Auth::user();
        $rating = Request::int('rating');
        $comment = Request::string('comment');

        $v = new Validator(['rating' => $rating, 'comment' => $comment]);
        $v->required('rating')->int('rating', 1, 5)
          ->required('comment')->length('comment', 5, 1000);
        if ($v->fails()) {
            $this->flash(implode(' ', $v->errors()), 'error');
            Response::redirect('/product/' . $slug);
            return;
        }

        $reviewModel = new Review($this->db);
        $productId = (int) $product['id'];

        // بررسی: آیا کاربر قبلاً نظر داده؟
        if ($reviewModel->findUserReview($productId, (int) $user['id']) !== null) {
            $this->flash(Lang::t('already_reviewed'), 'error');
            Response::redirect('/product/' . $slug);
            return;
        }

        // بررسی: آیا کاربر این محصول را خریده است؟
        if (!$reviewModel->userPurchasedProduct((int) $user['id'], $productId)) {
            $this->flash(Lang::t('must_buy_to_review'), 'error');
            Response::redirect('/product/' . $slug);
            return;
        }

        $reviewModel->create($productId, (int) $user['id'], $rating, $comment);
        $this->logger->info('review added', ['product_id' => $productId, 'user_id' => (int) $user['id'], 'rating' => $rating]);
        $this->flash(Lang::t('review_added'), 'success');
        Response::redirect('/product/' . $slug);
    }
}
