<?php

namespace App\Http\Controllers;

use App\Models\AgentApplicationFile;
use App\Models\AgentConversationAttachment;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SecureAttachmentController extends Controller
{
    public function agentApplicationFile(AgentApplicationFile $file): BinaryFileResponse
    {
        abort_unless(Auth::guard('admin')->check(), 403);

        $path = toapp_public_path(getFilePath('agentApplication') . '/' . $file->file);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => $file->mime ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . addslashes($file->original_name ?: basename($path)) . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function agentChatAttachment(AgentConversationAttachment $attachment): BinaryFileResponse
    {
        abort_unless(request()->hasValidSignature(), 403);

        $path = toapp_public_path(getFilePath('agentChat') . '/' . $attachment->file);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => $attachment->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . addslashes($attachment->original_name ?: basename($path)) . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
