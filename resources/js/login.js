import { gsap, motion } from './motion';

const demo = document.querySelector('[data-demo]');

motion(() => {
    const bars = demo.querySelectorAll('[data-demo-bar]');
    const late = demo.querySelector('[data-demo-late]');
    const caption = demo.querySelector('[data-demo-caption]');
    const replay = demo.querySelector('[data-demo-replay]');
    const track = () => late.parentElement.clientWidth;
    const say = (text) => () => (caption.textContent = text);

    const story = gsap.timeline({ delay: 0.3 })
        .call(say('Semua pinjaman hari ini ada di satu papan.'))
        .from(bars, { scaleX: 0, opacity: 0, duration: 0.6, stagger: 0.18, ease: 'power3.out' })
        // Rapat tim mencoba jam 10.00, padahal sudah terisi.
        .call(say('Rapat tim meminta jam 10.00, padahal sudah terisi.'), null, '+=0.5')
        .fromTo(late, { x: () => -0.5 * track(), y: -70, opacity: 0 }, { y: -22, opacity: 1, duration: 0.5, ease: 'power2.out' })
        .to(late, { y: -6, duration: 0.22, ease: 'power2.in' }, '+=0.35')
        .to(late, { y: -26, duration: 0.3, ease: 'power2.out' })
        .to(late, { keyframes: { rotation: [0, -4, 4, -2, 0] }, duration: 0.4 }, '<')
        .call(say('Bentrok ditolak. Rapat tim pindah ke 14.00, dan jadwalnya terkunci.'), null, '+=0.3')
        .to(late, { x: 0, duration: 0.8, ease: 'power3.inOut' })
        .to(late, { y: 0, duration: 0.35, ease: 'bounce.out' });

    replay.hidden = false;
    const restart = () => story.restart(true);
    replay.addEventListener('click', restart);

    return () => {
        replay.hidden = true;
        replay.removeEventListener('click', restart);
    };
});
