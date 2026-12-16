<?php

declare(strict_types=1);

namespace Bare\Forms;

use Bare\Security\Csrf;
use InvalidArgumentException;

/**
 * A form with fields, submitted data, validation and HTML rendering.
 *
 * Supported field options: label, required, min, max (lengths, in characters)
 * and choices (for select, radio and checkbox).
 */
class Form
{
    private const TYPES = [
        'text',
        'email',
        'password',
        'textarea',
        'select',
        'radio',
        'checkbox',
        'submit',
    ];

    /** @var array<string, mixed> */
    private array $data = [];

    /** @var array<string, string> */
    private array $errors = [];

    /** @var array<string, array{type: string, options: array<string, mixed>}> */
    private array $fields = [];

    /**
     * @param array<string, mixed> $options
     */
    public function addField(string $name, string $type, array $options = []): self
    {
        if (!in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException("Unsupported field type: $type");
        }

        $this->fields[$name] = ['type' => $type, 'options' => $options];

        return $this;
    }

    /**
     * Sets the submitted data. Keys that match no field are ignored.
     *
     * @param array<array-key, mixed> $data
     */
    public function setData(array $data): self
    {
        $this->data = [];

        foreach ($this->fields as $name => ['type' => $type]) {
            if ($type === 'submit') {
                continue;
            }

            $value = $data[$name] ?? ($type === 'checkbox' ? [] : '');
            if (is_string($value) && !in_array($type, ['password', 'checkbox'], true)) {
                $value = trim($value);
            }
            $this->data[$name] = $value;
        }

        return $this;
    }

    /**
     * Validates the submitted data against the field definitions.
     */
    public function validate(): bool
    {
        $this->errors = [];

        foreach ($this->fields as $name => $field) {
            if ($field['type'] === 'submit') {
                continue;
            }

            $error = $this->validateField($name, $field['type'], $field['options']);
            if ($error !== null) {
                $this->errors[$name] = $error;
            }
        }

        return $this->isValid();
    }

    public function addError(string $name, string $message): void
    {
        $this->errors[$name] = $message;
    }

    public function isValid(): bool
    {
        return $this->errors === [];
    }

    /**
     * @return array<string, string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * Renders the CSRF field and all the fields. All output is escaped.
     */
    public function render(): string
    {
        $html = sprintf(
            '<input type="hidden" name="%s" value="%s">',
            Csrf::FIELD,
            $this->escape(Csrf::token())
        );

        foreach ($this->fields as $name => $field) {
            $html .= $this->renderField((string) $name, $field['type'], $field['options']);
        }

        return $html;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function validateField(string $name, string $type, array $options): ?string
    {
        $value = $this->data[$name] ?? ($type === 'checkbox' ? [] : '');
        $required = !empty($options['required']);

        if ($type === 'checkbox') {
            if (!is_array($value)) {
                return 'Invalid value.';
            }
            foreach ($value as $item) {
                if (!is_string($item) || !array_key_exists($item, $options['choices'] ?? [])) {
                    return 'Invalid choice.';
                }
            }

            return $required && $value === [] ? 'This field is required.' : null;
        }

        // A client can send "name[]=x", which PHP turns into an array.
        if (!is_string($value)) {
            return 'Invalid value.';
        }

        if ($value === '') {
            return $required ? 'This field is required.' : null;
        }

        if ($type === 'email' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            return 'Please enter a valid email address.';
        }

        if (in_array($type, ['select', 'radio'], true)) {
            return array_key_exists($value, $options['choices'] ?? []) ? null : 'Invalid choice.';
        }

        if (isset($options['min']) && mb_strlen($value) < $options['min']) {
            return "Must be at least {$options['min']} characters.";
        }

        if (isset($options['max']) && mb_strlen($value) > $options['max']) {
            return "Must be at most {$options['max']} characters.";
        }

        return null;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function renderField(string $name, string $type, array $options): string
    {
        $label = $this->escape($options['label'] ?? ucfirst($name));

        if ($type === 'submit') {
            return "<div><button type=\"submit\">$label</button></div>";
        }

        $id = $this->escape($name);
        $required = !empty($options['required']) && $type !== 'checkbox' ? ' required' : '';
        $value = $this->data[$name] ?? '';
        $text = is_string($value) ? $this->escape($value) : '';

        $html = match ($type) {
            'text', 'email' => "<label for=\"$id\">$label</label>"
                . "<input type=\"$type\" name=\"$id\" id=\"$id\" value=\"$text\"$required>",
            // A password is never sent back to the browser.
            'password' => "<label for=\"$id\">$label</label>"
                . "<input type=\"password\" name=\"$id\" id=\"$id\"$required>",
            'textarea' => "<label for=\"$id\">$label</label>"
                . "<textarea name=\"$id\" id=\"$id\"$required>$text</textarea>",
            'select' => "<label for=\"$id\">$label</label>"
                . "<select name=\"$id\" id=\"$id\"$required>"
                . $this->renderOptions($options['choices'] ?? [], $value)
                . '</select>',
            'radio', 'checkbox' => "<fieldset><legend>$label</legend>"
                . $this->renderChoices($name, $type, $options['choices'] ?? [], $value, $required)
                . '</fieldset>',
            // addField() only accepts the types above, and submit is handled earlier.
            default => throw new InvalidArgumentException("Unsupported field type: $type"),
        };

        if (isset($this->errors[$name])) {
            $html .= '<span class="error">' . $this->escape($this->errors[$name]) . '</span>';
        }

        return "<div>$html</div>";
    }

    /**
     * @param array<int|string, string> $choices
     */
    private function renderOptions(array $choices, mixed $value): string
    {
        $html = '';
        foreach ($choices as $key => $label) {
            $html .= sprintf(
                '<option value="%s"%s>%s</option>',
                $this->escape((string) $key),
                (string) $key === $value ? ' selected' : '',
                $this->escape((string) $label)
            );
        }

        return $html;
    }

    /**
     * @param array<int|string, string> $choices
     */
    private function renderChoices(
        string $name,
        string $type,
        array $choices,
        mixed $value,
        string $required
    ): string {
        $inputName = $this->escape($type === 'checkbox' ? $name . '[]' : $name);
        $selected = is_array($value) ? $value : [$value];
        $html = '';

        foreach ($choices as $key => $label) {
            $html .= sprintf(
                '<label><input type="%s" name="%s" value="%s"%s%s> %s</label>',
                $type,
                $inputName,
                $this->escape((string) $key),
                in_array((string) $key, $selected, true) ? ' checked' : '',
                $required,
                $this->escape((string) $label)
            );
        }

        return $html;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE);
    }
}
