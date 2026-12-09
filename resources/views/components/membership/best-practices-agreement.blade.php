<?php

use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public bool $agreed = false;

    public function mount(): void
    {
        $this->agreed = auth()->user()->best_practices_agreed_at !== null;

        if (! $this->agreed && auth()->user()->membership_status !== 'active') {
            Flux::toast(
                text: __('Please read the entire IRDI Best Practices. When finished, check "I have read and agree to follow the IRDI Best Practices." at the bottom of this page.'),
                heading: __('Review the Best Practices'),
                duration: 10000,
                variant: 'warning',
            );
        }
    }

    #[Computed]
    public function canCompleteMembership(): bool
    {
        $user = auth()->user();

        return $user->hasVerifiedEmail()
            && ! in_array($user->membership_status, ['active', 'suspended', 'banned'], true)
            && $user->ethics_agreed_at !== null
            && $user->best_practices_agreed_at !== null;
    }

    public function updatedAgreed(bool $value): void
    {
        $user = auth()->user();

        if ($user->membership_status === 'active') {
            $this->agreed = true;

            return;
        }

        $user->update([
            'best_practices_agreed_at' => $value ? now() : null,
        ]);

        if (! $value) {
            return;
        }

        $canComplete = $this->canCompleteMembership;

        Flux::toast(
            text: $canComplete
                ? __('You have agreed to follow the IRDI Best Practices. You have now completed both membership requirements and are ready to activate your IRDI membership.')
                : __('Your agreement has been saved.'),
            heading: __('Best Practices complete!'),
            duration: 10000,
            variant: 'success',
            action: $canComplete
                ? ['label' => __('Complete Membership'), 'href' => route('membership.join').'#complete-membership', 'navigate' => false]
                : null,
        );
    }
};
?>

<div class="mt-8 border-t border-zinc-200 pt-6">

    <flux:checkbox
        wire:model.live="agreed"
        label="{{ __('I have read and agree to follow the IRDI Best Practices.') }}"
        :disabled="auth()->user()->membership_status === 'active'"
    />

    @if ($agreed)
        <p class="mt-3 text-sm text-green-700">
            {{ __('Your agreement has been saved.') }}
        </p>
    @endif

    @teleport('#best-practices-actions')
        <div class="contents">
            @if ($this->canCompleteMembership)
                <flux:button
                    href="{{ route('membership.join') }}#complete-membership"
                    variant="primary"
                    icon="check-badge"
                >
                    {{ __('Complete Membership') }}
                </flux:button>
            @endif
        </div>
    @endteleport

</div>
