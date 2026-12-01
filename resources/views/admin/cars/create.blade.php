@extends('layouts.dashboard')

@section('title', __('messages.cars.add'))

@section('page')
    @include('partials.page-header', ['title' => __('messages.cars.add')])

    {{-- enctype is required for file uploads --}}
    <form method="POST" action="{{ route('admin.cars.store') }}" enctype="multipart/form-data" class="bg-white p-4 shadow-sm">
        @csrf
        @include('admin.cars._form', ['car' => null])

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary px-4">{{ __('messages.actions.save') }}</button>
            <a href="{{ route('admin.cars.index') }}" class="btn btn-outline-dark">{{ __('messages.actions.cancel') }}</a>
        </div>
    </form>
@endsection
