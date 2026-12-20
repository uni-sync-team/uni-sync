@props(['name'])
@error($name)
    <p class="err" role="alert">{{ $message }}</p>
@enderror
