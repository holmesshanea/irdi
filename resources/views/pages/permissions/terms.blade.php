@php
    $terms = $permission->agreement['terms'];
    $fields = [
        'property' => __('Property'),
        'areas' => __('Approved areas'),
        'starts_on' => __('Start date'),
        'ends_on' => __('End date'),
        'hours' => __('Hours (property local time)'),
        'activity' => __('Detecting and recovery methods'),
        'finds' => __('Handling of finds'),
        'conditions' => __('Other conditions'),
    ];
@endphp
<dl class="grid gap-4 sm:grid-cols-2">
    @foreach ($fields as $key => $label)
        @if (filled($terms[$key]))
            <div>
                <dt class="font-semibold">{{ $label }}</dt>
                <dd class="whitespace-pre-wrap break-words">{{ $terms[$key] }}</dd>
            </div>
        @endif
    @endforeach
</dl>
<p class="mt-5">{{ $terms['standard_terms'] }}</p>
