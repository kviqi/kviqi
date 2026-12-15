{{--
    Search and link-preview tags for public pages (front page, docs, changelog),
    rendered in the server HTML when SSR is not active. Each tag carries a
    `data-inertia` key matching `PublicHead` so Inertia updates or removes them
    cleanly on client-side navigation without duplicating tags.
--}}
@php
    $name = $seo['siteName'] ?? config('app.name');
    $canonical = $seo['canonical'] ?? url()->current();
    $pageTitle = $seo['title'] ?? ($title ?? $name);
    $pageDescription = $seo['description'] ?? '';
    $ogType = $seo['ogType'] ?? 'website';
    $logo = $seo['image'] ?? asset('images/app-logo.png');
    $logoAlt = $seo['imageAlt'] ?? ('The '.$name.' logo');
    $structured = $seo['structuredData'] ?? null;
@endphp
@if ($pageDescription !== '')
<meta name="description" content="{{ $pageDescription }}" data-inertia="description">
@endif
<link rel="canonical" href="{{ $canonical }}" data-inertia="canonical">

<meta property="og:type" content="{{ $ogType }}" data-inertia="og:type">
<meta property="og:site_name" content="{{ $name }}" data-inertia="og:site_name">
<meta property="og:title" content="{{ $pageTitle }}" data-inertia="og:title">
@if ($pageDescription !== '')
<meta property="og:description" content="{{ $pageDescription }}" data-inertia="og:description">
@endif
<meta property="og:url" content="{{ $canonical }}" data-inertia="og:url">
<meta property="og:image" content="{{ $logo }}" data-inertia="og:image">
<meta property="og:image:alt" content="{{ $logoAlt }}" data-inertia="og:image:alt">

<meta name="twitter:card" content="summary" data-inertia="twitter:card">
<meta name="twitter:title" content="{{ $pageTitle }}" data-inertia="twitter:title">
@if ($pageDescription !== '')
<meta name="twitter:description" content="{{ $pageDescription }}" data-inertia="twitter:description">
@endif
<meta name="twitter:image" content="{{ $logo }}" data-inertia="twitter:image">
@if ($structured !== null)

<script type="application/ld+json" data-inertia="structured-data">{!! json_encode($structured, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endif
