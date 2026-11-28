<?php

declare(strict_types=1);

namespace Shop\Controllers;

use BaseController;
use Shop\Models\Newsletter;
use Database;
use Lang;
use Logger;
use Request;
use Response;
use Validator;
use View;

/**
 * کنترلر اشتراک خبرنامه.
 *
 * @package Shop\Controllers
 * @version 0.2.0
 * @security-level core
 */
final class NewsletterController extends BaseController
{
    public function subscribe(): void
    {
        $email = Request::string('email');
        $v = new Validator(['email' => $email]);
        $v->required('email')->email('email');
        if ($v->fails()) {
            $this->flash(Lang::t('newsletter_invalid'), 'error');
            Response::redirect('/');
            return;
        }
        $newsletterModel = new Newsletter($this->db);
        if ($newsletterModel->findByEmail($email) !== null) {
            $this->flash(Lang::t('newsletter_already'), 'info');
            Response::redirect('/');
            return;
        }
        $newsletterModel->create($email);
        $this->logger->info('newsletter subscription', ['email' => $email]);
        $this->flash(Lang::t('newsletter_subscribed'), 'success');
        Response::redirect('/');
    }
}
