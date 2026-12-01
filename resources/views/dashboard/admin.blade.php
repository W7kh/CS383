@extends('layouts.dashboard')

@section('title', __('messages.dashboard.admin_title'))

@section('page')
    @include('partials.page-header', ['title' => __('messages.dashboard.admin_title')])

    {{-- Statistic cards --}}
    <div class="row row-cols-2 row-cols-md-4 g-3 mb-4">
        @include('partials.stat-card', ['label' => __('messages.stats.total_cars'), 'value' => $stats['total_cars']])
        @include('partials.stat-card', ['label' => __('messages.stats.available_cars'), 'value' => $stats['available_cars'], 'color' => 'success'])
        @include('partials.stat-card', ['label' => __('messages.stats.unavailable_cars'), 'value' => $stats['unavailable_cars'], 'color' => 'secondary'])
        @include('partials.stat-card', ['label' => __('messages.stats.customers'), 'value' => $stats['customers'], 'color' => 'dark'])
        @include('partials.stat-card', ['label' => __('messages.stats.agents'), 'value' => $stats['agents'], 'color' => 'dark'])
        @include('partials.stat-card', ['label' => __('messages.stats.bookings'), 'value' => $stats['bookings']])
        @include('partials.stat-card', ['label' => __('messages.stats.pending_bookings'), 'value' => $stats['pending_bookings'], 'color' => 'warning'])
        @include('partials.stat-card', ['label' => __('messages.stats.revenue'), 'value' => number_format($stats['revenue'], 2), 'color' => 'success'])
    </div>

    {{-- Charts (Chart.js) --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="bg-white h-100 p-3 shadow-sm">
                <h2 class="fw-bold h6 text-dark">{{ __('messages.stats.monthly_revenue') }}</h2>
                <canvas id="revenueChart" height="160" role="img" aria-label="{{ __('messages.stats.monthly_revenue') }}"></canvas>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="bg-white h-100 p-3 shadow-sm">
                <h2 class="fw-bold h6 text-dark">{{ __('messages.stats.booking_status') }}</h2>
                <canvas id="statusChart" height="220" role="img" aria-label="{{ __('messages.stats.booking_status') }}"></canvas>
            </div>
        </div>
    </div>

    {{-- Recent bookings --}}
    <div class="bg-white p-3 shadow-sm">
        <h2 class="fw-bold h6 text-dark">{{ __('messages.stats.recent_bookings') }}</h2>
        @include('dashboard.partials.bookings-table', ['bookings' => $recentBookings])
    </div>
@endsection

@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    {{-- Chart data comes from Admin\DashboardController. The json directive encodes it safely as JSON. --}}
    <script>
        const revenue = @json($revenueChart);
        const statuses = @json($statusChart);

        new Chart(document.getElementById('revenueChart'), {
            type: 'bar',
            data: {
                labels: revenue.labels,
                datasets: [{ label: @json(__('messages.stats.revenue')), data: revenue.data, backgroundColor: '#ff8600' }]
            },
            options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
        });

        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: statuses.labels,
                datasets: [{
                    data: statuses.data,
                    // same colours as the status badges (partials/booking-status.blade.php)
                    backgroundColor: ['#ffc107', '#9ec5e8', '#ff8600', '#198754', '#611c11', '#dc3545']
                }]
            },
            options: { plugins: { legend: { position: 'bottom' } } }
        });
    </script>
@endsection
