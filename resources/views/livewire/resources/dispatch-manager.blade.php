<div class="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
    @if ($formOpen)
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-neutral-900 dark:text-neutral-100">{{ $recordId ? 'Edit dispatch' : 'Create dispatch' }}</h1>
                <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Assign a driver, client location, and kit.</p>
            </div>
            <a href="{{ route('dispatches.index') }}" wire:navigate class="rounded-md border border-neutral-300 px-4 py-2 text-sm dark:border-neutral-700">Back to dispatches</a>
        </header>
        <section class="rounded-xl border border-neutral-200 bg-white p-5 dark:border-neutral-700 dark:bg-neutral-900">
            <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Driver
                    <select wire:model="form.driver_id" required class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                        <option value="">Choose a driver</option>
                        @foreach ($drivers as $driver)
                            <option value="{{ $driver->id }}">{{ $driver->user->name }}</option>
                        @endforeach
                    </select>
                    @error('form.driver_id') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Client location
                    <select wire:model="form.client_location_id" required class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                        <option value="">Choose a client location</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}">{{ $location->client->name }} - {{ $location->title }}</option>
                        @endforeach
                    </select>
                    @error('form.client_location_id') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Kit
                    <select wire:model="form.kit_id" required class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                        <option value="">Choose a kit</option>
                        @foreach ($kits as $kit)
                            <option value="{{ $kit->id }}">{{ $kit->kit_number }}</option>
                        @endforeach
                    </select>
                    @error('form.kit_id') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Status
                    <select wire:model="form.status" required class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('form.status') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Stops before delivery
                    <input wire:model="form.queue_position" type="number" min="0" step="1" required class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                    @error('form.queue_position') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Delivery date and time
                    <input wire:model="form.delivery_datetime" type="datetime-local" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                    @error('form.delivery_datetime') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <div class="flex gap-2 sm:col-span-2">
                    <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Save dispatch</button>
                    <a href="{{ route('dispatches.index') }}" wire:navigate class="rounded-md border border-neutral-300 px-4 py-2 text-sm dark:border-neutral-700">Cancel</a>
                </div>
            </form>
        </section>
    @else
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-neutral-900 dark:text-neutral-100">Dispatches</h1>
                <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Schedule and track deliveries.</p>
            </div>
            <a href="{{ route('dispatches.create') }}" wire:navigate class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Create dispatch</a>
        </header>
        @if (session('status'))
            <p role="status" class="rounded-md bg-green-50 p-3 text-sm text-green-800 dark:bg-green-950 dark:text-green-200">{{ session('status') }}</p>
        @endif
        <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white dark:border-neutral-700 dark:bg-neutral-900">
            <div class="flex flex-wrap items-center gap-3 border-b border-neutral-200 p-4 dark:border-neutral-700">
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search dispatches" class="w-full max-w-sm rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-950">
                <select wire:model.live="statusFilter" class="rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-950">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @if (count($selected))
                    <button type="button" wire:click="deleteSelected" wire:confirm="Delete the selected dispatches?" class="ml-auto rounded-md bg-red-600 px-3 py-2 text-sm font-medium text-white hover:bg-red-500">Delete selected</button>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-neutral-50 text-xs uppercase text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                        <tr>
                            <th class="w-10 p-3"></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('driver')">Driver ↕</button></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('client_location')">Client location ↕</button></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('kit')">Kit ↕</button></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('status')">Status ↕</button></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('queue_position')">Stops before delivery ↕</button></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('delivery_datetime')">Delivery time ↕</button></th>
                            <th class="p-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                        @forelse ($dispatches as $dispatch)
                            <tr wire:key="dispatch-{{ $dispatch->id }}" class="text-neutral-800 dark:text-neutral-200">
                                <td class="p-3"><input type="checkbox" wire:model="selected" value="{{ $dispatch->id }}" aria-label="Select dispatch {{ $dispatch->id }}"></td>
                                <td class="p-3">{{ $dispatch->driver?->user?->name }}</td>
                                <td class="p-3">{{ $dispatch->clientLocation->title }}</td>
                                <td class="p-3">{{ $dispatch->kit->kit_number }}</td>
                                <td class="p-3"><span class="rounded-full bg-neutral-100 px-2 py-1 text-xs dark:bg-neutral-800">{{ $statuses[$dispatch->status] }}</span></td>
                                <td class="p-3">{{ $dispatch->queue_position }}</td>
                                <td class="p-3">{{ $dispatch->delivery_datetime?->format('Y-m-d H:i') ?? 'Not scheduled' }}</td>
                                <td class="space-x-3 p-3 text-right">
                                    <a href="{{ route('dispatches.edit', $dispatch) }}" wire:navigate class="text-indigo-600 hover:underline dark:text-indigo-400">Edit</a>
                                    <button type="button" wire:click="delete({{ $dispatch->id }})" wire:confirm="Delete this dispatch?" class="text-red-600 hover:underline dark:text-red-400">Delete</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="p-6 text-center text-neutral-500">No dispatches found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-neutral-200 p-4 text-sm text-neutral-600 dark:border-neutral-700 dark:text-neutral-400 sm:flex-row sm:items-center sm:justify-between">
                <p>Showing {{ $dispatches->firstItem() ?? 0 }} to {{ $dispatches->lastItem() ?? 0 }} of {{ $dispatches->total() }} dispatches</p>
                {{ $dispatches->links() }}
            </div>
        </section>
    @endif
</div>
