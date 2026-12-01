@extends('layouts.dashboard')

@section('title', __('messages.nav.activity_logs'))

@section('page')
    @include('partials.page-header', ['title' => __('messages.nav.activity_logs')])

    <div class="bg-white p-3 shadow-sm">
        @if ($logs->isEmpty())
            <p class="mb-0">{{ __('messages.logs.none') }}</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle small">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('messages.logs.time') }}</th>
                            <th scope="col">{{ __('messages.logs.user') }}</th>
                            <th scope="col">{{ __('messages.logs.action') }}</th>
                            <th scope="col">{{ __('messages.logs.description') }}</th>
                            <th scope="col">IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="text-nowrap">{{ $log->created_at->format('Y-m-d H:i') }}</td>
                                <td>{{ $log->user?->name ?? '-' }}</td>
                                <td><code>{{ $log->action }}</code></td>
                                <td>{{ $log->description }}</td>
                                <td dir="ltr">{{ $log->ip_address }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $logs->links() }}
        @endif
    </div>
@endsection
