<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

test('new registrations start setup and must verify email before agreeing', function () {
    $this->post('/register', [
        'name' => 'Wizard Member',
        'email' => 'wizard@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect(route('onboarding.show'));

    $emailStep = route('onboarding.show', 'email');
    $this->get(route('onboarding.show'))->assertRedirect($emailStep);
    $this->get($emailStep)->assertOk()->assertSee('wizard@example.com');
    $this->get(route('verification.notice'))->assertOk()->assertSee('Continue setup');
    $this->get(route('onboarding.show', 'settings'))->assertRedirect($emailStep);
    $this->post(route('onboarding.advance', 'ethics'), ['agreement' => '1'])->assertRedirect($emailStep);

    $user = User::where('email', 'wizard@example.com')->firstOrFail();
    expect($user->onboarding_in_progress)->toBeTrue()->and($user->ethics_agreed_at)->toBeNull();

    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
        'id' => $user->id,
        'hash' => sha1($user->getEmailForVerification()),
    ]);

    $this->get($url)->assertRedirect(route('onboarding.show'));
    $this->get(route('onboarding.show'))->assertRedirect(route('onboarding.show', 'ethics'));
    $this->get(route('onboarding.show', 'ethics'))->assertOk()->assertSee('IRDI Code of Ethics');
});

test('setup resumes from saved progress and completes activation, profile, and settings', function () {
    Storage::fake('public');

    $user = User::factory()->create([
        'onboarding_in_progress' => true,
        'membership_status' => 'inactive',
        'ethics_agreed_at' => null,
        'best_practices_agreed_at' => null,
        'email_member_message_notifications' => true,
    ]);

    $this->actingAs($user)
        ->post(route('onboarding.advance', 'ethics'))
        ->assertSessionHasErrors('agreement');

    $this->post(route('onboarding.advance', 'ethics'), ['agreement' => '1'])
        ->assertRedirect(route('onboarding.show', 'best-practices'));

    $this->post('/logout')->assertRedirect(route('home'));
    $this->get(route('onboarding.show'))->assertRedirect(route('login'));
    $this->actingAs($user->refresh())->get(route('account'))->assertOk()->assertSee('Continue setup');
    $this->get(route('onboarding.show'))->assertRedirect(route('onboarding.show', 'best-practices'));
    $this->get(route('onboarding.show', 'ethics'))->assertOk()->assertSee('Your agreement has been saved.');
    $this->get(route('onboarding.show', 'best-practices'))->assertOk()->assertSee('IRDI Best Practices');

    $this->post(route('onboarding.advance', 'activate'))->assertRedirect(route('onboarding.show', 'best-practices'));
    $this->post(route('onboarding.advance', 'best-practices'))->assertSessionHasErrors('agreement');
    $this->post(route('onboarding.advance', 'best-practices'), ['agreement' => '1'])
        ->assertRedirect(route('onboarding.show', 'activate'));

    expect($user->refresh()->membership_status)->toBe('inactive');

    $this->post(route('onboarding.advance', 'activate'))
        ->assertRedirect(route('onboarding.show', 'profile'))
        ->assertSessionHas('status', 'Congratulations on becoming an IRDI member! Your final step is to create your member profile.');

    expect($user->refresh()->membership_status)->toBe('active');
    $this->get(route('onboarding.show', 'profile'))->assertOk()->assertSee('Optional profile details');

    Livewire::test('member-profiles.create', ['onboarding' => true])
        ->set('profileName', 'Wizard Member')
        ->set('username', 'Wizard-Member')
        ->set('city', 'Saranac Lake')
        ->set('countryCode', 'US')
        ->set('profileImage', UploadedFile::fake()->image('wizard.png'))
        ->call('saveProfile')
        ->assertHasNoErrors()
        ->assertRedirect(route('onboarding.show', 'settings'));

    $profile = $user->memberProfile()->firstOrFail();
    expect($profile)
        ->username->toBe('wizard-member')
        ->city->toBe('Saranac Lake')
        ->country_code->toBe('US')
        ->directory_visible->toBeFalse();

    $originalPath = $profile->profile_image;
    Storage::disk('public')->assertExists($originalPath);

    $this->actingAs($user->refresh())->get(route('onboarding.show', 'settings'))->assertOk()->assertSee('Finish setup');
    $this->post(route('onboarding.advance', 'settings'), [
        'hide_personal_information' => '1',
        'directory_visible' => '1',
        'allow_member_messages' => '1',
        'email_member_message_notifications' => '0',
    ])->assertRedirect(route('account'))->assertSessionHas('status', 'Your IRDI setup is complete.');

    expect($user->refresh())->onboarding_in_progress->toBeFalse()->email_member_message_notifications->toBeFalse();
    expect($profile->refresh())
        ->personal_information_hidden->toBeTrue()
        ->directory_visible->toBeTrue()
        ->allow_member_messages->toBeTrue()
        ->profile_image->toBeNull();
    Storage::disk('public')->assertMissing($originalPath)->assertExists($profile->encrypted_profile_image);
    $this->get(route('account'))->assertOk()->assertDontSee('Continue setup');
    $this->get(route('onboarding.show'))->assertRedirect(route('account'));
});
