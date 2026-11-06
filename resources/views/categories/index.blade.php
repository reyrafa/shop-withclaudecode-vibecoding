<h1>Categories</h1>
@forelse ($categories as $category)
    <h3>{{ $category->name }}</h3>
    <p>{{ $category->products_count }} {{ Str::plural('product', $category->products_count) }}</p>
@empty
    <p>No categories yet.</p>
@endforelse
