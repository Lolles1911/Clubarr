<x-filament-panels::page>
    <x-filament::section>
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1rem">
            <p style="font-size:.95rem">{{ __('Missing a film or series? Wish for it, and vote for what others wished for. The most wanted are added first.') }}</p>
            {{ $this->wishAction }}
        </div>
    </x-filament::section>

    @php($mine = $this->myVotes())
    @forelse ($this->open() as $wish)
        <x-filament::section compact>
            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem">
                <div style="min-width:0">
                    <div style="font-weight:600;overflow-wrap:anywhere">{{ $wish->title }}</div>
                    @if (filled($wish->note))
                        <div style="font-size:.85rem;opacity:.75;overflow-wrap:anywhere">{{ $wish->note }}</div>
                    @endif
                </div>
                <div style="display:flex;align-items:center;gap:.75rem">
                    <x-filament::badge color="{{ in_array($wish->id, $mine, true) ? 'primary' : 'gray' }}">{{ trans_choice(':count vote|:count votes', $wish->votes) }}</x-filament::badge>
                    {{ ($this->voteAction)(['wish' => $wish->id]) }}
                </div>
            </div>
        </x-filament::section>
    @empty
        <x-filament::section><p style="opacity:.75">{{ __('No wishes yet. Be the first!') }}</p></x-filament::section>
    @endforelse

    @php($decided = $this->decided())
    @if ($decided->isNotEmpty())
        <h2 style="font-size:1.1rem;font-weight:600;margin-top:.5rem">{{ __('Lately') }}</h2>
        @foreach ($decided as $wish)
            <x-filament::section compact>
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem">
                    <div style="min-width:0">
                        <div style="font-weight:600;overflow-wrap:anywhere">{{ $wish->title }}</div>
                        @if (filled($wish->answer))
                            <div style="font-size:.85rem;opacity:.75;overflow-wrap:anywhere">{{ $wish->answer }}</div>
                        @endif
                    </div>
                    <x-filament::badge :color="$wish->status === 'added' ? 'success' : 'gray'">{{ \App\Models\Wish::statuses()[$wish->status] }}</x-filament::badge>
                </div>
            </x-filament::section>
        @endforeach
    @endif

    <x-filament-actions::modals />
</x-filament-panels::page>
