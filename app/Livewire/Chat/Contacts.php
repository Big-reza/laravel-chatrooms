<?php

namespace App\Livewire\Chat;

use Livewire\Component;

/** Home screen: menu on one side, empty state on the other. */
class Contacts extends Component
{
    public function render()
    {
        return view('livewire.chat.contacts')->layout('layouts.chat', ['title' => 'گفتگوها']);
    }
}
