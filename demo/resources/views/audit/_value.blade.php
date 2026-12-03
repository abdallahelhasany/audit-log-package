@if($known && $value !== null && $value !== '')
    <span class="value">{{ is_scalar($value) ? $value : json_encode($value) }}</span>
@elseif($known)
    <span class="empty">empty</span>
@else
    <span class="empty">not set</span>
@endif
