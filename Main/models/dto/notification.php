<?php

class NotificationDTO {
    public int $id;
    public int $userId;
    public ?int $complaintId;
    public string $message;
    public bool $isRead;
    public string $createdAt;

    public function __construct(array $data) {
        $this->id = $data['id'] ?? 0;
        $this->userId = $data['user_id'] ?? 0;
        $this->complaintId = $data['complaint_id'] ?? null;
        $this->message = $data['message'] ?? '';
        $this->isRead = isset($data['is_read']) ? (bool)$data['is_read'] : false;
        $this->createdAt = $data['created_at'] ?? '';
    }

    public function toArray(): array {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'complaint_id' => $this->complaintId,
            'message' => $this->message,
            'is_read' => $this->isRead,
            'created_at' => $this->createdAt,
        ];
    }
}
