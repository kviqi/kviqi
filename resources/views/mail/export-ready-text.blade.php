@if ($downloadUrl !== null)
{{ $isPersonal ? 'Your data export from' : 'The export of' }} {{ $stackName }} is ready.

Download the zip: {{ $downloadUrl }}

The link works until {{ $expiresOn }}, and only while you are signed in to kviqi.
@else
{{ $isPersonal ? 'Your data export from' : 'The export of' }} {{ $stackName }} failed.

{{ $error }}
@endif
