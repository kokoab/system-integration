@props(['user'])
{{--
    The one sidebar. At 992 px and wider it stays on the left; below that it becomes a
    menu that slides in (Bootstrap offcanvas-lg), with the same items.
--}}
<aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="Main">
    <div class="sidebar-inner">
        <div class="d-flex align-items-start justify-content-between">
            <a href="{{ route('home') }}" class="brand"><img src="{{ asset('images/logo.svg') }}" alt="" width="28" height="28">Talaan</a>
            <button type="button" class="btn btn-icon text-white d-lg-none me-2" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close menu">
                <x-icon name="x" />
            </button>
        </div>
        <nav>
            <ul class="nav-list">
                @foreach (config('navigation') as $item)
                    @can($item['permission']->value)
                        <li>
                            <a href="{{ route($item['route']) }}" class="nav-item-link"
                                @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                                <x-icon :name="$item['icon']" />{{ $item['label'] }}
                            </a>
                        </li>
                    @endcan
                @endforeach
            </ul>
        </nav>
        <div class="sidebar-person">
            <x-person :name="$user->name" :detail="ucfirst($user->getRoleNames()->first())" />
            <form method="POST" action="{{ route('sign-out') }}">
                @csrf
                <button type="submit" class="sign-out"><x-icon name="log-out" />Sign out</button>
            </form>
        </div>
    </div>
</aside>
