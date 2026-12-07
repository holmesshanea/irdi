<x-layouts.public :title="__('Metal detecting permission request | IRDI')" :noindex="true">
    @php
        $status = $permission->effectiveStatus();
        $button = 'inline-block rounded-lg bg-irdi-green px-5 py-3 font-semibold text-white';
        $secondary = 'inline-block rounded-lg border border-zinc-300 px-5 py-3 font-semibold text-irdi-green';
        $input = 'mt-1 block w-full rounded-lg border border-zinc-400 bg-white px-3 py-2.5';
        $responseUrl = route('permission-agreements.respond', $permission->share_code);
    @endphp
    <section class="mx-auto max-w-2xl space-y-6 px-5 py-10">
        <header class="space-y-2">
            <h1 class="text-3xl font-bold text-irdi-green">{{ __('May I metal detect on your property?') }}</h1>
            @if ($verified)
                <p class="font-semibold">{{ $permission->statusLabel() }}</p>
            @elseif ($profile && $status === 'pending')
                <p>{{ __('Proposed visit: :start to :end', ['start' => $permission->starts_on->toDateString(), 'end' => $permission->ends_on->toDateString()]) }}</p>
            @endif
        </header>
        @include('pages.permissions.feedback')

        @if ($profile)
            <section class="space-y-2 rounded-xl border border-zinc-200 p-5">
                <h2 class="text-xl font-semibold">{{ $profile->publicName() }}</h2>
                <p>{{ __('IRDI member in good standing') }}</p>
                @if ($reviews['rating'] !== null)
                    <p>{{ __('Property owner rating: :rating out of 5 · :count published reviews', ['rating' => number_format($reviews['rating'], 1), 'count' => $reviews['count']]) }}</p>
                @elseif ($reviews['count'])
                    <p>{{ trans_choice(':count published property owner review|:count published property owner reviews', $reviews['count']) }}</p>
                @else
                    <p>{{ __('No published property owner reviews yet.') }}</p>
                @endif
                <a class="inline-block font-semibold text-irdi-green underline" href="{{ route('member-profiles.show', $profile) }}">{{ __('View full IRDI profile') }}</a>
            </section>
        @endif

        @if ($verified)
            <section class="space-y-4 rounded-xl border border-zinc-200 p-5">
                <h2 class="text-xl font-semibold text-irdi-green">{{ __('Permission agreement') }}</h2>
                @include('pages.permissions.terms')
                <p>{{ __('Detectorist signed as :name.', ['name' => $permission->agreement['detectorist']['name']]) }}</p>
                @if ($permission->agreement['landowner'])
                    <a class="{{ $button }}" href="{{ route('permission-agreements.copy', $permission->share_code) }}">{{ __('Download signed agreement') }}</a>
                @endif
            </section>
            @if ($profile && $status === 'pending')
                <section class="space-y-4">
                    <details open class="rounded-xl border border-zinc-200 p-5">
                        <summary class="cursor-pointer font-semibold text-irdi-green">{{ __('Review and sign') }}</summary>
                        <form method="POST" action="{{ $responseUrl }}" class="mt-4 space-y-4">
                            @csrf
                            <input type="hidden" name="decision" value="sign">
                            <input type="hidden" name="version" value="{{ $permission->agreement_version }}">
                            <label class="block">
                                {{ __('Your full name') }}
                                <input class="{{ $input }}" name="signer_name" value="{{ old('signer_name') }}" autocomplete="name" maxlength="150" required>
                            </label>
                            <label class="flex items-start gap-3">
                                <input class="mt-1 size-5 shrink-0" name="authority" type="checkbox" value="1" required>
                                <span>{{ __('I confirm that I am authorized to grant access to this property.') }}</span>
                            </label>
                            <label class="flex items-start gap-3">
                                <input class="mt-1 size-5 shrink-0" name="intent" type="checkbox" value="1" required>
                                <span>{{ __('I agree to these terms and intend my typed name to be my electronic signature.') }}</span>
                            </label>
                            <button class="{{ $button }}">{{ __('Sign and grant permission') }}</button>
                        </form>
                    </details>
                    <details @if($errors->has('changes')) open @endif class="rounded-xl border border-zinc-200 p-5">
                        <summary class="cursor-pointer font-semibold text-irdi-green">{{ __('Suggest changes') }}</summary>
                        <form method="POST" action="{{ $responseUrl }}" class="mt-4 space-y-3">
                            @csrf
                            <input type="hidden" name="decision" value="changes">
                            <input type="hidden" name="version" value="{{ $permission->agreement_version }}">
                            <label class="block">
                                {{ __('What would you like the detectorist to change?') }}
                                <textarea class="{{ $input }}" name="changes" maxlength="3000" rows="3" required>{{ old('changes') }}</textarea>
                            </label>
                            <button class="{{ $secondary }}">{{ __('Send suggested changes') }}</button>
                        </form>
                    </details>
                    <details class="rounded-xl border border-zinc-200 p-5">
                        <summary class="cursor-pointer font-semibold text-irdi-green">{{ __('Decline') }}</summary>
                        <form method="POST" action="{{ $responseUrl }}" class="mt-4">
                            @csrf
                            <input type="hidden" name="decision" value="decline">
                            <input type="hidden" name="version" value="{{ $permission->agreement_version }}">
                            <button class="{{ $secondary }}">{{ __('Decline request') }}</button>
                        </form>
                    </details>
                </section>
            @elseif ($status === 'changes_requested')
                <p>{{ __('Your suggested changes have been sent. IRDI will email you if the detectorist sends revised terms.') }}</p>
            @elseif ($status === 'approved')
                <details class="rounded-xl border border-zinc-200 p-5">
                    <summary class="cursor-pointer font-semibold text-irdi-green">{{ __('Withdraw permission') }}</summary>
                    <form method="POST" action="{{ $responseUrl }}" class="mt-4 space-y-3">
                        @csrf
                        <input type="hidden" name="decision" value="withdraw">
                        <input type="hidden" name="version" value="{{ $permission->agreement_version }}">
                        <p>{{ __('IRDI will notify the detectorist.') }}</p>
                        <button class="{{ $secondary }}">{{ __('Confirm withdrawal') }}</button>
                    </form>
                </details>
            @endif
        @elseif ($awaitingContact && $status === 'pending')
            <p class="rounded-xl bg-zinc-100 p-5">{{ __('Your email is verified. Once the detectorist confirms you’re the right contact for the property, IRDI will email you a link to review the agreement.') }}</p>
        @elseif (($profile && in_array($status, ['pending', 'changes_requested'], true)) || $permission->agreement['landowner'])
            <section class="space-y-4 rounded-xl border border-zinc-200 p-5">
                <h2 class="text-xl font-semibold text-irdi-green">{{ __('Review or respond') }}</h2>
                <p>{{ __('Enter your email to receive a code. You can respond as a guest.') }}</p>
                <form method="POST" action="{{ route('permission-agreements.email', $permission->share_code) }}" class="space-y-3">
                    @csrf
                    <label class="block">
                        {{ __('Your email') }}
                        <input class="{{ $input }}" type="email" name="email" autocomplete="email" maxlength="255" required value="{{ old('email') }}">
                    </label>
                    <button class="{{ $secondary }}">{{ __('Email me a code') }}</button>
                </form>
                @if ($hasChallenge || session('code_requested'))
                    <form method="POST" action="{{ route('permission-agreements.verify', $permission->share_code) }}" class="space-y-3 border-t border-zinc-200 pt-4">
                        @csrf
                        <label class="block">
                            {{ __('Six-digit code') }}
                            <input class="{{ $input }}" name="verification_code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
                        </label>
                        <button class="{{ $button }}">{{ __('Verify email') }}</button>
                    </form>
                @endif
            </section>
        @else
            <p>{{ __('This request is no longer open for a response.') }}</p>
        @endif
    </section>
</x-layouts.public>
