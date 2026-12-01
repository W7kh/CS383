{{-- Footer from the PrimeDrive template, simplified --}}
<footer class="bg-dark pt-5 text-white">
    <div class="container">
        <div class="row">
            <div class="col-lg-5 py-3">
                <a class="align-items-center d-inline-flex fw-bold gap-2 h3 lh-1 link-primary mb-3 text-decoration-none text-uppercase" href="{{ route('home') }}">
                    @include('partials.logo', ['size' => '3em'])
                    <span>{{ config('app.name', 'Rentify') }}</span>
                </a>
                <p class="text-white-50">{{ __('messages.footer.about') }}</p>
            </div>
            <div class="col-md col-sm-6 py-3">
                <h2 class="fw-bold h5 mb-0 text-info">{{ __('messages.footer.links') }}</h2>
                <hr class="d-inline-block mb-4 w-25">
                <ul class="list-unstyled">
                    <li class="mb-3"><a href="{{ route('home') }}" class="link-light">{{ __('messages.nav.home') }}</a></li>
                    <li class="mb-3"><a href="{{ route('cars.index') }}" class="link-light">{{ __('messages.nav.fleet') }}</a></li>
                    <li class="mb-3"><a href="{{ route('home') }}#categories" class="link-light">{{ __('messages.nav.categories') }}</a></li>
                </ul>
            </div>
            <div class="col-md col-sm-6 py-3">
                <h2 class="fw-bold h5 mb-0 text-info">{{ __('messages.footer.contact') }}</h2>
                <hr class="d-inline-block mb-4 w-25">
                <ul class="list-unstyled text-white-50">
                    <li class="mb-3">{{ __('messages.footer.address') }}</li>
                    <li class="mb-3"><span dir="ltr">+966 14 000 0000</span></li>
                    <li class="mb-3">info@rentify.test</li>
                </ul>
            </div>
        </div>
        <div class="pb-3 pt-3">
            <hr class="border-secondary mt-0">
            <p class="mb-0 py-2 small text-white-50">
                &copy; {{ date('Y') }} {{ config('app.name', 'Rentify') }}. {{ __('messages.footer.rights') }}
            </p>
        </div>
    </div>
</footer>
