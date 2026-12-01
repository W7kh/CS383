{{-- Layout for all logged-in pages: template navbar/footer + a role-based side menu. --}}
@extends('layouts.app')

@section('content')
    <div class="bg-light py-4">
        <div class="container">
            <div class="row g-4">
                <aside class="col-lg-3">
                    <nav class="list-group shadow-sm" aria-label="{{ __('messages.nav.dashboard') }}">
                        <div class="list-group-item bg-dark text-white">
                            <div class="fw-bold">{{ auth()->user()->name }}</div>
                            <div class="small text-primary">{{ __('messages.roles.'.auth()->user()->role) }}</div>
                        </div>

                        {{-- Menu items per role. Links are only shown; the routes themselves are protected by middleware. --}}
                        @if (auth()->user()->role === 'admin')
                            <a href="{{ route('admin.dashboard') }}" class="list-group-item list-group-item-action {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">{{ __('messages.nav.dashboard') }}</a>
                            <a href="{{ route('admin.cars.index') }}" class="list-group-item list-group-item-action {{ request()->routeIs('admin.cars.*') ? 'active' : '' }}">{{ __('messages.nav.manage_cars') }}</a>
                            <a href="{{ route('admin.categories.index') }}" class="list-group-item list-group-item-action {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">{{ __('messages.nav.categories') }}</a>
                            <a href="{{ route('admin.users.index') }}" class="list-group-item list-group-item-action {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">{{ __('messages.nav.users') }}</a>
                            <a href="{{ route('admin.activity-logs.index') }}" class="list-group-item list-group-item-action {{ request()->routeIs('admin.activity-logs.*') ? 'active' : '' }}">{{ __('messages.nav.activity_logs') }}</a>
                        @elseif (auth()->user()->role === 'agent')
                            <a href="{{ route('agent.dashboard') }}" class="list-group-item list-group-item-action {{ request()->routeIs('agent.dashboard') ? 'active' : '' }}">{{ __('messages.nav.dashboard') }}</a>
                        @else
                            <a href="{{ route('customer.dashboard') }}" class="list-group-item list-group-item-action {{ request()->routeIs('customer.dashboard') ? 'active' : '' }}">{{ __('messages.nav.dashboard') }}</a>
                        @endif

                        {{-- Bookings: everyone (customers see only their own) --}}
                        <a href="{{ route('bookings.index') }}" class="list-group-item list-group-item-action {{ request()->routeIs('bookings.*') ? 'active' : '' }}">
                            {{ auth()->user()->role === 'customer' ? __('messages.nav.my_bookings') : __('messages.nav.bookings') }}
                        </a>

                        {{-- Staff only --}}
                        @can('manage-bookings')
                            <a href="{{ route('payments.index') }}" class="list-group-item list-group-item-action {{ request()->routeIs('payments.*') ? 'active' : '' }}">{{ __('messages.nav.payments') }}</a>
                            <a href="{{ route('maintenances.index') }}" class="list-group-item list-group-item-action {{ request()->routeIs('maintenances.*') ? 'active' : '' }}">{{ __('messages.nav.maintenance') }}</a>
                        @endcan

                        <a href="{{ route('cars.index') }}" class="list-group-item list-group-item-action">{{ __('messages.nav.fleet') }}</a>
                    </nav>

                    {{-- Bonus feature: connect this account to the Telegram bot --}}
                    <div class="bg-white shadow-sm p-3 mt-3 small">
                        <div class="fw-bold text-dark mb-1">
                            {{ __('messages.telegram.card_title') }}
                            @if (auth()->user()->telegram_chat_id)
                                <span class="badge text-bg-success ms-1">{{ __('messages.telegram.connected') }}</span>
                            @endif
                        </div>
                        <p class="mb-2">{{ __('messages.telegram.card_text') }}</p>
                        @if (auth()->user()->telegram_chat_id)
                            <form method="POST" action="{{ route('telegram.unlink') }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-secondary w-100">{{ __('messages.telegram.disconnect') }}</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('telegram.link') }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-primary w-100">{{ __('messages.telegram.connect') }}</button>
                            </form>
                        @endif
                    </div>
                </aside>

                <div class="col-lg-9">
                    @include('partials.alerts')
                    @yield('page')
                </div>
            </div>
        </div>
    </div>
@endsection
