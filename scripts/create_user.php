<?php

/**
 * Creates users from the command line.
 *
 * Usage:
 *   php scripts/create_user.php           The first run creates the superadmin (id 1).
 *   php scripts/create_user.php admin     Creates a user with the "admin" role.
 *   php scripts/create_user.php --demo    Creates test accounts (needs APP_DEBUG=true).
 */

declare(strict_types=1);

use App\Models\User;
use Bare\Auth\Auth;
use Bare\Database\Database;
use Bare\Support\Env;
use Dotenv\Dotenv;

require_once __DIR__ . '/../vendor/autoload.php';

Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();
Database::boot();

$roles = (require __DIR__ . '/../config/auth.php')['roles'];

$fail = static function (string $message): never {
    fwrite(STDERR, $message . "\n");
    exit(1);
};

$save = static function (User $user, string $name, string $email, string $password, string $role): void {
    // The first account saved while there is no user 1 becomes the superadmin.
    if (!$user->exists && !User::query()->whereKey(Auth::SUPERADMIN_ID)->exists()) {
        $user->id = Auth::SUPERADMIN_ID;
        $role = 'admin';
    }

    $user->name = $name;
    $user->email = $email;
    $user->password = password_hash($password, PASSWORD_DEFAULT);
    $user->role = $role;
    $user->save();

    $label = $user->getAuthId() === Auth::SUPERADMIN_ID ? 'superadmin' : $role;
    echo "Saved $email ($label)\n";
};

$argument = $argv[1] ?? null;

if ($argument === '--demo') {
    // These accounts get printed passwords: never on a production site.
    if (!filter_var(Env::get('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN)) {
        $fail('--demo only works with APP_DEBUG=true.');
    }

    foreach (['admin' => 'admin', 'user' => Auth::ROLE_AUTHENTICATED] as $name => $role) {
        $email = "$name@example.test";
        $password = bin2hex(random_bytes(8));
        // Running it again resets the passwords of the demo accounts.
        $user = User::query()->where('email', $email)->first() ?? new User();
        $save($user, "Demo $name", $email, $password, $role);
        echo "  password: $password\n";
    }
    exit(0);
}

$isFirst = !User::query()->whereKey(Auth::SUPERADMIN_ID)->exists();
$role = $argument ?? Auth::ROLE_AUTHENTICATED;

if (!$isFirst && !array_key_exists($role, $roles)) {
    $fail("Unknown role \"$role\". Roles are defined in config/auth.php.");
}

// Check this before reading: doing it afterwards can drop piped input.
$isTerminal = stream_isatty(STDIN);

$ask = static function (string $question, bool $hidden = false) use ($isTerminal): string {
    echo $question . ': ';
    $hide = $hidden && DIRECTORY_SEPARATOR === '/' && $isTerminal;
    if ($hide) {
        shell_exec('stty -echo');
    }
    $answer = fgets(STDIN);
    if ($hide) {
        shell_exec('stty echo');
        echo "\n";
    }

    return rtrim((string) $answer, "\r\n");
};

if ($isFirst) {
    echo "No superadmin yet: creating user 1.\n";
}

$name = trim($ask('Name'));
$email = trim($ask('Email'));
$password = $ask('Password (8 to 72 characters)', true);

if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    $fail('A name and a valid email are required.');
}

if (strlen($password) < 8 || strlen($password) > 72) {
    $fail('The password must have 8 to 72 characters.');
}

if (User::query()->where('email', $email)->exists()) {
    $fail('This email address is already used.');
}

$save(new User(), $name, $email, $password, $role);
