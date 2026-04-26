<?php

namespace App\Livewire\Administration;

use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\StaffInstitution;
use App\Services\AdministrationService;
use App\Support\MasterData\MasterDataSelectOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class InventoryIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $search = '';

    public string $categoryFilter = '';

    public bool $showItemForm = false;

    public bool $showMovementForm = false;

    public ?string $editingItemId = null;

    public array $itemForm = [];

    public array $movementForm = [];

    public function mount(): void
    {
        Gate::authorize(PermissionName::AdministrationInventoryView->value);
        $this->initializePerPage();
        $this->resetItemForm();
        $this->resetMovementForm();
    }

    public function render(): View
    {
        $items = InventoryItem::query()
            ->with(['institution', 'category'])
            ->when($this->search !== '', fn ($builder) => $builder->where(fn ($q) => $q->where('name', 'like', '%'.$this->search.'%')->orWhere('barcode', 'like', '%'.$this->search.'%')->orWhere('location', 'like', '%'.$this->search.'%')))
            ->when($this->categoryFilter !== '', fn ($builder) => $builder->where('category_id', $this->categoryFilter))
            ->orderBy('name')
            ->paginate($this->perPage);

        return view('livewire.administration.inventory-index', [
            'items' => $items,
            'categoryFilters' => InventoryCategory::query()
                ->orderByDesc('is_active')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'categories' => MasterDataSelectOptions::forQuery(
                InventoryCategory::query(),
                $this->itemForm['category_id'] ?? null,
            ),
            'institutions' => MasterDataSelectOptions::forQuery(
                StaffInstitution::query(),
                $this->itemForm['institution_id'] ?? null,
            ),
            'movements' => InventoryMovement::query()->with('item')->latest()->limit(8)->get(),
            'perPageOptions' => $this->perPageOptions(),
            'stats' => ['items' => InventoryItem::query()->count(), 'stock' => InventoryItem::query()->sum('stock'), 'categories' => InventoryCategory::query()->count(), 'value' => InventoryItem::query()->get()->sum(fn ($item) => (float) $item->unit_price * (int) $item->stock)],
        ]);
    }

    public function createItem(): void
    {
        Gate::authorize(PermissionName::AdministrationInventoryManage->value);
        $this->resetItemForm();
        $this->showItemForm = true;
    }

    public function createMovement(): void
    {
        Gate::authorize(PermissionName::AdministrationInventoryManage->value);
        $this->resetMovementForm();
        $this->showMovementForm = true;
    }

    public function editItem(string $id): void
    {
        Gate::authorize(PermissionName::AdministrationInventoryManage->value);
        $item = InventoryItem::query()->findOrFail($id);
        $this->editingItemId = $item->id;
        $this->itemForm = $item->only(['institution_id', 'category_id', 'name', 'barcode', 'location', 'unit_price', 'stock', 'condition', 'status', 'notes']);
        $this->showItemForm = true;
    }

    public function saveItem(AdministrationService $service): void
    {
        Gate::authorize(PermissionName::AdministrationInventoryManage->value);
        $validated = $this->validate($this->itemRules())['itemForm'];
        $service->upsertInventoryItem($validated, $this->editingItemId ? InventoryItem::query()->findOrFail($this->editingItemId) : null);
        $this->resetItemForm();
        $this->showItemForm = false;
    }

    public function saveMovement(AdministrationService $service): void
    {
        Gate::authorize(PermissionName::AdministrationInventoryManage->value);
        $validated = $this->validate($this->movementRules())['movementForm'];
        $service->recordInventoryMovement($validated);
        $this->resetMovementForm();
        $this->showMovementForm = false;
    }

    public function deleteItem(string $id): void
    {
        Gate::authorize(PermissionName::AdministrationInventoryManage->value);
        InventoryItem::query()->findOrFail($id)->delete();
    }

    protected function itemRules(): array
    {
        return ['itemForm.institution_id' => ['nullable', 'exists:staff_institutions,id'], 'itemForm.category_id' => ['nullable', 'exists:inventory_categories,id'], 'itemForm.name' => ['required', 'string', 'max:255'], 'itemForm.barcode' => ['nullable', 'string', 'max:100'], 'itemForm.location' => ['nullable', 'string', 'max:255'], 'itemForm.unit_price' => ['required', 'numeric', 'min:0'], 'itemForm.stock' => ['required', 'integer', 'min:0'], 'itemForm.condition' => ['required', 'string', 'max:50'], 'itemForm.status' => ['required', 'string', 'max:50'], 'itemForm.notes' => ['nullable', 'string']];
    }

    protected function movementRules(): array
    {
        return ['movementForm.inventory_item_id' => ['required', 'exists:inventory_items,id'], 'movementForm.movement_date' => ['required', 'date'], 'movementForm.type' => ['required', 'in:in,out'], 'movementForm.quantity' => ['required', 'integer', 'min:1'], 'movementForm.notes' => ['nullable', 'string']];
    }

    public function resetItemForm(): void
    {
        $this->editingItemId = null;
        $this->itemForm = ['institution_id' => '', 'category_id' => '', 'name' => '', 'barcode' => '', 'location' => '', 'unit_price' => 0, 'stock' => 0, 'condition' => 'good', 'status' => 'active', 'notes' => ''];
    }

    public function resetMovementForm(): void
    {
        $this->movementForm = ['inventory_item_id' => '', 'movement_date' => now()->format('Y-m-d'), 'type' => 'in', 'quantity' => 1, 'notes' => ''];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }
}
