@extends('layouts.app')
@section('title', $product->exists ? 'Edit product' : 'New product')
@section('content')
<div class="page-head">
    <div>
        <h1>{{ $product->exists ? 'Edit '.$product->name : 'New product' }}</h1>
        <p class="meta">Saving as {{ auth()->user()?->name }}. Only the fields you change are recorded.</p>
    </div>
</div>

<form method="post" class="card" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}">
    @csrf
    @if($product->exists) @method('put') @endif
    <div class="grid">
        <div>
            <label class="field" for="name">Name</label>
            <input id="name" name="name" value="{{ old('name', $product->name) }}" required>
            @error('name')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="field" for="sku">SKU</label>
            <input id="sku" name="sku" value="{{ old('sku', $product->sku) }}" required>
            @error('sku')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="field" for="price">Price</label>
            <input id="price" name="price" inputmode="decimal" value="{{ old('price', $product->price) }}" required>
            @error('price')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="field" for="stock">Stock</label>
            <input id="stock" name="stock" inputmode="numeric" value="{{ old('stock', $product->stock) }}" required>
            @error('stock')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="field" for="status">Status</label>
            <select id="status" name="status">
                @foreach(\App\Models\Product::STATUSES as $status)
                    <option value="{{ $status }}" @selected(old('status', $product->status) === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            @error('status')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="full">
            <label class="field" for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="3">{{ old('notes', $product->notes) }}</textarea>
            @error('notes')<p class="error">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="actions">
        <button class="btn">{{ $product->exists ? 'Save changes' : 'Create product' }}</button>
        <a href="{{ route('products.index') }}" class="btn quiet">Cancel</a>
    </div>
</form>
@endsection
