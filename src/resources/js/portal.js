import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

const root = document.documentElement;

gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', () => {
    // Kelas ini dipasang di <head> dan dilepas jika skrip ini terlambat dimuat;
    // tanpa kelas itu judul sudah terlihat, jadi tidak dianimasikan ulang.
    if (root.classList.contains('animasi-hero')) {
        const hero = document.querySelectorAll('[data-animasi-hero]');

        if (hero.length > 0) {
            gsap.fromTo(
                hero,
                { opacity: 0, y: 16 },
                { opacity: 1, y: 0, duration: 0.6, ease: 'power2.out', stagger: 0.08, clearProps: 'opacity,transform' },
            );
        }

        root.classList.remove('animasi-hero');
    }

    // Kartu yang sudah terlihat saat halaman dibuka dibiarkan agar tidak berkedip.
    const cards = [...document.querySelectorAll('[data-animasi-kartu]')].filter(
        (card) => card.getBoundingClientRect().top > window.innerHeight,
    );

    if (cards.length > 0) {
        gsap.set(cards, { opacity: 0, y: 24 });

        ScrollTrigger.batch(cards, {
            start: 'top 92%',
            once: true,
            onEnter: (batch) =>
                gsap.to(batch, {
                    opacity: 1,
                    y: 0,
                    duration: 0.5,
                    ease: 'power2.out',
                    stagger: 0.08,
                    clearProps: 'opacity,transform',
                }),
        });
    }
});

// Filter kosong tidak ikut ditulis ke URL agar tautannya ringkas saat dibagikan.
document.querySelectorAll('[data-form-pencarian]').forEach((form) => {
    form.addEventListener('formdata', ({ formData }) => {
        for (const [name, value] of [...formData]) {
            if (value === '') {
                formData.delete(name);
            }
        }
    });
});
