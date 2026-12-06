@props(['items'])
@if(method_exists($items,'links'))<div class="mt-4">{{ $items->onEachSide(1)->links() }}</div>@endif
