<?php

use App\Enums\ProductAvailability;
use App\Models\Category;
use App\Models\Product;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new #[Title('Products')] class extends Component {
    use WithFileUploads;
    use WithPagination;

    public const PER_PAGE = 12;

    /**
     * Sort key => [column, direction].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const SORTS = [
        'newest' => ['id', 'desc'],
        'oldest' => ['id', 'asc'],
        'name_asc' => ['name', 'asc'],
        'name_desc' => ['name', 'desc'],
        'price_asc' => ['price', 'asc'],
        'price_desc' => ['price', 'desc'],
        'stock_asc' => ['stock', 'asc'],
    ];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $availability = '';

    #[Url(except: '')]
    public string $minPrice = '';

    #[Url(except: '')]
    public string $maxPrice = '';

    #[Url(except: 'newest')]
    public string $sort = 'newest';

    public string $name = '';

    public string $categoryId = '';

    public string $price = '';

    public string $stock = '';

    public string $description = '';

    public bool $isAvailable = true;

    public $image = null;

    /**
     * Go back to the first page whenever a filter changes.
     */
    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'category', 'availability', 'minPrice', 'maxPrice', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'category', 'availability', 'minPrice', 'maxPrice', 'sort');
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetForm();

        Flux::modal('product-form')->show();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'categoryId' => ['required', 'integer', 'exists:categories,id'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'max:2048'],
            'isAvailable' => ['boolean'],
        ]);

        $product = new Product;

        $product->fill([
            'name' => $validated['name'],
            'category_id' => $validated['categoryId'],
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'description' => $validated['description'] ?: null,
            'is_available' => $validated['isAvailable'],
        ]);

        if ($this->image) {
            $product->image = $this->image->store('products', 'public');
        }

        $product->save();

        $this->resetForm();
        Flux::modal('product-form')->close();
        Flux::toast(variant: 'success', text: __('Product created.'));
    }

    /**
     * @return Collection<int, Category>
     */
    #[Computed]
    public function categories(): Collection
    {
        return Category::orderBy('name')->get();
    }

    #[Computed]
    public function products(): LengthAwarePaginator
    {
        [$column, $direction] = self::SORTS[$this->sort] ?? self::SORTS['newest'];

        return Product::query()
            ->with('category')
            ->search($this->search)
            ->inCategory($this->category)
            ->withAvailability(ProductAvailability::tryFrom($this->availability))
            ->priceBetween($this->minPrice, $this->maxPrice)
            ->orderBy($column, $direction)
            ->orderBy('id', 'desc')
            ->paginate(self::PER_PAGE);
    }

    #[Computed]
    public function hasActiveFilters(): bool
    {
        return $this->search !== '' || $this->category !== '' || $this->availability !== ''
            || $this->minPrice !== '' || $this->maxPrice !== '' || $this->sort !== 'newest';
    }

    private function resetForm(): void
    {
        $this->reset('name', 'categoryId', 'price', 'stock', 'description', 'isAvailable', 'image');
        $this->resetValidation();
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Dashboard') }}</flux:heading>
            <flux:subheading data-test="greeting">{{ __('Welcome back, :name', ['name' => auth()->user()->name]) }}</flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus" wire:click="create" data-test="add-product-button">
            {{ __('Add product') }}
        </flux:button>
    </div>

    {{-- Search, filters, sorting --}}
    <div class="space-y-4 rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
        <flux:input
            wire:model.live.debounce.300ms="search"
            icon="magnifying-glass"
            :placeholder="__('Search products by name…')"
            clearable
        />

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
            <flux:select wire:model.live="category" :label="__('Category')" class="lg:col-span-1">
                <flux:select.option value="">{{ __('All categories') }}</flux:select.option>
                @foreach ($this->categories as $categoryOption)
                    <flux:select.option :value="$categoryOption->id" wire:key="filter-category-{{ $categoryOption->id }}">{{ $categoryOption->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="availability" :label="__('Availability')">
                <flux:select.option value="">{{ __('All') }}</flux:select.option>
                @foreach (ProductAvailability::filterable() as $state)
                    <flux:select.option :value="$state->value" wire:key="filter-availability-{{ $state->value }}">{{ $state->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model.live.debounce.500ms="minPrice" type="number" min="0" step="0.01" :label="__('Min price')" placeholder="0" />

            <flux:input wire:model.live.debounce.500ms="maxPrice" type="number" min="0" step="0.01" :label="__('Max price')" :placeholder="__('Any')" />

            <flux:select wire:model.live="sort" :label="__('Sort by')" class="lg:col-span-2">
                <flux:select.option value="newest">{{ __('Newest') }}</flux:select.option>
                <flux:select.option value="oldest">{{ __('Oldest') }}</flux:select.option>
                <flux:select.option value="name_asc">{{ __('Name A–Z') }}</flux:select.option>
                <flux:select.option value="name_desc">{{ __('Name Z–A') }}</flux:select.option>
                <flux:select.option value="price_asc">{{ __('Price: low to high') }}</flux:select.option>
                <flux:select.option value="price_desc">{{ __('Price: high to low') }}</flux:select.option>
                <flux:select.option value="stock_asc">{{ __('Stock: low to high') }}</flux:select.option>
            </flux:select>
        </div>

        @if ($this->hasActiveFilters)
            <flux:button variant="ghost" size="sm" icon="x-mark" wire:click="clearFilters" data-test="clear-filters-button">
                {{ __('Clear filters') }}
            </flux:button>
        @endif
    </div>

    {{-- Product cards --}}
    @if ($this->products->isEmpty())
        <div class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-neutral-300 px-6 py-16 text-center dark:border-neutral-600" data-test="empty-state">
            <flux:icon name="magnifying-glass" class="size-10 text-zinc-400" />
            <flux:heading size="lg">{{ __('No products match your filters') }}</flux:heading>
            <flux:text>
                {{ $this->hasActiveFilters ? __('Try adjusting your search, price range or category.') : __('Get started by adding your first product.') }}
            </flux:text>
            @if ($this->hasActiveFilters)
                <flux:button wire:click="clearFilters">{{ __('Clear filters') }}</flux:button>
            @endif
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
            @foreach ($this->products as $product)
                <div wire:key="product-{{ $product->id }}" class="flex flex-col overflow-hidden rounded-xl border border-neutral-200 bg-white dark:border-neutral-700 dark:bg-zinc-900" data-test="product-card">
                    <div class="aspect-video w-full bg-zinc-100 dark:bg-zinc-800">
                        @if ($product->image_url)
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="size-full object-cover" loading="lazy" />
                        @else
                            <div class="flex size-full items-center justify-center text-zinc-400">
                                <flux:icon name="chart-bar" class="size-10" data-test="image-placeholder" />
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-1 flex-col gap-3 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <flux:heading class="truncate">{{ $product->name }}</flux:heading>
                                <flux:text class="truncate text-sm">{{ $product->category->name }}</flux:text>
                            </div>
                            <flux:badge size="sm" :color="$product->availability->color()">{{ $product->availability->label() }}</flux:badge>
                        </div>

                        <div class="flex items-end justify-between">
                            <div class="text-lg font-semibold">{{ config('app.seo.currency_symbol') }}{{ number_format((float) $product->price, 2) }}</div>
                            <flux:text class="text-sm">{{ __('Stock: :count', ['count' => $product->stock]) }}</flux:text>
                        </div>                    </div>
                </div>
            @endforeach
        </div>

        <flux:pagination :paginator="$this->products" />
    @endif

    {{-- Add / edit modal --}}
    <flux:modal name="product-form" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ __('Add product') }}</flux:heading>
                <flux:subheading>{{ __('Fill in the product details below.') }}</flux:subheading>
            </div>

            <flux:input wire:model="name" :label="__('Name')" type="text" required />

            <flux:select wire:model="categoryId" :label="__('Category')" required>
                <flux:select.option value="">{{ __('Select a category') }}</flux:select.option>
                @foreach ($this->categories as $categoryOption)
                    <flux:select.option :value="$categoryOption->id" wire:key="form-category-{{ $categoryOption->id }}">{{ $categoryOption->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="price" :label="__('Price')" type="number" min="0" step="0.01" required />
                <flux:input wire:model="stock" :label="__('Stock')" type="number" min="0" step="1" required />
            </div>

            <flux:textarea wire:model="description" :label="__('Description')" rows="3" />

            <flux:field>
                <flux:label>{{ __('Image') }}</flux:label>
                @if ($image && $image->isPreviewable())
                    <img src="{{ $image->temporaryUrl() }}" alt="" class="mb-2 h-28 rounded-lg object-cover" />
                @endif
                <flux:input wire:model="image" type="file" accept="image/*" />
                <flux:error name="image" />
            </flux:field>

            <flux:switch wire:model="isAvailable" :label="__('Available for sale')" :description="__('Turn off to hide this product from sale regardless of stock.')" />

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" data-test="save-product-button">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
