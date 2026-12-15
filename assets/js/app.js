/* Aksara Maca public and shared browser behavior */
(() => {
    'use strict';

    const root = document.body;

    class MobileMenu {
        constructor(button, nav) {
            this.button = button;
            this.nav = nav;
            this.button.addEventListener('click', () => this.toggle());
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && this.nav.classList.contains('nav-open')) {
                    this.close();
                    this.button.focus();
                }
            });
            this.nav.addEventListener('click', (event) => event.target.closest('a') && this.close());
        }
        toggle() {
            const open = this.button.getAttribute('aria-expanded') !== 'true';
            this.button.setAttribute('aria-expanded', String(open));
            this.nav.classList.toggle('nav-open', open);
        }
        close() {
            this.button.setAttribute('aria-expanded', 'false');
            this.nav.classList.remove('nav-open');
        }
    }

    class A11yControls {
        static init() {
            const storageKey = 'aksara-maca-accessibility';
            let stored = {};
            try {
                stored = JSON.parse(localStorage.getItem(storageKey) || '{}');
            } catch (error) {
                stored = {};
            }
            const preferences = {
                size: ['sm', 'md', 'lg'].includes(stored.size) ? stored.size : 'md',
                contrast: stored.contrast === true,
                dyslexic: stored.dyslexic === true,
                reduceMotion: typeof stored.reduceMotion === 'boolean'
                    ? stored.reduceMotion
                    : matchMedia('(prefers-reduced-motion: reduce)').matches,
            };
            const persist = () => {
                try {
                    localStorage.setItem(storageKey, JSON.stringify(preferences));
                } catch (error) {
                    return;
                }
            };
            const setPressed = (button, active) => {
                if (!button) return;
                button.setAttribute('aria-pressed', String(active));
                button.classList.toggle('is-active', active);
            };
            const applyPreferences = () => {
                root.dataset.size = preferences.size;
                root.classList.toggle('contrast-high', preferences.contrast);
                root.dataset.font = preferences.dyslexic ? 'dyslexic' : '';
                root.classList.toggle('reduce-motion', preferences.reduceMotion);
                document.documentElement.classList.toggle('reduce-motion', preferences.reduceMotion);
                document.querySelectorAll('button[data-size]').forEach((button) => setPressed(button, button.dataset.size === preferences.size));
                setPressed(document.querySelector('[data-contrast]'), preferences.contrast);
                setPressed(document.querySelector('button[data-font]'), preferences.dyslexic);
                setPressed(document.querySelector('[data-motion]'), preferences.reduceMotion);
            };

            applyPreferences();
            document.querySelectorAll('button[data-size]').forEach((button) => {
                button.addEventListener('click', () => {
                    preferences.size = button.dataset.size || 'md';
                    applyPreferences();
                    persist();
                });
            });

            const contrast = document.querySelector('[data-contrast]');
            contrast?.addEventListener('click', () => {
                preferences.contrast = !preferences.contrast;
                applyPreferences();
                persist();
            });

            const fontButton = document.querySelector('button[data-font]');
            fontButton?.addEventListener('click', () => {
                preferences.dyslexic = !preferences.dyslexic;
                applyPreferences();
                persist();
            });

            const motionButton = document.querySelector('[data-motion]');
            const motionPreference = matchMedia('(prefers-reduced-motion: reduce)');
            motionPreference.addEventListener?.('change', (event) => {
                if (typeof stored.reduceMotion === 'boolean') return;
                preferences.reduceMotion = event.matches;
                applyPreferences();
            });
            motionButton?.addEventListener('click', () => {
                preferences.reduceMotion = !preferences.reduceMotion;
                stored.reduceMotion = preferences.reduceMotion;
                applyPreferences();
                persist();
            });

            const reader = document.querySelector('[data-read]');
            const readStatus = document.querySelector('[data-read-status]');
            reader?.addEventListener('click', () => {
                if (!('speechSynthesis' in window) || !('SpeechSynthesisUtterance' in window)) {
                    if (readStatus) readStatus.textContent = 'Fitur pembaca suara tidak didukung browser ini.';
                    return;
                }

                const synthesis = window.speechSynthesis;
                if (reader.getAttribute('aria-pressed') === 'true') {
                    synthesis.cancel();
                    setPressed(reader, false);
                    reader.textContent = 'Bacakan teks';
                    if (readStatus) readStatus.textContent = 'Bacaan dihentikan.';
                    return;
                }

                const mainContent = document.querySelector('#main-content') || document.querySelector('main');
                const readableCopy = mainContent?.cloneNode(true);
                readableCopy?.querySelectorAll('button, input, select, textarea, form, script, style, [aria-hidden="true"], .skip-link').forEach((element) => element.remove());
                const text = (readableCopy?.textContent || '').replace(/\s+/g, ' ').trim();
                if (!text) {
                    if (readStatus) readStatus.textContent = 'Tidak ada teks yang dapat dibacakan pada halaman ini.';
                    return;
                }

                const chunks = [];
                let chunk = '';
                text.split(/\s+/).forEach((word) => {
                    if (chunk && chunk.length + word.length + 1 > 220) {
                        chunks.push(chunk);
                        chunk = '';
                    }
                    chunk = chunk ? `${chunk} ${word}` : word;
                });
                if (chunk) chunks.push(chunk);

                const voices = synthesis.getVoices();
                const indonesianVoice = voices.find((item) => item.lang.toLowerCase() === 'id-id')
                    || voices.find((item) => item.lang.toLowerCase().startsWith('id-'))
                    || null;
                const voice = indonesianVoice || voices.find((item) => item.default) || voices[0] || null;
                let chunkIndex = 0;
                const finish = (message) => {
                    setPressed(reader, false);
                    reader.textContent = 'Bacakan teks';
                    if (readStatus) readStatus.textContent = message;
                };
                const speakNext = () => {
                    if (chunkIndex >= chunks.length) {
                        finish('Bacaan selesai.');
                        return;
                    }
                    const utterance = new SpeechSynthesisUtterance(chunks[chunkIndex]);
                    utterance.lang = voice?.lang || 'id-ID';
                    if (voice) utterance.voice = voice;
                    utterance.onend = () => {
                        chunkIndex += 1;
                        speakNext();
                    };
                    utterance.onerror = (event) => {
                        if ((event.error === 'canceled' || event.error === 'interrupted')
                            && reader.getAttribute('aria-pressed') !== 'true') return;
                        synthesis.cancel();
                        finish(event.error === 'canceled' || event.error === 'interrupted'
                            ? 'Bacaan dihentikan.'
                            : 'Suara tidak dapat diputar. Periksa pengaturan suara browser atau perangkat Anda.');
                    };
                    try {
                        synthesis.speak(utterance);
                    } catch (error) {
                        synthesis.cancel();
                        finish('Suara tidak dapat diputar. Periksa pengaturan suara browser atau perangkat Anda.');
                    }
                };

                synthesis.cancel();
                setPressed(reader, true);
                reader.textContent = 'Hentikan bacaan';
                if (readStatus) readStatus.textContent = indonesianVoice
                    ? 'Pembacaan dimulai.'
                    : voice
                        ? 'Suara bahasa Indonesia tidak tersedia; menggunakan suara bawaan perangkat.'
                        : 'Suara bahasa Indonesia tidak terdeteksi; mencoba suara bawaan perangkat.';
                synthesis.resume();
                window.setTimeout(() => {
                    if (reader.getAttribute('aria-pressed') === 'true') speakNext();
                }, 100);
            });
        }
    }

    class Flash {
        static init() {
            document.querySelectorAll('.flash').forEach((element) => {
                element.querySelector('.flash-close')?.addEventListener('click', () => element.remove());
            });
        }
    }

    class Reveal {
        static init() {
            const items = document.querySelectorAll('.reveal');
            if (!('IntersectionObserver' in window)) {
                items.forEach((item) => item.classList.add('in'));
                return;
            }
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('in');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12 });
            items.forEach((item) => observer.observe(item));
        }
    }

    class CountUp {
        static init() {
            const elements = document.querySelectorAll('[data-count]');
            if (!elements.length || document.body.classList.contains('reduce-motion') || matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) return;
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    observer.unobserve(entry.target);
                    const endValue = parseInt(entry.target.dataset.count, 10) || 0;
                    const startTime = performance.now();
                    const tick = (time) => {
                        const progress = Math.min(1, (time - startTime) / 900);
                        entry.target.textContent = Math.round(endValue * (1 - Math.pow(1 - progress, 3)));
                        if (progress < 1) requestAnimationFrame(tick);
                    };
                    requestAnimationFrame(tick);
                });
            });
            elements.forEach((element) => observer.observe(element));
        }
    }

    class ExtensionPreview {
        static init() {
            document.querySelectorAll('[data-extension-form]').forEach((form) => {
                const select = form.querySelector('[data-extension-days]');
                const output = form.querySelector('[data-estimated-due]');
                const dueDate = form.dataset.dueDate;
                if (!select || !output || !dueDate) return;
                const update = () => {
                    const [year, month, day] = dueDate.split('-').map(Number);
                    const estimate = new Date(year, month - 1, day);
                    estimate.setDate(estimate.getDate() + Number(select.value));
                    output.textContent = estimate.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
                };
                select.addEventListener('change', update);
                update();
            });
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const toggle = document.querySelector('.menu-toggle:not(.admin-toggle)');
        const nav = document.querySelector('#main-nav');
        if (toggle && nav) new MobileMenu(toggle, nav);
        A11yControls.init();
        Flash.init();
        Reveal.init();
        CountUp.init();
        ExtensionPreview.init();
    });
})();
