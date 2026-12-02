<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Filament\Admin\Resources\Invitations\InvitationResource;
use App\Filament\Admin\Resources\MediaServers\MediaServerResource;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\Invitation;
use App\Models\MediaServer;
use App\Models\ServerAccount;
use App\Models\User;
use App\Services\AccessManager;
use App\Services\Branding;
use App\Services\InvitationMaker;
use App\Services\SiteSettings;
use App\Services\Watching;
use App\Support\AdminRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StudioController
{
    public function member(Request $request): Response
    {
        /** @var User $member */
        $member = $request->user();
        if (Cache::add('clubarr:pending-check:'.$member->id, 1, 60)) {
            foreach ($member->serverAccounts()->with('mediaServer')->where('status', AccountStatus::Pending)->get() as $account) {
                app(AccessManager::class)->refreshPending($account);
            }
        }

        $hasAccess = $member->hasActiveAccess();
        $accounts = $member->serverAccounts()->with('mediaServer')->orderBy('id')->get()->map(
            fn (ServerAccount $account) => [
                'id' => $account->id,
                'name' => $account->mediaServer->name,
                'type' => $account->mediaServer->type->label(),
                'username' => $account->remote_username,
                'status' => $account->status->value,
                'label' => $account->status->label(),
                'watch' => $account->status === AccountStatus::Active && $account->mediaServer->is_enabled && $hasAccess
                    ? $account->mediaServer->watchUrl() : null,
            ],
        );

        return Inertia::render('MemberHome', $this->shell($member, 'home') + [
            'accounts' => $accounts,
            'expires' => $member->access_expires_at?->translatedFormat('j M Y'),
        ]);
    }

    public function overview(Request $request): Response
    {
        /** @var User $admin */
        $admin = $request->user();
        $servers = AdminRole::full($admin) ? MediaServer::query()->orderBy('name')->get()->map(fn (MediaServer $server) => [
            'id' => $server->id, 'name' => $server->name, 'type' => $server->type->label(),
            'state' => $this->serverState($server),
        ]) : null;

        return Inertia::render('AdminHome', $this->shell($admin, 'overview') + [
            'metrics' => [
                'members' => User::members()->whereNull('disabled_at')->count(),
                'invitations' => Invitation::usable()->count(),
                'pending' => ServerAccount::where('status', AccountStatus::Pending)->count(),
                'servers' => MediaServer::query()->where('is_enabled', true)->count(),
            ],
            'servers' => $servers,
            'watching' => Inertia::defer(fn () => array_slice(app(Watching::class)->everyoneNow(), 0, 12)),
        ]);
    }

    public function members(Request $request): Response
    {
        abort_unless(UserResource::canViewAny(), 403);
        /** @var User $admin */
        $admin = $request->user();
        $search = mb_substr($request->string('search')->trim()->value(), 0, 100);
        $members = User::query()->members()->orderBy('name')->orderBy('id');
        if ($search !== '') {
            $members->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'));
        }

        return Inertia::render('Directory', $this->shell($admin, 'members') + [
            'title' => 'Members', 'search' => $search, 'placeholder' => 'Name or email', 'stateLabel' => 'Status',
            'createUrl' => UserResource::canCreate() ? UserResource::getUrl('create', panel: 'admin') : null,
            'createLabel' => 'New member',
            'records' => $members->paginate(20)->withQueryString()->through(fn (User $member) => [
                'id' => $member->id, 'name' => $member->name, 'detail' => $member->email,
                'state' => $member->disabled_at !== null ? 'Disabled' : ($member->hasAccessExpired() ? 'Access expired' : 'Enabled'),
                'good' => $member->disabled_at === null && ! $member->hasAccessExpired(),
                'manage' => UserResource::canView($member) ? UserResource::getUrl('view', ['record' => $member], panel: 'admin') : null,
            ]),
        ]);
    }

    public function servers(Request $request): Response
    {
        /** @var User $admin */
        $admin = $request->user();
        abort_unless(AdminRole::full($admin) && MediaServerResource::canViewAny(), 403);
        $search = mb_substr($request->string('search')->trim()->value(), 0, 100);
        $servers = MediaServer::query()->orderBy('name')->orderBy('id');
        if ($search !== '') {
            $servers->where('name', 'like', '%'.$search.'%');
        }

        return Inertia::render('Directory', $this->shell($admin, 'servers') + [
            'title' => 'Media servers', 'search' => $search, 'placeholder' => 'Server name', 'stateLabel' => 'Health',
            'createUrl' => MediaServerResource::canCreate() ? MediaServerResource::getUrl('create', panel: 'admin') : null,
            'createLabel' => 'New server',
            'records' => $servers->paginate(20)->withQueryString()->through(fn (MediaServer $server) => [
                'id' => $server->id, 'name' => $server->name, 'detail' => $server->type->label(),
                'state' => $this->serverState($server),
                'good' => $server->is_enabled && $server->last_checked_at !== null && $server->last_error === null,
                'manage' => MediaServerResource::canEdit($server) ? MediaServerResource::getUrl('edit', ['record' => $server], panel: 'admin') : null,
            ]),
        ]);
    }

    public function invitations(Request $request): Response
    {
        abort_unless(InvitationResource::canViewAny(), 403);
        /** @var User $admin */
        $admin = $request->user();
        $search = mb_substr($request->string('search')->trim()->value(), 0, 100);
        $invitations = Invitation::query()->with('mediaServers')->where('is_template', false)->latest('id');
        if ($search !== '') {
            $invitations->where(fn ($query) => $query->where('label', 'like', '%'.$search.'%')
                ->orWhereHas('mediaServers', fn ($servers) => $servers->where('name', 'like', '%'.$search.'%')));
        }

        return Inertia::render('Invitations', $this->shell($admin, 'invitations') + [
            'search' => $search,
            'invitations' => $invitations->paginate(15)->withQueryString()->through(fn (Invitation $invite) => [
                'id' => $invite->id, 'name' => $invite->label ?: __('Invitation #:id', ['id' => $invite->id]),
                'servers' => $invite->mediaServers->pluck('name'),
                'expiry' => $invite->expires_at?->translatedFormat('j M Y, H:i'),
                'uses' => $invite->uses, 'limit' => $invite->max_uses,
                'problem' => $invite->problem(),
                'edit' => InvitationResource::canEdit($invite) ? InvitationResource::getUrl('edit', ['record' => $invite], panel: 'admin') : null,
            ]),
            'createUrl' => InvitationResource::canCreate() ? route('filament.admin.studio.invitations.store') : null,
            'mediaServers' => fn () => InvitationResource::canCreate()
                ? MediaServer::query()->where('is_enabled', true)->with('libraries')->orderBy('name')->get()->map(fn (MediaServer $server) => [
                    'id' => $server->id, 'name' => $server->name, 'type' => $server->type->label(),
                    'libraries' => $server->libraries->map(fn ($library) => ['id' => $library->id, 'name' => $library->name]),
                ]) : [],
        ]);
    }

    public function storeInvitation(Request $request, InvitationMaker $maker): RedirectResponse
    {
        abort_unless(InvitationResource::canCreate(), 403);
        /** @var User $admin */
        $admin = $request->user();
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:120'],
            'server' => ['required', 'integer', Rule::exists('media_servers', 'id')->where('is_enabled', true)],
            'libraries' => ['array', 'max:150'],
            'libraries.*' => ['integer', 'distinct'],
            'expires' => ['required', 'integer', 'min:1', 'max:365'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'access_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ]);

        /** @var MediaServer $server */
        $server = MediaServer::query()->where('is_enabled', true)->findOrFail($data['server']);
        $selected = $data['libraries'] ?? [];
        $libraries = $server->libraries()->whereKey($selected)->pluck('external_id')->all();
        if (count($selected) !== count($libraries)) {
            throw ValidationException::withMessages(['libraries' => __('Choose libraries from the selected server.')]);
        }

        [, $code] = $maker->create(
            ['label' => $data['label'] ?? null, 'expires_at' => now()->addDays($data['expires']),
                'max_uses' => $data['max_uses'] ?? null, 'access_days' => $data['access_days'] ?? null],
            [$server->id => ['library_ids' => $libraries === [] ? null : json_encode($libraries, JSON_THROW_ON_ERROR)]],
            $admin,
        );

        return to_route('filament.admin.studio.invitations')->with('clubarr.studio.invitation', InvitationMaker::link($code));
    }

    private function serverState(MediaServer $server): string
    {
        return match (true) {
            ! $server->is_enabled => 'Disabled',
            $server->last_checked_at === null => 'Awaiting check',
            $server->last_error !== null => 'Needs attention',
            default => 'Online',
        };
    }

    private function shell(User $user, string $page): array
    {
        return [
            'site' => ['name' => (string) app(SiteSettings::class)->get('site_name'), 'logo' => Branding::logoUrl()],
            'viewer' => ['name' => $user->name, 'admin' => (bool) $user->is_admin],
            'current' => $page,
            'urls' => [
                'home' => route('filament.app.studio.home'),
                'overview' => $user->is_admin ? route('filament.admin.studio.overview') : null,
                'invitations' => $user->is_admin ? route('filament.admin.studio.invitations') : null,
                'members' => $user->is_admin ? route('filament.admin.studio.members') : null,
                'servers' => AdminRole::full($user) ? route('filament.admin.studio.servers') : null,
                'access' => url('/'),
                'stats' => route('filament.app.pages.my-stats'),
                'help' => route('filament.app.pages.help'),
                'account' => route('filament.app.auth.profile'),
                'admin' => url('/admin'),
                'logout' => route('filament.app.auth.logout'),
            ],
        ];
    }
}
