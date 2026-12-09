<?php

use App\Models\MemberProfile;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\Intl\Countries;

new
#[Layout('components.layouts.public')]
class extends Component
{
    use WithFileUploads;

    #[Locked]
    public bool $onboarding = false;

    public string $profileName = '';
    public string $username = '';

    public string $city = '';
    public string $stateProvince = '';
    public string $countryCode = '';
    public string $bio = '';
    public string $website = '';
    public ?TemporaryUploadedFile $profileImage = null;

    public function mount(bool $onboarding = false): void
    {
        $user = auth()->user();
        $this->onboarding = $onboarding;
        $this->authorizeOnboarding();

        if ($user->membership_status !== 'active') {
            session()->flash(
                'status',
                __('You must have an active IRDI membership before creating a profile.')
            );

            $this->redirectRoute('account');

            return;
        }

        if ($user->memberProfile()->exists()) {
            session()->flash(
                'status',
                __('You have already created your IRDI member profile.')
            );

            $this->redirectRoute('account');

            return;
        }

        $this->profileName = $user->name;
    }

    private function authorizeOnboarding(): void
    {
        if ($this->onboarding) {
            $user = auth()->user();
            abort_unless($user->onboarding_in_progress && $user->hasVerifiedEmail()
                && $user->ethics_agreed_at !== null && $user->best_practices_agreed_at !== null, 403);
        }
    }

    public function updatedUsername(string $value): void
    {
        $this->username = strtolower($value);
    }

    public function saveProfile(): void
    {
        $this->authorizeOnboarding();
        $this->username = strtolower($this->username);

        if (auth()->user()->membership_status !== 'active') {
            session()->flash(
                'status',
                __('You must have an active IRDI membership before creating a profile.')
            );

            $this->redirectRoute('account');

            return;
        }

        if (auth()->user()->memberProfile()->exists()) {
            session()->flash(
                'status',
                __('You have already created your IRDI member profile.')
            );

            $this->redirectRoute('account');

            return;
        }

        $validated = $this->validate([
            'profileName' => ['required', 'string', 'min:5', 'max:255'],
            'username' => [
                'required',
                'string',
                'min:5',
                'max:50',
                'alpha_dash',
                'unique:member_profiles,username',
            ],
            ...($this->onboarding ? [
                'city' => ['nullable', 'string', 'max:100'],
                'stateProvince' => ['nullable', 'string', 'max:100'],
                'countryCode' => ['nullable', 'string', 'size:2', function (string $attribute, mixed $value, Closure $fail): void {
                    if (! Countries::exists((string) $value)) {
                        $fail(__('Please select a valid country.'));
                    }
                }],
                'bio' => ['nullable', 'string', 'max:1000'],
                'website' => ['nullable', 'url:http,https', 'max:255'],
                'profileImage' => ['nullable', 'image', 'max:5120'],
            ] : []),
        ], [
            'profileName.required' => __('Please enter your name.'),
            'profileName.min' => __('Your name must be at least 5 characters.'),
            'profileName.max' => __('Your name may not be longer than 255 characters.'),
            'username.required' => __('Please choose a username.'),
            'username.min' => __('Your username must be at least 5 characters.'),
            'username.max' => __('Your username may not be longer than 50 characters.'),
            'username.alpha_dash' => __('Your username may only contain letters, numbers, dashes, and underscores.'),
            'username.unique' => __('That username is already taken. Please choose another one.'),
            'profileImage.max' => __('The profile image must be 5 MB or smaller.'),
            'profileImage.image' => __('The profile image must be a valid image file.'),
        ]);

        $details = [];
        $imagePath = null;
        $disk = (string) config('filesystems.profile_images_disk', 'public');
        if ($this->onboarding) {
            $countryCode = $validated['countryCode'] ?: null;

            if ($this->profileImage) {
                $imagePath = $this->profileImage->store('profile-images', $disk);
                if (! is_string($imagePath)) {
                    $this->addError('profileImage', __('Unable to save your profile image.'));

                    return;
                }
            }

            $details = [
                'city' => $validated['city'] ?: null,
                'state_province' => $validated['stateProvince'] ?: null,
                'country_code' => $countryCode,
                'country' => $countryCode ? Countries::getName($countryCode, 'en') : null,
                'bio' => $validated['bio'] ?: null,
                'website' => $validated['website'] ?: null,
                'profile_image' => $imagePath,
            ];
        }

        try {
            $profile = MemberProfile::create([
                'user_id' => auth()->id(),
                'profile_name' => $validated['profileName'],
                'username' => $validated['username'],
                'directory_visible' => false,
                ...$details,
            ]);
        } catch (\Throwable $exception) {
            if (is_string($imagePath)) {
                Storage::disk($disk)->delete($imagePath);
            }

            throw $exception;
        }

        if ($this->onboarding) {
            $this->redirectRoute('onboarding.show', ['step' => 'settings']);

            return;
        }

        session()->flash(
            'status',
            __('Your IRDI member profile has been created. You can now complete your profile details.')
        );

        $this->redirectRoute('account.profiles.edit', [
            'profile' => $profile,
        ]);
    }
};
?>

<div>
@if ($onboarding)
    @include('partials.membership.profile-form')
@else
    <section class="bg-zinc-50">
        <div class="mx-auto max-w-7xl px-6 py-16 lg:px-8 lg:py-20">

            <div class="mx-auto max-w-3xl text-center">

                <h1 class="text-3xl font-bold tracking-tight text-irdi-green sm:text-4xl">
                    {{ __('Create Your IRDI Member Profile') }}
                </h1>

                <div class="mx-auto mt-4 h-1 w-20 bg-irdi-gold"></div>

                <p class="mt-6 text-lg leading-8 text-zinc-600">
                    {{ __('Create your public IRDI member profile and choose the username that will identify you in the Member Directory.') }}
                </p>

            </div>

        </div>
    </section>

    <section class="bg-white">
        <div class="mx-auto max-w-7xl px-6 py-12 lg:px-8">

            <div class="mx-auto max-w-3xl">

                @include('partials.membership.profile-form')

            </div>

        </div>
    </section>

@endif

</div>
