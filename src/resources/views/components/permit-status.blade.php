@props(['status'])

<span @class([
    'rounded px-2 py-0.5 text-xs font-medium whitespace-nowrap',
    'bg-teal-100 text-teal-900' => $status === 'disetujui',
    'bg-amber-100 text-amber-950' => $status === 'perlu_revisi',
    'bg-red-100 text-red-900' => $status === 'ditolak',
    'bg-stone-200 text-stone-700' => ! in_array($status, ['disetujui', 'perlu_revisi', 'ditolak'], true),
])>{{ \App\Models\PermitApplication::STATUS_LABELS[$status] }}</span>
