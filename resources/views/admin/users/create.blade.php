@extends('layouts.dashboard')

@section('title', __('messages.users.add'))

@section('page')
    @include('partials.page-header', ['title' => __('messages.users.add')])

    <form method="POST" action="{{ route('admin.users.store') }}" class="bg-white p-4 shadow-sm">
        @csrf
        @include('admin.users._form', ['user' => null])
        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary px-4">{{ __('messages.actions.save') }}</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-dark">{{ __('messages.actions.cancel') }}</a>
        </div>
    </form>
@endsection
