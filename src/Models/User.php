<?php

declare(strict_types=1);

namespace App\Models;

use Bare\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string $role
 */
class User extends Model implements Authenticatable
{
    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
    ];

    public function getAuthId(): int
    {
        return (int) $this->getKey();
    }

    public function getRole(): string
    {
        return (string) $this->role;
    }

    public function getPasswordHash(): string
    {
        return (string) $this->password;
    }
}
