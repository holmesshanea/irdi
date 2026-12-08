<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @phpstan-type AgreementTerms array{property: string, areas: string, starts_on: string, ends_on: string, hours: ?string, activity: string, conditions: ?string, finds: string, standard_terms: string}
 * @phpstan-type AgreementSignature array{name: string, signed_at: string}
 *
 * @property array{terms: AgreementTerms, detectorist: AgreementSignature|null, landowner: AgreementSignature|null, landowner_locale?: string, in_person?: true, owner_started?: true}|null $agreement
 */
class LandownerPermission extends Model
{
    protected $guarded = ['id', 'status', 'access_token_hash', 'responded_at', 'withdrawn_at'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date', 'ends_on' => 'date', 'responded_at' => 'datetime',
            'withdrawn_at' => 'datetime', 'last_reminded_at' => 'datetime',
            'response_link_expires_at' => 'datetime',
            'agreement' => 'array',
            'agreement_version' => 'integer',
        ];
    }

    /** @return BelongsTo<MemberProfile, $this> */
    public function memberProfile(): BelongsTo
    {
        return $this->belongsTo(MemberProfile::class);
    }

    public function isResponseLinkExpired(): bool
    {
        return $this->response_link_expires_at !== null
            && Carbon::parse((string) $this->response_link_expires_at)->isPast();
    }

    public function isRequestDateExpired(): bool
    {
        return Carbon::parse((string) $this->ends_on)->startOfDay()->isBefore(today());
    }

    public function effectiveStatus(): string
    {
        if ($this->withdrawn_at) {
            return 'withdrawn';
        }
        $unanswered = $this->share_code !== null && in_array($this->status, ['pending', 'changes_requested'], true);
        if (($this->status === 'approved' && $this->isRequestDateExpired())
            || ($unanswered && ($this->isResponseLinkExpired() || $this->isRequestDateExpired()))
            || ($this->status === 'awaiting_detectorist' && $this->isRequestDateExpired())) {
            return 'expired';
        }

        return $this->status;
    }

    public function isInPerson(): bool
    {
        return $this->agreement['in_person'] ?? false;
    }

    public function isOwnerStarted(): bool
    {
        return $this->agreement['owner_started'] ?? false;
    }

    public function isAwaitingResponse(): bool
    {
        return $this->effectiveStatus() === 'pending';
    }

    public function statusLabel(?string $locale = null): string
    {
        $label = match ($this->effectiveStatus()) {
            'pending' => $this->requested_contact_email ? 'Confirm landowner contact' : 'Awaiting response',
            'awaiting_detectorist' => 'Awaiting detectorist signature',
            'changes_requested' => 'Changes requested',
            'approved' => 'Granted',
            'declined' => 'Declined',
            'expired' => 'Expired',
            'withdrawn' => 'Withdrawn',
            default => ucfirst($this->status),
        };

        return __($label, [], $locale);
    }
}
