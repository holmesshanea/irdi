<x-layouts.public
    title="{{ __('Metal Detecting Code of Ethics | IRDI') }}"
    description="{{ __('Read the IRDI Metal Detecting Code of Ethics covering landowner permission, property respect, responsible recovery, historical preservation, safety, integrity, and ethical detecting.') }}"
>

    {{-- Code of Ethics Hero --}}
    <section class="relative overflow-hidden bg-irdi-green">

        <picture class="absolute inset-0">
            <source
                media="(max-width: 640px)"
                srcset="{{ asset('images/mobile/mobile1.png') }}"
            >

            <img
                src="{{ asset('images/carousel/carousel1.png') }}"
                alt=""
                class="h-full w-full object-cover"
            >
        </picture>

        <div class="absolute inset-0 bg-irdi-green/75"></div>

        <div class="relative mx-auto max-w-7xl px-6 py-20 lg:px-8 lg:py-28">

            <div class="mx-auto max-w-3xl text-center">

                <p class="text-sm font-semibold uppercase tracking-widest text-irdi-gold-light">
                    International Responsible Detectorist Institute
                </p>

                <h1 class="mt-4 text-4xl font-bold tracking-tight text-white sm:text-5xl lg:text-6xl">
                    {{ __('IRDI Code of Ethics') }}
                </h1>

                <p class="mx-auto mt-6 max-w-2xl text-lg leading-8 text-zinc-200">
                    {{ __('The ethical principles IRDI members commit to uphold throughout their membership.') }}
                </p>

            </div>

        </div>
    </section>

    <section class="bg-white">
        <div class="mx-auto max-w-7xl px-6 py-12 lg:px-8">

            <div class="mx-auto max-w-3xl">

                <flux:card class="p-6 sm:p-8">

                    @include('partials.membership.code-of-ethics')

                    @auth
                        @if (auth()->user()->hasVerifiedEmail())
                            <livewire:membership.ethics-agreement />
                        @endif
                    @endauth

                </flux:card>

                <div class="mt-8 flex flex-wrap items-center justify-center gap-3">

                    <flux:button
                        href="{{ route('resources') }}"
                        variant="outline"
                        icon="arrow-left"
                    >
                        {{ __('Back to Resources') }}
                    </flux:button>

                    <flux:button
                        href="{{ route('best-practices') }}"
                        variant="primary"
                        icon="check-badge"
                    >
                        {{ __('View Best Practices') }}
                    </flux:button>

                </div>

            </div>

        </div>
    </section>

</x-layouts.public>
