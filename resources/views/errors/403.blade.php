@extends('layouts.app')

@section('title', '403')

@section('content')
    <section class="py-5">
        <div class="container py-5 text-center">
            <p class="display-1 fw-bold text-primary mb-0">403</p>
            <h1 class="fw-bold h3 text-dark">{{ __('messages.errors.403_title') }}</h1>
            <p class="mb-4">{{ __('messages.errors.403_text') }}</p>
            <a href="{{ route('home') }}" class="btn btn-primary px-4">{{ __('messages.errors.back_home') }}</a>
        </div>
    </section>
@endsection
