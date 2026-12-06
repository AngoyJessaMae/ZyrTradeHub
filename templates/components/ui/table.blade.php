@props(['headers'=>[]])
<div class="zyr-card overflow-hidden"><div class="table-responsive"><table {{ $attributes->merge(['class'=>'table align-middle mb-0']) }}><thead><tr>@foreach($headers as $header)<th scope="col">{{ $header }}</th>@endforeach</tr></thead><tbody>{{ $slot }}</tbody></table></div></div>
