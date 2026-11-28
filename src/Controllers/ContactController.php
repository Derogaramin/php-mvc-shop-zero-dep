<?php

declare(strict_types=1);

namespace Shop\Controllers;

use BaseController;
use Database;
use Lang;
use Logger;
use Request;
use Response;
use Shop\Models\ContactMessage;
use Validator;
use View;

/**
 * کنترلر تماس با ما — فرم و ذخیره پیام.
 *
 * @package Shop\Controllers
 * @version 0.3.0
 * @security-level core
 */
final class ContactController extends BaseController
{
    public function form(): void
    {
        $this->render('contact/form', [
            'pageTitle' => Lang::t('contact') . ' — ' . Lang::t('store_name'),
            'activeNav' => 'contact',
        ]);
    }

    public function submit(): void
    {
        $name = Request::string('name');
        $email = Request::string('email');
        $subject = Request::string('subject');
        $message = Request::string('message');

        $v = new Validator(compact('name', 'email', 'subject', 'message'));
        $v->required('name')->length('name', 2, 120)
          ->required('email')->email('email')
          ->required('subject')->length('subject', 3, 200)
          ->required('message')->length('message', 10, 5000);
        if ($v->fails()) {
            $this->flash(implode(' ', $v->errors()), 'error');
            Response::redirect('/contact');
            return;
        }
        $contactModel = new ContactMessage($this->db);
        $contactModel->create($name, $email, $subject, $message);
        $this->logger->info('contact message received', ['email' => $email, 'subject' => $subject]);
        $this->flash(Lang::t('contact_sent'), 'success');
        Response::redirect('/contact');
    }
}
