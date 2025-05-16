<?php

class AssignmentDBO {
    public int $id;
    public int $complaintId;
    public int $engineerId;
    public string $assignedAt;

    public function __construct(array $data) {
        $this->id = $data['id'] ?? 0;
        $this->complaintId = $data['complaint_id'] ?? 0;
        $this->engineerId = $data['engineer_id'] ?? 0;
        $this->assignedAt = $data['assigned_at'] ?? '';
    }

    public function toArray(): array {
        return [
            'id' => $this->id,
            'complaint_id' => $this->complaintId,
            'engineer_id' => $this->engineerId,
            'assigned_at' => $this->assignedAt,
        ];
    }
}
