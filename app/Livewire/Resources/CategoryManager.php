<?php

namespace App\Livewire\Resources;

use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Item Categories')]
class CategoryManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $sortBy = 'name';

    public string $sortDirection = 'asc';

    public bool $formOpen = false;

    public ?int $editingId = null;

    /** @var list<int|string> */
    public array $selected = [];

    /** @var array{name: string, description: string} */
    public array $form = [
        'name' => '',
        'description' => '',
    ];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $column): void
    {
        abort_unless($column === 'name', 404);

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
        $this->form = ['name' => '', 'description' => ''];
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $category = Category::findOrFail($id);

        $this->resetValidation();
        $this->editingId = $category->id;
        $this->form = [
            'name' => $category->name,
            'description' => $category->description ?? '',
        ];
        $this->formOpen = true;
    }

    public function save(): void
    {
        $validated = $this->validate();
        $data = $validated['form'];
        $data['description'] = $data['description'] ?: null;

        if ($this->editingId === null) {
            Category::create($data);
        } else {
            Category::findOrFail($this->editingId)->update($data);
        }

        $this->formOpen = false;
        $this->editingId = null;
        $this->form = ['name' => '', 'description' => ''];
        session()->flash('status', 'Category saved.');
    }

    public function delete(int $id): void
    {
        $category = Category::findOrFail($id);

        if ($category->items()->exists()) {
            $this->addError('delete', 'Categories with assigned items cannot be deleted.');

            return;
        }

        $category->delete();
        session()->flash('status', 'Category deleted.');
    }

    public function deleteSelected(): void
    {
        $validated = $this->validate([
            'selected' => ['array'],
            'selected.*' => ['integer'],
        ]);

        $categories = Category::query()->whereKey($validated['selected'])->get();
        $blocked = 0;

        foreach ($categories as $category) {
            if ($category->items()->exists()) {
                $blocked++;

                continue;
            }

            $category->delete();
        }

        $this->selected = [];

        if ($blocked > 0) {
            $this->addError('delete', "{$blocked} category/categories with assigned items were not deleted.");

            return;
        }

        session()->flash('status', 'Selected categories deleted.');
    }

    /** @return array<string, list<mixed>> */
    protected function rules(): array
    {
        return [
            'form.name' => ['required', 'string', 'max:255'],
            'form.description' => ['nullable', 'string'],
        ];
    }

    public function render(): View
    {
        abort_unless($this->sortBy === 'name', 404);
        abort_unless(in_array($this->sortDirection, ['asc', 'desc'], true), 404);

        $query = Category::query()
            ->when($this->search !== '', function (Builder $query): void {
                $query->where('name', 'like', '%'.$this->search.'%');
            })
            ->orderBy($this->sortBy, $this->sortDirection)
            ->orderBy('id');

        return view('livewire.resources.category-manager', [
            'categories' => $query->paginate(10),
        ]);
    }
}
