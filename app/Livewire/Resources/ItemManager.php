<?php

namespace App\Livewire\Resources;

use App\Models\Category;
use App\Models\Item;
use App\Models\Kit;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Items')]
class ItemManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $categoryFilter = '';

    public string $sortBy = 'name';

    public string $sortDirection = 'asc';

    public bool $formOpen = false;

    public ?int $editingId = null;

    /** @var list<int|string> */
    public array $selected = [];

    /** @var array{kit_id: int|string, sku: string, serial_number: string, name: string, category_id: int|string, notes: string} */
    public array $form = [
        'kit_id' => '',
        'sku' => '',
        'serial_number' => '',
        'name' => '',
        'category_id' => '',
        'notes' => '',
    ];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $column): void
    {
        abort_unless(in_array($column, ['name', 'sku', 'serial_number', 'category', 'kit'], true), 404);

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
        $this->form = [
            'kit_id' => '',
            'sku' => '',
            'serial_number' => '',
            'name' => '',
            'category_id' => '',
            'notes' => '',
        ];
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $item = Item::findOrFail($id);

        $this->resetValidation();
        $this->editingId = $item->id;
        $this->form = [
            'kit_id' => $item->kit_id ?? '',
            'sku' => $item->sku,
            'serial_number' => $item->serial_number ?? '',
            'name' => $item->name,
            'category_id' => $item->category_id,
            'notes' => $item->notes ?? '',
        ];
        $this->formOpen = true;
    }

    public function save(): void
    {
        $validated = $this->validate();
        $data = $validated['form'];
        $data['kit_id'] = $data['kit_id'] ?: null;
        $data['serial_number'] = $data['serial_number'] ?: null;
        $data['notes'] = $data['notes'] ?: null;

        if ($this->editingId === null) {
            Item::create($data);
        } else {
            Item::findOrFail($this->editingId)->update($data);
        }

        $this->formOpen = false;
        $this->editingId = null;
        $this->form = [
            'kit_id' => '',
            'sku' => '',
            'serial_number' => '',
            'name' => '',
            'category_id' => '',
            'notes' => '',
        ];
        session()->flash('status', 'Item saved.');
    }

    public function delete(int $id): void
    {
        Item::findOrFail($id)->delete();
        session()->flash('status', 'Item deleted.');
    }

    public function deleteSelected(): void
    {
        $validated = $this->validate([
            'selected' => ['array'],
            'selected.*' => ['integer'],
        ]);

        Item::query()->whereKey($validated['selected'])->delete();
        $this->selected = [];
        session()->flash('status', 'Selected items deleted.');
    }

    /** @return array<string, list<mixed>> */
    protected function rules(): array
    {
        return [
            'form.kit_id' => ['nullable', 'integer', 'exists:kits,id'],
            'form.sku' => ['required', 'string', 'max:255', Rule::unique('items', 'sku')->ignore($this->editingId)],
            'form.serial_number' => ['nullable', 'string', 'max:255', Rule::unique('items', 'serial_number')->ignore($this->editingId)],
            'form.name' => ['required', 'string', 'max:255'],
            'form.category_id' => ['required', 'integer', 'exists:item_categories,id'],
            'form.notes' => ['nullable', 'string'],
        ];
    }

    public function render(): View
    {
        abort_unless(in_array($this->sortBy, ['name', 'sku', 'serial_number', 'category', 'kit'], true), 404);
        abort_unless(in_array($this->sortDirection, ['asc', 'desc'], true), 404);

        $sortColumns = [
            'name' => 'items.name',
            'sku' => 'items.sku',
            'serial_number' => 'items.serial_number',
        ];

        $query = Item::query()
            ->with(['category:id,name', 'kit:id,kit_number'])
            ->when($this->search !== '', function (Builder $query): void {
                $search = '%'.$this->search.'%';
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', $search)
                        ->orWhere('sku', 'like', $search)
                        ->orWhere('serial_number', 'like', $search)
                        ->orWhereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('name', 'like', $search))
                        ->orWhereHas('kit', fn (Builder $kitQuery) => $kitQuery->where('kit_number', 'like', $search));
                });
            })
            ->when($this->categoryFilter !== '', fn (Builder $query) => $query->where('category_id', $this->categoryFilter));

        if ($this->sortBy === 'category') {
            $query->orderBy(Category::query()->select('name')->whereColumn('item_categories.id', 'items.category_id'), $this->sortDirection);
        } elseif ($this->sortBy === 'kit') {
            $query->orderBy(Kit::query()->select('kit_number')->whereColumn('kits.id', 'items.kit_id'), $this->sortDirection);
        } else {
            $query->orderBy($sortColumns[$this->sortBy], $this->sortDirection);
        }

        return view('livewire.resources.item-manager', [
            'items' => $query->orderBy('items.id')->paginate(10),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'kits' => Kit::query()->orderBy('kit_number')->get(['id', 'kit_number']),
        ]);
    }
}
