@extends('layouts.app')
@section('title', 'Activity')
@section('content')
<div class="page-head">
    <div>
        <h1>Activity</h1>
        <p class="meta">The latest {{ $entries->count() }} audit entries across all products.</p>
    </div>
</div>
<div class="card flush">
    <table>
        <thead><tr><th class="num">#</th><th>When (UTC)</th><th>Event</th><th>Product</th><th>Actor</th><th>Fields</th></tr></thead>
        <tbody>
        @foreach($entries as $entry)
            @php
                $name = $entry->new_values['name'] ?? $entry->old_values['name'] ?? null;
                $name ??= \App\Models\Product::find($entry->auditable_id)?->name ?? 'Product #'.$entry->auditable_id;
            @endphp
            <tr>
                <td class="num meta">{{ $entry->id }}</td>
                <td class="tnum">{{ $entry->occurredAt()->format('j M, H:i:s') }}</td>
                <td><span class="badge {{ ['created' => 'ok', 'updated' => 'brand', 'deleted' => 'danger'][$entry->event] ?? '' }}">{{ $entry->event }}</span></td>
                <td><a href="{{ route('products.history', $entry->auditable_id) }}">{{ $name }}</a></td>
                <td>{{ $entry->actor_name }} <span class="meta">{{ $entry->actor_kind }}</span></td>
                <td class="mono">{{ implode(', ', array_keys($entry->new_values ?? $entry->old_values ?? [])) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
