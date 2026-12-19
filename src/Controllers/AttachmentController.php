<?php
declare(strict_types=1);

namespace CivicPortal\Controllers;

use CivicPortal\Http\ComplaintAccess;
use CivicPortal\Repositories\ComplaintRepository;
use CivicPortal\Services\AttachmentStorage;
use RuntimeException;

final class AttachmentController
{
    public function __construct(
        private readonly ComplaintRepository $complaints,
        private readonly AttachmentStorage $attachments,
        private readonly ComplaintAccess $access,
    ) {
    }

    public function downloadAttachment(int $id): void
    {
        $attachment = $this->complaints->attachment($id);
        if ($attachment === null || !$this->access->canViewComplaint($attachment)) {
            throw new RuntimeException('Attachment not found or you are not authorised to view it.');
        }
        $path = $this->attachments->path((string) $attachment['stored_name']);
        if (!is_file($path)) {
            throw new RuntimeException('The attachment file is not available.');
        }
        header('Content-Type: ' . $attachment['mime_type']);
        header('Content-Length: ' . filesize($path));
        $downloadName = preg_replace('/[^A-Za-z0-9._ -]/', '_', basename((string) $attachment['original_name']));
        header('Content-Disposition: attachment; filename="' . ($downloadName ?: 'attachment') . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
    }
}
