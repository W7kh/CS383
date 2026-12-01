@extends('layouts.app')

@section('title', __('messages.auth.login'))

@section('content')
<section class="bg-light py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="bg-white border shadow-sm">
                    @include('auth.partials.card-top', ['title' => __('messages.auth.login')])

                    <div class="p-4">
                        <form method="POST" action="{{ route('login') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="email" class="form-label text-dark">{{ __('messages.fields.email') }}</label>
                                <input id="email" type="email" name="email" value="{{ old('email') }}"
                                       class="form-control @error('email') is-invalid @enderror" required autocomplete="email" autofocus>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label text-dark">{{ __('messages.fields.password') }}</label>
                                <input id="password" type="password" name="password"
                                       class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                                <label class="form-check-label" for="remember">{{ __('messages.auth.remember') }}</label>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2">{{ __('messages.auth.login') }}</button>

                            <div class="d-flex justify-content-between flex-wrap gap-2 mt-3 small">
                                @if (Route::has('password.request'))
                                    <a href="{{ route('password.request') }}">{{ __('messages.auth.forgot') }}</a>
                                @endif
                                <a href="{{ route('register') }}">{{ __('messages.auth.no_account') }}</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
