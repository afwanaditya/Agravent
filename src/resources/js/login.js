import gsap from 'gsap';

gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', () => {
    // Tanda ini hilang jika skrip terlambat dimuat; halaman sudah terlihat dan tidak dianimasikan ulang.
    const initialState = document.getElementById('keadaan-awal-animasi');

    if (!initialState) {
        return;
    }

    gsap.timeline()
        .fromTo(
            '[data-animasi="judul"]',
            { opacity: 1, yPercent: 125 },
            { yPercent: 0, duration: 0.9, ease: 'power4.out', stagger: 0.12, clearProps: 'opacity,transform' },
            0,
        )
        .fromTo(
            '[data-animasi="kolase"]',
            { opacity: 0, y: 80 },
            { opacity: 1, y: 0, duration: 1, ease: 'power3.out', stagger: 0.15, clearProps: 'opacity,transform' },
            0.15,
        )
        .fromTo(
            '[data-animasi="form"]',
            { opacity: 0, y: 20 },
            { opacity: 1, y: 0, duration: 0.6, ease: 'power3.out', stagger: 0.08, clearProps: 'opacity,transform' },
            0.3,
        );

    initialState.remove();
});
