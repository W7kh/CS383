@extends('layouts.dashboard')

@section('title', __('messages.nav.categories'))

@section('page')
    @include('partials.page-header', [
        'title' => __('messages.nav.categories'),
        'action' => route('admin.categories.create'),
        'actionLabel' => __('messages.categories.add'),
    ])

    <div class="bg-white p-3 shadow-sm">
        @if ($categories->isEmpty())
            <p class="mb-0">{{ __('messages.categories.empty') }}</p>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('messages.categories.name') }}</th>
                            <th scope="col">{{ __('messages.categories.description') }}</th>
                            <th scope="col">{{ __('messages.nav.fleet') }}</th>
                            <th scope="col" class="text-end">{{ __('messages.actions.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td class="fw-bold text-dark">{{ $category->name }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($category->description, 80) }}</td>
                                <td>{{ $category->cars_count }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-primary">{{ __('messages.actions.edit') }}</a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="d-inline"
                                          onsubmit="return confirm(@js(__('messages.actions.confirm_delete')))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('messages.actions.delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $categories->links() }}
        @endif
    </div>
@endsection
