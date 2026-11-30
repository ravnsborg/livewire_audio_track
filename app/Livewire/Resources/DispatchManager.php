<?php

namespace App\Livewire\Resources;

use App\Models\ClientLocation;
use App\Models\Dispatch;
use App\Models\Driver;
use App\Models\Kit;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Dispatches')]
class DispatchManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $sortBy = 'driver';

    public string $sortDirection = 'asc';

    public bool $formOpen = false;

    public ?int $recordId = null;

    /** @var list<int|string> */
    public array $selected = [];

    /** @var array{driver_id: int|string, client_location_id: int|string, kit_id: int|string, status: string, queue_position: int|string, delivery_datetime: string} */
    public array $form = [
        'driver_id' => '',
        'client_location_id' => '',
        'kit_id' => '',
        'status' => 'staged',
        'queue_position' => 0,
        'delivery_datetime' => '',
    ];

    public function mount(?Dispatch $dispatch = null): void
    {
        $this->formOpen = request()->routeIs('dispatches.create', 'dispatches.edit');

        if ($dispatch !== null) {
            $this->recordId = $dispatch->id;
            $this->form = [
                'driver_id' => $dispatch->driver_id,
                'client_location_id' => $dispatch->client_location_id,
                'kit_id' => $dispatch->kit_id,
                'status' => $dispatch->status,
                'queue_position' => $dispatch->queue_position,
                'delivery_datetime' => $dispatch->delivery_datetime === null
                    ? ''
                    : Carbon::parse($dispatch->delivery_datetime)->format('Y-m-d\TH:i'),
            ];
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $column): void
    {
        abort_unless(in_array($column, ['driver', 'client_location', 'kit', 'status', 'queue_position', 'delivery_datetime'], true), 404);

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
        $data['delivery_datetime'] = $data['delivery_datetime'] ?: null;

        if ($this->recordId === null) {
            Dispatch::create($data);
        } else {
            Dispatch::findOrFail($this->recordId)->update($data);
        }

        session()->flash('status', 'Dispatch saved.');

        return redirect()->route('dispatches.index');
    }

    public function delete(int $id): void
    {
        Dispatch::findOrFail($id)->delete();
        session()->flash('status', 'Dispatch deleted.');
    }

    public function deleteSelected(): void
    {
        $validated = $this->validate([
            'selected' => ['array'],
            'selected.*' => ['integer'],
        ]);

        Dispatch::query()->whereKey($validated['selected'])->delete();
        $this->selected = [];
        session()->flash('status', 'Selected dispatches deleted.');
    }

    /** @return array<string, list<mixed>> */
    protected function rules(): array
    {
        return [
            'form.driver_id' => ['required', 'integer', Rule::exists('drivers', 'id')->whereNull('deleted_at')],
            'form.client_location_id' => ['required', 'integer', 'exists:client_locations,id'],
            'form.kit_id' => ['required', 'integer', 'exists:kits,id'],
            'form.status' => ['required', Rule::in(array_keys(Dispatch::STATUSES))],
            'form.queue_position' => ['required', 'integer', 'min:0'],
            'form.delivery_datetime' => ['nullable', 'date'],
        ];
    }

    public function render(): View
    {
        abort_unless(in_array($this->sortBy, ['driver', 'client_location', 'kit', 'status', 'queue_position', 'delivery_datetime'], true), 404);
        abort_unless(in_array($this->sortDirection, ['asc', 'desc'], true), 404);

        $query = Dispatch::query()
            ->with(['driver.user:id,name', 'clientLocation:id,title', 'kit:id,kit_number'])
            ->when($this->search !== '', function (Builder $query): void {
                $search = '%'.$this->search.'%';
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereHas('driver.user', fn (Builder $userQuery) => $userQuery->where('name', 'like', $search))
                        ->orWhereHas('clientLocation', fn (Builder $locationQuery) => $locationQuery->where('title', 'like', $search))
                        ->orWhereHas('kit', fn (Builder $kitQuery) => $kitQuery->where('kit_number', 'like', $search))
                        ->orWhere('status', 'like', $search);
                });
            })
            ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('status', $this->statusFilter));

        $query = match ($this->sortBy) {
            'driver' => $query->orderBy(Driver::query()->select('users.name')
                ->join('users', 'users.id', '=', 'drivers.user_id')
                ->whereColumn('drivers.id', 'dispatches.driver_id'), $this->sortDirection),
            'client_location' => $query->orderBy(ClientLocation::query()->select('title')
                ->whereColumn('client_locations.id', 'dispatches.client_location_id'), $this->sortDirection),
            'kit' => $query->orderBy(Kit::query()->select('kit_number')
                ->whereColumn('kits.id', 'dispatches.kit_id'), $this->sortDirection),
            default => $query->orderBy($this->sortBy, $this->sortDirection),
        };

        return view('livewire.resources.dispatch-manager', [
            'dispatches' => $query->orderBy('dispatches.id')->paginate(10),
            'drivers' => Driver::query()->with('user:id,name')->get(['id', 'user_id']),
            'locations' => ClientLocation::query()->with('client:id,name')->get(['id', 'client_id', 'title']),
            'kits' => Kit::query()->orderBy('kit_number')->get(['id', 'kit_number']),
            'statuses' => Dispatch::STATUSES,
        ]);
    }
}
