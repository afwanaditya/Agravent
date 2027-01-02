{{-- Elemen beranimasi disembunyikan lewat JavaScript agar tidak berkedip, dan ditampilkan lagi jika skrip animasi gagal atau lambat dimuat. --}}
<script>
    if (window.matchMedia('(prefers-reduced-motion: no-preference)').matches) {
        const initialState = document.createElement('style');
        initialState.id = 'keadaan-awal-animasi';
        initialState.textContent = ['hero', 'sorotan', 'tirai', 'kotak', 'form', 'judul', 'naik'].map((name) => `[data-animasi="${name}"]`).join() + '{opacity:0}';
        document.head.append(initialState);
        setTimeout(() => initialState.remove(), 2000);
    }
</script>
