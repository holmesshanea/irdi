<x-layouts.public
    title="{{ __('Responsible Metal Detecting Best Practices | IRDI') }}"
    description="{{ __('Learn responsible metal detecting best practices for landowner permission, careful target recovery, property respect, historical preservation, safety, privacy, and ethical detecting.') }}"
>

    {{-- Best Practices Hero --}}
    <section class="relative overflow-hidden bg-irdi-green">

        <picture class="absolute inset-0">
            <source
                media="(max-width: 640px)"
                srcset="{{ asset('images/mobile/mobile2.png') }}"
            >

            <img
                src="{{ asset('images/carousel/carousel2.png') }}"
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
                    {{ __('IRDI Best Practices') }}
                </h1>

                <p class="mx-auto mt-6 max-w-2xl text-lg leading-8 text-zinc-200">
                    {{ __('Practical guidance IRDI members are expected to follow throughout responsible, respectful, and lawful metal detecting.') }}
                </p>

            </div>

        </div>
    </section>

    <section class="bg-white">
        <div class="mx-auto max-w-7xl px-6 py-12 lg:px-8">

            <div class="mx-auto max-w-3xl">

                <flux:card class="p-6 sm:p-8">

                    @include('partials.membership.best-practices')

                    @auth
                        @if (auth()->user()->hasVerifiedEmail())
                            <livewire:membership.best-practices-agreement />
                        @endif
                    @endauth

                </flux:card>

                <div id="best-practices-actions" class="mt-8 flex flex-wrap items-center justify-center gap-3">

                    <flux:button
                        href="{{ route('code-of-ethics') }}"
                        variant="outline"
                        icon="document-text"
                    >
                        {{ __('View Code of Ethics') }}
                    </flux:button>

                    <flux:button
                        href="{{ route('resources') }}"
                        variant="outline"
                        icon="arrow-left"
                    >
                        {{ __('Back to Resources') }}
                    </flux:button>

                </div>

            </div>

        </div>
    </section>

</x-layouts.public>
