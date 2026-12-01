@extends('layouts.dashboard')

@section('title', __('messages.maintenance.add'))

@section('page')
    @include('partials.page-header', ['title' => __('messages.maintenance.add')])

    <form method="POST" action="{{ route('maintenances.store') }}" class="bg-white p-4 shadow-sm">
        @csrf
        @include('maintenances._form', ['maintenance' => null])
        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary px-4">{{ __('messages.actions.save') }}</button>
            <a href="{{ route('maintenances.index') }}" class="btn btn-outline-dark">{{ __('messages.actions.cancel') }}</a>
        </div>
    </form>
@endsection
