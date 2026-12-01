@extends('layouts.app')

@section('title', __('messages.auth.confirm_title'))

@section('content')
<section class="bg-light py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="bg-white border shadow-sm">
                    @include('auth.partials.card-top', ['title' => __('messages.auth.confirm_title')])

                    <div class="p-4">
                        <p>{{ __('messages.auth.confirm_text') }}</p>

                        <form method="POST" action="{{ route('password.confirm') }}">
                            @csrf
                            <div class="mb-3">
                                <label for="password" class="form-label text-dark">{{ __('messages.fields.password') }}</label>
                                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
                                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <button type="submit" class="btn btn-primary w-100 py-2">{{ __('messages.auth.confirm_title') }}</button>
                            @if (Route::has('password.request'))
                                <p class="mt-3 mb-0 small"><a href="{{ route('password.request') }}">{{ __('messages.auth.forgot') }}</a></p>
                            @endif
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
