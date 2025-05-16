<?php
class UserDBO {
    public int $id;
    public string $username;
    public string $email;
    public string $password_hash;
    public string $role;
    public string $created_at;

    public function __construct(array $data) {
        $this->id = $data['id'] ?? 0;
        $this->username = $data['username'] ?? '';
        $this->email = $data['email'] ?? '';
        $this->password_hash = $data['password_hash'] ?? '';
        $this->role = $data['role'] ?? '';
        $this->created_at = $data['created_at'] ?? '';
    }

    public function toDTO(): UserDTO {
        return new UserDTO([
            'id' => $this->id,
            'username' => $this->username,
            'email' => $this->email,
            'role' => $this->role,
        ]);
    }
}
