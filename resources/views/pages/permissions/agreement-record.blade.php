<x-layouts.public :title="__('Permission request | IRDI')" :noindex="true">
    @php
        $status = $permission->effectiveStatus();
        $agreement = $permission->agreement;
        $button = 'inline-block rounded-lg bg-irdi-green px-4 py-3 font-semibold text-white';
        $secondary = 'inline-block rounded-lg border border-zinc-300 px-4 py-3 font-semibold text-irdi-green';
    @endphp
    <section class="mx-auto max-w-3xl space-y-6 px-5 py-10">
        <a class="text-sm font-semibold text-irdi-green underline" href="{{ route('account.permissions.index') }}">{{ __('Back to permissions') }}</a>
        <header class="space-y-2">
            <h1 class="break-words text-3xl font-bold text-irdi-green">{{ $permission->property_label }}</h1>
            <p class="font-semibold">{{ $permission->statusLabel() }}</p>
        </header>
        @include('pages.permissions.feedback')

        @if ($permission->isAwaitingResponse() && $canShare)
            <section class="space-y-4 rounded-xl border border-zinc-200 p-5">
                <h2 class="text-xl font-semibold text-irdi-green">{{ __('Share with the landowner') }}</h2>
                <p>{{ __('Let the landowner scan your QR code or leave a flyer for them to review later.') }}</p>
                <div class="flex flex-wrap gap-2">
                    <a class="{{ $secondary }}" href="{{ route('account.permissions.flyer', $permission) }}" target="_blank" rel="noopener">{{ __('Print flyer') }}</a>
                    @if ($permission->landowner_email)
                        <a class="{{ $secondary }}" href="mailto:{{ str_replace('%40', '@', rawurlencode($permission->landowner_email)) }}?subject={{ rawurlencode(__('Metal detecting permission request')) }}&amp;body={{ rawurlencode($shareUrl) }}">{{ __('Send link by email') }}</a>
                    @endif
                </div>
                <details class="rounded-lg border border-zinc-200">
                    <summary class="cursor-pointer px-4 py-3 font-semibold text-irdi-green">{{ __('Show QR code') }}</summary>
                    <div class="w-fit max-w-full rounded-lg bg-white p-4 [&>svg]:h-auto [&>svg]:max-w-full" role="img" aria-label="{{ __('QR code for this permission request') }}">
                        {!! $qrCode !!}
                    </div>
                </details>
                <label class="block text-sm font-semibold" for="permission-share-url">{{ __('Request link') }}</label>
                <div class="flex flex-wrap gap-2">
                    <input id="permission-share-url" readonly type="url" value="{{ $shareUrl }}" class="min-w-0 flex-1 rounded-lg border border-zinc-400 px-3 py-2">
                    <button type="button" id="permission-copy-button" class="{{ $secondary }}">{{ __('Copy link') }}</button>
                </div>
                <p id="permission-copy-status" role="status" class="text-sm" hidden>{{ __('Link copied.') }}</p>
                <script>
                    document.getElementById('permission-copy-button').addEventListener('click', async () => {
                        const input = document.getElementById('permission-share-url');
                        input.focus();
                        input.select();

                        if (navigator.clipboard) {
                            try {
                                await navigator.clipboard.writeText(input.value);
                                document.getElementById('permission-copy-status').hidden = false;
                            } catch {
                                // Keep the link selected for manual copying.
                            }
                        }
                    });
                </script>
            </section>
        @elseif ($status === 'pending')
            <p>{{ __('Your public profile must be visible and in good standing for landowners to respond.') }}</p>
        @endif

        @if ($permission->isAwaitingResponse() && $permission->requested_contact_email && $canShare)
            <section class="space-y-3 rounded-xl border border-amber-300 bg-amber-50 p-5">
                <h2 class="text-xl font-semibold">{{ __('Confirm the landowner’s contact') }}</h2>
                <p>{{ __(':email verified their inbox and asked to review this request. Confirm their authority in person or through a contact you already trust.', ['email' => $permission->requested_contact_email]) }}</p>
                <form method="POST" action="{{ route('account.permissions.contact', $permission) }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="email" value="{{ $permission->requested_contact_email }}">
                    <label class="flex items-start gap-3">
                        <input class="mt-1 size-5 shrink-0" type="checkbox" name="authority_checked" value="1">
                        <span>{{ __('I confirmed that this person is authorized to grant access to the property.') }}</span>
                    </label>
                    <button class="{{ $button }}" name="decision" value="confirm">{{ __('Confirm contact') }}</button>
                    <button class="{{ $secondary }}" name="decision" value="clear">{{ __('Clear contact request') }}</button>
                </form>
            </section>
        @endif

        <section class="space-y-4 rounded-xl border border-zinc-200 p-5">
            <h2 class="text-xl font-semibold text-irdi-green">{{ __('Agreement') }}</h2>
            @include('pages.permissions.terms')
            @if ($permission->landowner_email)
                <p>{{ __('Landowner contact') }}: {{ $permission->landowner_email }}</p>
            @endif
            @if ($agreement['landowner'])
                <a class="{{ $button }}" href="{{ route('account.permissions.copy', $permission) }}">{{ __('Download signed agreement') }}</a>
            @endif
        </section>

        @if ($status === 'changes_requested' && $canShare)
            <section class="space-y-4 rounded-xl border border-zinc-200 p-5">
                <h2 class="text-xl font-semibold text-irdi-green">{{ __('Revise the agreement') }}</h2>
                <p class="whitespace-pre-wrap rounded-lg bg-amber-50 p-4">{{ $permission->landowner_conditions }}</p>
                <p>{{ __('Update the terms below. The landowner will be asked to review and sign the revised agreement.') }}</p>
                <form class="space-y-6" method="POST" action="{{ route('account.permissions.revise', $permission) }}">
                    @csrf
                    <input type="hidden" name="version" value="{{ $permission->agreement_version }}">
                    @include('pages.permissions.term-fields', ['terms' => $agreement['terms'], 'standardTerms' => $agreement['terms']['standard_terms'], 'signerName' => $agreement['detectorist']['name']])
                    <button class="{{ $button }}">{{ __('Sign and send revised agreement') }}</button>
                </form>
            </section>
        @endif
    </section>
</x-layouts.public>
