<x-layouts.public :title="__('Offer permission to detect')" :noindex="true">
    <section class="mx-auto max-w-2xl space-y-6 px-5 py-10">
        <a class="text-sm font-semibold text-irdi-green underline" href="{{ route('member-profiles.show', $profile) }}">{{ __('View full IRDI profile') }}</a>
        <h1 class="text-3xl font-bold text-irdi-green">{{ __('Offer permission to detect') }}</h1>
        <p>{{ __('Set the conditions for detecting on your property. The agreement takes effect after you and the detectorist both sign.') }}</p>
        @include('pages.permissions.feedback')
        @include('pages.permissions.detectorist-summary')

        <form class="space-y-6" method="POST" action="{{ route('owner-offers.create', $profile) }}">
            @csrf
            @include('pages.permissions.term-fields', ['ownerOffer' => true])
            <label class="flex items-start gap-3">
                <input class="mt-1 size-5 shrink-0" type="checkbox" name="authority" value="1" required>
                <span>{{ __('I confirm that I am authorized to grant access to this property.') }}</span>
            </label>
            <button class="rounded-lg bg-irdi-green px-5 py-3 font-semibold text-white">{{ __('Sign and send permission offer') }}</button>
        </form>
    </section>
</x-layouts.public>
