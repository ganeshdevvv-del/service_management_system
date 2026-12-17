@props(['status', 'priority'])

@php
    $statusColor = match (strtolower($status)) {
        'completed' => 'bg-emerald-50 text-emerald-800',
        'pending' => 'bg-amber-50 text-amber-800',
        'cancelled', 'closed' => 'bg-slate-100 text-slate-700',
        default => 'bg-blue-50 text-blue-800',
    };
    $priorityColor = match (strtolower($priority ?? '')) {
        'high' => 'text-rose-700',
        'medium' => 'text-amber-700',
        default => 'text-slate-600',
    };
@endphp

<td class="px-4 py-4 text-xs font-semibold whitespace-nowrap">
    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 {{ $statusColor }}">
        <span class="size-1.5 rounded-full bg-current"></span>{{ $status }}
    </span>
</td>
<td class="px-4 py-4 text-xs font-semibold whitespace-nowrap">
    <span class="inline-flex items-center gap-1 {{ $priorityColor }}">
        <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round">
            <path d="M5 21V4h9l1 3h5v10h-6l-1-3H5"/>
        </svg>
        {{ ucfirst($priority ?? 'Unset') }}<span class="sr-only"> priority</span>
    </span>
</td>
