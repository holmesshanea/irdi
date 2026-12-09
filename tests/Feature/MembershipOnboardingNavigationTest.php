<?php

use App\Models\MemberProfile;
use App\Models\User;
use Livewire\Livewire;

test('saving both membership agreements makes the inline link and toast open the activation section', function () {
    $user = User::factory()->create([
        'membership_status' => 'inactive',
        'ethics_agreed_at' => now(),
    ]);
    $target = route('membership.join').'#complete-membership';

    $this->actingAs($user)->get(route('best-practices'))
        ->assertOk()
        ->assertSee('id="best-practices-actions"', false)
        ->assertDontSee($target);

    $component = Livewire::test('membership.best-practices-agreement')
        ->set('agreed', true)
        ->assertSee('Complete Membership')
        ->assertSee($target)
        ->assertDispatched('toast-show', action: [
            'label' => 'Complete Membership',
            'href' => $target,
            'navigate' => false,
        ]);

    $this->get(route('best-practices'))->assertOk()->assertSee($target);
    $this->get(route('membership.join'))->assertOk()
        ->assertSeeInOrder(['id="complete-membership"', 'wire:click="activateMembership"'], false);
    expect($user->refresh()->membership_status)->toBe('inactive');

    $component->set('agreed', false)->assertDontSee($target);
});

test('saving best practices before the code of ethics does not offer membership completion', function () {
    $this->actingAs(User::factory()->create(['membership_status' => 'inactive']));

    Livewire::test('membership.best-practices-agreement')
        ->set('agreed', true)
        ->assertSee('Your agreement has been saved.')
        ->assertDontSee('Complete Membership')
        ->assertDispatched('toast-show');
});

test('membership activation takes a new member to profile creation with a congratulations toast', function () {
    $this->actingAs($user = User::factory()->create([
        'membership_status' => 'inactive',
        'ethics_agreed_at' => now(),
        'best_practices_agreed_at' => now(),
    ]));

    Livewire::test('membership.join')
        ->call('activateMembership')
        ->assertRedirect(route('account').'#member-profile');

    expect($user->refresh()->membership_status)->toBe('active');

    $this->get(route('account'))->assertOk()->assertSeeInOrder([
        'id="member-profile"',
        route('member-profiles.create'),
        'Create Profile',
    ], false);

    $this->withSession(['membership_activated_successfully' => 'charter']);
    Livewire::test('membership.activation-toast')->assertDispatched(
        'toast-show',
        fn ($event, $params) => $params['slots']['text'] === __('Congratulations on becoming an IRDI member! Your final step is to create your member profile.')
            && $params['action']['href'] === route('member-profiles.create'),
    );
});

test('membership activation takes a member who already has a profile to their account overview', function () {
    $user = User::factory()->create([
        'membership_status' => 'inactive',
        'ethics_agreed_at' => now(),
        'best_practices_agreed_at' => now(),
    ]);
    MemberProfile::factory()->for($user)->create();

    $this->actingAs($user);
    Livewire::test('membership.join')
        ->call('activateMembership')
        ->assertRedirect(route('account'));

    expect($user->refresh()->membership_status)->toBe('active');
});
