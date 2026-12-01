@extends('layouts.dashboard')

@section('title', __('messages.nav.manage_cars'))

@section('page')
    @include('partials.page-header', [
        'title' => __('messages.nav.manage_cars'),
        'action' => route('admin.cars.create'),
        'actionLabel' => __('messages.cars.add'),
    ])

    {{-- Search / filter (GET form, no CSRF needed) --}}
    <form method="GET" action="{{ route('admin.cars.index') }}" class="bg-white p-3 mb-3 shadow-sm row g-2 align-items-end">
        <div class="col-md-5">
            <label for="search" class="form-label small">{{ __('messages.actions.search') }}</label>
            <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('messages.cars.search_placeholder') }}">
        </div>
        <div class="col-md-3">
            <label for="status" class="form-label small">{{ __('messages.cars.status') }}</label>
            <select id="status" name="status" class="form-select">
                <option value="">{{ __('messages.actions.all') }}</option>
                @foreach (['available', 'rented', 'maintenance'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('messages.car_status.'.$status) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 form-check ms-2 mb-2">
            <input class="form-check-input" type="checkbox" id="trashed" name="trashed" value="1" @checked(request()->boolean('trashed'))>
            <label class="form-check-label small" for="trashed">{{ __('messages.cars.show_deleted') }}</label>
        </div>
        <div class="col-md-auto ms-auto">
            <button type="submit" class="btn btn-dark px-4">{{ __('messages.actions.filter') }}</button>
        </div>
    </form>

    <div class="bg-white p-3 shadow-sm">
        @if ($cars->isEmpty())
            <p class="mb-0">{{ __('messages.cars.none') }}</p>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('messages.cars.photo') }}</th>
                            <th scope="col">{{ __('messages.cars.car') }}</th>
                            <th scope="col">{{ __('messages.cars.registration_number') }}</th>
                            <th scope="col">{{ __('messages.cars.category') }}</th>
                            <th scope="col">{{ __('messages.cars.daily_price') }}</th>
                            <th scope="col">{{ __('messages.cars.status') }}</th>
                            <th scope="col" class="text-end">{{ __('messages.actions.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cars as $car)
                            <tr>
                                <td><img src="{{ $car->imageUrl() }}" alt="" width="64" height="48" class="car-card-img"></td>
                                <td class="fw-bold text-dark">{{ $car->brand }} {{ $car->model }} <span class="fw-normal text-muted">{{ $car->manufacturing_year }}</span></td>
                                <td dir="ltr">{{ $car->registration_number }}</td>
                                <td>{{ $car->category->name }}</td>
                                <td class="text-nowrap">{{ number_format($car->daily_price, 2) }}</td>
                                <td>@include('partials.car-status', ['status' => $car->status])</td>
                                <td class="text-end text-nowrap">
                                    @if ($car->trashed())
                                        <form method="POST" action="{{ route('admin.cars.restore', $car) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-success">{{ __('messages.actions.restore') }}</button>
                                        </form>
                                    @else
                                        <a href="{{ route('cars.show', $car) }}" class="btn btn-sm btn-outline-dark">{{ __('messages.actions.view') }}</a>
                                        <a href="{{ route('admin.cars.edit', $car) }}" class="btn btn-sm btn-outline-primary">{{ __('messages.actions.edit') }}</a>
                                        <form method="POST" action="{{ route('admin.cars.destroy', $car) }}" class="d-inline"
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
            {{ $cars->links() }}
        @endif
    </div>
@endsection
