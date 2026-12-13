<?php

declare(strict_types=1);

namespace App\Controllers;

use Bare\Controllers\BaseController;
use Bare\Enum\FlashMessageType;
use Bare\Forms\Form;
use Bare\Services\FlashMessageService;
use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\Response\RedirectResponse;
use League\Plates\Engine;
use Psr\Http\Message\ServerRequestInterface;

class FormExampleController extends BaseController
{
    public function __construct(
        Engine $view,
        private readonly FlashMessageService $flashMessages
    ) {
        parent::__construct($view);
    }

    public function form(): HtmlResponse
    {
        return $this->render('form/example', ['form' => $this->createForm()]);
    }

    public function submit(ServerRequestInterface $request): HtmlResponse|RedirectResponse
    {
        $form = $this->createForm()->setData((array) $request->getParsedBody());

        if (!$form->validate()) {
            return $this->render('form/example', ['form' => $form], 422);
        }

        $this->flashMessages->add(FlashMessageType::SUCCESS, 'Form submitted.');

        return new RedirectResponse('/form/example');
    }

    private function createForm(): Form
    {
        return (new Form())
            ->addField('name', 'text', ['label' => 'Name', 'required' => true])
            ->addField('email', 'email', ['label' => 'Email', 'required' => true])
            ->addField('bio', 'textarea', ['label' => 'Biography', 'max' => 1000])
            ->addField('country', 'select', [
                'label' => 'Country',
                'choices' => [
                    'us' => 'United States',
                    'ca' => 'Canada',
                    'uk' => 'United Kingdom',
                ],
            ])
            ->addField('gender', 'radio', [
                'label' => 'Gender',
                'choices' => [
                    'male' => 'Male',
                    'female' => 'Female',
                    'other' => 'Other',
                ],
            ])
            ->addField('interests', 'checkbox', [
                'label' => 'Interests',
                'choices' => [
                    'sports' => 'Sports',
                    'music' => 'Music',
                    'travel' => 'Travel',
                ],
            ])
            ->addField('submit', 'submit', ['label' => 'Submit']);
    }
}
