<x-layouts.public :title="__('Set up your IRDI membership')" :noindex="true">
    <section class="mx-auto max-w-3xl space-y-6 px-5 py-10 sm:py-14">
        <header class="space-y-3">
            <h1 class="text-3xl font-bold text-irdi-green">{{ __('Set up your IRDI membership') }}</h1>
            <p class="text-sm font-semibold text-irdi-green">{{ __('Step :current of :total', ['current' => $position, 'total' => count($steps)]) }}</p>
            <progress aria-label="{{ __('Membership Progress') }}" class="block h-2 w-full accent-irdi-green" value="{{ $position }}" max="{{ count($steps) }}"></progress>
        </header>

        @if (session('status') && session('status') !== 'verification-link-sent')
            <p role="status" class="rounded-lg border border-green-200 bg-green-50 p-4 text-green-900">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-red-900">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <h2 class="text-2xl font-semibold text-irdi-green">{{ __($steps[$step]) }}</h2>

        @switch($step)
            @case('email')
                @if ($verified)
                    <p>{{ __('Your email address has been verified successfully.') }}</p>
                    <flux:button :href="route('onboarding.show', $next)" variant="primary">{{ __('Next') }}</flux:button>
                @else
                    <p>{{ __('We sent a verification link to') }} <strong>{{ $user->email }}</strong>{{ __('. Please click that link before continuing.') }}</p>
                    @if (session('status') === 'verification-link-sent')
                        <p role="status" class="text-green-800">{{ __('A new verification link has been sent to your email address.') }}</p>
                    @endif
                    <div class="flex flex-wrap items-center gap-3">
                        <flux:button :href="route('onboarding.show')" variant="primary">{{ __('Next') }}</flux:button>
                        <form method="POST" action="{{ route('verification.send') }}">
                            @csrf
                            <flux:button type="submit" variant="outline">{{ __('Resend Verification Email') }}</flux:button>
                        </form>
                    </div>
                @endif
                @break

            @case('ethics')
            @case('best-practices')
                @php($agreed = $step === 'ethics' ? $user->ethics_agreed_at : $user->best_practices_agreed_at)
                <flux:card class="p-5 sm:p-8">
                    @include($step === 'ethics' ? 'partials.membership.code-of-ethics' : 'partials.membership.best-practices')
                </flux:card>
                @if ($agreed)
                    <p class="text-green-800">{{ __('Your agreement has been saved.') }}</p>
                    <flux:button :href="route('onboarding.show', $next)" variant="primary">{{ __('Next') }}</flux:button>
                @else
                    <form method="POST" action="{{ route('onboarding.advance', $step) }}" class="space-y-5">
                        @csrf
                        <label class="flex items-start gap-3">
                            <input class="mt-1 size-5 shrink-0 accent-irdi-green" type="checkbox" name="agreement" value="1" required>
                            <span>{{ $step === 'ethics' ? __('I have read and agree to follow the IRDI Code of Ethics.') : __('I have read and agree to follow the IRDI Best Practices.') }}</span>
                        </label>
                        <flux:button type="submit" variant="primary">{{ __('Next') }}</flux:button>
                    </form>
                @endif
                @break

            @case('activate')
                @if ($user->membership_status === 'active')
                    <p>{{ __('Your IRDI membership has already been activated.') }}</p>
                    <flux:button :href="route('onboarding.show', $next)" variant="primary">{{ __('Next') }}</flux:button>
                @else
                    <p>{{ __('You have completed both membership requirements and are ready to become an IRDI Member.') }}</p>
                    <form method="POST" action="{{ route('onboarding.advance', $step) }}">
                        @csrf
                        <flux:button type="submit" variant="primary">{{ __('Become an IRDI Member') }}</flux:button>
                    </form>
                @endif
                @break

            @case('profile')
                @if ($profile)
                    <p class="text-green-800">{{ __('You have already created your IRDI member profile.') }}</p>
                    <flux:button :href="route('onboarding.show', $next)" variant="primary">{{ __('Next') }}</flux:button>
                @else
                    <p>{{ __('Your username will appear in your public profile URL. You can choose your directory visibility and privacy on the next screen.') }}</p>
                    <livewire:member-profiles.create :onboarding="true" />
                @endif
                @break

            @case('settings')
                <p>{{ __('Review these preferences or keep the current settings.') }}</p>
                <form method="POST" action="{{ route('onboarding.advance', $step) }}" class="space-y-5">
                    @csrf
                    <flux:card class="space-y-5 p-5">
                        <label class="flex items-start gap-3">
                            <input type="hidden" name="hide_personal_information" value="0">
                            <input class="mt-1 size-5 shrink-0 accent-irdi-green" type="checkbox" name="hide_personal_information" value="1" @checked(old('hide_personal_information', $profile->personal_information_hidden))>
                            <span><strong>{{ __('privacy.hide') }}</strong><span class="mt-1 block text-sm text-zinc-600">{{ __('privacy.summary') }} {{ __('privacy.directory_rules') }} {{ __('privacy.contact_controls') }}</span></span>
                        </label>
                        @foreach ([
                            'directory_visible' => [__('Show this profile in the Member Directory'), $profile->directory_visible],
                            'allow_member_messages' => [__('Allow messages from other IRDI members'), $profile->allow_member_messages],
                            'email_member_message_notifications' => [__('Email me when I receive a member message'), $user->email_member_message_notifications],
                        ] as $name => [$label, $enabled])
                            <label class="flex items-start gap-3">
                                <input type="hidden" name="{{ $name }}" value="0">
                                <input class="mt-1 size-5 shrink-0 accent-irdi-green" type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $enabled))>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </flux:card>
                    <flux:button type="submit" variant="primary">{{ __('Finish setup') }}</flux:button>
                </form>
                @break
        @endswitch

        <nav class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 pt-5" aria-label="{{ __('Membership Progress') }}">
            @if ($back)
                <flux:button :href="route('onboarding.show', $back)" variant="outline" icon="arrow-left">{{ __('Back') }}</flux:button>
            @endif
            <flux:button :href="route($verified ? 'account' : 'home')" variant="ghost">{{ __('Save and exit') }}</flux:button>
        </nav>
    </section>
</x-layouts.public>
