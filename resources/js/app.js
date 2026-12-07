const toggle = document.querySelector('[data-mobile-menu-toggle]');
const menu = document.getElementById('mobile-primary-nav');

if (toggle && menu) {
    const setOpen = (open) => {
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
        menu.classList.toggle('hidden', !open);
    };

    toggle.addEventListener('click', () => {
        setOpen(toggle.getAttribute('aria-expanded') !== 'true');
    });

    menu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => setOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
            toggle.focus();
        }
    });

    window.matchMedia('(min-width: 768px)').addEventListener('change', (event) => {
        if (event.matches) {
            setOpen(false);
        }
    });
}

const mainProductImage = document.getElementById('product-main-image');
const galleryThumbs = document.querySelectorAll('[data-gallery-thumb]');

if (mainProductImage && galleryThumbs.length > 0) {
    galleryThumbs.forEach((button) => {
        button.addEventListener('click', () => {
            const nextSrc = button.getAttribute('data-image-src');
            const nextAlt = button.getAttribute('data-image-alt');

            if (nextSrc) {
                mainProductImage.setAttribute('src', nextSrc);
            }
            if (nextAlt) {
                mainProductImage.setAttribute('alt', nextAlt);
            }

            galleryThumbs.forEach((item) => {
                item.classList.remove('border-sambal');
                item.classList.add('border-garis');
            });

            button.classList.remove('border-garis');
            button.classList.add('border-sambal');
        });
    });
}
