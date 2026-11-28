<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Maintenance;
use App\Models\User;
use App\Models\Wish;
use Carbon\CarbonInterface;
use Throwable;

/**
 * "In the club" on a member's page: what happened lately. Never who
 * watched what, and no other member's name: wishes, messages to them,
 * maintenance on their servers, and counts.
 */
class ActivityFeed
{
    /** @return list<array{icon: string, text: string, when: CarbonInterface|null}> newest first, at most 8 */
    public function for(User $member): array
    {
        $servers = $member->serverAccounts()->pluck('media_server_id')->all();
        $items = [];
        $week = now()->subWeek();

        if (Wishes::enabled()) {
            foreach (Wish::where('status', 'added')->where('decided_at', '>', now()->subDays(14))->latest('decided_at')->limit(4)->get() as $wish) {
                $items[] = ['icon' => 'heroicon-o-star', 'text' => __(':title was wished for and is on the server now', ['title' => $wish->title]), 'when' => $wish->decided_at];
            }
            foreach (Wish::where('status', 'open')->where('created_at', '>', $week)->latest()->limit(3)->get() as $wish) {
                $items[] = ['icon' => 'heroicon-o-hand-thumb-up', 'text' => trans_choice('New wish: :title (:count vote)|New wish: :title (:count votes)', $wish->votes, ['title' => $wish->title]), 'when' => $wish->created_at];
            }
        }
        foreach (Announcement::whereNotNull('sent_at')->where('sent_at', '>', now()->subDays(14))
            ->where(fn ($q) => $q->whereNull('media_server_id')->orWhereIn('media_server_id', $servers))->latest('sent_at')->limit(3)->get() as $message) {
            $items[] = ['icon' => 'heroicon-o-megaphone', 'text' => __('Message: :title', ['title' => $message->title]), 'when' => $message->sent_at];
        }
        foreach (Maintenance::upcoming()->filter(fn (Maintenance $m) => $m->media_server_id === null || in_array($m->media_server_id, $servers, true)) as $planned) {
            $items[] = ['icon' => 'heroicon-o-wrench-screwdriver', 'text' => __('Planned maintenance: :when', ['when' => $planned->describe()]), 'when' => $planned->created_at];
        }
        try {
            $new = count(app(NewOnServers::class)->addedSince($member, $week));
        } catch (Throwable) {
            $new = 0;
        }
        if ($new > 0) {
            $items[] = ['icon' => 'heroicon-o-film', 'text' => trans_choice(':count new title on your servers this week|:count new titles on your servers this week', $new), 'when' => null];
        }
        $joined = User::members()->where('created_at', '>', $week)->where('id', '!=', $member->id)->count();
        if ($joined > 0) {
            $items[] = ['icon' => 'heroicon-o-user-plus', 'text' => trans_choice(':count new member this week|:count new members this week', $joined), 'when' => null];
        }

        usort($items, fn ($a, $b) => ($b['when']?->getTimestamp() ?? PHP_INT_MAX) <=> ($a['when']?->getTimestamp() ?? PHP_INT_MAX));

        return array_map(fn (array $i) => ['icon' => $i['icon'], 'text' => (string) $i['text'], 'when' => $i['when']], array_slice($items, 0, 8));
    }
}
