import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

const select = (name) => [...document.querySelectorAll(`[data-animasi="${name}"]`)];

const animateOpening = () => {
    const [photo] = select('foto');
    const [poster] = select('tirai');
    const timeline = gsap.timeline({ defaults: { ease: 'power3.out' } });

    if (photo) {
        timeline.fromTo(
            photo,
            { scale: 1.12 },
            { scale: 1, duration: 2.4, ease: 'expo.out', clearProps: 'transform' },
            0,
        );
    }

    if (poster) {
        timeline.fromTo(
            poster,
            { opacity: 1, clipPath: 'inset(0% 0% 0% 100%)' },
            { clipPath: 'inset(0% 0% 0% 0%)', duration: 1.1, ease: 'power3.inOut', clearProps: 'opacity,clipPath' },
            0,
        );
    }

    [['hero', 28, 0.9, poster ? 0.6 : 0], ['sorotan', 28, 0.7, 0.6]].forEach(([name, y, duration, position]) => {
        const elements = select(name);

        if (elements.length > 0) {
            timeline.fromTo(
                elements,
                { opacity: 0, y },
                { opacity: 1, y: 0, duration, stagger: 0.08, clearProps: 'opacity,transform' },
                position,
            );
        }
    });
};

const isBelowFold = (element) => element.getBoundingClientRect().top > window.innerHeight;

/**
 * Judul naik per baris dan elemen "naik" muncul dari bawah. Yang belum terlihat
 * menunggu sampai digulir; yang sudah terlihat hanya dianimasikan saat pembukaan.
 */
const animateEntrances = (isOpening) => {
    [
        ['judul', { opacity: 1, yPercent: 125 }, { yPercent: 0, duration: 0.9, ease: 'power4.out', stagger: 0.09, clearProps: 'opacity,transform' }],
        ['naik', { opacity: 0, y: 28 }, { opacity: 1, y: 0, duration: 0.7, ease: 'power3.out', stagger: 0.08, clearProps: 'opacity,transform' }],
    ].forEach(([name, from, to]) => {
        const elements = select(name);
        const waiting = elements.filter(isBelowFold);
        const visible = elements.filter((element) => !waiting.includes(element));

        if (isOpening && visible.length > 0) {
            gsap.fromTo(visible, from, to);
        }

        if (waiting.length > 0) {
            gsap.set(waiting, from);
            ScrollTrigger.batch(waiting, { start: 'top 94%', once: true, onEnter: (batch) => gsap.to(batch, to) });
        }
    });
};

gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', () => {
    // Tanda ini hilang jika skrip terlambat dimuat; halaman sudah terlihat dan tidak dianimasikan ulang.
    const initialState = document.getElementById('keadaan-awal-animasi');

    animateEntrances(Boolean(initialState));

    if (initialState) {
        animateOpening();
        initialState.remove();
    }

    const bars = select('bar');

    if (bars.length > 0) {
        gsap.from(bars, {
            scaleX: 0,
            transformOrigin: 'left center',
            duration: 0.8,
            ease: 'power3.out',
            stagger: 0.03,
            clearProps: 'transform,transformOrigin',
            scrollTrigger: { trigger: '#kalender', start: 'top 75%', once: true },
        });
    }

    // Baris yang sudah terlihat saat halaman dibuka dibiarkan agar tidak berkedip.
    const rows = select('baris').filter(isBelowFold);

    if (rows.length > 0) {
        gsap.set(rows, { opacity: 0, y: 24 });

        ScrollTrigger.batch(rows, {
            start: 'top 94%',
            once: true,
            onEnter: (batch) =>
                gsap.to(batch, {
                    opacity: 1,
                    y: 0,
                    duration: 0.6,
                    ease: 'power3.out',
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

// Tombol bagikan butuh JavaScript, jadi baru ditampilkan di sini.
document.querySelectorAll('[data-bagikan]').forEach((button) => {
    const status = document.querySelector('[data-bagikan-status]');
    const url = button.dataset.bagikan;

    button.hidden = false;
    button.addEventListener('click', async () => {
        try {
            if (navigator.share) {
                await navigator.share({ title: document.title, url });
            } else {
                await navigator.clipboard.writeText(url);
                status.textContent = 'Tautan disalin.';
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                window.prompt('Salin tautan ini:', url);
            }
        }
    });
});
