@extends('layouts.app')
@section('title', 'History of '.$productName)
@section('content')
<div class="page-head">
    <div>
        <h1>{{ $productName }}</h1>
        <p class="meta">
            Record history · {{ $entries->count() }} {{ \Illuminate\Support\Str::plural('entry', $entries->count()) }}, newest first
            @unless($product) · <span class="badge danger">deleted</span> @endunless
        </p>
    </div>
    <div style="display:flex;gap:8px">
        @if($product)<a href="{{ route('products.edit', $product) }}" class="btn secondary">Edit product</a>@endif
        <a href="{{ route('audit.integrity') }}" class="btn secondary">Check integrity</a>
    </div>
</div>

@foreach($entries as $entry)
    @include('audit._entry', ['entry' => $entry])
@endforeach
@endsection
