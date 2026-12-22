<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        <link rel="stylesheet" href="{{ asset('css/styles.css') }}">
        <link rel="stylesheet" href="{{ asset('css/components/dashboard.css') }}">
        <link rel="stylesheet" href="{{ asset('css/components/sidebar.css') }}">
        <link rel="stylesheet" href="{{ asset('css/components/vehicles.css') }}">
        <link rel="stylesheet" href="{{ asset('css/components/dark-mode.css') }}?v={{ filemtime(public_path('css/components/dark-mode.css')) }}">
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800 app-page">
        <flux:sidebar sticky stashable class="app-sidebar border-r border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

            <a href="{{ route('dashboard') }}" class="app-brand-link" wire:navigate aria-label="MeuMotor — painel">
                <x-app-logo />
            </a>

            <flux:navlist variant="outline">
                <flux:navlist.group heading="Meu espaço" class="app-sidebar__navigation-group grid">
                    <flux:navlist.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>Painel</flux:navlist.item>
                    <flux:navlist.item icon="wrench-screwdriver" :href="route('vehicles.index')" :current="request()->routeIs('vehicles.*')" wire:navigate>Garagem</flux:navlist.item>
                    <flux:navlist.item icon="receipt-percent" :href="route('expenses.index')" :current="request()->routeIs('expenses.*')" wire:navigate>Despesas</flux:navlist.item>
                    <flux:navlist.item icon="bell" :href="route('maintenance-reminders.index')" :current="request()->routeIs('maintenance-reminders.*') || request()->routeIs('vehicles.maintenance-reminders.*')" wire:navigate>Lembretes</flux:navlist.item>
                </flux:navlist.group>
            </flux:navlist>

            <flux:spacer />

            <!-- Desktop User Menu -->
            <flux:dropdown position="bottom" align="start">
                <flux:profile
                    :name="auth()->user()->name"
                    :initials="auth()->user()->initials()"
                    :avatar="auth()->user()->avatar_path ? route('profile.avatar') : null"
                    icon-trailing="chevrons-up-down"
                />

                <flux:menu
                    class="app-user-menu w-[220px]"
                    x-bind:style="document.documentElement.classList.contains('dark') ? 'background-color: #242020 !important; color: #f2eeee' : ''"
                >
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span
                                        class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                    >
                                        @if (auth()->user()->avatar_path)
                                            <img class="h-full w-full object-cover" src="{{ route('profile.avatar') }}" alt="">
                                        @else
                                            {{ auth()->user()->initials() }}
                                        @endif
                                    </span>
                                </span>

                                <div class="grid flex-1 text-left text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item href="{{ route('settings.profile') }}" icon="cog" wire:navigate>Configurações</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                            Sair
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="app-mobile-header lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    :avatar="auth()->user()->avatar_path ? route('profile.avatar') : null"
                    icon-trailing="chevron-down"
                />

                <flux:menu
                    class="app-user-menu"
                    x-bind:style="document.documentElement.classList.contains('dark') ? 'background-color: #242020 !important; color: #f2eeee' : ''"
                >
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span
                                        class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                    >
                                        @if (auth()->user()->avatar_path)
                                            <img class="h-full w-full object-cover" src="{{ route('profile.avatar') }}" alt="">
                                        @else
                                            {{ auth()->user()->initials() }}
                                        @endif
                                    </span>
                                </span>

                                <div class="grid flex-1 text-left text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item href="{{ route('settings.profile') }}" icon="cog" wire:navigate>Configurações</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                            Sair
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @fluxScripts
        <script src="{{ asset('js/scripts.js') }}" defer></script>
        <script type="module" src="{{ asset('js/components/dashboard.js') }}"></script>
        <script type="module" src="{{ asset('js/components/expenses.js') }}?v={{ filemtime(public_path('js/components/expenses.js')) }}"></script>
        <script type="module" src="{{ asset('js/components/odometer.js') }}?v={{ filemtime(public_path('js/components/odometer.js')) }}"></script>
    </body>
</html>
