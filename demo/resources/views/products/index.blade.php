@extends('layouts.app')
@section('title', 'Products')
@section('content')
<div class="page-head">
    <div>
        <h1>Products</h1>
        <p class="meta">Every save, here or anywhere else, is written to the audit log with who did it.</p>
    </div>
    <a href="{{ route('products.create') }}" class="btn">New product</a>
</div>

<div class="card flush">
    <table>
        <thead>
            <tr><th>Name</th><th>SKU</th><th class="num">Price</th><th class="num">Stock</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
        @forelse($products as $product)
            <tr>
                <td>{{ $product->name }}</td>
                <td class="mono">{{ $product->sku }}</td>
                <td class="num">{{ number_format((float) $product->price, 2) }}</td>
                <td class="num">{{ $product->stock }}</td>
                <td><span class="badge {{ ['active' => 'ok', 'draft' => 'warn', 'archived' => ''][$product->status] }}">{{ $product->status }}</span></td>
                <td style="text-align:right;white-space:nowrap">
                    <a href="{{ route('products.history', $product->id) }}" class="btn quiet small">History</a>
                    <a href="{{ route('products.edit', $product) }}" class="btn quiet small">Edit</a>
                    <form method="post" action="{{ route('products.destroy', $product) }}" class="inline" onsubmit="return confirm('Delete {{ $product->name }}? Its history is kept.')">
                        @csrf @method('delete')
                        <button class="btn quiet small danger">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty" style="padding:32px;text-align:center">No products yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
