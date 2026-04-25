<?php

use App\Support\AdminNavigation;
use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component {
    /**
     * @var array<int, array<string, mixed>>
     */
    public array $modules = [];

    public string $defaultModuleKey = 'dashboard';

    public string $profileDisplayName = '';

    public string $profileEmail = '';

    public string $profileIdentityLabel = 'Pengguna';

    public ?string $profileAvatarUrl = null;

    public string $profileAvatarInitials = 'U';

    public function mount(): void
    {
        $user = auth()->user()->loadMissing('profileable', 'roles');

        $this->modules = AdminNavigation::modules($user, request()->route()?->getName());
        $this->defaultModuleKey = AdminNavigation::initialModuleKey($this->modules);
        $this->profileDisplayName = $user->displayName();
        $this->profileEmail = $user->email;
        $this->profileIdentityLabel =
            $user->identityType()?->label() ??
            ($user->roles->first()?->name
                ? str($user->roles->first()->name)
                    ->headline()
                    ->value()
                : 'Pengguna');
        $this->profileAvatarUrl = $user->avatarUrl();
        $this->profileAvatarInitials = $user->avatarInitials();
    }

    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect(route('login'), navigate: true);
    }
}; ?>

<div x-data="{ mobileOpen: false, activeModule: null, currentModule: @js($defaultModuleKey), profileMenuOpen: false, displayName: @js($profileDisplayName) }" x-on:keydown.escape.window="activeModule = null; profileMenuOpen = false"
    x-on:profile-updated.window="displayName = $event.detail.name">
    <div
        class="fixed inset-x-0 top-0 z-40 flex h-16 items-center justify-between border-b border-slate-200 bg-white/90 px-4 backdrop-blur lg:hidden">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3" wire:navigate
            @click="activeModule = null; profileMenuOpen = false; mobileOpen = false">
            <span
                class="inline-flex h-10 w-10 items-center justify-center rounded-2xl bg-emerald-600 text-sm font-semibold text-white shadow-sm">C</span>
        </a>

        <button type="button"
            @click="mobileOpen = ! mobileOpen; if (! mobileOpen) { activeModule = null; profileMenuOpen = false; }"
            class="inline-flex h-11 w-11 items-center justify-center rounded-2xl border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:border-emerald-200 hover:text-emerald-700">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path :class="{ 'hidden': mobileOpen }" class="block" stroke-linecap="round"
                    d="M4 7h16M4 12h16M4 17h16" />
                <path :class="{ 'hidden': !mobileOpen }" class="hidden" stroke-linecap="round"
                    d="m6 6 12 12M18 6 6 18" />
            </svg>
        </button>
    </div>

    <div x-show="mobileOpen" x-cloak class="fixed inset-0 z-40 bg-slate-950/35 lg:hidden"
        @click="mobileOpen = false; activeModule = null; profileMenuOpen = false"></div>

    <div x-show="activeModule !== null" x-cloak class="fixed inset-0 z-40 hidden bg-slate-950/10 lg:block"
        @click="activeModule = null; profileMenuOpen = false"></div>

    <aside
        class="fixed inset-y-0 left-0 z-50 flex w-44 flex-col border-r border-slate-200 bg-[linear-gradient(180deg,_#f8fafc_0%,_#eff6f1_100%)] shadow-xl transition duration-300 lg:translate-x-0 lg:shadow-none"
        :class="mobileOpen ? 'translate-x-0' : '-translate-x-full'">
        <div class="border-b border-slate-200 px-4 pb-4 pt-5">
            <a href="{{ route('dashboard') }}" class="flex justify-center" wire:navigate
                @click="activeModule = null; profileMenuOpen = false">
                <span
                    class="inline-flex h-11 w-11 items-center justify-center rounded-3xl bg-emerald-600 text-sm font-semibold text-white shadow-sm">C</span>
            </a>
        </div>

        <div class="flex-1 overflow-y-auto px-4 py-5">
            <div>
                {{-- <p class="text-xs font-semibold uppercase tracking-[0.22em] text-slate-400">Modules</p> --}}
                <div class="mt-4 space-y-2.5">
                    @foreach ($modules as $module)
                        <button type="button"
                            @click="profileMenuOpen = false; activeModule = activeModule === '{{ $module['key'] }}' ? null : '{{ $module['key'] }}'"
                            class="mx-auto flex aspect-square w-24 flex-col items-center justify-center rounded-[1.6rem] border px-2 py-3.5 text-center transition"
                            :class="activeModule === '{{ $module['key'] }}' || currentModule === '{{ $module['key'] }}' ?
                                'border-emerald-300 bg-white text-emerald-700 shadow-sm' :
                                'border-transparent bg-white/70 text-slate-600 hover:border-slate-200 hover:bg-white'">
                            <x-admin.icon :name="$module['icon']" class="h-5 w-5" />
                            <span
                                class="mt-1.5 max-w-[4.75rem] text-[11px] font-semibold leading-4">{{ $module['label'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="border-t border-slate-200 bg-white/70 px-4 py-4">
            <div class="relative flex justify-center" @click.outside="profileMenuOpen = false">
                <button type="button" @click="activeModule = null; profileMenuOpen = ! profileMenuOpen"
                    class="group relative inline-flex items-center justify-center rounded-full border border-slate-200 bg-white p-1.5 shadow-sm transition hover:border-emerald-200 hover:shadow"
                    :class="profileMenuOpen ? 'border-emerald-300 ring-4 ring-emerald-100' : ''"
                    aria-label="Buka menu profil">
                    <x-admin.user-avatar :name="$profileDisplayName" :src="$profileAvatarUrl" :initials="$profileAvatarInitials"
                        class="h-12 w-12 rounded-full" text-class="text-base" />
                    <span
                        class="absolute bottom-1 right-1 h-3.5 w-3.5 rounded-full border-2 border-white bg-emerald-500"></span>
                </button>

                <div x-show="profileMenuOpen" x-cloak
                    class="absolute bottom-full left-1/2 z-10 mb-3 w-72 -translate-x-1/2 rounded-[1.75rem] border border-slate-200 bg-white p-4 shadow-2xl">
                    <div class="flex items-start gap-3 rounded-3xl border border-slate-200 bg-slate-50/90 p-4">
                        <x-admin.user-avatar :name="$profileDisplayName" :src="$profileAvatarUrl" :initials="$profileAvatarInitials"
                            class="h-14 w-14 rounded-full border border-white shadow-sm" text-class="text-lg" />

                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-semibold text-slate-900" x-text="displayName"></div>
                            <div class="mt-1 truncate text-xs text-slate-500">{{ $profileEmail }}</div>
                            <div
                                class="mt-3 inline-flex rounded-full bg-white px-3 py-1 text-[11px] font-medium text-slate-600 shadow-sm">
                                {{ $profileIdentityLabel }}
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 grid gap-2">
                        <a href="{{ route('profile') }}" wire:navigate
                            @click="profileMenuOpen = false; activeModule = null; mobileOpen = false"
                            class="inline-flex items-center justify-center rounded-2xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-emerald-200 hover:text-emerald-700">
                            Lihat Profil
                        </a>

                        <x-admin.loading-button type="button" target="logout" loading="Keluar..." variant="secondary"
                            wire:click="logout" class="w-full rounded-2xl">
                            Keluar
                        </x-admin.loading-button>
                    </div>
                </div>
            </div>
        </div>
    </aside>

    @foreach ($modules as $module)
        <section x-show="activeModule === '{{ $module['key'] }}'" x-cloak
            class="fixed inset-x-4 top-20 z-[60] max-h-[calc(100vh-6rem)] overflow-y-auto rounded-[2rem] border border-slate-200 bg-white/95 p-5 shadow-2xl backdrop-blur lg:inset-x-auto lg:bottom-6 lg:left-[12rem] lg:top-6 lg:w-[20rem]"
            @click.outside="activeModule = null">
            <div class="rounded-3xl border border-slate-200 bg-slate-50/80 p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <div
                            class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                            <x-admin.icon :name="$module['icon']" class="h-6 w-6" />
                        </div>
                        <h3 class="mt-4 text-lg font-semibold text-slate-900">{{ $module['label'] }}</h3>
                        <p class="mt-1 text-sm leading-6 text-slate-500">{{ $module['summary'] }}</p>
                    </div>
                    <button type="button" @click="activeModule = null"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-2xl border border-slate-200 bg-white text-slate-500 transition hover:border-slate-300 hover:text-slate-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8">
                            <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>

                <div
                    class="mt-4 inline-flex rounded-full bg-white px-3 py-1 text-xs font-medium text-slate-600 shadow-sm">
                    {{ count($module['features']) }} fitur
                </div>
            </div>

            <div class="mt-4 space-y-2">
                @foreach ($module['features'] as $feature)
                    @php
                        $children = $feature['children'] ?? [];
                    @endphp

                    @if ($children !== [])
                        @php
                            $featureRoutes = collect($children)
                                ->pluck('route')
                                ->filter();
                            $isFeatureActive = $featureRoutes->contains(function (string $routeName): bool {
                                $routeWildcard = str($routeName)->contains('.')
                                    ? str($routeName)->beforeLast('.')->append('.*')->value()
                                    : $routeName;

                                return request()->routeIs($routeName) || request()->routeIs($routeWildcard);
                            });
                        @endphp
                        <div x-data="{ open: @js($isFeatureActive) }"
                            class="rounded-2xl border {{ $isFeatureActive ? 'border-emerald-200 bg-emerald-50/60' : 'border-slate-200 bg-white' }}">
                            <button
                                type="button"
                                @click="open = ! open"
                                class="flex w-full items-center justify-between px-4 py-3 text-left text-sm"
                            >
                                <div>
                                    <div class="font-medium {{ $isFeatureActive ? 'text-emerald-800' : 'text-slate-700' }}">{{ $feature['label'] }}</div>
                                    <div class="mt-1 text-xs {{ $isFeatureActive ? 'text-emerald-700' : 'text-slate-400' }}">{{ count($children) }} submenu</div>
                                </div>

                                <svg
                                    class="h-4 w-4 transition {{ $isFeatureActive ? 'text-emerald-700' : 'text-slate-400' }}"
                                    :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 20 20"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 7 5 5 5-5" />
                                </svg>
                            </button>

                            <div x-show="open" x-cloak class="space-y-2 border-t border-slate-200/80 px-3 pb-3 pt-2">
                                @foreach ($children as $child)
                                    @if ($child['built'] && $child['route'])
                                        @php
                                            $childRoute = $child['route'];
                                            $childWildcard = str($childRoute)->contains('.')
                                                ? str($childRoute)->beforeLast('.')->append('.*')->value()
                                                : $childRoute;
                                            $isChildActive =
                                                request()->routeIs($childRoute) || request()->routeIs($childWildcard);
                                        @endphp
                                        <a href="{{ route($childRoute) }}" wire:navigate
                                            @click="activeModule = null; profileMenuOpen = false; mobileOpen = false"
                                            class="flex items-center justify-between rounded-2xl border px-4 py-3 text-sm transition {{ $isChildActive ? 'border-emerald-300 bg-white text-emerald-800' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50' }}">
                                            <span class="font-medium">{{ $child['label'] }}</span>
                                            <span class="text-xs text-slate-400">{{ $isChildActive ? 'Aktif' : 'Buka' }}</span>
                                        </a>
                                    @else
                                        <div
                                            class="flex items-center justify-between rounded-2xl border border-dashed border-slate-200 bg-slate-50/80 px-4 py-3 text-sm text-slate-500">
                                            <span>{{ $child['label'] }}</span>
                                            <span
                                                class="rounded-full bg-white px-2.5 py-1 text-[11px] font-medium text-slate-500 shadow-sm">Segera</span>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @elseif ($feature['built'] && $feature['route'])
                        @php
                            $featureRoute = $feature['route'];
                            $featureWildcard = str($featureRoute)->contains('.')
                                ? str($featureRoute)->beforeLast('.')->append('.*')->value()
                                : $featureRoute;
                            $isFeatureActive =
                                request()->routeIs($featureRoute) || request()->routeIs($featureWildcard);
                        @endphp
                        <a href="{{ route($featureRoute) }}" wire:navigate
                            @click="activeModule = null; profileMenuOpen = false; mobileOpen = false"
                            class="flex items-center justify-between rounded-2xl border px-4 py-3 text-sm transition {{ $isFeatureActive ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50' }}">
                            <span class="font-medium">{{ $feature['label'] }}</span>
                            <span class="text-xs text-slate-400">{{ $isFeatureActive ? 'Aktif' : 'Buka' }}</span>
                        </a>
                    @else
                        <div
                            class="flex items-center justify-between rounded-2xl border border-dashed border-slate-200 bg-slate-50/80 px-4 py-3 text-sm text-slate-500">
                            <span>{{ $feature['label'] }}</span>
                            <span
                                class="rounded-full bg-white px-2.5 py-1 text-[11px] font-medium text-slate-500 shadow-sm">Segera</span>
                        </div>
                    @endif
                @endforeach
            </div>
        </section>
    @endforeach
</div>
