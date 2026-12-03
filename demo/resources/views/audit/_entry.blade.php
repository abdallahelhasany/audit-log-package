@php
    $badge = ['created' => 'ok', 'updated' => 'brand', 'restored' => 'ok', 'deleted' => 'danger', 'force_deleted' => 'danger'][$entry->event] ?? '';
    $actor = $entry->actor_name ?? 'unknown';
    $who = match ($entry->actor_kind) {
        'user' => $actor.' (user #'.$entry->actor_id.')',
        'system' => 'System job: '.$actor,
        'console' => 'Console: '.$actor,
        'job' => 'Queued job: '.$actor,
        default => $actor,
    };
@endphp
<div class="card flush entry">
    <div class="entry-head">
        <div class="entry-title">
            <span class="badge {{ $badge }}">{{ ucfirst(str_replace('_', ' ', $entry->event)) }}</span>
            <strong>{{ $who }}</strong>
        </div>
        <span class="meta tnum">{{ $entry->occurredAt()->setTimezone(config('app.timezone'))->format('j M Y, H:i:s') }} UTC</span>
    </div>
    <div class="actor-line">
        <span>By <strong>{{ $who }}</strong></span>
        @if($entry->ip_address)<span>IP <span class="mono">{{ $entry->ip_address }}</span></span>@endif
        @if($entry->user_agent)<span title="{{ $entry->user_agent }}">{{ \Illuminate\Support\Str::limit($entry->user_agent, 70) }}</span>@endif
        @unless($entry->ip_address || $entry->user_agent)<span>No request attached</span>@endunless
    </div>
    <table class="diff">
        <thead><tr><th>Field</th><th>Before</th><th>After</th></tr></thead>
        <tbody>
        @foreach($entry->changes() as $change)
            <tr>
                <td class="mono">{{ $change->field }}</td>
                <td class="before">@include('audit._value', ['known' => $change->hadOld, 'value' => $change->old])</td>
                <td class="after">@include('audit._value', ['known' => $change->hasNew, 'value' => $change->new])</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="hash mono">entry #{{ $entry->id }} · hash {{ \Illuminate\Support\Str::limit($entry->hash, 20, '…') }} · after {{ $entry->prev_hash ? \Illuminate\Support\Str::limit($entry->prev_hash, 20, '…') : 'start of chain' }}</div>
</div>
