<x-layouts.public :title="__('Metal detecting permission request | IRDI')" :noindex="true">
    @php
        $status = $permission->effectiveStatus();
        $button = 'inline-block rounded-lg bg-irdi-green px-5 py-3 font-semibold text-white';
        $secondary = 'inline-block rounded-lg border border-zinc-300 px-5 py-3 font-semibold text-irdi-green';
        $input = 'mt-1 block w-full rounded-lg border border-zinc-400 px-3 py-2.5';
        $responseUrl = route('permission-agreements.respond', $permission->share_code);
    @endphp
    <section class="mx-auto max-w-2xl space-y-6 px-5 py-10">
        <header class="space-y-2">
            <h1 class="text-3xl font-bold text-irdi-green">{{ __('May I metal detect on your property?') }}</h1>
            <p>{{ __('Request #:id', ['id' => $permission->id]) }} · <strong>{{ $permission->statusLabel() }}</strong></p>
        </header>
        @include('pages.permissions.feedback')
        @include('pages.permissions.detectorist-summary')

        @if ($canRespond || isset($permission->agreement['landowner']))
            <section class="space-y-4 rounded-xl border border-zinc-200 p-5">
                <h2 class="text-xl font-semibold">{{ __('Permission agreement') }}</h2>
                @include('pages.permissions.terms')
            </section>
        @endif

        @if ($canRespond)
            <div class="flex flex-wrap items-start gap-3">
                <details @if ($errors->any()) open @endif class="flex-1">
                    <summary class="{{ $button }} cursor-pointer">{{ __('Give permission') }}</summary>
                    <form class="mt-4 space-y-4 rounded-xl border border-zinc-200 p-5" method="POST" action="{{ $responseUrl }}">
                        @csrf
                        <input type="hidden" name="decision" value="sign">
                        <label class="block">
                            {{ __('Property address') }}
                            <input class="{{ $input }}" name="property_label" maxlength="150" value="{{ old('property_label') }}" required>
                            <span class="text-sm text-zinc-600">{{ __('Enter the address where detecting will be allowed.') }}</span>
                        </label>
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
                </details>
                <form method="POST" action="{{ $responseUrl }}">
                    @csrf
                    <button class="{{ $secondary }}" name="decision" value="decline">{{ __('Deny') }}</button>
                </form>
            </div>
        @elseif ($status === 'awaiting_detectorist')
            <p>{{ __('The detectorist needs to sign the same terms. Refresh this page after they sign to download your copy.') }}</p>
            <a class="{{ $secondary }}" href="{{ route('permission-agreements.preview', $permission->share_code) }}">{{ __('Refresh status') }}</a>
        @elseif (isset($permission->agreement['landowner'], $permission->agreement['detectorist']))
            <a class="{{ $button }}" href="{{ route('permission-agreements.copy', $permission->share_code) }}">{{ __('Download signed agreement') }}</a>
            @if ($status === 'approved')
                <details class="rounded-xl border border-zinc-200 p-5">
                    <summary class="cursor-pointer font-semibold">{{ __('Withdraw permission') }}</summary>
                    <form class="mt-3" method="POST" action="{{ $responseUrl }}">
                        @csrf
                        <button class="{{ $secondary }}" name="decision" value="withdraw">{{ __('Confirm withdrawal') }}</button>
                    </form>
                </details>
            @endif
        @endif
    </section>
</x-layouts.public>
