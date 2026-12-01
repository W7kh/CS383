@extends('layouts.app')

@section('title', __('messages.auth.reset_title'))

@section('content')
<section class="bg-light py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="bg-white border shadow-sm">
                    @include('auth.partials.card-top', ['title' => __('messages.auth.reset_title')])

                    <div class="p-4">
                        <form method="POST" action="{{ route('password.update') }}">
                            @csrf
                            <input type="hidden" name="token" value="{{ $token }}">

                            <div class="mb-3">
                                <label for="email" class="form-label text-dark">{{ __('messages.fields.email') }}</label>
                                <input id="email" type="email" name="email" value="{{ $email ?? old('email') }}"
                                       class="form-control @error('email') is-invalid @enderror" required autocomplete="email" autofocus>
                                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label text-dark">{{ __('messages.fields.password') }}</label>
                                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
                                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label for="password-confirm" class="form-label text-dark">{{ __('messages.fields.password_confirm') }}</label>
                                <input id="password-confirm" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                            </div>
                            <button type="submit" class="btn btn-primary w-100 py-2">{{ __('messages.auth.reset_title') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
