<?php

use App\Mail\LandownerPermissionNotice;
use App\Models\LandownerPermission;
use App\Models\MemberProfile;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

function makeSharedPermissionTerms(MemberProfile $profile): array
{
    return [
        'member_profile_id' => $profile->id,
        'property_label' => 'Private farm address',
        'areas' => 'North field',
        'starts_on' => today()->addDays(2)->toDateString(),
        'ends_on' => today()->addDays(3)->toDateString(),
        'hours' => '10 a.m. to noon',
        'proposed_activity' => 'Detect and recover by hand',
        'finds' => 'Show all finds to the landowner',
        'signer_name' => 'Example Detectorist',
        'intent' => '1',
    ];
}

function permissionDetectorist(): MemberProfile
{
    $member = User::factory()->create([
        'membership_status' => 'active',
        'ethics_agreed_at' => now(),
        'best_practices_agreed_at' => now(),
    ]);

    return MemberProfile::factory()->for($member)->create([
        'directory_visible' => true,
        'personal_information_hidden' => false,
    ]);
}

test('a flyer without an owner email requires confirmed contact before sharing private terms', function () {
    Mail::fake();
    $profile = permissionDetectorist();

    $this->actingAs($profile->user)->post(route('account.permissions.create'), makeSharedPermissionTerms($profile))
        ->assertRedirect();

    $permission = LandownerPermission::query()->sole();
    $code = $permission->share_code;
    expect($permission->landowner_email)->toBeNull();

    $this->get(route('account.permissions.show', $permission))
        ->assertOk()->assertSee('Show QR code');
    $this->get(route('account.permissions.flyer', $permission))
        ->assertOk()->assertSee(route('permission-agreements.preview', $code))->assertDontSee('Private farm address');
    auth()->guard()->logout();

    $this->get(route('permission-agreements.preview', $code))
        ->assertOk()->assertSee($profile->publicName())->assertDontSee('Private farm address');
    $this->post(route('permission-agreements.respond', $code), [
        'decision' => 'sign', 'version' => 1, 'signer_name' => 'Owner', 'authority' => '1', 'intent' => '1',
    ])->assertForbidden();

    $this->post(route('permission-agreements.email', $code), ['email' => 'owner@example.com'])
        ->assertRedirect();

    $delivery = Mail::sent(LandownerPermissionNotice::class)->sole();
    expect($delivery->hasTo('owner@example.com'))->toBeTrue();
    preg_match('/\b\d{6}\b/', $delivery->bodyText, $matches);
    $this->post(route('permission-agreements.verify', $code), ['verification_code' => $matches[0]])
        ->assertRedirect(route('permission-agreements.preview', $code));

    $this->get(route('permission-agreements.preview', $code))
        ->assertOk()->assertSee('Your email is verified')->assertDontSee('Private farm address');

    $this->actingAs($profile->user)->post(route('account.permissions.contact', $permission), [
        'email' => 'owner@example.com', 'decision' => 'confirm', 'authority_checked' => '1',
    ])->assertRedirect();

    auth()->guard()->logout();
    $this->get(route('permission-agreements.preview', $code))->assertOk()->assertSee('Private farm address');
    $this->post(route('permission-agreements.respond', $code), [
        'decision' => 'decline', 'version' => 1,
    ])->assertRedirect();
    expect($permission->refresh()->status)->toBe('declined');
});

test('revised terms require a fresh signature and signed copies stay accessible after withdrawal', function () {
    Mail::fake();
    $profile = permissionDetectorist();
    $terms = makeSharedPermissionTerms($profile);

    $this->actingAs($profile->user)->post(route('account.permissions.create'), $terms + [
        'landowner_email' => 'owner@example.com',
    ])->assertRedirect();
    $permission = LandownerPermission::query()->sole();
    $code = $permission->share_code;
    $responseUrl = route('permission-agreements.respond', $code);

    auth()->guard()->logout();
    $this->withSession(['permission_agreements.'.$permission->id.'.verified' => [
        'email' => 'owner@example.com', 'expires' => now()->addHour()->timestamp,
    ]])->post($responseUrl, ['decision' => 'changes', 'version' => 1, 'changes' => 'Stay out of the north field.'])
        ->assertRedirect();
    expect($permission->refresh()->status)->toBe('changes_requested');

    $terms['areas'] = 'South field';
    $this->actingAs($profile->user)->post(route('account.permissions.revise', $permission), $terms + ['version' => 1])
        ->assertRedirect();
    auth()->guard()->logout();

    $signature = ['decision' => 'sign', 'signer_name' => 'Example Owner', 'authority' => '1', 'intent' => '1'];
    $this->post($responseUrl, $signature + ['version' => 1])->assertConflict();
    $this->post($responseUrl, $signature + ['version' => 2])->assertRedirect();

    $copy = route('permission-agreements.copy', $code);
    $this->get($copy)->assertDownload('IRDI-permission-'.$permission->id.'.html')
        ->assertSee('South field')->assertSee('Example Owner');
    $this->post($responseUrl, ['decision' => 'withdraw', 'version' => 2])
        ->assertRedirect(route('permission-agreements.preview', $code));
    $this->get($copy)->assertOk()->assertSee('Withdrawn');
    expect($permission->refresh()->effectiveStatus())->toBe('withdrawn');
    expect($permission->agreement['terms']['areas'])->toBe('South field');
});

test('an in-person guest signs without email and both copies unlock after the detectorist signs', function () {
    Mail::fake();
    $profile = permissionDetectorist();
    $new = route('account.permissions.new', ['in_person' => '1']);
    $this->actingAs($profile->user)->get(route('account.permissions.index'))
        ->assertOk()->assertSee($new);
    $this->get($new)->assertOk()->assertSee('Create request and show QR code')->assertDontSee('name="landowner_email"', false);

    $terms = makeSharedPermissionTerms($profile);
    unset($terms['property_label'], $terms['signer_name'], $terms['intent']);
    $this->post(route('account.permissions.create'), $terms + ['in_person' => '1'])->assertRedirect();
    $permission = LandownerPermission::query()->sole();
    $code = $permission->share_code;
    $preview = route('permission-agreements.preview', $code);
    $response = route('permission-agreements.respond', $code);
    $guestCopy = route('permission-agreements.copy', $code);
    $memberCopy = route('account.permissions.copy', $permission);
    $record = route('account.permissions.show', $permission);

    expect($permission->isInPerson())->toBeTrue()
        ->and($permission->landowner_email)->toBeNull()
        ->and($permission->agreement['detectorist'])->toBeNull();
    $this->get($record)->assertOk()->assertSee('Have the landowner scan this QR code');
    $this->get(route('account.permissions.flyer', $permission))->assertNotFound();
    $this->actingAs(User::factory()->create())->post(route('account.permissions.countersign', $permission), [
        'version' => 1, 'signer_name' => 'Unrelated member', 'intent' => '1',
    ])->assertNotFound();
    auth()->guard()->logout();

    $this->get($preview)->assertOk()->assertSee($profile->publicName())
        ->assertSee('Give permission')->assertSee('Deny')->assertDontSee('name="email"', false);
    $this->post(route('permission-agreements.email', $code), ['email' => 'owner@example.test'])->assertNotFound();
    $this->post($response, ['decision' => 'sign'])->assertSessionHasErrors(['property_label', 'signer_name', 'authority', 'intent']);
    $this->post($response, [
        'decision' => 'sign', 'property_label' => '21 Oak Road', 'signer_name' => 'Example Landowner',
        'authority' => '1', 'intent' => '1',
    ])->assertRedirect($preview);
    expect($permission->refresh()->effectiveStatus())->toBe('awaiting_detectorist');
    $this->get($preview)->assertOk()->assertSee('Awaiting detectorist signature');
    $this->get($guestCopy)->assertNotFound();

    $sessionKey = 'permission_agreements.'.$permission->id.'.in_person_until';
    $accessUntil = session()->pull($sessionKey);
    $this->get($preview)->assertGone();
    $this->post($response, ['decision' => 'decline'])->assertConflict();
    $this->get($guestCopy)->assertForbidden();

    $this->actingAs($profile->user)->get($record)->assertOk()->assertSee('21 Oak Road')->assertSee('Example Landowner');
    $this->get($memberCopy)->assertNotFound();
    $this->post(route('account.permissions.countersign', $permission), [
        'version' => 2, 'signer_name' => 'Example Detectorist', 'intent' => '1',
    ])->assertConflict();
    $this->post(route('account.permissions.countersign', $permission), [
        'version' => 1, 'signer_name' => 'Example Detectorist', 'intent' => '1',
    ])->assertRedirect($record);
    $this->get($memberCopy)->assertOk()->assertSee('21 Oak Road')->assertSee('Example Landowner')->assertSee('Example Detectorist');

    auth()->guard()->logout();
    $this->withSession([$sessionKey => $accessUntil])->get($guestCopy)
        ->assertDownload('IRDI-permission-'.$permission->id.'.html')
        ->assertSee('21 Oak Road')->assertSee('Example Landowner')->assertSee('Example Detectorist');
    expect($permission->refresh()->effectiveStatus())->toBe('approved');
    Mail::assertNothingSent();
});

test('an in-person guest can deny without entering personal information', function () {
    $profile = permissionDetectorist();
    $terms = makeSharedPermissionTerms($profile);
    unset($terms['property_label']);
    $this->actingAs($profile->user)->post(route('account.permissions.create'), $terms + ['in_person' => '1']);
    $permission = LandownerPermission::query()->sole();
    auth()->guard()->logout();

    $this->post(route('permission-agreements.respond', $permission->share_code), ['decision' => 'decline'])->assertRedirect();
    expect($permission->refresh()->effectiveStatus())->toBe('declined')
        ->and($permission->landowner_email)->toBeNull()
        ->and($permission->agreement['landowner'])->toBeNull()
        ->and($permission->agreement['terms']['property'])->toBe('');
    $this->get(route('permission-agreements.preview', $permission->share_code))->assertOk()->assertSee('Declined');
});

test('an expired in-person code cannot be used and the detectorist can issue a fresh code', function () {
    $profile = permissionDetectorist();
    $terms = makeSharedPermissionTerms($profile);
    unset($terms['property_label']);
    $this->actingAs($profile->user)->post(route('account.permissions.create'), $terms + ['in_person' => '1']);
    $permission = LandownerPermission::query()->sole();
    $oldCode = $permission->share_code;
    $this->travel(16)->minutes();

    auth()->guard()->logout();
    $this->get(route('permission-agreements.preview', $oldCode))->assertGone();
    $this->post(route('permission-agreements.respond', $oldCode), ['decision' => 'decline'])->assertGone();
    $this->actingAs($profile->user)->post(route('account.permissions.renew-qr', $permission))->assertRedirect();
    $permission->refresh();
    expect($permission->share_code)->not->toBe($oldCode)->and($permission->effectiveStatus())->toBe('pending');
    auth()->guard()->logout();

    $this->get(route('permission-agreements.preview', $oldCode))->assertNotFound();
    $this->get(route('permission-agreements.preview', $permission->share_code))->assertOk()->assertSee('Give permission');
});

test('a reusable flyer opens the public profile and a landowner starts a private offer without email', function () {
    Mail::fake();
    $profile = permissionDetectorist();
    $profileUrl = route('member-profiles.show', $profile);
    $flyer = route('account.permissions.reusable-flyer', $profile);

    $this->actingAs($profile->user)->get(route('account.permissions.index'))->assertOk()->assertSee($flyer);
    $this->get($flyer)->assertOk()->assertSee($profileUrl)->assertSee('Offer permission to detect');
    expect(LandownerPermission::query()->count())->toBe(0);
    $this->actingAs(User::factory()->create())->get($flyer)->assertNotFound();
    auth()->guard()->logout();

    $form = route('owner-offers.form', $profile);
    $this->get($profileUrl)->assertOk()->assertSee($form)->assertSee('Offer permission to detect');
    $this->get($form)->assertOk()->assertSee('Sign and send permission offer')->assertDontSee('name="email"', false);
    $result = $this->post(route('owner-offers.create', $profile), makeSharedPermissionTerms($profile) + ['authority' => '1']);
    $result->assertRedirect();

    $permission = LandownerPermission::query()->sole();
    $privateLink = $result->headers->get('Location');
    $copy = URL::signedRoute('owner-offers.copy', $permission->share_code);
    expect($permission->isOwnerStarted())->toBeTrue()
        ->and($permission->landowner_email)->toBeNull()
        ->and($permission->effectiveStatus())->toBe('awaiting_detectorist')
        ->and($permission->agreement['detectorist'])->toBeNull();
    Mail::assertSent(LandownerPermissionNotice::class, fn ($mail) => $mail->hasTo($profile->user->email)
        && str_contains($mail->bodyText, 'A landowner offered permission.'));
    $this->get(route('owner-offers.show', $permission->share_code))->assertForbidden();
    $this->get(route('permission-agreements.preview', $permission->share_code))->assertNotFound();
    $this->get($privateLink)->assertOk()->assertSee('Save your private link')->assertSee('Private farm address')
        ->assertHeader('Referrer-Policy', 'no-referrer');
    $this->get($copy)->assertNotFound();

    $signature = ['version' => 1, 'signer_name' => 'Example Detectorist', 'intent' => '1'];
    $this->actingAs(User::factory()->create())->post(route('account.permissions.countersign', $permission), $signature)->assertNotFound();
    $this->actingAs($profile->user)->get(route('account.permissions.show', $permission))
        ->assertOk()->assertSee('Sign and complete agreement')->assertDontSee($privateLink);
    $this->post(route('account.permissions.countersign', $permission), $signature)->assertRedirect();

    auth()->guard()->logout();
    $this->get($privateLink)->assertOk()->assertSee('Granted');
    $this->get($copy)->assertDownload('IRDI-permission-'.$permission->id.'.html')->assertSee('Private farm address');
});

test('new terms on a landowner offer require a new signature and optional email is verified before the private link is sent', function () {
    Mail::fake();
    $profile = permissionDetectorist();
    $terms = makeSharedPermissionTerms($profile);
    $response = $this->post(route('owner-offers.create', $profile), $terms + ['authority' => '1']);
    $response->assertRedirect();
    $permission = LandownerPermission::query()->sole();
    $privateLink = $response->headers->get('Location');
    $emailUrl = URL::signedRoute('owner-offers.email', $permission->share_code);
    $verifyUrl = URL::signedRoute('owner-offers.verify', $permission->share_code);

    $this->post($emailUrl, ['email' => 'owner@example.test'])->assertRedirect($privateLink);
    $delivery = Mail::sent(LandownerPermissionNotice::class, fn ($mail) => $mail->hasTo('owner@example.test'))->sole();
    expect($delivery->bodyText)->not->toContain($privateLink);
    expect($permission->refresh()->landowner_email)->toBeNull();
    preg_match('/\b\d{6}\b/', $delivery->bodyText, $matches);
    $this->post($verifyUrl, ['verification_code' => $matches[0]])->assertRedirect($privateLink);
    expect($permission->refresh()->landowner_email)->toBe('owner@example.test');
    Mail::assertSent(LandownerPermissionNotice::class, fn ($mail) => $mail->hasTo('owner@example.test')
        && str_contains($mail->bodyText, $privateLink));

    $terms['areas'] = 'West field only';
    $this->actingAs($profile->user)->get(route('account.permissions.show', $permission))->assertOk()->assertSee('Propose changes');
    $this->post(route('account.permissions.revise', $permission), $terms + ['version' => 1])->assertRedirect();
    expect($permission->refresh()->agreement['landowner'])->toBeNull()
        ->and($permission->agreement_version)->toBe(2);

    auth()->guard()->logout();
    $this->get($privateLink)->assertOk()->assertSee('West field only')->assertSee('Sign and grant permission');
    $ownerSignature = ['decision' => 'sign', 'signer_name' => 'Example Landowner', 'authority' => '1', 'intent' => '1'];
    $this->post($privateLink, $ownerSignature + ['version' => 1])->assertConflict();
    $this->post($privateLink, $ownerSignature + ['version' => 2])->assertRedirect($privateLink);
    $this->get($privateLink)->assertOk()->assertSee('Granted');
    $this->post($privateLink, ['decision' => 'withdraw', 'version' => 2])->assertRedirect($privateLink);
    expect($permission->refresh()->effectiveStatus())->toBe('withdrawn');
});
