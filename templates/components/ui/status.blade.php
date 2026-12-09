@props(['value','label'=>null,'tone'=>null])
@php
    if ($value instanceof BackedEnum) {
        $value = $value->value;
    }
    $tone = $tone ?? match(strtolower($value)) {
        'approved','active','paid','completed','in_stock' => 'success',
        'pending','draft','processing','low_stock' => 'warning',
        'suspended','archived','cancelled','out_of_stock' => 'danger',
        default => 'neutral'
    };
@endphp
<span class="zyr-status zyr-status-{{ $tone }}">{{ $label ?? str($value)->replace('_',' ')->title() }}</span>
