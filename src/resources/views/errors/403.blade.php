{{-- Alasan dari aplikasi ditampilkan; pesan bawaan Laravel yang berbahasa Inggris diganti. --}}
@php($reason = $exception->getMessage())

<x-layouts.error code="403" title="Akses ditolak">{{ in_array($reason, ['', 'Forbidden', 'This action is unauthorized.'], true) ? 'Anda tidak memiliki hak akses ke halaman ini.' : $reason }}</x-layouts.error>
