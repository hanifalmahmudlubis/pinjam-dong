import gsap from 'gsap';

/** Menjalankan animasi hanya bila perangkat tidak meminta gerak dikurangi. */
export function motion(run) {
    gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', run);
}

export function shake(element) {
    motion(() => {
        gsap.fromTo(element, { x: 0 }, { keyframes: { x: [0, -8, 7, -5, 3, 0] }, duration: 0.45, ease: 'power1.inOut' });
    });
}

export { gsap };
