{{--
    The front page's tags for search engines and link previews. They're in the
    HTML the server sends, so crawlers that don't run JavaScript see them too.
--}}
@php
    $name = config('app.name');
    $homeUrl = route('home');
    $organizationId = $homeUrl.'#organization';
    $title = $name.': tasks, chat and AI agents in one place';
    $description = 'Tasks, chat and AI agents in one place. Assign a task to an agent and it does it, tag one in a comment and it answers.';
    $logo = asset('images/app-logo.png');
    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'Organization', '@id' => $organizationId, 'name' => $name, 'url' => $homeUrl, 'logo' => $logo],
            [
                '@type' => 'SoftwareApplication',
                'name' => $name,
                'url' => $homeUrl,
                'description' => $description,
                'applicationCategory' => 'BusinessApplication',
                'operatingSystem' => 'Web',
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
                'publisher' => ['@id' => $organizationId],
            ],
        ],
    ];
@endphp
<meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ $homeUrl }}">

<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $name }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $homeUrl }}">
<meta property="og:image" content="{{ $logo }}">
<meta property="og:image:alt" content="The {{ $name }} logo">

<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="{{ $title }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image" content="{{ $logo }}">

<script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
