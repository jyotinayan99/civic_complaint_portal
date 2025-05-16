<?php

class ComplaintUpdateDTO {
    public int $id;
    public int $complaintId;
    public int $updatedBy;
    public string $status;
    public ?string $comment;
    public string $updatedAt;

    public function __construct(array $data) {
        $this->id = $data['id'] ?? 0;
        $this->complaintId = $data['complaint_id'] ?? 0;
        $this->updatedBy = $data['updated_by'] ?? 0;
        $this->status = $data['status'] ?? '';
        $this->comment = $data['comment'] ?? null;
        $this->updatedAt = $data['updated_at'] ?? '';
    }

    public function toArray(): array {
        return [
            'id' => $this->id,
            'complaint_id' => $this->complaintId,
            'updated_by' => $this->updatedBy,
            'status' => $this->status,
            'comment' => $this->comment,
            'updated_at' => $this->updatedAt,
        ];
    }
}
