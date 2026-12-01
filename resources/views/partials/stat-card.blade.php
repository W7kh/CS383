{{-- Dashboard number card. Usage: @include('partials.stat-card', ['label' => '...', 'value' => 12, 'color' => 'primary']) --}}
<div class="col">
    <div class="bg-white border-top border-4 border-{{ $color ?? 'primary' }} h-100 p-3 shadow-sm">
        <div class="small text-uppercase">{{ $label }}</div>
        <div class="fw-bold h3 mb-0 text-dark">{{ $value }}</div>
    </div>
</div>
