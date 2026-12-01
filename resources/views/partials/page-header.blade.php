{{-- Page title with the template's orange underline and an optional action button.
     Usage: @include('partials.page-header', ['title' => '...', 'action' => route(...), 'actionLabel' => '...']) --}}
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="fw-bold h3 mb-2 text-dark">{{ $title }}</h1>
        <div class="bg-primary title-bar"></div>
    </div>
    @isset($action)
        <a href="{{ $action }}" class="btn btn-primary px-4">{{ $actionLabel }}</a>
    @endisset
</div>
