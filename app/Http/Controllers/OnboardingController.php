<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ActivateMembership;
use App\Support\ProfilePrivacy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class OnboardingController extends Controller
{
    private const STEPS = [
        'email' => 'Verify Your Email',
        'ethics' => 'IRDI Code of Ethics',
        'best-practices' => 'IRDI Best Practices',
        'activate' => 'Become an IRDI Member',
        'profile' => 'Create Your IRDI Member Profile',
        'settings' => 'Review your settings',
    ];

    public function show(Request $request, ?string $step = null): View|RedirectResponse
    {
        $user = $request->user();
        if (! $this->inProgress($user)) {
            return redirect()->route('account');
        }

        $current = $this->currentStep($user);
        $steps = array_keys(self::STEPS);
        if ($step === null || ! isset(self::STEPS[$step]) || array_search($step, $steps, true) > array_search($current, $steps, true)) {
            return redirect()->route('onboarding.show', $current);
        }

        $position = array_search($step, $steps, true);
        $back = $position > 0 ? $steps[$position - 1] : null;
        $next = $steps[$position + 1] ?? null;
        $profile = $user->memberProfile;
        $verified = $user->hasVerifiedEmail();

        return view('pages.membership-onboarding', [
            'step' => $step,
            'steps' => self::STEPS,
            'position' => $position + 1,
            'back' => $back,
            'next' => $next,
            'profile' => $profile,
            'user' => $user,
            'verified' => $verified,
        ]);
    }

    public function advance(Request $request, string $step, ActivateMembership $activate, ProfilePrivacy $privacy): RedirectResponse
    {
        $user = $request->user();
        if (! $this->inProgress($user)) {
            return redirect()->route('account');
        }

        $current = $this->currentStep($user);
        if ($current !== $step || ! in_array($step, ['ethics', 'best-practices', 'activate', 'settings'], true)) {
            return redirect()->route('onboarding.show', $current);
        }

        if ($step === 'ethics' || $step === 'best-practices') {
            $request->validate(['agreement' => ['accepted']]);
            $user->update([
                $step === 'ethics' ? 'ethics_agreed_at' : 'best_practices_agreed_at' => now(),
            ]);
        } elseif ($step === 'activate') {
            if (! $activate->execute($user)) {
                return redirect()->route('onboarding.show')->with('status', __('Your membership could not be activated.'));
            }

            return redirect()->route('onboarding.show', 'profile')->with('status',
                __('Congratulations on becoming an IRDI member! Your final step is to create your member profile.'));
        } else {
            $request->validate([
                'hide_personal_information' => ['sometimes', 'boolean'],
                'directory_visible' => ['sometimes', 'boolean'],
                'allow_member_messages' => ['sometimes', 'boolean'],
                'email_member_message_notifications' => ['sometimes', 'boolean'],
            ]);

            $profile = $user->memberProfile()->firstOrFail();
            try {
                $privacy->set($profile, $request->boolean('hide_personal_information'));
            } catch (RuntimeException $exception) {
                report($exception);

                return back()->withInput()->withErrors(['settings' => __('privacy.error')]);
            }

            DB::transaction(function () use ($profile, $request, $user): void {
                $profile->update([
                    'directory_visible' => $request->boolean('directory_visible'),
                    'allow_member_messages' => $request->boolean('allow_member_messages'),
                ]);
                $user->forceFill([
                    'email_member_message_notifications' => $request->boolean('email_member_message_notifications'),
                    'onboarding_in_progress' => false,
                ])->save();
            });

            return redirect()->route('account', [], 303)->with('status', __('Your IRDI setup is complete.'));
        }

        return redirect()->route('onboarding.show', $this->currentStep($user));
    }

    private function inProgress(User $user): bool
    {
        return $user->onboarding_in_progress && ! in_array($user->membership_status, ['suspended', 'banned'], true);
    }

    private function currentStep(User $user): string
    {
        return match (true) {
            ! $user->hasVerifiedEmail() => 'email',
            $user->ethics_agreed_at === null => 'ethics',
            $user->best_practices_agreed_at === null => 'best-practices',
            $user->membership_status !== 'active' => 'activate',
            $user->memberProfile === null => 'profile',
            default => 'settings',
        };
    }
}
