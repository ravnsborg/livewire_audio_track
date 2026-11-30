<?php

namespace App\Livewire\Resources;

use App\Models\Driver;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Users')]
class UserManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $sortBy = 'name';

    public string $sortDirection = 'asc';

    public bool $formOpen = false;

    public ?int $recordId = null;

    /** @var list<int|string> */
    public array $selected = [];

    /** @var array{name: string, email: string, password: string, is_driver: bool} */
    public array $form = [
        'name' => '',
        'email' => '',
        'password' => '',
        'is_driver' => false,
    ];

    public function mount(?User $user = null): void
    {
        $this->formOpen = request()->routeIs('users.create', 'users.edit');

        if ($user !== null) {
            $this->recordId = $user->id;
            $this->form = [
                'name' => $user->name,
                'email' => $user->email,
                'password' => '',
                'is_driver' => $user->driver()->exists(),
            ];
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $column): void
    {
        abort_unless(in_array($column, ['name', 'email', 'driver_phone', 'driver_status'], true), 404);

        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function save(): RedirectResponse
    {
        $validated = $this->validate();
        $data = $validated['form'];
        $isDriver = (bool) $data['is_driver'];
        unset($data['is_driver']);

        if ($data['password'] === '') {
            unset($data['password']);
        }

        DB::transaction(function () use ($data, $isDriver): void {
            if ($this->recordId === null) {
                $user = User::create($data);
            } else {
                $user = User::findOrFail($this->recordId);
                $user->update($data);
            }

            $driver = Driver::withTrashed()->firstOrNew(['user_id' => $user->id]);

            if ($isDriver) {
                if (! $driver->exists) {
                    $driver->status = 'active';
                    $driver->save();
                } elseif ($driver->trashed()) {
                    $driver->restore();
                }
            } elseif ($driver->exists && ! $driver->trashed()) {
                $driver->delete();
            }
        });

        session()->flash('status', 'User saved.');

        return redirect()->route('users.index');
    }

    public function delete(int $id): void
    {
        $user = User::findOrFail($id);
        $driver = Driver::withTrashed()->with('dispatches')->where('user_id', $user->id)->first();

        if ($driver?->dispatches->isNotEmpty()) {
            $this->addError('delete', 'Users with drivers assigned to dispatches cannot be deleted.');

            return;
        }

        $user->delete();
        session()->flash('status', 'User deleted.');
    }

    public function deleteSelected(): void
    {
        $validated = $this->validate([
            'selected' => ['array'],
            'selected.*' => ['integer'],
        ]);

        $users = User::query()->whereKey($validated['selected'])->get();
        $drivers = Driver::withTrashed()
            ->with('dispatches')
            ->whereIn('user_id', $users->modelKeys())
            ->get()
            ->keyBy('user_id');
        $blocked = 0;

        foreach ($users as $user) {
            if ($drivers->get($user->id)?->dispatches->isNotEmpty()) {
                $blocked++;

                continue;
            }

            $user->delete();
        }

        $this->selected = [];

        if ($blocked > 0) {
            $this->addError('delete', "{$blocked} user(s) with drivers assigned to dispatches were not deleted.");

            return;
        }

        session()->flash('status', 'Selected users deleted.');
    }

    /** @return array<string, list<mixed>> */
    protected function rules(): array
    {
        return [
            'form.name' => ['required', 'string', 'max:255'],
            'form.email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->recordId)],
            'form.password' => [$this->recordId === null ? 'required' : 'nullable', 'string'],
            'form.is_driver' => ['required', 'boolean'],
        ];
    }

    public function render(): View
    {
        abort_unless(in_array($this->sortBy, ['name', 'email', 'driver_phone', 'driver_status'], true), 404);
        abort_unless(in_array($this->sortDirection, ['asc', 'desc'], true), 404);

        $query = User::query()
            ->with('driver:id,user_id,phone,status')
            ->when($this->search !== '', function (Builder $query): void {
                $search = '%'.$this->search.'%';
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', $search)
                        ->orWhere('email', 'like', $search)
                        ->orWhereHas('driver', function (Builder $driverQuery) use ($search): void {
                            $driverQuery->where('phone', 'like', $search)
                                ->orWhere('status', 'like', $search);
                        });
                });
            });

        $query = match ($this->sortBy) {
            'driver_phone' => $query->orderBy(Driver::query()->select('phone')
                ->whereColumn('drivers.user_id', 'users.id'), $this->sortDirection),
            'driver_status' => $query->orderBy(Driver::query()->select('status')
                ->whereColumn('drivers.user_id', 'users.id'), $this->sortDirection),
            default => $query->orderBy($this->sortBy, $this->sortDirection),
        };

        return view('livewire.resources.user-manager', [
            'users' => $query->orderBy('users.id')->paginate(10),
        ]);
    }
}
