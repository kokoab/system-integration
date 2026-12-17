@props(['name', 'id'])
@error($name)
    <div class="invalid-feedback" id="{{ $id }}-error"><x-icon name="circle-alert" />{{ $message }}</div>
@enderror
