<?php

namespace App\Livewire\Admin;

use App\Models\Conversation as ChatConversation;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/** Read-only transcript of one private conversation (newest page first). */
class Conversation extends Component
{
    use WithPagination;

    #[Locked]
    public int $conversationId;

    public function mount(ChatConversation $conversation): void
    {
        $this->conversationId = (int) $conversation->id;
    }

    public function paginationView(): string
    {
        return 'pagination.livewire';
    }

    public function render()
    {
        abort_unless(auth()->user()->can('chats.view-any'), 403);

        $conversation = ChatConversation::query()->with(['userOne:id,name', 'userTwo:id,name'])->findOrFail($this->conversationId);
        $page = $conversation->messages()->with(['sender:id,name,image', 'replyTo:id,sender_id,body,attachment_mime', 'replyTo.sender:id,name'])->latest('id')->paginate(50);

        return view('livewire.admin.conversation', [
            'conversation' => $conversation,
            'page' => $page,
            'messages' => $page->getCollection()->reverse()->values(),
        ])->layout('layouts.chat', ['title' => 'مشاهدهٔ گفتگو', 'back' => route('admin.chats')]);
    }
}
