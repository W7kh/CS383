@extends('layouts.dashboard')

@section('title', __('messages.maintenance.edit'))

@section('page')
    @include('partials.page-header', ['title' => __('messages.maintenance.edit').' #'.$maintenance->id])

    <form method="POST" action="{{ route('maintenances.update', $maintenance) }}" class="bg-white p-4 shadow-sm">
        @csrf
        @method('PUT')
        @include('maintenances._form', ['maintenance' => $maintenance])
        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary px-4">{{ __('messages.actions.update') }}</button>
            <a href="{{ route('maintenances.index') }}" class="btn btn-outline-dark">{{ __('messages.actions.cancel') }}</a>
        </div>
    </form>
@endsection
