import gsap from 'gsap';

gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', () => {
    // Tanda ini hilang jika skrip terlambat dimuat; halaman sudah terlihat dan tidak dianimasikan ulang.
    const initialState = document.getElementById('keadaan-awal-animasi');

    if (!initialState) {
        return;
    }

    gsap.timeline()
        .fromTo(
            '[data-animasi="kotak"]',
            { opacity: 0, y: -60, rotate: -8 },
            { opacity: 1, y: 0, rotate: 0, duration: 0.8, ease: 'back.out(1.6)', stagger: 0.06, clearProps: 'opacity,transform' },
        )
        .fromTo(
            '[data-animasi="form"]',
            { opacity: 0, y: 20 },
            { opacity: 1, y: 0, duration: 0.6, ease: 'power3.out', stagger: 0.08, clearProps: 'opacity,transform' },
            0.35,
        );

    initialState.remove();
});
