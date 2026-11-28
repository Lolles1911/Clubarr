<x-filament-panels::page>
    <x-filament::section>
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1rem">
            <p style="font-size:.95rem">
                @if ($this->canWrite())
                    {{ __('What is happening in the club. Write a hello, a film tip or a question, and react to what others share.') }}
                @else
                    {{ __('What is happening in the club.') }}
                @endif
            </p>
            {{ $this->writeAction }}
        </div>
    </x-filament::section>

    @php($votes = $this->myVotes())
    @php($me = $this->member())
    @forelse ($this->timeline() as $entry)
        @if ($entry['type'] === 'post')
            @php($post = $entry['post'])
            <x-filament::section compact id="post-{{ $post->id }}">
                <div style="display:flex;justify-content:space-between;gap:.75rem;align-items:baseline;flex-wrap:wrap">
                    <span style="font-weight:600">{{ $post->author->name ?? __('Someone who left') }}
                        @if ($post->author?->is_admin)<x-filament::badge size="sm" color="primary" style="display:inline-flex;margin-left:.35rem">{{ __('Admin') }}</x-filament::badge>@endif
                    </span>
                    <span style="opacity:.55;font-size:.8rem">{{ $post->created_at?->diffForHumans() }}</span>
                </div>
                <div style="margin-top:.4rem;overflow-wrap:anywhere;line-height:1.55">{!! nl2br(e($post->body)) !!}</div>
                <x-club-reactions type="post" :id="$post->id" :reactions="$this->reactionsOn('post', $post->id)" />
                @if ($post->comments->isNotEmpty())
                    <div style="margin-top:.75rem;padding-left:.9rem;border-left:2px solid rgba(127,127,127,.25);display:flex;flex-direction:column;gap:.55rem">
                        @foreach ($post->comments as $comment)
                            <div style="font-size:.9rem">
                                <span style="font-weight:600">{{ $comment->author->name ?? __('Someone who left') }}</span>
                                <span style="opacity:.5;font-size:.78rem;margin-left:.35rem">{{ $comment->created_at?->diffForHumans(short: true) }}</span>
                                <div style="overflow-wrap:anywhere">{!! nl2br(e($comment->body)) !!}</div>
                                <div style="display:flex;gap:.9rem">
                                    @if ($comment->user_id === $me->id || $me->is_admin) {{ ($this->deletePostAction)(['post' => $comment->id]) }} @endif
                                    @if ($comment->user_id !== $me->id) {{ ($this->reportAction)(['post' => $comment->id]) }} @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
                <div style="display:flex;gap:1rem;margin-top:.6rem;flex-wrap:wrap">
                    {{ ($this->commentAction)(['post' => $post->id]) }}
                    @if ($post->user_id === $me->id || $me->is_admin) {{ ($this->deletePostAction)(['post' => $post->id]) }} @endif
                    @if ($post->user_id !== $me->id) {{ ($this->reportAction)(['post' => $post->id]) }} @endif
                </div>
            </x-filament::section>
        @else
            @php($item = $entry['item'])
            <x-filament::section compact id="{{ $item['kind'] === 'message' ? 'message-'.$item['id'] : '' }}">
                <div style="display:flex;gap:.6rem;align-items:flex-start">
                    <x-filament::icon :icon="$item['icon']" style="width:1.2rem;height:1.2rem;flex:none;margin-top:.15rem;color:var(--primary-500)" />
                    <div style="flex:1;min-width:0">
                        <div style="display:flex;justify-content:space-between;gap:.75rem;flex-wrap:wrap">
                            @if ($item['url'] && $item['kind'] !== 'message')
                                <a href="{{ $item['url'] }}" style="font-weight:600;overflow-wrap:anywhere">{{ $item['text'] }}</a>
                            @else
                                <span style="font-weight:600;overflow-wrap:anywhere">{{ $item['text'] }}</span>
                            @endif
                            @if ($item['when'])<span style="opacity:.55;font-size:.8rem">{{ $item['when']->diffForHumans() }}</span>@endif
                        </div>
                        @if ($item['kind'] === 'message' && filled($item['body']))
                            <div style="margin-top:.35rem;font-size:.92rem;overflow-wrap:anywhere;opacity:.9">{!! nl2br(e($item['body'])) !!}</div>
                        @endif
                        @if ($item['kind'] === 'wish_new')
                            <div style="margin-top:.5rem">
                                <x-filament::button size="xs" :color="in_array($item['id'], $votes, true) ? 'gray' : 'primary'" wire:click="vote({{ (int) $item['id'] }})"
                                    :icon="in_array($item['id'], $votes, true) ? 'heroicon-m-x-mark' : 'heroicon-m-hand-thumb-up'">
                                    {{ in_array($item['id'], $votes, true) ? __('Take back my vote') : __('Me too') }}
                                </x-filament::button>
                            </div>
                        @endif
                        @if ($item['kind'] === 'message')
                            <x-club-reactions type="message" :id="$item['id']" :reactions="$this->reactionsOn('message', (int) $item['id'])" />
                        @elseif ($item['kind'] === 'wish_added')
                            <x-club-reactions type="wish" :id="$item['id']" :reactions="$this->reactionsOn('wish', (int) $item['id'])" />
                        @endif
                    </div>
                </div>
            </x-filament::section>
        @endif
    @empty
        <x-filament::section><p style="opacity:.75">{{ __('Nothing yet. Be the first to write something!') }}</p></x-filament::section>
    @endforelse

    <x-filament-actions::modals />
</x-filament-panels::page>
