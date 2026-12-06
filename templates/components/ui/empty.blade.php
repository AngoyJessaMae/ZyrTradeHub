@props(['title'=>'Nothing here yet','message'=>'There are no records to display.','icon'=>'inbox'])
<div class="zyr-empty"><i data-lucide="{{ $icon }}" width="36" class="text-muted" aria-hidden="true"></i><h3 class="h6 mt-3">{{ $title }}</h3><p class="small text-muted mb-0">{{ $message }}</p>{{ $slot }}</div>
