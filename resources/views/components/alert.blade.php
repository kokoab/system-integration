{{-- An error that belongs to the whole form or page, not to one field. --}}
<div {{ $attributes->class('alert alert-danger') }} role="alert"><x-icon name="circle-alert" />{{ $slot }}</div>
