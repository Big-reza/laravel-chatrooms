<?php

namespace App\Support;

use App\Models\ChannelMessage;
use App\Models\ChatSetting;
use App\Models\Conversation;
use App\Models\GroupMessage;
use App\Models\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Timed wipe of every message. Needs no cron: it runs lazily the first time anyone
 * loads a chat after the deadline. A single atomic UPDATE makes sure it runs only once.
 */
class ChatPurge
{
    public static function runIfDue(): void
    {
        Access::healMessagePermissions();

        $settings = ChatSetting::current();
        if (! $settings->purge_enabled || ! $settings->purge_at || $settings->purge_at->isFuture()) {
            return;
        }

        $now = now();
        $every = (int) $settings->purge_every_hours;
        $next = null;
        if ($every > 0) {
            $step = $every * 3600;
            $elapsed = max(0, $now->getTimestamp() - $settings->purge_at->getTimestamp());
            $next = $settings->purge_at->addSeconds((intdiv($elapsed, $step) + 1) * $step);
        }

        $claimed = DB::table('chat_settings')
            ->where('id', $settings->id)
            ->where('purge_enabled', true)
            ->where('purge_at', $settings->purge_at->format('Y-m-d H:i:s'))
            ->update([
                'purge_enabled' => $next !== null,
                'purge_at' => $next?->format('Y-m-d H:i:s'),
                'updated_at' => $now->format('Y-m-d H:i:s'),
            ]);

        if ($claimed === 1) {
            self::purgeAll();
            $settings->refresh();
        }
    }

    /** Delete every direct, group and channel message (and their files), whoever wrote them. */
    public static function purgeAll(): void
    {
        foreach ([Message::class, GroupMessage::class, ChannelMessage::class] as $model) {
            $model::query()->whereNotNull('attachment_path')->chunkById(200, function ($rows): void {
                Storage::disk('local')->delete($rows->pluck('attachment_path')->all());
            });
            $model::query()->delete();
        }

        Conversation::query()->update(['last_message_at' => null]);

        self::wipeStoredFiles();
    }

    /**
     * Messages only know about the files that were actually sent. Everything else the chat left on
     * disk (files from before, messages deleted one by one, Livewire's temporary upload copies)
     * stays behind, so the purge also empties both folders completely.
     */
    private static function wipeStoredFiles(): void
    {
        $tmpDisk = config('livewire.temporary_file_upload.disk') ?: config('filesystems.default');
        $tmpDir = trim((string) (config('livewire.temporary_file_upload.directory') ?: 'livewire-tmp'), '/');

        foreach ([['local', 'chat-media'], [$tmpDisk, $tmpDir]] as [$disk, $directory]) {
            try {
                Storage::disk($disk)->deleteDirectory($directory);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
