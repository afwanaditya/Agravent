@props(['status'])

<span @class([
    'rounded px-2 py-0.5 text-xs font-medium whitespace-nowrap',
    'bg-teal-100 text-teal-900' => $status === 'tervalidasi',
    'bg-amber-100 text-amber-950' => $status === 'revisi',
    'bg-stone-200 text-stone-700' => ! in_array($status, ['tervalidasi', 'revisi'], true),
])>{{ \App\Models\EventEvaluation::STATUS_LABELS[$status] }}</span>
