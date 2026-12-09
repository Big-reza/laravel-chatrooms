{{-- Shared head: theme is applied before paint (light by default). Assets are plain files in /public, no build step.
     ?v=filemtime busts the browser cache on every edit, so a normal reload always shows the newest CSS/JS. --}}
<script>try { document.documentElement.dataset.theme = localStorage.getItem('theme') || 'light'; } catch (e) { document.documentElement.dataset.theme = 'light'; }</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/chatroom.css') }}?v={{ @filemtime(public_path('css/chatroom.css')) }}" data-navigate-track>
@foreach (['ui', 'chat-list', 'chat-composer'] as $script)
    <script src="{{ asset('js/chatroom/'.$script.'.js') }}?v={{ @filemtime(public_path('js/chatroom/'.$script.'.js')) }}" defer data-navigate-once></script>
@endforeach
