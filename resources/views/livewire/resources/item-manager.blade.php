<div class="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-neutral-900 dark:text-neutral-100">Items</h1>
            <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Track inventory, categories, and kit assignments.</p>
        </div>
        <button type="button" wire:click="openCreate" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Create item</button>
    </header>

    @if (session('status'))
        <p role="status" class="rounded-md bg-green-50 p-3 text-sm text-green-800 dark:bg-green-950 dark:text-green-200">{{ session('status') }}</p>
    @endif

    @if ($formOpen)
        <section class="rounded-xl border border-neutral-200 bg-white p-5 dark:border-neutral-700 dark:bg-neutral-900">
            <h2 class="text-lg font-medium text-neutral-900 dark:text-neutral-100">{{ $editingId ? 'Edit item' : 'Create item' }}</h2>
            <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-2">
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Kit
                    <select wire:model="form.kit_id" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                        <option value="">Unassigned</option>
                        @foreach ($kits as $kit)
                            <option value="{{ $kit->id }}">{{ $kit->kit_number }}</option>
                        @endforeach
                    </select>
                    @error('form.kit_id') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Category
                    <select wire:model="form.category_id" required class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                        <option value="">Choose a category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('form.category_id') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">SKU
                    <input wire:model="form.sku" type="text" maxlength="255" required class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                    @error('form.sku') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Serial number
                    <input wire:model="form.serial_number" type="text" maxlength="255" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                    @error('form.serial_number') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300 sm:col-span-2">Name
                    <input wire:model="form.name" type="text" maxlength="255" required class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                    @error('form.name') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300 sm:col-span-2">Notes
                    <textarea wire:model="form.notes" rows="3" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950"></textarea>
                    @error('form.notes') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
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
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search items" class="w-full max-w-sm rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-950">
            <select wire:model.live="categoryFilter" class="rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-950">
                <option value="">All Categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
            @if (count($selected))
                <button type="button" wire:click="deleteSelected" wire:confirm="Delete the selected items?" class="ml-auto rounded-md bg-red-600 px-3 py-2 text-sm font-medium text-white hover:bg-red-500">Delete selected</button>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-neutral-50 text-xs uppercase text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                    <tr>
                        <th class="w-10 p-3"></th>
                        <th class="p-3"><button type="button" wire:click="sortBy('name')">Name ↕</button></th>
                        <th class="p-3"><button type="button" wire:click="sortBy('sku')">SKU ↕</button></th>
                        <th class="p-3"><button type="button" wire:click="sortBy('serial_number')">Serial number ↕</button></th>
                        <th class="p-3"><button type="button" wire:click="sortBy('category')">Category ↕</button></th>
                        <th class="p-3"><button type="button" wire:click="sortBy('kit')">Kit ↕</button></th>
                        <th class="p-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                    @forelse ($items as $item)
                        <tr wire:key="item-{{ $item->id }}" class="text-neutral-800 dark:text-neutral-200">
                            <td class="p-3"><input type="checkbox" wire:model="selected" value="{{ $item->id }}" aria-label="Select {{ $item->name }}"></td>
                            <td class="p-3 font-medium">{{ $item->name }}</td>
                            <td class="p-3">{{ $item->sku }}</td>
                            <td class="p-3">{{ $item->serial_number }}</td>
                            <td class="p-3">{{ $item->category->name }}</td>
                            <td class="p-3">{{ $item->kit?->kit_number }}</td>
                            <td class="space-x-3 p-3 text-right">
                                <button type="button" wire:click="edit({{ $item->id }})" class="text-indigo-600 hover:underline dark:text-indigo-400">Edit</button>
                                <button type="button" wire:click="delete({{ $item->id }})" wire:confirm="Delete this item?" class="text-red-600 hover:underline dark:text-red-400">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-6 text-center text-neutral-500">No items found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-col gap-3 border-t border-neutral-200 p-4 text-sm text-neutral-600 dark:border-neutral-700 dark:text-neutral-400 sm:flex-row sm:items-center sm:justify-between">
            <p>Showing {{ $items->firstItem() ?? 0 }} to {{ $items->lastItem() ?? 0 }} of {{ $items->total() }} items</p>
            {{ $items->links() }}
        </div>
    </section>
</div>
