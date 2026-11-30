<div class="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
    @if ($formOpen)
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-neutral-900 dark:text-neutral-100">{{ $recordId ? 'Edit client location' : 'Create client location' }}</h1>
                <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Choose a client and enter the location details.</p>
            </div>
            <a href="{{ route('client-locations.index') }}" wire:navigate class="rounded-md border border-neutral-300 px-4 py-2 text-sm dark:border-neutral-700">Back to locations</a>
        </header>
        <section class="rounded-xl border border-neutral-200 bg-white p-5 dark:border-neutral-700 dark:bg-neutral-900">
            <form wire:submit="save" class="grid gap-4">
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Client
                    <select wire:model="form.client_id" required class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                        <option value="">Choose a client</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}">{{ $client->name }}</option>
                        @endforeach
                    </select>
                    @error('form.client_id') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Title
                    <input wire:model="form.title" type="text" maxlength="255" required class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                    @error('form.title') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Address
                    <textarea wire:model="form.address" rows="4" required class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950"></textarea>
                    @error('form.address') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <div class="flex gap-2">
                    <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Save location</button>
                    <a href="{{ route('client-locations.index') }}" wire:navigate class="rounded-md border border-neutral-300 px-4 py-2 text-sm dark:border-neutral-700">Cancel</a>
                </div>
            </form>
        </section>
    @else
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-neutral-900 dark:text-neutral-100">Client Locations</h1>
                <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Manage delivery locations for clients.</p>
            </div>
            <a href="{{ route('client-locations.create') }}" wire:navigate class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Create location</a>
        </header>
        @if (session('status'))
            <p role="status" class="rounded-md bg-green-50 p-3 text-sm text-green-800 dark:bg-green-950 dark:text-green-200">{{ session('status') }}</p>
        @endif
        @error('delete')
            <p role="alert" class="rounded-md bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950 dark:text-red-200">{{ $message }}</p>
        @enderror
        <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white dark:border-neutral-700 dark:bg-neutral-900">
            <div class="flex flex-wrap items-center gap-3 border-b border-neutral-200 p-4 dark:border-neutral-700">
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search locations" class="w-full max-w-sm rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-950">
                <select wire:model.live="clientFilter" class="rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-950">
                    <option value="">All Clients</option>
                    @foreach ($clients as $client)
                        <option value="{{ $client->id }}">{{ $client->name }}</option>
                    @endforeach
                </select>
                @if (count($selected))
                    <button type="button" wire:click="deleteSelected" wire:confirm="Delete the selected locations?" class="ml-auto rounded-md bg-red-600 px-3 py-2 text-sm font-medium text-white hover:bg-red-500">Delete selected</button>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-neutral-50 text-xs uppercase text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                        <tr>
                            <th class="w-10 p-3"></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('title')">Title ↕</button></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('client')">Client ↕</button></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('address')">Address ↕</button></th>
                            <th class="p-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                        @forelse ($clientLocations as $location)
                            <tr wire:key="client-location-{{ $location->id }}" class="text-neutral-800 dark:text-neutral-200">
                                <td class="p-3"><input type="checkbox" wire:model="selected" value="{{ $location->id }}" aria-label="Select {{ $location->title }}"></td>
                                <td class="p-3 font-medium">{{ $location->title }}</td>
                                <td class="p-3">{{ $location->client->name }}</td>
                                <td class="p-3" title="{{ $location->address }}">{{ \Illuminate\Support\Str::limit($location->address, 40) }}</td>
                                <td class="space-x-3 p-3 text-right">
                                    <a href="{{ route('client-locations.edit', $location) }}" wire:navigate class="text-indigo-600 hover:underline dark:text-indigo-400">Edit</a>
                                    <button type="button" wire:click="delete({{ $location->id }})" wire:confirm="Delete this location?" class="text-red-600 hover:underline dark:text-red-400">Delete</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-6 text-center text-neutral-500">No client locations found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-neutral-200 p-4 text-sm text-neutral-600 dark:border-neutral-700 dark:text-neutral-400 sm:flex-row sm:items-center sm:justify-between">
                <p>Showing {{ $clientLocations->firstItem() ?? 0 }} to {{ $clientLocations->lastItem() ?? 0 }} of {{ $clientLocations->total() }} locations</p>
                {{ $clientLocations->links() }}
            </div>
        </section>
    @endif
</div>
