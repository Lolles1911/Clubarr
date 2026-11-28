@props(['type', 'id', 'reactions'])
{{-- Emoji reactions: how many, and the viewer's own lit up. Never who. --}}
<div style="display:flex;flex-wrap:wrap;gap:.35rem;margin-top:.6rem">
    @foreach (\App\Services\Club::EMOJIS as $emoji)
        @php($r = $reactions[$emoji] ?? ['count' => 0, 'mine' => false])
        <button type="button" wire:click="react('{{ $type }}', {{ (int) $id }}, '{{ $emoji }}')"
            style="display:inline-flex;align-items:center;gap:.3rem;padding:.15rem .55rem;border-radius:999px;font-size:.85rem;line-height:1.6;cursor:pointer;
                border:1px solid {{ $r['mine'] ? 'var(--primary-500)' : 'rgba(127,127,127,.3)' }};background:{{ $r['mine'] ? 'color-mix(in oklab,var(--primary-500) 22%,transparent)' : 'transparent' }};
                opacity:{{ $r['count'] > 0 || $r['mine'] ? '1' : '.55' }}"
            aria-pressed="{{ $r['mine'] ? 'true' : 'false' }}">
            <span>{{ $emoji }}</span>@if ($r['count'] > 0)<span style="font-weight:600">{{ $r['count'] }}</span>@endif
        </button>
    @endforeach
</div>
