<div class="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
    @if ($formOpen)
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-neutral-900 dark:text-neutral-100">{{ $recordId ? 'Edit user' : 'Create user' }}</h1>
                <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Manage the account and optional driver profile.</p>
            </div>
            <a href="{{ route('users.index') }}" wire:navigate class="rounded-md border border-neutral-300 px-4 py-2 text-sm dark:border-neutral-700">Back to users</a>
        </header>
        <section class="rounded-xl border border-neutral-200 bg-white p-5 dark:border-neutral-700 dark:bg-neutral-900">
            <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Name
                    <input wire:model="form.name" type="text" maxlength="255" required autocomplete="name" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                    @error('form.name') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300">Email
                    <input wire:model="form.email" type="email" maxlength="255" required autocomplete="email" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                    @error('form.email') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-1 text-sm font-medium text-neutral-700 dark:text-neutral-300 sm:col-span-2">Password
                    <input wire:model="form.password" type="password" autocomplete="new-password" @required(!$recordId) class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-950">
                    @if ($recordId)
                        <span class="text-xs font-normal text-neutral-500">Leave blank to keep the current password.</span>
                    @endif
                    @error('form.password') <span class="font-normal text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="flex items-center gap-2 text-sm font-medium text-neutral-700 dark:text-neutral-300 sm:col-span-2">
                    <input wire:model="form.is_driver" type="checkbox" class="rounded border-neutral-300 dark:border-neutral-700">
                    Driver
                </label>
                @error('form.is_driver') <span class="text-sm text-red-600 sm:col-span-2">{{ $message }}</span> @enderror
                <div class="flex gap-2 sm:col-span-2">
                    <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Save user</button>
                    <a href="{{ route('users.index') }}" wire:navigate class="rounded-md border border-neutral-300 px-4 py-2 text-sm dark:border-neutral-700">Cancel</a>
                </div>
            </form>
        </section>
    @else
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-neutral-900 dark:text-neutral-100">Users</h1>
                <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Manage users and driver profiles.</p>
            </div>
            <a href="{{ route('users.create') }}" wire:navigate class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Create user</a>
        </header>
        @if (session('status'))
            <p role="status" class="rounded-md bg-green-50 p-3 text-sm text-green-800 dark:bg-green-950 dark:text-green-200">{{ session('status') }}</p>
        @endif
        @error('delete')
            <p role="alert" class="rounded-md bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950 dark:text-red-200">{{ $message }}</p>
        @enderror
        <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white dark:border-neutral-700 dark:bg-neutral-900">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-neutral-200 p-4 dark:border-neutral-700">
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search users" class="w-full max-w-sm rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-950">
                @if (count($selected))
                    <button type="button" wire:click="deleteSelected" wire:confirm="Delete the selected users?" class="rounded-md bg-red-600 px-3 py-2 text-sm font-medium text-white hover:bg-red-500">Delete selected</button>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-neutral-50 text-xs uppercase text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                        <tr>
                            <th class="w-10 p-3"></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('name')">Name ↕</button></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('email')">Email ↕</button></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('driver_phone')">Phone ↕</button></th>
                            <th class="p-3"><button type="button" wire:click="sortBy('driver_status')">Driver ↕</button></th>
                            <th class="p-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                        @forelse ($users as $user)
                            <tr wire:key="user-{{ $user->id }}" class="text-neutral-800 dark:text-neutral-200">
                                <td class="p-3"><input type="checkbox" wire:model="selected" value="{{ $user->id }}" aria-label="Select {{ $user->name }}"></td>
                                <td class="p-3 font-medium">{{ $user->name }}</td>
                                <td class="p-3">{{ $user->email }}</td>
                                <td class="p-3">{{ $user->driver?->phone ?? '—' }}</td>
                                <td class="p-3">
                                    @if ($user->driver)
                                        <span class="rounded-full bg-green-100 px-2 py-1 text-xs text-green-800 dark:bg-green-950 dark:text-green-200">{{ ucfirst($user->driver->status) }}</span>
                                    @else
                                        <span class="text-neutral-500">No</span>
                                    @endif
                                </td>
                                <td class="space-x-3 p-3 text-right">
                                    <a href="{{ route('users.edit', $user) }}" wire:navigate class="text-indigo-600 hover:underline dark:text-indigo-400">Edit</a>
                                    <button type="button" wire:click="delete({{ $user->id }})" wire:confirm="Delete this user?" class="text-red-600 hover:underline dark:text-red-400">Delete</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-neutral-500">No users found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-neutral-200 p-4 text-sm text-neutral-600 dark:border-neutral-700 dark:text-neutral-400 sm:flex-row sm:items-center sm:justify-between">
                <p>Showing {{ $users->firstItem() ?? 0 }} to {{ $users->lastItem() ?? 0 }} of {{ $users->total() }} users</p>
                {{ $users->links() }}
            </div>
        </section>
    @endif
</div>
