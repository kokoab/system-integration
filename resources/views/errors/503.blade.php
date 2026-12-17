{{-- Try again reloads the page, or after a failed form goes back to the form (a form's address may not accept a reload). --}}
<x-error-page title="Can't connect. Check your connection." icon="wifi-off" :action-href="request()->isMethod('get') ? url()->current() : url()->previous()" action-label="Try again" />
