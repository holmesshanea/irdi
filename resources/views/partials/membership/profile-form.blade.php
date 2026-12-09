<form wire:submit="saveProfile">

    <flux:card class="p-6">

        <h2 class="text-xl font-semibold text-irdi-green">
            {{ __('Profile Information') }}
        </h2>

        @unless ($onboarding)
            <p class="mt-4 text-zinc-600">
                {{ __('Enter the basic information for your member profile. You can add your profile image, location, bio, website, and directory visibility after creating it.') }}
            </p>
        @endunless

        <div class="mt-6">
            <flux:input
                wire:model="profileName"
                label="{{ __('Name') }}"
                placeholder="{{ __('Enter your name') }}"
            />
        </div>

        <div class="mt-6">
            <flux:input
                wire:model.live="username"
                label="{{ __('Username') }}"
                placeholder="{{ __('relic-man') }}"
                description="{{ __('This becomes your unique public @username and is used in your IRDI profile URL.') }}"
            />
        </div>

    </flux:card>

    @if ($onboarding)
        <details class="mt-6 rounded-xl border border-zinc-200 p-5" @if ($errors->hasAny(['city', 'stateProvince', 'countryCode', 'bio', 'website', 'profileImage'])) open @endif>
            <summary class="cursor-pointer font-semibold text-irdi-green">{{ __('Optional profile details') }}</summary>
            <div class="mt-4 grid gap-4">
                <flux:input wire:model="profileImage" type="file" accept="image/*" label="{{ __('Profile Image') }}" />
                <flux:input wire:model="city" label="{{ __('City') }}" />
                <flux:input wire:model="stateProvince" label="{{ __('State / Province') }}" />
                <flux:select wire:model="countryCode" label="{{ __('Country') }}">
                    <flux:select.option value="">{{ __('Select your country') }}</flux:select.option>
                    @foreach (\Symfony\Component\Intl\Countries::getNames(app()->getLocale()) as $code => $name)
                        <flux:select.option :value="$code">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:textarea wire:model="bio" label="{{ __('Bio') }}" />
                <flux:input wire:model="website" type="url" label="{{ __('Website') }}" />
            </div>
        </details>
    @endif

    <div class="mt-6 flex justify-end">
        <flux:button
            type="submit"
            variant="primary"
            wire:loading.attr="disabled"
            wire:target="saveProfile"
        >
            {{ $onboarding ? __('Create profile and continue') : __('Create Profile') }}
        </flux:button>
    </div>

</form>
