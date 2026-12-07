<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('Signed metal detecting permission agreement | IRDI') }}</title>
    <style>
        body { max-width: 46rem; margin: 2rem auto; padding: 0 1rem; color: #172622; font: 16px/1.5 system-ui, sans-serif; }
        dt { font-weight: 700; margin-top: .7rem; }
        dd { margin-left: 0; white-space: pre-wrap; overflow-wrap: anywhere; }
        h1 { line-height: 1.2; }
        @media print { body { margin: 0; max-width: none; } dl div { break-inside: avoid; } }
    </style>
</head>
<body>
    <strong>IRDI</strong>
    <h1>{{ __('Signed metal detecting permission agreement') }}</h1>
    <p>{{ __('Request :id · Agreement version :version', ['id' => $permission->id, 'version' => $permission->agreement_version]) }}</p>
    <p>{{ __('Status at download: :status', ['status' => $permission->statusLabel()]) }}</p>
    @if ($permission->withdrawn_at)
        <p>{{ __('Withdrawn at :time (UTC)', ['time' => $permission->withdrawn_at->utc()->format('Y-m-d H:i:s')]) }}</p>
    @endif

    @include('pages.permissions.terms')

    <h2>{{ __('Electronic signatures') }}</h2>
    <dl>
        <dt>{{ __('Detectorist') }}</dt>
        <dd>{{ $permission->agreement['detectorist']['name'] }} · {{ $permission->agreement['detectorist']['signed_at'] }}</dd>
        <dt>{{ __('Landowner or authorized representative') }}</dt>
        <dd>{{ $permission->agreement['landowner']['name'] }} · {{ $permission->agreement['landowner']['signed_at'] }}</dd>
    </dl>
    <p>{{ __('Both parties agreed to the terms and used their typed names as electronic signatures. The landowner or representative attested to their authority to grant access.') }}</p>
</body>
</html>
