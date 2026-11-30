<div class="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
    <header>
        <h1 class="text-2xl font-semibold text-neutral-900 dark:text-neutral-100">Dashboard</h1>
        <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">{{ today()->format('l, F j, Y') }}</p>
    </header>

    <section aria-label="Inventory and dispatch summary" class="grid gap-4 sm:grid-cols-3">
        <article class="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
            <h2 class="text-sm font-medium text-neutral-600 dark:text-neutral-400">Total Kits</h2>
            <p class="mt-2 text-3xl font-semibold text-neutral-900 dark:text-neutral-100"><span data-stat="total-kits">{{ $totalKits }}</span></p>
        </article>
        <article class="rounded-xl border border-indigo-200 bg-white p-5 shadow-sm dark:border-indigo-900 dark:bg-neutral-900">
            <h2 class="text-sm font-medium text-neutral-600 dark:text-neutral-400">In Transit</h2>
            <p class="mt-2 text-3xl font-semibold text-indigo-600 dark:text-indigo-400"><span data-stat="in-transit-today">{{ $inTransitToday }}</span></p>
        </article>
        <article class="rounded-xl border border-amber-200 bg-white p-5 shadow-sm dark:border-amber-900 dark:bg-neutral-900">
            <h2 class="text-sm font-medium text-neutral-600 dark:text-neutral-400">Pending Cleaning</h2>
            <p class="mt-2 text-3xl font-semibold text-amber-600 dark:text-amber-400"><span data-stat="pending-cleaning">{{ $pendingCleaning }}</span></p>
        </article>
    </section>

    <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-neutral-200 p-4 dark:border-neutral-700">
            <div>
                <h2 class="text-lg font-semibold text-neutral-900 dark:text-neutral-100">Today's Dispatches</h2>
                <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Dispatches scheduled for today, ordered by queue position.</p>
            </div>
            <label class="flex items-center gap-2 text-sm text-neutral-700 dark:text-neutral-300">
                <span>Driver</span>
                <select wire:model.live="driverFilter" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-100">
                    <option value="">All Drivers</option>
                    @foreach ($drivers as $driver)
                    <option value="{{ $driver->id }}">{{ $driver->user->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-neutral-50 text-xs uppercase text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                    <tr>
                        <th class="p-3">Client Location</th>
                        <th class="p-3">Kit</th>
                        <th class="p-3">Driver</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Queue Position</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                    @forelse ($dispatches as $dispatch)
                    <tr wire:key="today-dispatch-{{ $dispatch->id }}" class="text-neutral-800 dark:text-neutral-200">
                        <td class="p-3">
                            <span class="block font-medium">{{ $dispatch->clientLocation->title }}</span>
                            <span class="mt-1 block text-xs text-neutral-500">{{ $dispatch->clientLocation->client->name }}</span>
                        </td>
                        <td class="p-3">{{ $dispatch->kit->kit_number }}</td>
                        <td class="p-3">{{ $dispatch->driver->user->name }}</td>
                        <td class="p-3">
                            <span class="rounded-full bg-neutral-100 px-2 py-1 text-xs dark:bg-neutral-800">{{ $statuses[$dispatch->status] }}</span>
                        </td>
                        <td class="p-3">{{ $dispatch->queue_position }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="p-8 text-center text-neutral-500">
                            No dispatches are scheduled for today.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-neutral-200 p-4 dark:border-neutral-700">{{ $dispatches->links() }}</div>
    </section>
</div>
