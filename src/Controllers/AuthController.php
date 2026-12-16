<?php

declare(strict_types=1);

namespace App\Controllers;

use Bare\Auth\Auth;
use Bare\Auth\LoginThrottle;
use Bare\Controllers\BaseController;
use Bare\Enum\FlashMessageType;
use Bare\Forms\Form;
use Bare\Middleware\AccessMiddleware;
use Bare\Services\FlashMessageService;
use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\Response\RedirectResponse;
use League\Plates\Engine;
use Psr\Http\Message\ServerRequestInterface;

class AuthController extends BaseController
{
    public function __construct(
        Engine $view,
        private readonly Auth $auth,
        private readonly LoginThrottle $throttle,
        private readonly FlashMessageService $flashMessages
    ) {
        parent::__construct($view);
    }

    public function showLogin(): HtmlResponse|RedirectResponse
    {
        if ($this->auth->check()) {
            return new RedirectResponse('/account');
        }

        return $this->render('auth/login', ['form' => $this->createForm()]);
    }

    public function login(ServerRequestInterface $request): HtmlResponse|RedirectResponse
    {
        $form = $this->createForm()->setData((array) $request->getParsedBody());

        if (!$form->validate()) {
            return $this->render('auth/login', ['form' => $form], 422);
        }

        ['email' => $email, 'password' => $password] = $form->getData();
        $key = strtolower($email) . '|' . ($request->getServerParams()['REMOTE_ADDR'] ?? '');

        if (!$this->throttle->attempt($key)) {
            $this->flashMessages->add(FlashMessageType::ERROR, 'Too many attempts. Try again later.');

            return $this->render('auth/login', ['form' => $form], 429);
        }

        // Read it before logging in, which changes the session.
        $intended = $_SESSION[AccessMiddleware::INTENDED_KEY] ?? '/account';

        if (!$this->auth->attempt($email, $password)) {
            // Do not tell whether the email or the password is wrong.
            $this->flashMessages->add(FlashMessageType::ERROR, 'Wrong email or password.');

            return $this->render('auth/login', ['form' => $form], 422);
        }

        $this->throttle->clear($key);
        unset($_SESSION[AccessMiddleware::INTENDED_KEY]);

        return new RedirectResponse($intended);
    }

    public function logout(): RedirectResponse
    {
        $this->auth->logout();
        $this->flashMessages->add(FlashMessageType::SUCCESS, 'You are logged out.');

        return new RedirectResponse('/login');
    }

    public function account(): HtmlResponse
    {
        return $this->render('auth/account', ['user' => $this->auth->user()]);
    }

    public function showPassword(): HtmlResponse
    {
        return $this->render('auth/password', ['form' => $this->createPasswordForm()]);
    }

    public function changePassword(ServerRequestInterface $request): HtmlResponse|RedirectResponse
    {
        $form = $this->createPasswordForm()->setData((array) $request->getParsedBody());
        $valid = $form->validate();
        [
            'current_password' => $current,
            'password' => $new,
            'password_confirmation' => $confirmation,
        ] = $form->getData();

        if ($valid && $new !== $confirmation) {
            $form->addError('password_confirmation', 'The passwords do not match.');
        }

        if ($valid && strlen($new) > Auth::MAX_PASSWORD_BYTES) {
            $form->addError('password', 'This password is too long.');
        }

        if ($form->isValid()) {
            // Someone holding a stolen session must not guess the password freely.
            $key = 'password|' . $this->auth->user()?->getAuthId();
            if (!$this->throttle->attempt($key)) {
                $this->flashMessages->add(FlashMessageType::ERROR, 'Too many attempts. Try again later.');

                return $this->render('auth/password', ['form' => $form], 429);
            }

            if ($this->auth->changePassword($current, $new)) {
                $this->throttle->clear($key);
                $this->flashMessages->add(FlashMessageType::SUCCESS, 'Your password was changed.');

                return new RedirectResponse('/account');
            }

            $form->addError('current_password', 'The current password is wrong.');
        }

        return $this->render('auth/password', ['form' => $form], 422);
    }

    private function createPasswordForm(): Form
    {
        return (new Form())
            ->addField('current_password', 'password', ['label' => 'Current password', 'required' => true])
            ->addField('password', 'password', ['label' => 'New password', 'required' => true, 'min' => 8])
            ->addField('password_confirmation', 'password', ['label' => 'New password again', 'required' => true])
            ->addField('submit', 'submit', ['label' => 'Change password']);
    }

    private function createForm(): Form
    {
        return (new Form())
            ->addField('email', 'email', ['label' => 'Email', 'required' => true])
            ->addField('password', 'password', ['label' => 'Password', 'required' => true])
            ->addField('submit', 'submit', ['label' => 'Log in']);
    }
}
