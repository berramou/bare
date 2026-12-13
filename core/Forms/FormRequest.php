<?php

declare(strict_types=1);

namespace Bare\Forms;

/**
 * Fills a form with submitted data and validates it in one step.
 */
class FormRequest
{
    public function __construct(private readonly Form $form)
    {
    }

    public function handle(array $data): bool
    {
        return $this->form->setData($data)->validate();
    }

    public function getForm(): Form
    {
        return $this->form;
    }
}
