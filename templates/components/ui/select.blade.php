@props(['name','label','options'=>[],'value'=>null,'required'=>false,'id'=>null])
@php($fieldId = $id ?? preg_replace('/[^A-Za-z0-9_-]/', '-', $name))
<div {{ $attributes->only('class')->merge(['class'=>'mb-3']) }}>
	<label class="form-label fw-semibold" for="{{ $fieldId }}">{{ $label }} @if($required)<span class="text-danger">*</span>@endif</label>
	<select {{ $attributes->except('class')->merge(['id'=>$fieldId,'class'=>'form-select'.($errors->has($name)?' is-invalid':'')]) }} name="{{ $name }}" @required($required)>{{ $slot }}@foreach($options as $key=>$option)<option value="{{ $key }}" @selected(old($name,$value)==$key)>{{ $option }}</option>@endforeach</select>
	@error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
