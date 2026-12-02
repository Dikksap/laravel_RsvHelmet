{{--
    Logo brand RSV Core System.
    Varian "on-dark" dipakai di sidebar (selalu gelap) dan pada mode gelap,
    varian "on-light" dipakai pada topbar/mode terang.
--}}
<span class="rsv-brand">
    <img
        class="rsv-brand-on-light"
        src="{{ asset('images/brand/rsv-core-system-logo-on-light.svg') }}"
        alt="{{ config('app.name') }}"
    />

    <img
        class="rsv-brand-on-dark"
        src="{{ asset('images/brand/rsv-core-system-logo-on-dark.svg') }}"
        alt=""
        aria-hidden="true"
    />
</span>
