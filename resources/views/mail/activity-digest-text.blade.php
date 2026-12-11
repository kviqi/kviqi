@if ($isDigest)
Your daily {{ config('app.name', 'kviqi') }} digest
@elseif (count($items) === 1)
{{ $items[0]['title'] }}
@else
{{ count($items) }} new notifications on {{ config('app.name', 'kviqi') }}
@endif

@foreach ($items as $item)
[{{ $item['kind_label'] }}] {{ $item['title'] }}
@if (! empty($item['body']))
{{ $item['body'] }}
@endif
{{ $item['url'] }}

@endforeach
---
Settings: {{ $settingsUrl }}
Unsubscribe: {{ $unsubscribeUrl }}
