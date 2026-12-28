{{-- One message bubble. Needs: $message, $route (media route name), $mine, $showSender. Optional: $canDelete, $canReply --}}
@php
    $mime = (string) $message->attachment_mime;
    $label = fn ($m) => filled($m->body)
        ? \Illuminate\Support\Str::limit(\App\Support\ChatMarkup::plain($m->body), 90)
        : (str_starts_with((string) $m->attachment_mime, 'image/') ? '📷 عکس' : (str_starts_with((string) $m->attachment_mime, 'video/') ? '🎬 ویدیو' : '📎 پیوست'));
@endphp
<div class="msg {{ $mine ? 'out' : 'in' }}" data-msg-id="{{ $message->id }}">
    @if ($showSender && ! $mine)
        <span class="msg-sender"><x-avatar :user="$message->sender" size="xs" />{{ $message->sender->name }}</span>
    @endif

    @if ($message->reply_to_id)
        @if ($message->replyTo)
            <button type="button" class="msg-quote" data-jump="{{ $message->reply_to_id }}" title="رفتن به پیام اصلی">
                <b>{{ $message->replyTo->sender?->name }}</b>
                <span>{{ $label($message->replyTo) }}</span>
            </button>
        @else
            <div class="msg-quote msg-quote-gone"><span>پیام اصلی حذف شده است</span></div>
        @endif
    @endif

    @if ($message->attachment_path)
        @if (str_starts_with($mime, 'image/'))
            <a href="{{ route($route, $message) }}" target="_blank" rel="noopener"><img class="msg-media" src="{{ route($route, $message) }}" alt="{{ $message->attachment_name }}" loading="lazy" decoding="async"></a>
        @elseif (str_starts_with($mime, 'video/'))
            <video class="msg-media" controls preload="metadata" src="{{ route($route, $message) }}"></video>
        @else
            <a class="msg-file" href="{{ route($route, $message) }}">{{ $message->attachment_name }}</a>
        @endif
    @endif
    @if (filled($message->body))
        <div class="msg-body">
            @foreach (\App\Support\ChatMarkup::parts($message->body) as $part)
                @if ($part['type'] === 'code')
                    <div class="msg-code">
                        <div class="msg-code-head">
                            <span>کد</span>
                            <button type="button" class="msg-code-copy" data-copy-code aria-label="کپی کد" title="کپی کد">کپی</button>
                        </div>
                        <pre><code>{{ $part['text'] }}</code></pre>
                    </div>
                @else
                    <p class="msg-text">{{ $part['text'] }}</p>
                @endif
            @endforeach
        </div>
    @endif

    <div class="msg-foot">
        <time class="msg-time">{{ \App\Support\ChatTime::clock($message->created_at) }}</time>
        @if ($canReply ?? false)
            <button type="button" class="msg-act" data-reply="{{ $message->id }}" data-reply-name="{{ $mine ? 'خودت' : $message->sender->name }}" data-reply-text="{{ $label($message) }}" aria-label="پاسخ" title="پاسخ">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 14 4 9l5-5"/><path d="M20 20v-7a4 4 0 0 0-4-4H4"/></svg>
                <span>پاسخ</span>
            </button>
            @if (filled($message->body))
                <button type="button" class="msg-act" data-copy aria-label="کپی متن" title="کپی متن">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/></svg>
                </button>
            @endif
        @endif
        @if ($canDelete ?? false)
            <button type="button" class="msg-del" wire:click="deleteMessage({{ $message->id }})" wire:confirm="این پیام برای همه پاک شود؟" aria-label="حذف پیام" title="حذف پیام">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"/></svg>
                <span>حذف</span>
            </button>
        @endif
    </div>
</div>
