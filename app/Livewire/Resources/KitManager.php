<?php

namespace App\Livewire\Resources;

use App\Models\Kit;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Kits')]
class KitManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $sortBy = 'kit_number';

    public string $sortDirection = 'asc';

    public bool $formOpen = false;

    public ?int $editingId = null;

    /** @var list<int|string> */
    public array $selected = [];

    /** @var array{kit_number: string, status: string} */
    public array $form = [
        'kit_number' => '',
        'status' => 'available',
    ];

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
        abort_unless(in_array($column, ['kit_number', 'status', 'items_count'], true), 404);

        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['kit_number' => '', 'status' => 'available'];
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $kit = Kit::findOrFail($id);

        $this->resetValidation();
        $this->editingId = $kit->id;
        $this->form = [
            'kit_number' => $kit->kit_number,
            'status' => $kit->status,
        ];
        $this->formOpen = true;
    }

    public function save(): void
    {
        $validated = $this->validate();

        if ($this->editingId === null) {
            Kit::create($validated['form']);
        } else {
            Kit::findOrFail($this->editingId)->update($validated['form']);
        }

        $this->formOpen = false;
        $this->editingId = null;
        $this->form = ['kit_number' => '', 'status' => 'available'];
        session()->flash('status', 'Kit saved.');
    }

    public function delete(int $id): void
    {
        $kit = Kit::findOrFail($id);

        if ($kit->dispatches()->exists()) {
            $this->addError('delete', 'Kits assigned to dispatches cannot be deleted.');

            return;
        }

        $kit->delete();
        session()->flash('status', 'Kit deleted.');
    }

    public function deleteSelected(): void
    {
        $validated = $this->validate([
            'selected' => ['array'],
            'selected.*' => ['integer'],
        ]);

        $kits = Kit::query()->whereKey($validated['selected'])->get();
        $blocked = 0;

        foreach ($kits as $kit) {
            if ($kit->dispatches()->exists()) {
                $blocked++;

                continue;
            }

            $kit->delete();
        }

        $this->selected = [];

        if ($blocked > 0) {
            $this->addError('delete', "{$blocked} kit(s) assigned to dispatches were not deleted.");

            return;
        }

        session()->flash('status', 'Selected kits deleted.');
    }

    /** @return array<string, list<mixed>> */
    protected function rules(): array
    {
        return [
            'form.kit_number' => ['required', 'string', 'max:255', Rule::unique('kits', 'kit_number')->ignore($this->editingId)],
            'form.status' => ['required', Rule::in(array_keys(Kit::STATUSES))],
        ];
    }

    public function render(): View
    {
        abort_unless(in_array($this->sortBy, ['kit_number', 'status', 'items_count'], true), 404);
        abort_unless(in_array($this->sortDirection, ['asc', 'desc'], true), 404);

        $query = Kit::query()
            ->with(['items:id,kit_id,name,sku'])
            ->withCount('items')
            ->when($this->search !== '', fn (Builder $query) => $query->where('kit_number', 'like', '%'.$this->search.'%'))
            ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('status', $this->statusFilter));

        $query->orderBy($this->sortBy, $this->sortDirection)->orderBy('id');

        return view('livewire.resources.kit-manager', [
            'kits' => $query->paginate(10),
            'statuses' => Kit::STATUSES,
        ]);
    }
}
