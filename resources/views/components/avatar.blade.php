@props(['user' => null, 'name' => null, 'size' => 'md', 'group' => false, 'photo' => null])
@php
    // Users always get a picture: their own photo, or public/images/Default-Pic.svg.
    // Groups show their picture ($photo) or the first letter of their name.
    $url = $user ? $user->avatarUrl() : $photo;
    $letter = \Illuminate\Support\Str::of($name ?? '')->substr(0, 1)->toString();
@endphp
<span {{ $attributes->class(['avatar', 'avatar-'.$size, 'avatar-group' => $group, 'avatar-default' => $user && ! $user->hasAvatar()]) }} aria-hidden="true">
    @if ($url)<img src="{{ $url }}" alt="" loading="lazy" decoding="async">@else{{ $letter }}@endif
</span>
