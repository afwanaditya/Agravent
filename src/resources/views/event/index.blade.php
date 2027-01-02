@php($isStaff = auth()->user()->hasRole('staf_dinas'))

<x-layouts.dashboard :title="$isStaff ? 'Kelola Event' : 'Event Saya'" :heading="$isStaff ? 'Kelola *event*' : 'Event *saya*'"
    :kicker="$isStaff ? 'Staf Dinas · Semua event yang tercatat' : 'Penyelenggara · Event milik organisasi Anda'">
    <x-slot:actions>
        <x-button :href="route('event.create')" class="min-h-12">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" class="size-5 text-accent"><path d="M12 5v14M5 12h14" /></svg>
            Tambah event
        </x-button>
    </x-slot:actions>

    <x-staff.event-table :events="$events" :conflicting-ids="$conflictingIds" />

    <x-pagination :paginator="$events" />
</x-layouts.dashboard>
