{{--
    Override font web sesuai pilihan di Pengaturan Toko.
    Dipakai dengan: @include('partials.font-overrides', ['scope' => 'public'|'admin'|'print'])
    Jika belum diaktifkan untuk area tersebut, layout tetap memakai font default.
--}}
@php
    $fontSetting = \App\Models\PaymentSetting::current();
    $fontScope = $scope ?? 'public';
@endphp

@if ($fontSetting->fontScopeActive($fontScope))
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="{{ $fontSetting->fontStylesheetUrl() }}" rel="stylesheet">
    <style>
        :root {
            --font-sans: {!! $fontSetting->fontSansStack() !!};
            --font-display: {!! $fontSetting->fontDisplayStack() !!};
        }
    </style>
@endif
