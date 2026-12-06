@props(['name','label'=>null,'type'=>'text','value'=>null,'required'=>false,'placeholder'=>null,'id'=>null])
@php($fieldId = $id ?? preg_replace('/[^A-Za-z0-9_-]/', '-', $name))
<div {{ $attributes->only('class')->merge(['class'=>'mb-3']) }}>
	<label class="form-label fw-semibold" for="{{ $fieldId }}">{{ $label ?? str($name)->headline() }} @if($required)<span class="text-danger">*</span>@endif</label>
	<input {{ $attributes->except('class')->merge(['id'=>$fieldId,'class'=>'form-control'.($errors->has($name)?' is-invalid':'')]) }} name="{{ $name }}" type="{{ $type }}" value="{{ old($name,$value) }}" @if($placeholder) placeholder="{{ $placeholder }}" @endif @required($required)>
	@error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
