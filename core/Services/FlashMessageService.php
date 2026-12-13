<?php

declare(strict_types=1);

namespace Bare\Services;

use Bare\Enum\FlashMessageType;

/**
 * Messages kept in the session until they are displayed once.
 *
 * A message survives redirects, and can also be shown by the request that
 * created it. The session is started by SessionMiddleware.
 */
class FlashMessageService
{
    private const KEY = 'flash';

    public function add(FlashMessageType $type, string $message): void
    {
        $_SESSION[self::KEY][$type->value][] = $message;
    }

    /**
     * Returns and removes the messages of one type.
     *
     * @return list<string>
     */
    public function get(FlashMessageType $type): array
    {
        $messages = $_SESSION[self::KEY][$type->value] ?? [];
        unset($_SESSION[self::KEY][$type->value]);

        return $messages;
    }

    /**
     * Returns and removes all the messages.
     *
     * @return array<string, list<string>>
     */
    public function all(): array
    {
        $messages = $_SESSION[self::KEY] ?? [];
        unset($_SESSION[self::KEY]);

        return $messages;
    }
}
