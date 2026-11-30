<div class="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
    @if ($formOpen)
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-neutral-900 dark:text-neutral-100">{{ $recordId ? 'Edit client' : 'Create client' }}</h1>
                <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Enter client contact information and address.</p>
            </div>
            <a href="{{ route('clients.index') }}" wire:navigate class="rounded-md border border-neutral-300 px-4 py-2 text-sm dark:border-neutral-700">Back to clients</a>
        </header>

        <section class="rounded-xl border border-neutral-200 bg-white p-5 dark:border-neutral-700 dark:bg-neutral-900">
            <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300 sm:col-span-2">Name
                    <input wire:model="form.name" type="text" maxlength="255" required autofocus class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                    @error('form.name') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Primary contact
                    <input wire:model="form.primary_contact_name" type="text" maxlength="255" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                    @error('form.primary_contact_name') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Phone
                    <input wire:model="form.phone" type="tel" maxlength="255" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                    @error('form.phone') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Email
                    <input wire:model="form.email" type="email" maxlength="255" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                    @error('form.email') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300 sm:col-span-2">Address
                    <textarea wire:model="form.address" rows="3" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950"></textarea>
                    @error('form.address') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <div class="flex gap-2 sm:col-span-2">
                    <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Save client</button>
                    <a href="{{ route('clients.index') }}" wire:navigate class="rounded-md border border-neutral-300 px-4 py-2 text-sm dark:border-neutral-700">Cancel</a>
                </div>
            </form>
        </section>
    @else
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-neutral-900 dark:text-neutral-100">Clients</h1>
                <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Manage client contacts and locations.</p>
            </div>
            <a href="{{ route('clients.create') }}" wire:navigate class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Create client</a>
        </header>
        @if (session('status'))
            <p role="status" class="rounded-md bg-green-50 p-3 text-sm text-green-800 dark:bg-green-950 dark:text-green-200">{{ session('status') }}</p>
        @endif
        @error('delete')
            <p role="alert" class="rounded-md bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950 dark:text-red-200">{{ $message }}</p>
        @enderror

        <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white dark:border-neutral-700 dark:bg-neutral-900">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-neutral-200 p-4 dark:border-neutral-700">
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search clients" class="w-full max-w-sm rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-950">
                @if (count($selected))
                    <button type="button" wire:click="deleteSelected" wire:confirm="Delete the selected clients?" class="rounded-md bg-red-600 px-3 py-2 text-sm font-medium text-white hover:bg-red-500">Delete selected</button>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-neutral-50 text-xs uppercase text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                        <tr>
                            <th class="w-10 p-3"></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('name')">Name ↕</button></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('primary_contact_name')">Primary contact ↕</button></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('phone')">Phone ↕</button></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('email')">Email ↕</button></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('locations_count')">Locations ↕</button></th>
                            <th class="p-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                        @forelse ($clients as $client)
                            <tr wire:key="client-{{ $client->id }}" class="text-neutral-800 dark:text-neutral-200">
                                <td class="p-3"><input type="checkbox" wire:model="selected" value="{{ $client->id }}" aria-label="Select {{ $client->name }}"></td>
                                <td class="p-3 font-medium">{{ $client->name }}</td>
                                <td class="p-3">{{ $client->primary_contact_name }}</td>
                                <td class="p-3">{{ $client->phone }}</td>
                                <td class="p-3">{{ $client->email }}</td>
                                <td class="p-3">{{ $client->locations_count }}</td>
                                <td class="space-x-3 p-3 text-right">
                                    <a href="{{ route('clients.edit', $client) }}" wire:navigate class="text-indigo-600 hover:underline dark:text-indigo-400">Edit</a>
                                    <button type="button" wire:click="delete({{ $client->id }})" wire:confirm="Delete this client?" class="text-red-600 hover:underline dark:text-red-400">Delete</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-6 text-center text-neutral-500">No clients found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-neutral-200 p-4 text-sm text-neutral-600 dark:border-neutral-700 dark:text-neutral-400 sm:flex-row sm:items-center sm:justify-between">
                <p>Showing {{ $clients->firstItem() ?? 0 }} to {{ $clients->lastItem() ?? 0 }} of {{ $clients->total() }} clients</p>
                {{ $clients->links() }}
            </div>
        </section>
    @endif
</div>
