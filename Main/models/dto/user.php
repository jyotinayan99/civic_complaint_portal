<?php
class UserDTO {
    public int $id;
    public string $username;
    public string $email;
    public string $role;

    public function __construct(array $data) {
        $this->id = $data['id'] ?? 0;
        $this->username = $data['username'] ?? '';
        $this->email = $data['email'] ?? '';
        $this->role = $data['role'] ?? '';
    }

    public function toArray(): array {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => $this->email,
            'role' => $this->role,
        ];
    }
}
