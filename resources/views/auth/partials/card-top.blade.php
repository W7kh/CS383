{{-- Dark header of the auth cards (login, register, password pages). Usage: @include('auth.partials.card-top', ['title' => ...]) --}}
<div class="bg-dark p-4 text-center">
    <span class="text-primary">@include('partials.logo', ['size' => '3em'])</span>
    <h1 class="fw-bold h4 mb-0 mt-2 text-white">{{ $title }}</h1>
</div>
