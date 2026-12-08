<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('Metal detecting permission flyer | IRDI') }}</title>
    <style>
        body { margin: 0; color: #153b2d; font: 17px/1.55 system-ui, sans-serif; background: #f4f6f3; }
        main, .toolbar { max-width: 39rem; margin: 2rem auto; padding: 0 1rem; }
        article { background: #fff; padding: 2rem; border-top: 6px solid #205743; }
        h1 { line-height: 1.15; margin: .5rem 0 1.25rem; }
        .qr { margin: 1.25rem 0; width: fit-content; }
        .qr svg { display: block; max-width: 100%; height: auto; }
        a { color: #153b2d; overflow-wrap: anywhere; }
        button { background: #205743; color: #fff; border: 0; border-radius: .35rem; padding: .75rem 1rem; cursor: pointer; font: inherit; }
        @media print { @page { margin: .55in; } body { background: #fff; color: #000; } main { margin: 0; padding: 0; } article { padding: .5rem 0; border-top-color: #000; break-inside: avoid; } .toolbar { display: none; } }
    </style>
</head>
<body>
    <div class="toolbar"><button type="button" onclick="window.print()">{{ __('Print or save as PDF') }}</button></div>
    <main>
        <article>
            <strong>IRDI</strong>
            <h1>{{ __('May I metal detect on your property?') }}</h1>
            <p>{{ __('Hello, my name is :name. I’d like to ask your permission to metal detect on your property. I’m happy to work within the areas, dates and conditions you choose.', ['name' => $profile->publicName()]) }}</p>
            <p>{{ ($reusable ?? false)
                ? __('Scan to see my IRDI profile and landowner feedback. If you’re interested, choose “Offer permission to detect” to set the terms for your property.')
                : __('Scan to see my IRDI profile and landowner feedback, then review my request when it’s convenient for you. You can sign, suggest changes, or decline.') }}</p>
            <div class="qr" role="img" aria-label="{{ ($reusable ?? false) ? __('QR code linking to public member profile') : __('QR code for this permission request') }}">{!! $qrCode !!}</div>
            <p>{{ __('You can also type this address into your browser:') }}<br><a href="{{ $shareUrl }}">{{ $shareUrl }}</a></p>
            <p>{{ __('Thank you for considering my request.') }}<br><strong>{{ $profile->publicName() }}</strong></p>
        </article>
    </main>
</body>
</html>
