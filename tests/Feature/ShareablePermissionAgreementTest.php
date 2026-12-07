<?php

use App\Mail\LandownerPermissionNotice;
use App\Models\LandownerPermission;
use App\Models\MemberProfile;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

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
