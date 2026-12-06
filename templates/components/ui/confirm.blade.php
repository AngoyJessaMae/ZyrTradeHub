@props(['title'=>'Confirm action','message'=>'Are you sure?','action'=>'#'])
<form method="POST" action="{{ $action }}" data-confirm="{{ $message }}" {{ $attributes }}>{{ csrf_field() }}{{ $slot }}</form>
