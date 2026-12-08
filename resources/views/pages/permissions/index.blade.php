<x-layouts.public :title="__('Landowner permissions | IRDI')" :noindex="true">
    <section class="mx-auto max-w-4xl space-y-8 px-5 py-10">
        <header class="space-y-4">
            <h1 class="text-3xl font-bold text-irdi-green">{{ __('Landowner permissions') }}</h1>
            <p>{{ __('Share a QR code at the door or print a flyer for the landowner to review later.') }}</p>
            @if (auth()->user()->isInGoodStanding())
                <div class="flex flex-wrap gap-3">
                    <a class="inline-block rounded-lg bg-irdi-green px-5 py-3 font-semibold text-white" href="{{ route('account.permissions.new', ['in_person' => 1]) }}">{{ __('Start new permission') }}</a>
                    @foreach ($profiles->filter(fn ($profile) => $profile->acceptsLandownerOffers()) as $profile)
                        <a class="inline-block rounded-lg border border-zinc-300 px-5 py-3 font-semibold text-irdi-green" href="{{ route('account.permissions.reusable-flyer', $profile) }}" target="_blank" rel="noopener">
                            {{ __('Print reusable flyer') }}{{ $profiles->count() > 1 ? ' · '.$profile->publicName() : '' }}
                        </a>
                    @endforeach
                    <a class="inline-block rounded-lg border border-zinc-300 px-5 py-3 font-semibold text-irdi-green" href="{{ route('account.permissions.new') }}">{{ __('Create a property-specific request') }}</a>
                </div>
            @endif
        </header>

        @include('pages.permissions.feedback')

        <section class="space-y-3">
            <h2 class="text-xl font-semibold text-irdi-green">{{ __('Your requests') }}</h2>
            @forelse ($permissions as $permission)
                <a class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-zinc-200 p-4 hover:border-irdi-green" href="{{ route('account.permissions.show', $permission) }}">
                    <span>
                        <strong class="block">{{ $permission->property_label }}</strong>
                        <span class="text-sm text-zinc-600">{{ $permission->starts_on->toDateString() }} – {{ $permission->ends_on->toDateString() }}</span>
                    </span>
                    <span class="rounded bg-zinc-100 px-3 py-1 text-sm font-semibold">{{ $permission->statusLabel() }}</span>
                </a>
            @empty
                <p class="text-zinc-600">{{ __('No permission requests yet.') }}</p>
            @endforelse
            {{ $permissions->links() }}
        </section>

        <section class="space-y-3 rounded-xl border border-zinc-200 p-5">
            <h2 class="text-xl font-semibold text-irdi-green">{{ __('Paper agreement') }}</h2>
            <p>{{ __('Print the introduction and handwritten agreement for an in-person conversation.') }}</p>
            @foreach ($profiles as $profile)
                <a class="block font-semibold text-irdi-green underline" href="{{ route('member-profiles.introduction', $profile) }}" target="_blank" rel="noopener">
                    {{ __('Print introduction & agreement') }}{{ $profiles->count() > 1 ? ' · '.$profile->publicName() : '' }}
                </a>
            @endforeach
        </section>
    </section>
</x-layouts.public>
