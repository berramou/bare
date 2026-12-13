<?php

declare(strict_types=1);

namespace Tests\Unit;

use Bare\Forms\Form;
use Bare\Forms\FormRequest;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FormTest extends TestCase
{
    private const CHOICES = ['a' => 'A', 'b' => 'B'];

    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public static function values(): array
    {
        return [
            'required, missing' => ['text', ['required' => true], null, false],
            'required, only spaces' => ['text', ['required' => true], '   ', false],
            'required, zero' => ['text', ['required' => true], '0', true],
            'optional, empty' => ['email', [], '', true],
            'array instead of string' => ['text', [], ['x'], false],
            'valid email' => ['email', [], 'a@example.test', true],
            'invalid email' => ['email', [], 'nope', false],
            'too short' => ['text', ['min' => 3], 'ab', false],
            'length counts characters' => ['text', ['max' => 3], 'éàü', true],
            'too long' => ['textarea', ['max' => 3], 'abcd', false],
            'known choice' => ['select', ['choices' => self::CHOICES], 'a', true],
            'unknown choice' => ['radio', ['choices' => self::CHOICES], 'z', false],
            'known checkboxes' => ['checkbox', ['choices' => self::CHOICES], ['a', 'b'], true],
            'unknown checkbox' => ['checkbox', ['choices' => self::CHOICES], ['z'], false],
            'nested checkbox' => ['checkbox', ['choices' => self::CHOICES], [['a']], false],
            'checkbox not a list' => ['checkbox', ['choices' => self::CHOICES], 'a', false],
            'required checkbox' => ['checkbox', ['choices' => self::CHOICES, 'required' => true], null, false],
        ];
    }

    #[DataProvider('values')]
    public function testValidation(string $type, array $options, mixed $value, bool $valid): void
    {
        $form = (new Form())->addField('field', $type, $options);

        $result = $form->setData($value === null ? [] : ['field' => $value])->validate();

        self::assertSame($valid, $result);
        self::assertSame($valid, $form->getErrors() === []);
    }

    public function testUndeclaredDataIsIgnored(): void
    {
        $form = (new Form())
            ->addField('name', 'text')
            ->addField('submit', 'submit')
            ->setData(['name' => ' Ann ', 'role' => 'admin', 'submit' => 'x']);

        self::assertSame(['name' => 'Ann'], $form->getData());
    }

    public function testPasswordIsNotTrimmedNorRendered(): void
    {
        $form = (new Form())->addField('password', 'password')->setData(['password' => ' secret ']);

        self::assertSame(' secret ', $form->getData()['password']);
        self::assertStringNotContainsString('secret', $form->render());
    }

    public function testOutputIsEscaped(): void
    {
        $attack = '"><script>x</script>';
        $form = (new Form())
            ->addField('name', 'text', ['label' => $attack])
            ->addField('bio', 'textarea')
            ->addField('pick', 'select', ['choices' => [$attack => $attack]])
            ->addField('send', 'submit', ['label' => $attack])
            ->setData(['name' => $attack, 'bio' => $attack]);
        $form->addError('name', $attack);

        self::assertStringNotContainsString('<script>', $form->render());
    }

    public function testSubmittedValuesAreKept(): void
    {
        $html = (new Form())
            ->addField('name', 'text')
            ->addField('pick', 'radio', ['choices' => self::CHOICES])
            ->setData(['name' => 'Ann', 'pick' => 'b'])
            ->render();

        self::assertStringContainsString('value="Ann"', $html);
        self::assertStringContainsString('value="b" checked', $html);
        self::assertStringContainsString('name="csrf_token"', $html);
    }

    public function testUnsupportedTypeIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Form())->addField('x', 'file');
    }

    public function testFormRequestFillsAndValidates(): void
    {
        $request = new FormRequest((new Form())->addField('name', 'text', ['required' => true]));

        self::assertFalse($request->handle([]));
        self::assertTrue($request->handle(['name' => 'Ann']));
        self::assertSame(['name' => 'Ann'], $request->getForm()->getData());
    }
}
