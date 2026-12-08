<x-layouts.public :title="__('Permission agreement')" :noindex="true">
    @php
        $status = $permission->effectiveStatus();
        $button = 'inline-block rounded-lg bg-irdi-green px-5 py-3 font-semibold text-white';
        $secondary = 'inline-block rounded-lg border border-zinc-300 px-5 py-3 font-semibold text-irdi-green';
        $input = 'mt-1 block w-full rounded-lg border border-zinc-400 px-3 py-2.5';
    @endphp
    <section class="mx-auto max-w-2xl space-y-6 px-5 py-10">
        <header class="space-y-2">
            <h1 class="text-3xl font-bold text-irdi-green">{{ __('Permission agreement') }}</h1>
            <p>{{ __('Request #:id', ['id' => $permission->id]) }} · <strong>{{ $permission->statusLabel() }}</strong></p>
        </header>
        @include('pages.permissions.feedback')

        <section class="space-y-4 rounded-xl border border-zinc-200 p-5">
            <h2 class="text-xl font-semibold">{{ __('Agreement terms') }}</h2>
            @include('pages.permissions.terms')
            @if (isset($permission->agreement['detectorist'], $permission->agreement['landowner']))
                <a class="{{ $button }}" href="{{ $copyUrl }}">{{ __('Download signed agreement') }}</a>
            @endif
        </section>

        @if ($status === 'awaiting_detectorist')
            <p>{{ __('The detectorist has been notified. Save this page to check their response later.') }}</p>
        @elseif ($status === 'pending' && $canRespond)
            <p>{{ __('The detectorist signed revised terms. Review them and decide whether to sign.') }}</p>
            <form class="space-y-4" method="POST" action="{{ $returnUrl }}">
                @csrf
                <input type="hidden" name="decision" value="sign">
                <input type="hidden" name="version" value="{{ $permission->agreement_version }}">
                <label class="block">
                    {{ __('Your full name') }}
                    <input class="{{ $input }}" name="signer_name" maxlength="150" value="{{ old('signer_name') }}" autocomplete="name" required>
                </label>
                <label class="flex items-start gap-3">
                    <input class="mt-1 size-5 shrink-0" type="checkbox" name="authority" value="1" required>
                    <span>{{ __('I confirm that I am authorized to grant access to this property.') }}</span>
                </label>
                <label class="flex items-start gap-3">
                    <input class="mt-1 size-5 shrink-0" type="checkbox" name="intent" value="1" required>
                    <span>{{ __('I agree to these terms and intend my typed name to be my electronic signature.') }}</span>
                </label>
                <button class="{{ $button }}">{{ __('Sign and grant permission') }}</button>
            </form>
        @endif

        @if (in_array($status, ['awaiting_detectorist', 'pending', 'approved'], true))
            <form method="POST" action="{{ $returnUrl }}">
                @csrf
                <input type="hidden" name="version" value="{{ $permission->agreement_version }}">
                <button class="{{ $secondary }}" name="decision" value="{{ $status === 'approved' ? 'withdraw' : 'decline' }}">
                    {{ $status === 'approved' ? __('Withdraw permission') : __('Decline request') }}
                </button>
            </form>
        @endif

        <section class="space-y-4 rounded-xl border border-zinc-200 p-5">
            <h2 class="text-xl font-semibold">{{ __('Save your private link') }}</h2>
            <p>{{ __('Bookmark this page or copy the link below. Anyone with the link can view and respond to this agreement.') }}</p>
            <label class="block">
                {{ __('Request link') }}
                <input class="{{ $input }}" value="{{ $returnUrl }}" readonly onclick="this.select()">
            </label>
            <details @if ($hasChallenge || session('code_requested')) open @endif>
                <summary class="cursor-pointer font-semibold">{{ __('Email me the link (optional)') }}</summary>
                <form class="mt-3 space-y-3" method="POST" action="{{ $emailUrl }}">
                    @csrf
                    <label class="block">
                        {{ __('Your email') }}
                        <input class="{{ $input }}" type="email" name="email" maxlength="255" autocomplete="email" required>
                    </label>
                    <button class="{{ $secondary }}">{{ __('Email me a code') }}</button>
                </form>
                @if ($hasChallenge || session('code_requested'))
                    <form class="mt-4 space-y-3" method="POST" action="{{ $verifyUrl }}">
                        @csrf
                        <label class="block">
                            {{ __('Six-digit code') }}
                            <input class="{{ $input }}" name="verification_code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
                        </label>
                        <button class="{{ $secondary }}">{{ __('Verify email') }}</button>
                    </form>
                @endif
            </details>
        </section>
    </section>
</x-layouts.public>
