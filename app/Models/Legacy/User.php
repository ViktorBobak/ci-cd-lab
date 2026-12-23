<?php

declare(strict_types=1);

namespace App\Models\Legacy;

use App\Models\AbstractEntity;

final class User extends AbstractEntity
{
    public function __construct(
        string $id,
        string $createdAt,
        private string $name,
        private string $email,
        private string $role,
    ) {
        parent::__construct($id, $createdAt);
    }

    public function getDetails(): string
    {
        return sprintf(
            'Користувач #%s %s (%s), роль: %s, створено: %s',
            $this->id,
            $this->name,
            $this->email,
            $this->role,
            $this->createdAt,
        );
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getRole(): string
    {
        return $this->role;
    }
}
