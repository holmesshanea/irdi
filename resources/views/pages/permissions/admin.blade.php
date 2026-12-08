<x-layouts.public :title="__('Permission oversight | IRDI')" :noindex="true">
<section class="mx-auto max-w-6xl space-y-6 px-6 py-12">
<h1 class="text-3xl font-bold">{{ __('Landowner permission oversight') }}</h1>
<p>{{ __('Private administrative records. IRDI does not grant access to private property.') }}</p>
<nav class="flex flex-wrap gap-3" aria-label="{{ __('Permission status filters') }}">
@foreach([
    'all' => __('All'),
    'pending' => __('Awaiting response'),
    'awaiting_detectorist' => __('Awaiting detectorist signature'),
    'changes_requested' => __('Changes requested'),
    'approved' => __('Granted'),
    'declined' => __('Declined'),
    'withdrawn' => __('Withdrawn'),
] as $filter => $label)
<a href="{{ route('admin.landowner-permissions.index', ['status' => $filter]) }}" @if($status === $filter) aria-current="page" @endif class="rounded border px-3 py-2">{{ $label }}</a>
@endforeach
</nav>
<div class="overflow-x-auto"><table class="w-full text-left"><thead><tr><th class="p-2">{{ __('Request') }}</th><th class="p-2">{{ __('Member') }}</th><th class="p-2">{{ __('Status') }}</th><th class="p-2">{{ __('Dates') }}</th><th class="p-2">{{ __('Submitted') }}</th></tr></thead><tbody>
@forelse($permissions as $permission)
<tr class="border-t"><td class="p-2">#{{ $permission->id }} — {{ $permission->property_label }}</td><td class="p-2">{{ $permission->memberProfile->publicName() }}</td><td class="p-2">{{ $permission->statusLabel() }}</td><td class="p-2">{{ $permission->starts_on->toDateString() }} – {{ $permission->ends_on->toDateString() }}</td><td class="p-2">{{ $permission->created_at->toDateString() }}</td></tr>
@empty<tr><td colspan="5" class="p-3">{{ __('No permission records found.') }}</td></tr>@endforelse
</tbody></table></div>{{ $permissions->links() }}
</section></x-layouts.public>
