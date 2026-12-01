{{-- Navbar from the PrimeDrive template, with real routes and @guest / @auth --}}
<header class="bg-dark">
    <nav class="navbar navbar-dark navbar-expand-lg">
        <div class="container">
            <a class="align-items-center d-inline-flex fw-bold h4 mb-0 navbar-brand text-primary text-uppercase" href="{{ route('home') }}">
                @include('partials.logo')
                <span>{{ config('app.name', 'Rentify') }}</span>
            </a>

            <button class="navbar-toggler rounded" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="{{ __('messages.nav.toggle') }}">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="me-auto navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link p-lg-3 {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">{{ __('messages.nav.home') }}</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link p-lg-3 {{ request()->routeIs('cars.*') ? 'active' : '' }}" href="{{ route('cars.index') }}">{{ __('messages.nav.fleet') }}</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link p-lg-3" href="{{ route('home') }}#categories">{{ __('messages.nav.categories') }}</a>
                    </li>
                </ul>

                <div class="d-flex flex-wrap align-items-center gap-2 py-1">
                    {{-- Language switcher: shows the OTHER language --}}
                    @if (app()->getLocale() === 'ar')
                        <a href="{{ route('lang.switch', 'en') }}" class="btn btn-link link-light text-decoration-none" lang="en">English</a>
                    @else
                        <a href="{{ route('lang.switch', 'ar') }}" class="btn btn-link link-light text-decoration-none" lang="ar">العربية</a>
                    @endif

                    @guest
                        <a href="{{ route('login') }}" class="btn btn-outline-primary px-4">{{ __('messages.nav.login') }}</a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="btn btn-primary px-4">{{ __('messages.nav.signup') }}</a>
                        @endif
                    @endguest

                    @auth
                        <div class="dropdown">
                            <button class="btn btn-outline-primary dropdown-toggle px-4" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                {{ auth()->user()->name }}
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><span class="dropdown-item-text small text-muted">{{ __('messages.roles.'.auth()->user()->role) }}</span></li>
                                <li><a class="dropdown-item" href="{{ route('dashboard') }}">{{ __('messages.nav.dashboard') }}</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item">{{ __('messages.nav.logout') }}</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    @endauth
                </div>
            </div>
        </div>
    </nav>
</header>
