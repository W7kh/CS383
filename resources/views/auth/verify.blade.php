@extends('layouts.app')

@section('title', __('messages.auth.verify_title'))

@section('content')
<section class="bg-light py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="bg-white border shadow-sm">
                    @include('auth.partials.card-top', ['title' => __('messages.auth.verify_title')])

                    <div class="p-4">
                        @if (session('resent'))
                            <div class="alert alert-success" role="alert">{{ __('messages.auth.verify_sent') }}</div>
                        @endif

                        <p>{{ __('messages.auth.verify_text') }}</p>
                        <form method="POST" action="{{ route('verification.resend') }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-primary">{{ __('messages.auth.verify_resend') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
