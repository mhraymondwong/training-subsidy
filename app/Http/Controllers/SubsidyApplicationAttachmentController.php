<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Models\SubsidyApplicationAttachment;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubsidyApplicationAttachmentController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function download(SubsidyApplicationAttachment $attachment): StreamedResponse
    {
        Gate::authorize('download', $attachment);
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        $this->auditLogService->log(auth()->user(), AuditAction::DOWNLOADED, $attachment, null, null, [
            'application_id' => $attachment->subsidy_application_id,
            'document_code' => $attachment->document_code,
        ]);

        return Storage::disk($attachment->disk)->download(
            $attachment->path,
            $attachment->original_name,
            ['Content-Type' => $attachment->mime_type],
        );
    }
}
