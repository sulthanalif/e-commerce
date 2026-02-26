<?php

namespace App\Dto\User;

readonly class UpdateUserDto
{

    public readonly string $name;
    public readonly string $email;
    public readonly string $password;
    public readonly string $role;

    public function __construct(
        public array $data
    ) {
        $this->name = $data['name'];
        $this->email = $data['email'];
        $this->password = $data['password'] ?? '';
        $this->role = $data['role'];
    }
}