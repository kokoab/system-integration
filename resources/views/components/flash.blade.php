{{-- A short success message after an action. It leaves by itself (public/js/talaan.js). --}}
@if (session('status'))
    <div class="flash" role="status" data-flash><x-icon name="circle-check" />{{ session('status') }}</div>
@endif
