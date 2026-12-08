<x-layouts.public :title="__('Permission request | IRDI')" :noindex="true">
    @php
        $status = $permission->effectiveStatus();
        $ownerStarted = $permission->isOwnerStarted();
        $button = 'inline-block rounded-lg bg-irdi-green px-5 py-3 font-semibold text-white';
        $secondary = 'inline-block rounded-lg border border-zinc-300 px-5 py-3 font-semibold text-irdi-green';
    @endphp
    <section class="mx-auto max-w-2xl space-y-6 px-5 py-10">
        <a class="text-sm font-semibold text-irdi-green underline" href="{{ route('account.permissions.index') }}">{{ __('Back to permissions') }}</a>
        <header class="space-y-2">
            <h1 class="break-words text-3xl font-bold text-irdi-green">{{ $permission->agreement['terms']['property'] ?: __('In-person permission request') }}</h1>
            <p>{{ __('Request #:id', ['id' => $permission->id]) }} · <strong>{{ $permission->statusLabel() }}</strong></p>
        </header>
        @include('pages.permissions.feedback')

        @if (! $ownerStarted && $canShare && $status === 'pending')
            <section class="space-y-4 rounded-xl border border-zinc-200 p-5">
                <h2 class="text-xl font-semibold">{{ __('Have the landowner scan this QR code') }}</h2>
                <p>{{ __('The QR code is valid for :minutes minutes from creation. After the landowner responds, refresh this page.', ['minutes' => \App\Http\Controllers\PermissionAgreementController::IN_PERSON_QR_MINUTES]) }}</p>
                <div class="w-fit max-w-full rounded-lg bg-white p-3 [&>svg]:h-auto [&>svg]:max-w-full" role="img" aria-label="{{ __('QR code for this permission request') }}">
                    {!! $qrCode !!}
                </div>
                <a class="{{ $secondary }}" href="{{ route('account.permissions.show', $permission) }}">{{ __('Refresh status') }}</a>
            </section>
        @elseif (! $ownerStarted && $canShare && $permission->status === 'pending' && ! $permission->isRequestDateExpired())
            <form method="POST" action="{{ route('account.permissions.renew-qr', $permission) }}">
                @csrf
                <button class="{{ $button }}">{{ __('Get a new QR code') }}</button>
            </form>
        @elseif (in_array($status, ['pending', 'awaiting_detectorist'], true) && ! $canShare)
            <p>{{ __('Your public profile must be visible and in good standing for landowners to respond.') }}</p>
        @endif

        <section class="space-y-4 rounded-xl border border-zinc-200 p-5">
            <h2 class="text-xl font-semibold">{{ __('Agreement') }}</h2>
            @include('pages.permissions.terms')
            @if (isset($permission->agreement['landowner']))
                <p>{{ __('Landowner signed as :name.', ['name' => $permission->agreement['landowner']['name']]) }}</p>
            @endif
            @if (isset($permission->agreement['landowner'], $permission->agreement['detectorist']))
                <a class="{{ $button }}" href="{{ route('account.permissions.copy', $permission) }}">{{ __('Download signed agreement') }}</a>
            @endif
        </section>

        @if ($status === 'awaiting_detectorist' && $canShare)
            <form class="space-y-4" method="POST" action="{{ route('account.permissions.countersign', $permission) }}">
                @csrf
                <input type="hidden" name="version" value="{{ $permission->agreement_version }}">
                <label class="block">
                    {{ __('Your full name') }}
                    <input class="mt-1 block w-full rounded-lg border border-zinc-400 px-3 py-2.5" name="signer_name" maxlength="150" value="{{ old('signer_name', auth()->user()->name) }}" autocomplete="name" required>
                </label>
                <label class="flex items-start gap-3">
                    <input class="mt-1 size-5 shrink-0" type="checkbox" name="intent" value="1" required>
                    <span>{{ __('I agree to these terms and intend my typed name to be my electronic signature.') }}</span>
                </label>
                <button class="{{ $button }}">{{ __('Sign and complete agreement') }}</button>
            </form>

            @if ($ownerStarted)
                <details @if ($errors->any()) open @endif class="rounded-xl border border-zinc-200 p-5">
                    <summary class="cursor-pointer font-semibold">{{ __('Propose changes') }}</summary>
                    <p class="mt-3">{{ __('The landowner must review and sign the revised agreement.') }}</p>
                    <form class="mt-4 space-y-6" method="POST" action="{{ route('account.permissions.revise', $permission) }}">
                        @csrf
                        <input type="hidden" name="version" value="{{ $permission->agreement_version }}">
                        @include('pages.permissions.term-fields', ['terms' => $permission->agreement['terms'], 'standardTerms' => $permission->agreement['terms']['standard_terms'], 'signerName' => auth()->user()->name])
                        <button class="{{ $button }}">{{ __('Sign and send revised agreement') }}</button>
                    </form>
                </details>
            @endif
        @endif
    </section>
</x-layouts.public>
