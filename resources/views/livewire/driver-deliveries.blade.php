<div class="mx-auto w-full max-w-3xl space-y-5 p-3 sm:space-y-6 sm:p-6">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-semibold text-neutral-900 dark:text-neutral-100 sm:text-2xl">Today’s deliveries</h1>
            <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">{{ now()->format('l, F j, Y') }}</p>
        </div>
        <button type="button" wire:click="logout" class="inline-flex min-h-11 w-full items-center justify-center rounded-md border border-neutral-300 px-4 py-2 text-sm font-medium dark:border-neutral-700 sm:w-auto">
            Log out
        </button>
    </header>

    @if (session('status'))
        <p role="status" class="rounded-md bg-green-50 p-3 text-sm text-green-800 dark:bg-green-950 dark:text-green-200">{{ session('status') }}</p>
    @endif

    @error('status')
        <p role="alert" class="rounded-md bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950 dark:text-red-200">{{ $message }}</p>
    @enderror

    <section class="space-y-3">
        @forelse ($dispatches as $dispatch)
            <details wire:key="driver-dispatch-{{ $dispatch->id }}" class="overflow-hidden rounded-xl border border-neutral-200 bg-white dark:border-neutral-700 dark:bg-neutral-900">
                <summary class="flex min-h-14 cursor-pointer flex-col items-start justify-center gap-2 p-4 text-neutral-900 dark:text-neutral-100 sm:flex-row sm:items-center sm:justify-between">
                    <span class="break-words font-semibold">{{ $dispatch->clientLocation->title }}</span>
                    <span class="flex w-full items-center justify-between gap-3 text-sm sm:w-auto sm:justify-end">
                        <span class="rounded-full bg-indigo-100 px-2.5 py-1 text-indigo-800 dark:bg-indigo-950 dark:text-indigo-200">
                            {{ $statuses[$dispatch->status] ?? $dispatch->status }}
                        </span>
                        <span>{{ $dispatch->delivery_datetime?->format('g:i A') }}</span>
                    </span>
                </summary>

                <div class="grid gap-4 border-t border-neutral-200 p-4 text-sm dark:border-neutral-700 sm:grid-cols-2">
                    <div class="min-w-0">
                        <h2 class="font-medium text-neutral-900 dark:text-neutral-100">Client location</h2>
                        <p class="mt-1 text-neutral-600 dark:text-neutral-400">{{ $dispatch->clientLocation->title }}</p>
                        <p class="break-words text-neutral-600 dark:text-neutral-400">{{ $dispatch->clientLocation->address }}</p>
                        <a
                            href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($dispatch->clientLocation->address) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-2 inline-flex min-h-11 items-center text-indigo-600 hover:underline dark:text-indigo-400"
                        >Open in Google Maps</a>
                    </div>

                    <div>
                        <h2 class="font-medium text-neutral-900 dark:text-neutral-100">Assigned kit</h2>
                        <p class="mt-1 text-neutral-600 dark:text-neutral-400">{{ $dispatch->kit->kit_number }}</p>
                    </div>

                    <div>
                        <h2 class="font-medium text-neutral-900 dark:text-neutral-100">Dispatch status</h2>
                        <p class="mt-1 text-neutral-600 dark:text-neutral-400">{{ $statuses[$dispatch->status] ?? $dispatch->status }}</p>
                    </div>

                    <div>
                        <h2 class="font-medium text-neutral-900 dark:text-neutral-100">Delivery date and time</h2>
                        <p class="mt-1 text-neutral-600 dark:text-neutral-400">{{ $dispatch->delivery_datetime?->format('M j, Y g:i A') }}</p>
                    </div>

                    @if (in_array($dispatch->status, ['staged', 'in_transit'], true))
                        <div class="sm:col-span-2">
                            <button
                                type="button"
                                wire:click="updateStatus({{ $dispatch->id }})"
                                wire:loading.attr="disabled"
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-500 disabled:opacity-50 sm:w-auto"
                            >
                                {{ $dispatch->status === 'staged' ? 'Start delivery' : 'Mark delivered' }}
                            </button>
                        </div>
                    @endif
                </div>
            </details>
        @empty
            <div class="rounded-xl border border-neutral-200 bg-white p-8 text-center text-sm text-neutral-600 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-400">
                No deliveries are assigned to you for today.
            </div>
        @endforelse
    </section>
</div>
