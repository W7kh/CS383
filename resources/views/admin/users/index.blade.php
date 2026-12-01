@extends('layouts.dashboard')

@section('title', __('messages.nav.users'))

@section('page')
    @include('partials.page-header', [
        'title' => __('messages.nav.users'),
        'action' => route('admin.users.create'),
        'actionLabel' => __('messages.users.add'),
    ])

    <form method="GET" action="{{ route('admin.users.index') }}" class="bg-white p-3 mb-3 shadow-sm row g-2 align-items-end">
        <div class="col-md-6">
            <label for="search" class="form-label small">{{ __('messages.actions.search') }}</label>
            <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('messages.users.search_placeholder') }}">
        </div>
        <div class="col-md-4">
            <label for="role" class="form-label small">{{ __('messages.users.role') }}</label>
            <select id="role" name="role" class="form-select">
                <option value="">{{ __('messages.actions.all') }}</option>
                @foreach (['admin', 'agent', 'customer'] as $role)
                    <option value="{{ $role }}" @selected(request('role') === $role)>{{ __('messages.roles.'.$role) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-auto ms-auto">
            <button type="submit" class="btn btn-dark px-4">{{ __('messages.actions.filter') }}</button>
        </div>
    </form>

    <div class="bg-white p-3 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle small">
                <thead>
                    <tr>
                        <th scope="col">{{ __('messages.fields.name') }}</th>
                        <th scope="col">{{ __('messages.fields.email') }}</th>
                        <th scope="col">{{ __('messages.fields.phone') }}</th>
                        <th scope="col">{{ __('messages.users.role') }}</th>
                        <th scope="col">{{ __('messages.stats.bookings') }}</th>
                        <th scope="col" class="text-end">{{ __('messages.actions.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td class="fw-bold text-dark">{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td dir="ltr">{{ $user->phone }}</td>
                            <td><span class="badge text-bg-{{ $user->role === 'admin' ? 'dark' : ($user->role === 'agent' ? 'primary' : 'light border') }}">{{ __('messages.roles.'.$user->role) }}</span></td>
                            <td>{{ $user->bookings_count }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-primary">{{ __('messages.actions.edit') }}</a>
                                @if ($user->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="d-inline"
                                          onsubmit="return confirm(@js(__('messages.actions.confirm_delete')))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('messages.actions.delete') }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </div>
@endsection
