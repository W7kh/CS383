@extends('layouts.dashboard')

@section('title', __('messages.cars.edit'))

@section('page')
    @include('partials.page-header', ['title' => __('messages.cars.edit').': '.$car->brand.' '.$car->model])

    <form method="POST" action="{{ route('admin.cars.update', $car) }}" enctype="multipart/form-data" class="bg-white p-4 shadow-sm">
        @csrf
        @method('PUT')
        @include('admin.cars._form', ['car' => $car])

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary px-4">{{ __('messages.actions.update') }}</button>
            <a href="{{ route('admin.cars.index') }}" class="btn btn-outline-dark">{{ __('messages.actions.cancel') }}</a>
        </div>
    </form>
@endsection
