<?php

declare(strict_types=1);

namespace Bare\Enum;

/**
 * This enum represents the flash message types.
 *
 * @package Bare\Enum
 */
enum FlashMessageType: string
{
    case ERROR = 'error';
    case WARNING = 'warning';
    case SUCCESS = 'success';
    case INFO = 'info';
}
