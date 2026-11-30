<?php

namespace App\Livewire\Resources;

use App\Models\Client;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Clients')]
class ClientManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $sortBy = 'name';

    public string $sortDirection = 'asc';

    public bool $formOpen = false;

    public ?int $recordId = null;

    /** @var list<int|string> */
    public array $selected = [];

    /** @var array{name: string, primary_contact_name: string, phone: string, email: string, address: string} */
    public array $form = [
        'name' => '',
        'primary_contact_name' => '',
        'phone' => '',
        'email' => '',
        'address' => '',
    ];

    public function mount(?Client $client = null): void
    {
        $this->formOpen = request()->routeIs('clients.create', 'clients.edit');

        if ($client !== null) {
            $this->recordId = $client->id;
            $this->form = [
                'name' => $client->name,
                'primary_contact_name' => $client->primary_contact_name ?? '',
                'phone' => $client->phone ?? '',
                'email' => $client->email ?? '',
                'address' => $client->address ?? '',
            ];
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $column): void
    {
        abort_unless(in_array($column, ['name', 'primary_contact_name', 'phone', 'email', 'locations_count'], true), 404);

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

        foreach (['primary_contact_name', 'phone', 'email', 'address'] as $field) {
            $data[$field] = $data[$field] ?: null;
        }

        if ($this->recordId === null) {
            Client::create($data);
        } else {
            Client::findOrFail($this->recordId)->update($data);
        }

        session()->flash('status', 'Client saved.');

        return redirect()->route('clients.index');
    }

    public function delete(int $id): void
    {
        $client = Client::findOrFail($id);

        if ($client->locations()->exists()) {
            $this->addError('delete', 'Clients with locations cannot be deleted.');

            return;
        }

        $client->delete();
        session()->flash('status', 'Client deleted.');
    }

    public function deleteSelected(): void
    {
        $validated = $this->validate([
            'selected' => ['array'],
            'selected.*' => ['integer'],
        ]);

        $clients = Client::query()->whereKey($validated['selected'])->get();
        $blocked = 0;

        foreach ($clients as $client) {
            if ($client->locations()->exists()) {
                $blocked++;

                continue;
            }

            $client->delete();
        }

        $this->selected = [];

        if ($blocked > 0) {
            $this->addError('delete', "{$blocked} client(s) with locations were not deleted.");

            return;
        }

        session()->flash('status', 'Selected clients deleted.');
    }

    /** @return array<string, list<mixed>> */
    protected function rules(): array
    {
        return [
            'form.name' => ['required', 'string', 'max:255'],
            'form.primary_contact_name' => ['nullable', 'string', 'max:255'],
            'form.phone' => ['nullable', 'string', 'max:255'],
            'form.email' => ['nullable', 'email', 'max:255'],
            'form.address' => ['nullable', 'string'],
        ];
    }

    public function render(): View
    {
        $allowedColumns = ['name', 'primary_contact_name', 'phone', 'email', 'locations_count'];
        abort_unless(in_array($this->sortBy, $allowedColumns, true), 404);
        abort_unless(in_array($this->sortDirection, ['asc', 'desc'], true), 404);

        $query = Client::query()
            ->withCount('locations')
            ->when($this->search !== '', function (Builder $query): void {
                $search = '%'.$this->search.'%';
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', $search)
                        ->orWhere('primary_contact_name', 'like', $search)
                        ->orWhere('phone', 'like', $search)
                        ->orWhere('email', 'like', $search);
                });
            })
            ->orderBy($this->sortBy, $this->sortDirection)
            ->orderBy('id');

        return view('livewire.resources.client-manager', [
            'clients' => $query->paginate(10),
        ]);
    }
}
