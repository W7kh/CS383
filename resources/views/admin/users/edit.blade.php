@extends('layouts.dashboard')

@section('title', __('messages.users.edit'))

@section('page')
    @include('partials.page-header', ['title' => __('messages.users.edit').': '.$user->name])

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="bg-white p-4 shadow-sm">
        @csrf
        @method('PUT')
        @include('admin.users._form', ['user' => $user])
        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary px-4">{{ __('messages.actions.update') }}</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-dark">{{ __('messages.actions.cancel') }}</a>
        </div>
    </form>
@endsection
