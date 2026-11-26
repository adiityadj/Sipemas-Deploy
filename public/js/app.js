document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const field = document.getElementById(button.getAttribute('aria-controls'));

    button.hidden = false;
    button.addEventListener('click', () => {
        const showPassword = field.type === 'password';

        field.type = showPassword ? 'text' : 'password';
        button.textContent = showPassword ? 'Sembunyikan' : 'Tampilkan';
        button.setAttribute('aria-pressed', String(showPassword));
    });
});

document.querySelectorAll('[data-site-header]').forEach((header) => {
    const toggle = header.querySelector('[data-header-toggle]');
    const account = header.querySelector('[data-header-account]');
    const accountTrigger = account?.querySelector('summary');

    const updateHeaderHeight = () => {
        document.documentElement.style.setProperty('--header-height', header.offsetHeight + 'px');
    };
    const updateHeaderShadow = () => {
        header.toggleAttribute('data-header-scrolled', window.scrollY > 8);
    };

    const setMenuOpen = (open) => {
        if (open === header.hasAttribute('data-menu-open')) return;
        header.toggleAttribute('data-menu-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        updateHeaderHeight();
    };

    header.setAttribute('data-menu-ready', '');
    toggle.hidden = false;
    updateHeaderHeight();
    updateHeaderShadow();
    window.addEventListener('scroll', updateHeaderShadow, { passive: true });
    if ('ResizeObserver' in window) {
        const resizeObserver = new ResizeObserver(updateHeaderHeight);
        resizeObserver.observe(header);
    } else {
        window.addEventListener('resize', updateHeaderHeight, { passive: true });
    }

    toggle.addEventListener('click', () => {
        setMenuOpen(!header.hasAttribute('data-menu-open'));
    });

    header.addEventListener('click', (event) => {
        if (event.target.closest('.site-nav a[href^="#"]')) setMenuOpen(false);
    });

    header.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;

        if (account?.open) {
            account.open = false;
            accountTrigger.focus();
            return;
        }

        if (header.hasAttribute('data-menu-open') && toggle.getClientRects().length) {
            setMenuOpen(false);
            toggle.focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (account?.open && !account.contains(event.target)) account.open = false;
        if (!header.contains(event.target)) setMenuOpen(false);
    });
});

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const precisePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
const aosScript = document.querySelector('[data-motion-library="aos"]');
const tiltScript = document.querySelector('[data-motion-library="tilt"]');

if (!reducedMotion.matches) {
    const revealItems = Array.from(document.querySelectorAll([
        '[data-motion-reveal]',
        '.hero-copy > *',
        '.footer-grid > div',
        '.auth-aside-copy',
        '.auth-aside-note',
        '.auth-footer',
        '.page-shell .panel',
    ].join(','))).filter((element) => {
        return !element.matches('[role="status"], [role="alert"]')
            && !element.querySelector('.alert-danger, [aria-invalid="true"]')
            && !(element.matches('.panel') && element.querySelector('[data-motion-reveal]'));
    });
    const staggerByGroup = new WeakMap();

    revealItems.forEach((element) => {
        const group = element.parentElement;
        const sequence = staggerByGroup.get(group) ?? 0;
        staggerByGroup.set(group, sequence + 1);
        const delay = Math.min(sequence * 100, 300);

        element.classList.add('motion-reveal');
        element.style.setProperty('--reveal-delay', delay + 'ms');
    });

    let fallbackObserver;
    let aosInitialized = false;

    const initializeAos = () => {
        if (aosInitialized || reducedMotion.matches || typeof window.AOS?.init !== 'function') return false;

        const remainingItems = revealItems.filter((element) => !element.classList.contains('motion-visible'));
        if (!remainingItems.length) return true;

        revealItems.forEach((element) => {
            element.dataset.aos = 'fade-up';
            element.dataset.aosDelay = parseInt(element.style.getPropertyValue('--reveal-delay'), 10).toString();
        });
        try {
            window.AOS.init({ once: true, offset: 0, disableMutationObserver: true });
        } catch {
            revealItems.forEach((element) => {
                delete element.dataset.aos;
                delete element.dataset.aosDelay;
                element.classList.remove('aos-init', 'aos-animate');
            });
            return false;
        }

        aosInitialized = true;
        fallbackObserver?.disconnect();
        return true;
    };

    if (!initializeAos()) {
        if ('IntersectionObserver' in window) {
            fallbackObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;

                    entry.target.classList.add('motion-visible');
                    observer.unobserve(entry.target);
                });
            });
            revealItems.forEach((element) => fallbackObserver.observe(element));
        } else {
            revealItems.forEach((element) => element.classList.add('motion-visible'));
        }

        aosScript?.addEventListener('load', initializeAos, { once: true });
    }
}

const tiltTargets = document.querySelectorAll('.home-hero .hero-stats > .stat-card[data-tilt]');

const updateTilt = () => {
    if (reducedMotion.matches || !precisePointer.matches) {
        tiltTargets.forEach((element) => element.vanillaTilt?.destroy());
        return;
    }

    if (typeof window.VanillaTilt?.init === 'function') {
        window.VanillaTilt.init(tiltTargets, {
            max: 6,
            speed: 280,
            perspective: 900,
            gyroscope: false,
        });
    }
};

if (tiltTargets.length) {
    updateTilt();
    tiltScript?.addEventListener('load', updateTilt, { once: true });
    reducedMotion.addEventListener('change', updateTilt);
    precisePointer.addEventListener('change', updateTilt);
}
