<?php

namespace App\Http\Controllers;

use App\Models\ChannelMessage;
use App\Models\GroupMessage;
use App\Models\Message;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ChatMediaController
{
    public function direct(Message $message): Response
    {
        $user = auth()->user();
        abort_unless($user->can('chats.view-any') || $message->conversation->includes((int) $user->id), 404);

        return $this->file($message->attachment_path, $message->attachment_name, $message->attachment_mime);
    }

    public function group(GroupMessage $message): Response
    {
        abort_unless($message->group->canView(auth()->user()), 404);

        return $this->file($message->attachment_path, $message->attachment_name, $message->attachment_mime);
    }

    public function channel(ChannelMessage $message): Response
    {
        abort_unless($message->channel?->canView(auth()->user()), 404);

        return $this->file($message->attachment_path, $message->attachment_name, $message->attachment_mime);
    }

    /** Profile, group and channel pictures (public disk). Served here so no `storage:link` or APP_URL is needed. */
    public function avatar(string $file): Response
    {
        $path = 'avatars/'.basename($file);
        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, ['Cache-Control' => 'public, max-age=86400']);
    }

    private function file(?string $path, ?string $name, ?string $mime): Response
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $response = Storage::disk('local')->response($path, $name, ['Content-Type' => $mime ?: 'application/octet-stream']);
        $safeName = preg_replace('/[\r\n"]/', '', basename($name ?: basename($path)));
        $response->headers->set('Content-Disposition', 'inline; filename="'.addslashes($safeName ?: 'attachment').'"');

        return $response;
    }
}
