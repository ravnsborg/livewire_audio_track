<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-svh bg-neutral-50 text-neutral-900 antialiased dark:bg-neutral-950 dark:text-neutral-100">
        <header class="border-b border-neutral-200 bg-white dark:border-neutral-800 dark:bg-neutral-900">
            <div class="mx-auto flex min-h-14 max-w-3xl items-center px-4 sm:px-6">
                <a href="{{ route('driver.deliveries') }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold">
                    {{ config('app.name', 'Laravel') }} <span class="ml-2 text-sm font-normal text-neutral-500 dark:text-neutral-400">Driver portal</span>
                </a>
            </div>
        </header>

        <main>
            {{ $slot }}
        </main>

        @persist('toast')
            <flux:toast.group position="top center">
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
