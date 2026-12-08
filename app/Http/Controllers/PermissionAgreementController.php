<?php

namespace App\Http\Controllers;

use App\Mail\LandownerPermissionNotice;
use App\Models\LandownerPermission;
use App\Models\MemberProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use tbQuar\Facades\Quar;

/** @phpstan-import-type AgreementTerms from LandownerPermission */
class PermissionAgreementController extends Controller
{
    public const STANDARD_TERMS = 'Permission is limited to the named detectorist, approved areas, dates, hours and activities. The detectorist agrees to restore disturbed ground, follow applicable laws and stop if permission is withdrawn. The landowner or authorized representative may withdraw permission at any time. IRDI records the agreement. Property access is granted by the landowner or authorized representative.';

    public function form(Request $request): View
    {
        abort_unless($request->user()->isInGoodStanding(), 403);

        return view('pages.permissions.new', [
            'profiles' => MemberProfile::query()->whereBelongsTo($request->user())
                ->where('directory_visible', true)->where('personal_information_hidden', false)->get(),
            'standardTerms' => __(self::STANDARD_TERMS),
        ]);
    }

    public function create(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'member_profile_id' => ['required', 'integer'],
            'landowner_email' => ['nullable', 'email', 'max:255'],
            ...$this->termRules(),
            'signer_name' => ['required', 'string', 'max:150'],
            'intent' => ['accepted'],
        ]);
        $profile = MemberProfile::query()->whereKey($data['member_profile_id'])
            ->whereBelongsTo($request->user())->where('directory_visible', true)
            ->where('personal_information_hidden', false)->firstOrFail();
        abort_unless($request->user()->isInGoodStanding(), 403);

        $permission = new LandownerPermission;
        $permission->forceFill([
            'member_profile_id' => $profile->id,
            'share_code' => Str::random(24),
            'access_token_hash' => hash('sha256', Str::random(64)),
            'response_link_expires_at' => now()->addDays(30),
            'landowner_email' => isset($data['landowner_email']) ? Str::lower($data['landowner_email']) : null,
            'property_label' => $data['property_label'],
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'proposed_activity' => $data['proposed_activity'],
            'requested_conditions' => $data['requested_conditions'] ?? null,
            'agreement' => [
                'terms' => $this->terms($data, __(self::STANDARD_TERMS)),
                'detectorist' => $this->signature($data['signer_name']),
                'landowner' => null,
            ],
        ])->save();

        return redirect()->route('account.permissions.show', $permission);
    }

    public function record(LandownerPermission $permission): View
    {
        $shareUrl = route('permission-agreements.preview', $permission->share_code);

        return view('pages.permissions.agreement-record', [
            'permission' => $permission,
            'canShare' => $this->shareableProfile($permission),
            'shareUrl' => $shareUrl,
            'qrCode' => Quar::size(240)->generate($shareUrl),
        ]);
    }

    public function flyer(Request $request, LandownerPermission $permission): View
    {
        $this->authorizeMember($request, $permission);
        abort_unless($permission->isAwaitingResponse() && $this->shareableProfile($permission), 404);

        $shareUrl = route('permission-agreements.preview', $permission->share_code);

        return view('pages.permissions.flyer', [
            'profile' => $permission->memberProfile,
            'shareUrl' => $shareUrl,
            'qrCode' => Quar::size(220)->generate($shareUrl),
        ]);
    }

    public function preview(Request $request, string $code): View
    {
        $permission = $this->byCode($code);
        $profile = $this->shareableProfile($permission) ? $permission->memberProfile : null;

        return view('pages.permissions.agreement-preview', [
            'permission' => $permission,
            'profile' => $profile,
            'reviews' => $profile?->propertyReviewSummary(),
            'verified' => $this->hasOwnerAccess($request, $permission),
            'awaitingContact' => $permission->requested_contact_email !== null
                && $permission->requested_contact_email === $this->verifiedEmail($request, $permission),
            'hasChallenge' => $request->session()->has($this->sessionKey($permission).'.challenge'),
        ]);
    }

    public function sendCode(Request $request, string $code): RedirectResponse
    {
        $permission = $this->byCode($code);
        $email = Str::lower($request->validate(['email' => ['required', 'email', 'max:255']])['email']);
        $key = $this->sessionKey($permission);
        $request->session()->forget($key.'.challenge');

        $reviewable = $permission->isAwaitingResponse() && $this->shareableProfile($permission);
        $existingOwner = $permission->landowner_email === $email;
        $eligible = $existingOwner || ($reviewable && $permission->landowner_email === null);
        $rateKey = 'permission-signing-code:'.hash('sha256', $email);

        if ($eligible && RateLimiter::attempt($rateKey, 5, static fn () => true, 900)) {
            $verificationCode = (string) random_int(100000, 999999);
            if ($this->mail($email, __('IRDI email verification'),
                __('Your IRDI permission request code is :code. It expires in 10 minutes.', ['code' => $verificationCode]))) {
                $request->session()->put($key.'.challenge', [
                    'email' => $email,
                    'hash' => Hash::make($verificationCode),
                    'expires' => now()->addMinutes(10)->timestamp,
                ]);
            }
        }

        return redirect()->route('permission-agreements.preview', $code)->with('code_requested', true)
            ->with('status', __('If this email can access the request, IRDI will send a verification code.'));
    }

    public function verifyCode(Request $request, string $code): RedirectResponse
    {
        $permission = $this->byCode($code);
        $value = $request->validate(['verification_code' => ['required', 'digits:6']])['verification_code'];
        $key = $this->sessionKey($permission);
        $challenge = $request->session()->get($key.'.challenge');

        if (! $challenge || $challenge['expires'] < now()->timestamp || ! Hash::check($value, $challenge['hash'])) {
            return redirect()->route('permission-agreements.preview', $code)->with('code_requested', true)
                ->withErrors(['verification_code' => __('Enter the latest code or request a new one.')]);
        }

        $request->session()->forget($key.'.challenge');
        $request->session()->regenerate();
        $request->session()->put($key.'.verified', [
            'email' => $challenge['email'],
            'expires' => now()->addHours(2)->timestamp,
        ]);

        $claimed = DB::transaction(function () use ($permission, $challenge): bool {
            $locked = $this->lock($permission);
            $contactEmail = $locked->landowner_email ?? $locked->requested_contact_email;
            $isNewContact = $contactEmail === null && $locked->isAwaitingResponse() && $this->shareableProfile($locked);
            $agreement = $locked->agreement;
            if ($agreement === null || (! $isNewContact && $contactEmail !== $challenge['email'])) {
                return false;
            }

            if ($isNewContact) {
                $locked->requested_contact_email = $challenge['email'];
            }

            $agreement['landowner_locale'] = app()->getLocale();
            $locked->agreement = $agreement;
            $locked->save();

            return $isNewContact;
        });
        if ($claimed) {
            $this->notifyMember($permission, 'A recipient verified their email. Confirm that they are authorized before sharing the private agreement.');
        }

        return redirect()->route('permission-agreements.preview', $code);
    }

    public function confirmContact(Request $request, LandownerPermission $permission): RedirectResponse
    {
        $this->authorizeMember($request, $permission);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'decision' => ['required', 'in:confirm,clear'],
            'authority_checked' => ['accepted_if:decision,confirm'],
        ]);

        DB::transaction(function () use ($permission, $data): void {
            $locked = $this->lock($permission);
            abort_unless($locked->isAwaitingResponse() && $this->shareableProfile($locked)
                && $locked->landowner_email === null && $locked->requested_contact_email === $data['email'], 409);
            $locked->requested_contact_email = null;
            if ($data['decision'] === 'confirm') {
                $locked->landowner_email = $data['email'];
            } elseif ($agreement = $locked->agreement) {
                unset($agreement['landowner_locale']);
                $locked->agreement = $agreement;
            }
            $locked->save();
        });

        if ($data['decision'] === 'confirm') {
            $this->notifyOwner($permission->refresh(), 'Your contact was confirmed. You can now review and respond to the request.');
        }

        return redirect()->route('account.permissions.show', $permission)->with('status', __('Landowner contact updated.'));
    }

    public function ownerDecision(Request $request, string $code): RedirectResponse
    {
        $permission = $this->byCode($code);
        $data = $request->validate([
            'decision' => ['required', 'in:sign,changes,decline,withdraw'],
            'version' => ['required', 'integer'],
            'signer_name' => ['required_if:decision,sign', 'nullable', 'string', 'max:150'],
            'intent' => ['accepted_if:decision,sign'],
            'authority' => ['accepted_if:decision,sign'],
            'changes' => ['required_if:decision,changes', 'nullable', 'string', 'max:3000'],
        ]);

        DB::transaction(function () use ($request, $permission, $data): void {
            $locked = $this->lock($permission);
            abort_unless($this->hasOwnerAccess($request, $locked), 403);
            abort_unless((int) $data['version'] === $locked->agreement_version, 409);

            if ($data['decision'] === 'withdraw') {
                abort_unless($locked->status === 'approved' && $locked->withdrawn_at === null, 409);
                $locked->withdrawn_at = now();
            } else {
                abort_unless($locked->isAwaitingResponse() && $this->shareableProfile($locked), 409);
                $agreement = $locked->agreement;
                abort_if($agreement === null, 404);
                if ($data['decision'] === 'sign') {
                    $agreement['landowner'] = $this->signature($data['signer_name']);
                    $locked->agreement = $agreement;
                    $locked->status = 'approved';
                } elseif ($data['decision'] === 'changes') {
                    $locked->landowner_conditions = $data['changes'];
                    $locked->status = 'changes_requested';
                } else {
                    $locked->status = 'declined';
                }
                $locked->responded_at = now();
            }

            $locked->save();
        });

        $permission->refresh();
        $this->notifyMember($permission, 'The landowner responded to your permission request. Status: :status.');
        if ($data['decision'] === 'sign') {
            $this->notifyOwner($permission, 'Your signed permission agreement is ready. Reopen the request to save a copy.');
        }

        return redirect()->route('permission-agreements.preview', $code)->with('status', __('Your response was recorded.'));
    }

    public function revise(Request $request, LandownerPermission $permission): RedirectResponse
    {
        $this->authorizeMember($request, $permission);
        $data = $request->validate([
            ...$this->termRules(),
            'signer_name' => ['required', 'string', 'max:150'],
            'version' => ['required', 'integer'],
            'intent' => ['accepted'],
        ]);

        DB::transaction(function () use ($permission, $data): void {
            $locked = $this->lock($permission);
            abort_unless($locked->effectiveStatus() === 'changes_requested' && $this->shareableProfile($locked)
                && $locked->agreement_version === (int) $data['version'], 409);
            $agreement = $locked->agreement;
            abort_if($agreement === null, 404);
            $agreement['terms'] = $this->terms($data, $agreement['terms']['standard_terms']);
            $locked->fill([
                'property_label' => $data['property_label'],
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
                'proposed_activity' => $data['proposed_activity'],
                'requested_conditions' => $data['requested_conditions'] ?? null,
            ]);
            $locked->response_link_expires_at = now()->addDays(30);
            $agreement['detectorist'] = $this->signature($data['signer_name']);
            $locked->agreement = $agreement;
            $locked->agreement_version++;
            $locked->status = 'pending';
            $locked->landowner_conditions = null;
            $locked->responded_at = null;
            $locked->save();
        });

        $this->notifyOwner($permission, 'The detectorist signed revised terms. Review them and decide whether to sign.');

        return redirect()->route('account.permissions.show', $permission)->with('status', __('Revised agreement sent for review.'));
    }

    public function memberCopy(Request $request, LandownerPermission $permission): Response
    {
        $this->authorizeMember($request, $permission);

        return $this->download($permission);
    }

    public function ownerCopy(Request $request, string $code): Response
    {
        $permission = $this->byCode($code);
        abort_unless($this->hasOwnerAccess($request, $permission), 403);

        return $this->download($permission);
    }

    private function download(LandownerPermission $permission): Response
    {
        abort_unless(($permission->agreement['landowner'] ?? null) !== null, 404);

        return response()->view('pages.permissions.agreement-copy', ['permission' => $permission])
            ->header('Content-Disposition', 'attachment; filename="IRDI-permission-'.$permission->id.'.html"');
    }

    /** @return array<string, list<string>> */
    private function termRules(): array
    {
        return [
            'property_label' => ['required', 'string', 'max:150'],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'areas' => ['required', 'string', 'max:1500'],
            'hours' => ['nullable', 'string', 'max:250'],
            'proposed_activity' => ['required', 'string', 'max:1500'],
            'requested_conditions' => ['nullable', 'string', 'max:1500'],
            'finds' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return AgreementTerms
     */
    private function terms(array $data, string $standardTerms): array
    {
        return [
            'property' => $data['property_label'],
            'areas' => $data['areas'],
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'hours' => $data['hours'] ?? null,
            'activity' => $data['proposed_activity'],
            'conditions' => $data['requested_conditions'] ?? null,
            'finds' => $data['finds'],
            'standard_terms' => $standardTerms,
        ];
    }

    private function byCode(string $code): LandownerPermission
    {
        $permission = LandownerPermission::query()->where('share_code', $code)->firstOrFail();
        abort_unless(hash_equals($permission->share_code, $code), 404);

        return $permission;
    }

    private function lock(LandownerPermission $permission): LandownerPermission
    {
        return LandownerPermission::query()->lockForUpdate()->findOrFail($permission->id);
    }

    private function authorizeMember(Request $request, LandownerPermission $permission): void
    {
        abort_unless($permission->share_code && $permission->memberProfile->user_id === $request->user()->id, 404);
    }

    private function shareableProfile(LandownerPermission $permission): bool
    {
        $profile = $permission->memberProfile;

        return $profile->directory_visible && ! $profile->personal_information_hidden && $profile->user->isInGoodStanding();
    }

    private function sessionKey(LandownerPermission $permission): string
    {
        return 'permission_agreements.'.$permission->id;
    }

    private function verifiedEmail(Request $request, LandownerPermission $permission): ?string
    {
        $verification = $request->session()->get($this->sessionKey($permission).'.verified');

        return $verification && $verification['expires'] >= now()->timestamp ? $verification['email'] : null;
    }

    private function hasOwnerAccess(Request $request, LandownerPermission $permission): bool
    {
        return $permission->landowner_email !== null && $permission->landowner_email === $this->verifiedEmail($request, $permission);
    }

    /** @return array{name: string, signed_at: string} */
    private function signature(string $name): array
    {
        return ['name' => $name, 'signed_at' => now()->utc()->toIso8601String()];
    }

    private function notifyMember(LandownerPermission $permission, string $message): void
    {
        $member = $permission->memberProfile->user;
        $locale = $member->locale;
        $body = __($message, ['status' => $permission->statusLabel($locale)], $locale);

        $this->mail($member->email, __('IRDI permission request update', [], $locale),
            $body."\n\n".route('account.permissions.show', $permission));
    }

    private function notifyOwner(LandownerPermission $permission, string $message): void
    {
        if ($permission->landowner_email) {
            $locale = $permission->agreement['landowner_locale'] ?? null;
            $this->mail($permission->landowner_email, __('IRDI permission request update', [], $locale),
                __($message, [], $locale)."\n\n".route('permission-agreements.preview', $permission->share_code));
        }
    }

    private function mail(string $email, string $subject, string $message): bool
    {
        try {
            Mail::to($email)->send(new LandownerPermissionNotice($subject, $message));

            return true;
        } catch (\Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
