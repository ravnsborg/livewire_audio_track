<?php

namespace App\Livewire\Resources;

use App\Models\Client;
use App\Models\ClientLocation;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Client Locations')]
class ClientLocationManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $clientFilter = '';

    public string $sortBy = 'title';

    public string $sortDirection = 'asc';

    public bool $formOpen = false;

    public ?int $recordId = null;

    /** @var list<int|string> */
    public array $selected = [];

    /** @var array{client_id: int|string, title: string, address: string} */
    public array $form = [
        'client_id' => '',
        'title' => '',
        'address' => '',
    ];

    public function mount(?ClientLocation $clientLocation = null): void
    {
        $this->formOpen = request()->routeIs('client-locations.create', 'client-locations.edit');

        if ($clientLocation !== null) {
            $this->recordId = $clientLocation->id;
            $this->form = [
                'client_id' => $clientLocation->client_id,
                'title' => $clientLocation->title,
                'address' => $clientLocation->address,
            ];
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedClientFilter(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $column): void
    {
        abort_unless(in_array($column, ['title', 'client', 'address'], true), 404);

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

        if ($this->recordId === null) {
            ClientLocation::create($data);
        } else {
            ClientLocation::findOrFail($this->recordId)->update($data);
        }

        session()->flash('status', 'Client location saved.');

        return redirect()->route('client-locations.index');
    }

    public function delete(int $id): void
    {
        $location = ClientLocation::findOrFail($id);

        if ($location->dispatches()->exists()) {
            $this->addError('delete', 'Locations assigned to dispatches cannot be deleted.');

            return;
        }

        $location->delete();
        session()->flash('status', 'Client location deleted.');
    }

    public function deleteSelected(): void
    {
        $validated = $this->validate([
            'selected' => ['array'],
            'selected.*' => ['integer'],
        ]);

        $locations = ClientLocation::query()->whereKey($validated['selected'])->get();
        $blocked = 0;

        foreach ($locations as $location) {
            if ($location->dispatches()->exists()) {
                $blocked++;

                continue;
            }

            $location->delete();
        }

        $this->selected = [];

        if ($blocked > 0) {
            $this->addError('delete', "{$blocked} location(s) assigned to dispatches were not deleted.");

            return;
        }

        session()->flash('status', 'Selected locations deleted.');
    }

    /** @return array<string, list<mixed>> */
    protected function rules(): array
    {
        return [
            'form.client_id' => ['required', 'integer', Rule::exists('clients', 'id')],
            'form.title' => ['required', 'string', 'max:255'],
            'form.address' => ['required', 'string'],
        ];
    }

    public function render(): View
    {
        abort_unless(in_array($this->sortBy, ['title', 'client', 'address'], true), 404);
        abort_unless(in_array($this->sortDirection, ['asc', 'desc'], true), 404);

        $sortColumns = ['title' => 'client_locations.title', 'address' => 'client_locations.address'];
        $query = ClientLocation::query()
            ->with('client:id,name')
            ->when($this->search !== '', function (Builder $query): void {
                $search = '%'.$this->search.'%';
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', $search)
                        ->orWhereHas('client', fn (Builder $clientQuery) => $clientQuery->where('name', 'like', $search));
                });
            })
            ->when($this->clientFilter !== '', fn (Builder $query) => $query->where('client_id', $this->clientFilter));

        if ($this->sortBy === 'client') {
            $query->orderBy(Client::query()->select('name')->whereColumn('clients.id', 'client_locations.client_id'), $this->sortDirection);
        } else {
            $query->orderBy($sortColumns[$this->sortBy], $this->sortDirection);
        }

        return view('livewire.resources.client-location-manager', [
            'clientLocations' => $query->orderBy('client_locations.id')->paginate(10),
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
