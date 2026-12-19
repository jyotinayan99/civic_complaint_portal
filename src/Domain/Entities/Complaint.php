<?php
declare(strict_types=1);

namespace CivicPortal\Domain\Entities;

use CivicPortal\Domain\Enums\ComplaintStatus;

final readonly class Complaint
{
    public function __construct(
        public int $id,
        public string $reference,
        public ComplaintStatus $status,
        public ?string $trackingTokenHash,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            $row['reference'],
            ComplaintStatus::from($row['status']),
            $row['tracking_token_hash'],
        );
    }
}
