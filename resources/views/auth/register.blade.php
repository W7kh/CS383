@extends('layouts.app')

@section('title', __('messages.auth.register'))

@section('content')
<section class="bg-light py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="bg-white border shadow-sm">
                    @include('auth.partials.card-top', ['title' => __('messages.auth.register')])

                    <div class="p-4">
                        <form method="POST" action="{{ route('register') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="name" class="form-label text-dark">{{ __('messages.fields.name') }}</label>
                                <input id="name" type="text" name="name" value="{{ old('name') }}"
                                       class="form-control @error('name') is-invalid @enderror" required autocomplete="name" autofocus>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label text-dark">{{ __('messages.fields.email') }}</label>
                                <input id="email" type="email" name="email" value="{{ old('email') }}"
                                       class="form-control @error('email') is-invalid @enderror" required autocomplete="email">
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="phone" class="form-label text-dark">{{ __('messages.fields.phone') }} <span class="small text-muted">({{ __('messages.fields.optional') }})</span></label>
                                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" dir="ltr"
                                       class="form-control @error('phone') is-invalid @enderror" autocomplete="tel">
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label for="password" class="form-label text-dark">{{ __('messages.fields.password') }}</label>
                                    <input id="password" type="password" name="password"
                                           class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-sm-6">
                                    <label for="password-confirm" class="form-label text-dark">{{ __('messages.fields.password_confirm') }}</label>
                                    <input id="password-confirm" type="password" name="password_confirmation"
                                           class="form-control" required autocomplete="new-password">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2">{{ __('messages.auth.register') }}</button>

                            <p class="mt-3 mb-0 small">
                                <a href="{{ route('login') }}">{{ __('messages.auth.have_account') }}</a>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
