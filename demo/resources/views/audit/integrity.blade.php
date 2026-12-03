@extends('layouts.app')
@section('title', 'Integrity')
@section('content')
<div class="page-head">
    <div>
        <h1>Integrity</h1>
        <p class="meta">The same check as <span class="mono">php artisan audit:verify</span>, run now over {{ $total }} entries.</p>
    </div>
</div>

<div class="card">
    <div class="status-panel">
        <span class="status-dot {{ $result->valid ? 'ok' : 'bad' }}"></span>
        <div>
            <h2>{{ $result->valid ? 'Chain intact' : 'Chain broken' }}</h2>
            @if($result->valid)
                <p class="meta" style="margin-top:4px">Every entry matches its own hash and the hash of the entry before it. {{ $result->checked }} entries checked.</p>
            @else
                <p style="margin-top:4px">First break at <strong>entry #{{ $result->brokenEntryId }}</strong> ({{ str_replace('_', ' ', (string) $result->breakType) }}).</p>
                <p class="meta" style="margin-top:4px">{{ $result->message }}</p>
                <p style="margin-top:12px"><a href="{{ route('audit.activity') }}">Open activity</a></p>
            @endif
        </div>
    </div>
</div>

<div class="card">
    <h2 style="margin-bottom:12px">Chain head</h2>
    <p class="mono value">{{ $result->head ?? 'empty' }}</p>
    <p class="meta" style="margin-top:8px">Store this value somewhere the database owner cannot edit, then run <span class="mono">php artisan audit:verify --expect-head=…</span> to catch a log that was cut back.</p>
</div>
@endsection
