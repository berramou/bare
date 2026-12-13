<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use Bare\Controllers\BaseController;
use Bare\Enum\FlashMessageType;
use Bare\Forms\Form;
use Bare\Services\FlashMessageService;
use Illuminate\Database\UniqueConstraintViolationException;
use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\Response\JsonResponse;
use Laminas\Diactoros\Response\RedirectResponse;
use League\Plates\Engine;
use Psr\Http\Message\ServerRequestInterface;

class UserController extends BaseController
{
    /**
     * Longest password, in bytes, that bcrypt takes into account.
     */
    private const MAX_PASSWORD_BYTES = 72;

    public function __construct(
        Engine $view,
        private readonly FlashMessageService $flashMessages
    ) {
        parent::__construct($view);
    }

    /**
     * This endpoint is public: only expose what anyone may see.
     */
    public function index(): JsonResponse
    {
        return new JsonResponse(User::query()->get(['id', 'name'])->toArray());
    }

    public function create(): HtmlResponse
    {
        return $this->render('user/create', ['form' => $this->createForm()]);
    }

    public function store(ServerRequestInterface $request): HtmlResponse|RedirectResponse
    {
        $form = $this->createForm()->setData((array) $request->getParsedBody());

        if ($form->validate() && strlen($form->getData()['password']) > self::MAX_PASSWORD_BYTES) {
            $form->addError('password', 'This password is too long.');
        }

        if ($form->isValid()) {
            $data = $form->getData();

            try {
                User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => password_hash($data['password'], PASSWORD_DEFAULT),
                ]);

                $this->flashMessages->add(FlashMessageType::SUCCESS, 'User created successfully.');

                return new RedirectResponse('/user/create');
            } catch (UniqueConstraintViolationException) {
                $form->addError('email', 'This email address is already used.');
            }
        }

        $this->flashMessages->add(FlashMessageType::ERROR, 'Please correct the errors below.');

        return $this->render('user/create', ['form' => $form], 422);
    }

    private function createForm(): Form
    {
        return (new Form())
            ->addField('name', 'text', ['label' => 'Name', 'required' => true, 'max' => 255])
            ->addField('email', 'email', ['label' => 'Email', 'required' => true, 'max' => 255])
            ->addField('password', 'password', ['label' => 'Password', 'required' => true, 'min' => 8])
            ->addField('submit', 'submit', ['label' => 'Submit']);
    }
}
