<div class="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-neutral-900 dark:text-neutral-100">Kits</h1>
            <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Manage kit availability and assigned inventory.</p>
        </div>
        <button type="button" wire:click="openCreate" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Create kit</button>
    </header>

    @if (session('status'))
        <p role="status" class="rounded-md bg-green-50 p-3 text-sm text-green-800 dark:bg-green-950 dark:text-green-200">{{ session('status') }}</p>
    @endif
    @error('delete')
        <p role="alert" class="rounded-md bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950 dark:text-red-200">{{ $message }}</p>
    @enderror

    @if ($formOpen)
        <section class="rounded-xl border border-neutral-200 bg-white p-5 dark:border-neutral-700 dark:bg-neutral-900">
            <h2 class="text-lg font-medium text-neutral-900 dark:text-neutral-100">{{ $editingId ? 'Edit kit' : 'Create kit' }}</h2>
            <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-2">
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Kit number
                    <input wire:model="form.kit_number" type="text" maxlength="255" required class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                    @error('form.kit_number') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Status
                    <select wire:model="form.status" required class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('form.status') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <div class="flex gap-2 sm:col-span-2">
                    <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Save</button>
                    <button type="button" wire:click="$set('formOpen', false)" class="rounded-md border border-neutral-300 px-4 py-2 text-sm dark:border-neutral-700">Cancel</button>
                </div>
            </form>
        </section>
    @endif

    <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white dark:border-neutral-700 dark:bg-neutral-900">
        <div class="flex flex-wrap items-center gap-3 border-b border-neutral-200 p-4 dark:border-neutral-700">
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search kit number" class="w-full max-w-sm rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-950">
            <select wire:model.live="statusFilter" class="rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-950">
                <option value="">All Statuses</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            @if (count($selected))
                <button type="button" wire:click="deleteSelected" wire:confirm="Delete the selected kits?" class="ml-auto rounded-md bg-red-600 px-3 py-2 text-sm font-medium text-white hover:bg-red-500">Delete selected</button>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-neutral-50 text-xs uppercase text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                    <tr>
                        <th class="w-10 p-3"></th>
                        <th class="p-3"><button type="button" wire:click="sortBy('kit_number')">Kit number ↕</button></th>
                        <th class="p-3"><button type="button" wire:click="sortBy('status')">Status ↕</button></th>
                        <th class="p-3"><button type="button" wire:click="sortBy('items_count')">Items ↕</button></th>
                        <th class="p-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                    @forelse ($kits as $kit)
                        <tr wire:key="kit-{{ $kit->id }}" class="text-neutral-800 dark:text-neutral-200">
                            <td class="p-3"><input type="checkbox" wire:model="selected" value="{{ $kit->id }}" aria-label="Select {{ $kit->kit_number }}"></td>
                            <td class="p-3 font-medium">{{ $kit->kit_number }}</td>
                            <td class="p-3">{{ $statuses[$kit->status] }}</td>
                            <td class="p-3">
                                <details>
                                    <summary class="cursor-pointer">{{ $kit->items_count }} assigned</summary>
                                    @if ($kit->items->isEmpty())
                                        <p class="mt-2 text-neutral-500">No items in this kit.</p>
                                    @else
                                        <ul class="mt-2 space-y-1">
                                            @foreach ($kit->items as $item)
                                                <li>{{ $item->name }} <span class="text-neutral-500">({{ $item->sku }})</span></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </details>
                            </td>
                            <td class="space-x-3 p-3 text-right">
                                <button type="button" wire:click="edit({{ $kit->id }})" class="text-indigo-600 hover:underline dark:text-indigo-400">Edit</button>
                                <button type="button" wire:click="delete({{ $kit->id }})" wire:confirm="Delete this kit?" class="text-red-600 hover:underline dark:text-red-400">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-6 text-center text-neutral-500">No kits found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-col gap-3 border-t border-neutral-200 p-4 text-sm text-neutral-600 dark:border-neutral-700 dark:text-neutral-400 sm:flex-row sm:items-center sm:justify-between">
            <p>Showing {{ $kits->firstItem() ?? 0 }} to {{ $kits->lastItem() ?? 0 }} of {{ $kits->total() }} kits</p>
            {{ $kits->links() }}
        </div>
    </section>
</div>
