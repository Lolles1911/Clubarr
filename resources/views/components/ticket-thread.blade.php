@props(['ticket', 'staffName' => null])
{{-- A ticket's messages, oldest first. Everything is plain text (escaped). Ours on one side, theirs on the other. --}}
<div style="display:flex;flex-direction:column;gap:.6rem">
    @foreach ($ticket->messages as $message)
        <div style="max-width:min(100%,38rem);{{ $message->from_staff ? 'align-self:flex-start;background:color-mix(in oklab,var(--primary-500) 14%,transparent);border:1px solid color-mix(in oklab,var(--primary-500) 35%,transparent)' : 'align-self:flex-end;background:rgba(127,127,127,.12);border:1px solid rgba(127,127,127,.2)' }};border-radius:.9rem;padding:.6rem .85rem">
            <div style="font-size:.75rem;opacity:.7;margin-bottom:.2rem">
                {{ $message->from_staff ? ($staffName ?? ($message->author->name ?? __('Us'))) : $ticket->who() }} · {{ $message->created_at?->translatedFormat(__('j M, H:i')) }}@if ($message->via === 'mail') · {{ __('by mail') }}@endif
            </div>
            <div style="font-size:.9rem;line-height:1.55;overflow-wrap:anywhere">{!! nl2br(e($message->body)) !!}</div>
        </div>
    @endforeach
</div>
