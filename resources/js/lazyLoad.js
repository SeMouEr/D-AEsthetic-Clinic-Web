/**
 * D'Aesthetic Clinic — Editorial Lazy Loading & Skeleton Reveal Engine
 *
 * Features:
 * 1. Progressive Image Lazy Loading (`img[loading="lazy"]`):
 *    - Tracks network loading state via `data-lazy-state="loading" | "loaded"`.
 *    - Triggers a warm clinical-editorial skeleton pulse (`#F5F1E6` -> `#EDE7D8`)
 *      on the parent media container while loading, then smoothly fades in (`180ms`).
 *    - Handles cached images instantaneously (zero flash/flicker).
 *    - Automatically observes dynamically injected Alpine.js (`x-for`, `:src`) images
 *      and `src` attribute mutations via `MutationObserver`.
 * 2. Progressive Below-the-Fold Section Reveal (`[data-lazy-section]`):
 *    - Uses `IntersectionObserver` to reveal off-screen sections smoothly without
 *      layout shift (CLS = 0) or bouncy scale/translate animations.
 */

const BOUND_ATTR = 'data-lazy-bound';

function markImageLoaded(img) {
    img.setAttribute('data-lazy-state', 'loaded');
}

function bindLazyImage(img) {
    if (!(img instanceof HTMLImageElement)) {
        return;
    }

    const src = img.getAttribute('src') || '';

    // Skip empty src or synchronous cropper canvas targets
    if (!src || img.id?.toLowerCase().includes('cropper') || src.startsWith('data:') || src.startsWith('blob:')) {
        markImageLoaded(img);
        return;
    }

    // If already loaded from cache, mark loaded immediately without transition flicker
    if (img.complete && img.naturalWidth > 0) {
        markImageLoaded(img);
        img.setAttribute(BOUND_ATTR, src);
        return;
    }

    // Avoid re-binding for the exact same URL
    if (img.getAttribute(BOUND_ATTR) === src && img.hasAttribute('data-lazy-state')) {
        return;
    }

    img.setAttribute(BOUND_ATTR, src);
    img.setAttribute('data-lazy-state', 'loading');

    if (!img.hasAttribute('decoding')) {
        img.setAttribute('decoding', 'async');
    }

    const onDone = () => {
        markImageLoaded(img);
    };

    img.addEventListener('load', onDone, { once: true });
    img.addEventListener('error', onDone, { once: true });

    // Safety fallback in case browser settled between check and listener attachment
    if (img.complete) {
        markImageLoaded(img);
    }
}

function scanLazyImages(root = document) {
    if (!root || typeof root.querySelectorAll !== 'function') {
        return;
    }

    if (root instanceof HTMLImageElement && root.getAttribute('loading') === 'lazy') {
        bindLazyImage(root);
    }

    const images = root.querySelectorAll('img[loading="lazy"]');
    images.forEach(bindLazyImage);
}

function setupLazySections() {
    const sections = document.querySelectorAll('[data-lazy-section]');
    if (!sections.length) {
        return;
    }

    const prefersReducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches;
    if (prefersReducedMotion || typeof IntersectionObserver === 'undefined') {
        sections.forEach((sec) => sec.setAttribute('data-lazy-visible', 'true'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries, obs) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.setAttribute('data-lazy-visible', 'true');
                    obs.unobserve(entry.target);
                }
            });
        },
        {
            rootMargin: '100px 0px',
            threshold: 0.05,
        }
    );

    sections.forEach((sec) => {
        const rect = sec.getBoundingClientRect();
        // If already in or above initial viewport, show immediately without waiting
        if (rect.top < window.innerHeight * 0.95) {
            sec.setAttribute('data-lazy-visible', 'true');
        } else {
            sec.setAttribute('data-lazy-visible', 'false');
            observer.observe(sec);
        }
    });
}

export function initializeLazyLoading() {
    scanLazyImages(document);
    setupLazySections();

    if (typeof MutationObserver !== 'undefined' && document.body) {
        const mutationObserver = new MutationObserver((mutations) => {
            for (const mutation of mutations) {
                if (mutation.type === 'attributes' && mutation.target instanceof HTMLImageElement) {
                    if (mutation.target.getAttribute('loading') === 'lazy') {
                        bindLazyImage(mutation.target);
                    }
                } else if (mutation.type === 'childList' && mutation.addedNodes.length > 0) {
                    mutation.addedNodes.forEach((node) => {
                        if (node.nodeType === Node.ELEMENT_NODE) {
                            scanLazyImages(node);
                        }
                    });
                }
            }
        });

        mutationObserver.observe(document.body, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['src'],
        });
    }
}

