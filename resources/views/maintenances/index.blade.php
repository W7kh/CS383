@extends('layouts.dashboard')

@section('title', __('messages.nav.maintenance'))

@section('page')
    @include('partials.page-header', [
        'title' => __('messages.nav.maintenance'),
        'action' => route('maintenances.create'),
        'actionLabel' => __('messages.maintenance.add'),
    ])

    <form method="GET" action="{{ route('maintenances.index') }}" class="bg-white p-3 mb-3 shadow-sm row g-2 align-items-end">
        <div class="col-md-4">
            <label for="status" class="form-label small">{{ __('messages.maintenance.status') }}</label>
            <select id="status" name="status" class="form-select">
                <option value="">{{ __('messages.actions.all') }}</option>
                @foreach (['in_progress', 'completed'] as $option)
                    <option value="{{ $option }}" @selected(request('status') === $option)>{{ __('messages.maintenance_status.'.$option) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-auto ms-auto">
            <button type="submit" class="btn btn-dark px-4">{{ __('messages.actions.filter') }}</button>
        </div>
    </form>

    <div class="bg-white p-3 shadow-sm">
        @if ($maintenances->isEmpty())
            <p class="mb-0">{{ __('messages.maintenance.none') }}</p>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('messages.maintenance.date') }}</th>
                            <th scope="col">{{ __('messages.bookings.car') }}</th>
                            <th scope="col">{{ __('messages.maintenance.description') }}</th>
                            <th scope="col">{{ __('messages.maintenance.cost') }}</th>
                            <th scope="col">{{ __('messages.maintenance.status') }}</th>
                            <th scope="col" class="text-end">{{ __('messages.actions.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($maintenances as $maintenance)
                            <tr>
                                <td class="text-nowrap">{{ $maintenance->maintenance_date->format('Y-m-d') }}</td>
                                <td>{{ $maintenance->car->brand }} {{ $maintenance->car->model }} <span class="text-muted" dir="ltr">{{ $maintenance->car->registration_number }}</span></td>
                                <td>{{ \Illuminate\Support\Str::limit($maintenance->description, 70) }}</td>
                                <td class="text-nowrap">{{ number_format($maintenance->cost, 2) }}</td>
                                <td>
                                    <span class="badge text-bg-{{ $maintenance->status === 'in_progress' ? 'warning' : 'success' }}">{{ __('messages.maintenance_status.'.$maintenance->status) }}</span>
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($maintenance->status === 'in_progress')
                                        <form method="POST" action="{{ route('maintenances.complete', $maintenance) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-success">{{ __('messages.maintenance.mark_completed') }}</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('maintenances.edit', $maintenance) }}" class="btn btn-sm btn-outline-primary">{{ __('messages.actions.edit') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $maintenances->links() }}
        @endif
    </div>
@endsection
