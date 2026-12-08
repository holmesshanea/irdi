<x-layouts.public :title="__('Request permission | IRDI')" :noindex="true">
    <section class="mx-auto max-w-2xl space-y-6 px-5 py-10">
        <a class="text-sm font-semibold text-irdi-green underline" href="{{ route('account.permissions.index') }}">{{ __('Back to permissions') }}</a>
        <h1 class="text-3xl font-bold text-irdi-green">{{ $inPerson ? __('Start new permission') : __('Request permission') }}</h1>
        @include('pages.permissions.feedback')
        @if ($profiles->isEmpty())
            <p>{{ __('To create a digital request, publish a public member profile. You can still use the paper agreement.') }}</p>
        @else
            <p>{{ $inPerson
                ? __('Enter the proposed visit details, then show the QR code to the landowner. They can respond without an email address or account.')
                : __('Describe the visit you’re proposing. After you sign, IRDI gives you a link, a QR code, and a printable flyer to share.') }}</p>
            <form method="POST" action="{{ route('account.permissions.create') }}" class="space-y-6">
                @csrf
                @if ($inPerson)
                    <input type="hidden" name="in_person" value="1">
                @endif
                @if ($profiles->count() === 1)
                    <input type="hidden" name="member_profile_id" value="{{ $profiles->first()->id }}">
                @else
                    <label class="block">
                        {{ __('Member profile') }}
                        <select class="mt-1 block w-full rounded-lg border border-zinc-400 px-3 py-2" name="member_profile_id" required>
                            @foreach ($profiles as $profile)
                                <option value="{{ $profile->id }}" @selected(old('member_profile_id') == $profile->id)>{{ $profile->publicName() }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                @unless ($inPerson)
                    <label class="block">
                        {{ __('Landowner’s email (optional)') }}
                        <input class="mt-1 block w-full rounded-lg border border-zinc-400 px-3 py-2.5" type="email" name="landowner_email" value="{{ old('landowner_email') }}" maxlength="255">
                        <span class="mt-1 block text-sm text-zinc-600">{{ __('Enter it if the landowner has shared it with you. You can leave it blank to print a flyer or share your QR code.') }}</span>
                    </label>
                @endunless
                @include('pages.permissions.term-fields', ['signerName' => auth()->user()->name, 'inPerson' => $inPerson])
                <button class="w-full rounded-lg bg-irdi-green px-5 py-3 font-semibold text-white sm:w-auto">{{ $inPerson ? __('Create request and show QR code') : __('Sign and create request') }}</button>
            </form>
        @endif
    </section>
</x-layouts.public>
