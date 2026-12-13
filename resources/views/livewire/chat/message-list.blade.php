{{-- Message list body with day separators. Needs: $messages, $route, $showSender. Optional: $canReply --}}
@php($previousDay = null)
@php($viewer = auth()->user())
@php($canDeleteOwn = $viewer->canDeleteMessage((int) $viewer->id))
@php($canDeleteOthers = $viewer->canDeleteMessage(0))
@forelse ($messages as $message)
    @php($day = $message->created_at->format('Y/m/d'))
    @if ($day !== $previousDay)
        <div class="day"><span>{{ $message->created_at->isToday() ? 'امروز' : $day }}</span></div>
        @php($previousDay = $day)
    @endif
    <div wire:key="message-{{ $message->id }}" id="msg-{{ $message->id }}" class="msg-row">
        @include('livewire.chat.message-bubble', ['message' => $message, 'route' => $route, 'mine' => (int) $message->sender_id === (int) auth()->id(), 'showSender' => $showSender, 'canReply' => $canReply ?? false, 'canDelete' => (int) $message->sender_id === (int) $viewer->id ? $canDeleteOwn : $canDeleteOthers])
    </div>
@empty
    <div class="placeholder"><div class="placeholder-icon">✦</div><h2>اولین پیام را بفرست</h2><p>یک سلام شروع خوبی است.</p></div>
@endforelse
