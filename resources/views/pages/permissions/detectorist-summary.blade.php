@if ($profile)
    <section class="space-y-2 rounded-xl border border-zinc-200 p-5">
        <h2 class="text-xl font-semibold">{{ $profile->publicName() }}</h2>
        <p>{{ __('IRDI member in good standing') }}</p>
        @if ($reviews['rating'] !== null)
            <p>{{ __('Property owner rating: :rating out of 5 · :count published reviews', ['rating' => number_format($reviews['rating'], 1), 'count' => $reviews['count']]) }}</p>
        @elseif ($reviews['count'])
            <p>{{ trans_choice(':count published property owner review|:count published property owner reviews', $reviews['count']) }}</p>
        @else
            <p>{{ __('No published property owner reviews yet.') }}</p>
        @endif
        <a class="inline-block font-semibold text-irdi-green underline" href="{{ route('member-profiles.show', $profile) }}">{{ __('View full IRDI profile') }}</a>
    </section>
@endif
