@php
    $input = 'mt-1 block w-full rounded-lg border border-zinc-400 bg-white px-3 py-2.5 text-zinc-900';
    $terms = $terms ?? [];
@endphp

<fieldset class="space-y-4">
    <legend class="mb-2 text-lg font-semibold text-irdi-green">{{ __('Property and visit details') }}</legend>
    @unless ($inPerson ?? false)
        <label class="block">
            {{ ($ownerOffer ?? false) ? __('Property address') : __('Property location or description') }}
            <input class="{{ $input }}" name="property_label" required maxlength="150" value="{{ old('property_label', $terms['property'] ?? '') }}">
        </label>
    @endunless
    <label class="block">
        {{ ($ownerOffer ?? false) ? __('Approved areas') : __('Areas where you want to detect') }}
        <textarea class="{{ $input }}" name="areas" required maxlength="1500" rows="2" placeholder="{{ __('For example, the field west of the barn') }}">{{ old('areas', $terms['areas'] ?? '') }}</textarea>
    </label>
    <div class="grid gap-4 sm:grid-cols-2">
        <label class="block min-w-0">
            {{ __('Start date') }}
            <input type="date" class="{{ $input }}" name="starts_on" required value="{{ old('starts_on', $terms['starts_on'] ?? '') }}">
        </label>
        <label class="block min-w-0">
            {{ __('End date') }}
            <input type="date" class="{{ $input }}" name="ends_on" required value="{{ old('ends_on', $terms['ends_on'] ?? '') }}">
        </label>
    </div>
    <label class="block">
        {{ __('Hours (optional, property local time)') }}
        <input class="{{ $input }}" name="hours" maxlength="250" value="{{ old('hours', $terms['hours'] ?? '') }}">
    </label>
    <label class="block">
        {{ __('Detecting and recovery methods') }}
        <textarea class="{{ $input }}" name="proposed_activity" required maxlength="1500" rows="2">{{ old('proposed_activity', $terms['activity'] ?? (($ownerOffer ?? false) ? __('Metal detecting and hand recovery.') : __('Metal detecting and hand recovery. I will fill any holes and restore the ground.'))) }}</textarea>
    </label>
    <label class="block">
        {{ __('Handling of finds') }}
        <textarea class="{{ $input }}" name="finds" required maxlength="1000" rows="2" placeholder="{{ __('For example, show the landowner all finds and agree who keeps them') }}">{{ old('finds', $terms['finds'] ?? '') }}</textarea>
    </label>
    <label class="block">
        {{ __('Other conditions (optional)') }}
        <textarea class="{{ $input }}" name="requested_conditions" maxlength="1500" rows="3" placeholder="{{ __('For example, call before arriving and keep gates closed') }}">{{ old('requested_conditions', $terms['conditions'] ?? '') }}</textarea>
    </label>
</fieldset>

<div class="space-y-3 rounded-lg bg-zinc-50 p-4">
    <h2 class="font-semibold">{{ __('Agreement terms') }}</h2>
    <p class="text-sm">{{ $standardTerms }}</p>
    @unless ($inPerson ?? false)
        <label class="block">
            {{ __('Your full name') }}
            <input class="{{ $input }}" name="signer_name" required maxlength="150" autocomplete="name" value="{{ old('signer_name', $signerName ?? '') }}">
        </label>
        <label class="flex items-start gap-3 py-2">
            <input type="checkbox" class="mt-1 size-5 shrink-0" name="intent" value="1" required>
            <span>{{ __('I agree to these terms and intend my typed name to be my electronic signature.') }}</span>
        </label>
    @endunless
</div>
