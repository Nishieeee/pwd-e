<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#244F73">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="PWD-E">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])

{{-- The custom UI is light-only; force light appearance so Flux dark-mode tokens don't render white-on-white. --}}
<script>window.localStorage.setItem('flux.appearance', 'light');</script>
@fluxAppearance

{{-- Apply persisted accessibility settings early to avoid FOUC. --}}
@php
    $a11y = auth()->user()?->display_settings ?? [];
@endphp
<script>
    (function () {
        var s = @json($a11y);
        var h = document.documentElement;
        var rawScale = null;
        var rawSidebar = null;
        var rawContrast = null;
        var rawDyslexia = null;
        try {
            rawScale = localStorage.getItem('pwde_scale');
            rawSidebar = localStorage.getItem('pwde_sidebar_open');
            rawContrast = localStorage.getItem('pwde_contrast_level');
            rawDyslexia = localStorage.getItem('pwde_dyslexia');
        } catch (e) {}
        if (rawSidebar === 'false') {
            h.classList.add('pwde-sidebar-closed');
        }
        var parsedLocal = rawScale !== null ? parseInt(rawScale, 10) : NaN;
        var parsedServer = s.font_scale ? parseInt(s.font_scale, 10) : NaN;
        var scale = 100;
        if (!isNaN(parsedLocal) && parsedLocal >= 90 && parsedLocal <= 150) {
            scale = parsedLocal;
        } else if (!isNaN(parsedServer) && parsedServer >= 90 && parsedServer <= 150) {
            scale = parsedServer;
        } else if (s.large_text === true) {
            scale = 125;
        }
        window.__pwdeInitialScale = scale;
        h.style.fontSize = scale + '%';
        h.classList.toggle('a11y-large-text', scale >= 125);
        var contrastLvl = rawContrast !== null ? parseInt(rawContrast, 10) : (s.high_contrast ? 125 : 100);
        if (!isNaN(contrastLvl) && contrastLvl > 100) {
            h.classList.add('high-contrast-mode', 'a11y-high-contrast', 'contrast-more');
            h.style.setProperty('--pwde-contrast-filter', 'contrast(' + contrastLvl + '%)');
            h.style.filter = 'contrast(' + contrastLvl + '%)';
        }
        if (rawDyslexia === 'true' || (rawDyslexia === null && s.dyslexia_font)) {
            h.classList.add('a11y-dyslexia');
            h.setAttribute('data-readable-font', 'true');
        }
        if (s.reduced_motion) h.classList.add('a11y-reduced-motion');
        if (s.predictive_text === false) h.classList.add('a11y-no-predictive');
    })();

    // Service Worker Registration for PWA / Low-Bandwidth Resilience
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function () {});
        });
    }
</script>
