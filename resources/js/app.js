/* Mobile public navigation drawer */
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

/* Admin mobile sidebar drawer */
const adminSidebar = document.getElementById('admin-sidebar');
const adminBackdrop = document.getElementById('admin-sidebar-backdrop');
const adminOpenBtn = document.querySelector('[data-admin-sidebar-toggle]');
const adminCloseBtn = document.querySelector('[data-admin-sidebar-close]');

if (adminSidebar && adminOpenBtn) {
    const setAdminSidebar = (open) => {
        adminSidebar.classList.toggle('is-open', open);
        adminOpenBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (adminBackdrop) {
            adminBackdrop.classList.toggle('hidden', !open);
        }
        document.body.style.overflow = open ? 'hidden' : '';
    };

    adminOpenBtn.addEventListener('click', () => {
        setAdminSidebar(!adminSidebar.classList.contains('is-open'));
    });

    if (adminCloseBtn) {
        adminCloseBtn.addEventListener('click', () => {
            setAdminSidebar(false);
            adminOpenBtn.focus();
        });
    }

    if (adminBackdrop) {
        adminBackdrop.addEventListener('click', () => {
            setAdminSidebar(false);
            adminOpenBtn.focus();
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && adminSidebar.classList.contains('is-open')) {
            setAdminSidebar(false);
            adminOpenBtn.focus();
        }
    });

    window.matchMedia('(min-width: 1024px)').addEventListener('change', (event) => {
        if (event.matches) {
            setAdminSidebar(false);
        }
    });
}

/* Hero automatic cross-fade slider */
document.querySelectorAll('[data-hero-showcase]').forEach((showcase) => {
    const slides = Array.from(showcase.querySelectorAll('[data-hero-slide]'));
    const thumbs = Array.from(showcase.querySelectorAll('[data-hero-thumb]'));
    const track = showcase.querySelector('[data-hero-track]');
    const stage = showcase.querySelector('[data-hero-stage]');
    const live = showcase.querySelector('[data-hero-live]');
    const counter = showcase.querySelector('[data-hero-counter]');
    const prev = showcase.querySelector('[data-hero-prev]');
    const next = showcase.querySelector('[data-hero-next]');
    const autoplayMs = Number(showcase.getAttribute('data-autoplay-ms')) || 5500;

    if (slides.length < 2) {
        return;
    }

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let current = slides.findIndex((slide) => slide.classList.contains('is-active'));
    if (current < 0) {
        current = 0;
    }
    let autoplayTimer = null;
    let isPausedByHover = false;

    const formatCounter = (idx) => {
        const cur = String(idx + 1).padStart(2, '0');
        const tot = String(slides.length).padStart(2, '0');
        return `${cur} / ${tot}`;
    };

    const show = (index, { isAuto = false } = {}) => {
        const target = (index + slides.length) % slides.length;
        if (target === current) {
            return;
        }

        showcase.classList.add('has-switched');

        slides[current].classList.remove('is-active');
        slides[current].setAttribute('aria-hidden', 'true');

        slides[target].classList.add('is-active');
        slides[target].setAttribute('aria-hidden', 'false');

        if (thumbs[current]) {
            thumbs[current].setAttribute('aria-pressed', 'false');
        }
        if (thumbs[target]) {
            thumbs[target].setAttribute('aria-pressed', 'true');
        }

        current = target;

        if (counter) {
            counter.textContent = formatCounter(target);
        }

        if (live && !isAuto) {
            live.textContent = `Slide ${target + 1} dari ${slides.length}: ${slides[target].getAttribute('data-slide-title') || ''}`;
        }
    };

    const stopAutoplay = () => {
        if (autoplayTimer !== null) {
            window.clearInterval(autoplayTimer);
            autoplayTimer = null;
        }
    };

    const startAutoplay = () => {
        stopAutoplay();
        if (reduceMotion.matches || document.hidden || isPausedByHover) {
            return;
        }
        autoplayTimer = window.setInterval(() => {
            show(current + 1, { isAuto: true });
        }, autoplayMs);
    };

    const handleManualAction = (targetIndex) => {
        show(targetIndex, { isAuto: false });
        startAutoplay();
    };

    thumbs.forEach((thumb, index) => {
        thumb.addEventListener('click', () => handleManualAction(index));
    });

    if (prev) {
        prev.addEventListener('click', () => handleManualAction(current - 1));
    }

    if (next) {
        next.addEventListener('click', () => handleManualAction(current + 1));
    }

    if (track) {
        track.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
                return;
            }

            event.preventDefault();
            const step = event.key === 'ArrowRight' ? 1 : -1;
            handleManualAction(current + step);
            if (thumbs[current]) {
                thumbs[current].focus();
            }
        });
    }

    if (stage) {
        let startX = null;
        let startY = null;

        stage.addEventListener('pointerdown', (event) => {
            if (event.pointerType === 'mouse') {
                return;
            }
            startX = event.clientX;
            startY = event.clientY;
        });

        stage.addEventListener('pointerup', (event) => {
            if (startX === null || startY === null) {
                return;
            }

            const dx = event.clientX - startX;
            const dy = event.clientY - startY;
            startX = null;
            startY = null;

            if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy) * 1.3) {
                handleManualAction(current + (dx < 0 ? 1 : -1));
            }
        });

        stage.addEventListener('pointercancel', () => {
            startX = null;
            startY = null;
        });
    }

    showcase.addEventListener('mouseenter', () => {
        isPausedByHover = true;
        stopAutoplay();
    });

    showcase.addEventListener('mouseleave', () => {
        isPausedByHover = false;
        startAutoplay();
    });

    showcase.addEventListener('focusin', () => {
        isPausedByHover = true;
        stopAutoplay();
    });

    showcase.addEventListener('focusout', (event) => {
        if (!showcase.contains(event.relatedTarget)) {
            isPausedByHover = false;
            startAutoplay();
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopAutoplay();
        } else {
            startAutoplay();
        }
    });

    reduceMotion.addEventListener('change', () => {
        if (reduceMotion.matches) {
            stopAutoplay();
        } else {
            startAutoplay();
        }
    });

    startAutoplay();
});

/* Product detail gallery thumbnail switcher */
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
                item.setAttribute('aria-pressed', 'false');
            });

            button.classList.remove('border-garis');
            button.classList.add('border-sambal');
            button.setAttribute('aria-pressed', 'true');
        });
    });
}

/* Quantity stepper controls (Product detail & Cart) */
document.querySelectorAll('[data-qty-control]').forEach((control) => {
    const input = control.querySelector('[data-qty-input]');
    const decBtn = control.querySelector('[data-qty-dec]');
    const incBtn = control.querySelector('[data-qty-inc]');
    if (!input) {
        return;
    }

    const min = Number(input.getAttribute('min') ?? 1);

    if (decBtn) {
        decBtn.addEventListener('click', () => {
            const currentVal = Number(input.value || min);
            input.value = String(Math.max(min, currentVal - 1));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    if (incBtn) {
        incBtn.addEventListener('click', () => {
            const currentVal = Number(input.value || min);
            input.value = String(Math.max(min, currentVal + 1));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }
});

/* Rupiah formatting input */
document.querySelectorAll('[data-rupiah-input]').forEach((displayInput) => {
    const targetId = displayInput.getAttribute('data-rupiah-target');
    const hiddenInput = targetId ? document.getElementById(targetId) : null;
    if (!hiddenInput) {
        return;
    }

    const normalizeDigits = (raw) => {
        const digits = String(raw || '').replace(/\D+/g, '');
        if (digits === '') {
            return '';
        }

        return digits.replace(/^0+(?=\d)/, '');
    };

    const formatThousands = (digits) => digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    const syncValues = (preserveCaret) => {
        const selectionStart = displayInput.selectionStart ?? displayInput.value.length;
        const digitsRight = displayInput.value.slice(selectionStart).replace(/\D+/g, '').length;

        const digits = normalizeDigits(displayInput.value);
        const formatted = formatThousands(digits);

        hiddenInput.value = digits;
        displayInput.value = formatted;

        if (preserveCaret && document.activeElement === displayInput) {
            let remaining = digitsRight;
            let caretPos = formatted.length;
            while (caretPos > 0 && remaining > 0) {
                caretPos -= 1;
                if (/\d/.test(formatted[caretPos])) {
                    remaining -= 1;
                }
            }
            displayInput.setSelectionRange(caretPos, caretPos);
        }
    };

    syncValues(false);

    displayInput.addEventListener('input', () => syncValues(true));

    const parentForm = displayInput.closest('form');
    if (parentForm) {
        parentForm.addEventListener('submit', () => syncValues(false));
    }
});

/* Upload image preview */
document.querySelectorAll('[data-upload-preview-input]').forEach((fileInput) => {
    const targetSelector = fileInput.getAttribute('data-upload-preview-target');
    const previewContainer = targetSelector ? document.querySelector(targetSelector) : null;
    if (!previewContainer) {
        return;
    }

    fileInput.addEventListener('change', () => {
        previewContainer.replaceChildren();
        const files = Array.from(fileInput.files || []);
        if (files.length === 0) {
            previewContainer.classList.add('hidden');
            return;
        }

        files.slice(0, 8).forEach((file) => {
            if (!file.type.startsWith('image/')) {
                return;
            }
            const item = document.createElement('div');
            item.className = 'adm-upload-preview__item';

            const img = document.createElement('img');
            img.alt = file.name;
            img.src = URL.createObjectURL(file);
            img.onload = () => URL.revokeObjectURL(img.src);

            item.appendChild(img);
            previewContainer.appendChild(item);
        });

        previewContainer.classList.toggle('hidden', previewContainer.children.length === 0);
    });
});

/* Dropdown action menus */
const closeAllDropdowns = (except = null) => {
    document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
        if (dropdown === except) {
            return;
        }
        const menuEl = dropdown.querySelector('[data-dropdown-menu]');
        const triggerEl = dropdown.querySelector('[data-dropdown-trigger]');
        if (menuEl) menuEl.classList.add('hidden');
        if (triggerEl) triggerEl.setAttribute('aria-expanded', 'false');
    });
};

document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-dropdown-trigger]');
    if (trigger) {
        const dropdown = trigger.closest('[data-dropdown]');
        const menuEl = dropdown ? dropdown.querySelector('[data-dropdown-menu]') : null;
        if (!menuEl) {
            return;
        }
        const willOpen = menuEl.classList.contains('hidden');
        closeAllDropdowns(dropdown);
        menuEl.classList.toggle('hidden', !willOpen);
        trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        return;
    }

    if (!event.target.closest('[data-dropdown-menu]')) {
        closeAllDropdowns();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeAllDropdowns();
    }
});

/* Accessible confirmation modal for destructive forms */
const confirmDialog = document.getElementById('dm-confirm-dialog');
if (confirmDialog && typeof confirmDialog.showModal === 'function') {
    const titleEl = confirmDialog.querySelector('[data-confirm-title]');
    const bodyEl = confirmDialog.querySelector('[data-confirm-body]');
    const acceptBtn = confirmDialog.querySelector('[data-confirm-accept]');
    const cancelBtn = confirmDialog.querySelector('[data-confirm-cancel]');
    let pendingForm = null;

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm-message]');
        if (!form) {
            return;
        }
        if (form.dataset.confirmed === 'true') {
            return;
        }

        event.preventDefault();
        pendingForm = form;
        closeAllDropdowns();

        if (titleEl) {
            titleEl.textContent = form.getAttribute('data-confirm-title') || 'Konfirmasi Tindakan';
        }
        if (bodyEl) {
            bodyEl.textContent = form.getAttribute('data-confirm-message') || 'Apakah Anda yakin ingin melanjutkan?';
        }
        if (acceptBtn) {
            acceptBtn.textContent = form.getAttribute('data-confirm-action') || 'Ya, Lanjutkan';
        }

        confirmDialog.showModal();
    });

    if (acceptBtn) {
        acceptBtn.addEventListener('click', () => {
            if (!pendingForm) {
                confirmDialog.close();
                return;
            }
            const formToSubmit = pendingForm;
            pendingForm = null;
            formToSubmit.dataset.confirmed = 'true';
            confirmDialog.close();
            if (typeof formToSubmit.requestSubmit === 'function') {
                formToSubmit.requestSubmit();
            } else {
                formToSubmit.submit();
            }
        });
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', () => {
            pendingForm = null;
            confirmDialog.close();
        });
    }

    confirmDialog.addEventListener('click', (event) => {
        if (event.target === confirmDialog) {
            pendingForm = null;
            confirmDialog.close();
        }
    });
} else {
    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm-message]');
        if (!form) {
            return;
        }
        const message = form.getAttribute('data-confirm-message') || 'Lanjutkan tindakan ini?';
        if (!window.confirm(message)) {
            event.preventDefault();
        }
    });
}

/* Loading state on form submission */
document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-loading-form]');
    if (!form || event.defaultPrevented) {
        return;
    }
    const submitter = event.submitter || form.querySelector('button[type="submit"]');
    if (submitter && !submitter.hasAttribute('data-wa-preview-fallback')) {
        submitter.disabled = true;
    }
});

/* WhatsApp template editor */
document.querySelectorAll('[data-wa-template-editor]').forEach((editor) => {
    const previewUrl = editor.getAttribute('data-preview-url');
    const csrfToken = editor.getAttribute('data-csrf-token') || '';
    const contextsMeta = JSON.parse(editor.getAttribute('data-contexts-meta') || '{}');
    const variablesCatalog = JSON.parse(editor.getAttribute('data-variables-catalog') || '{}');

    const contextSelect = editor.querySelector('[data-wa-context-select]');
    const contextInput = editor.querySelector('[data-wa-context-input]');
    const guidanceWhen = editor.querySelector('[data-wa-guidance-when]');
    const guidanceTip = editor.querySelector('[data-wa-guidance-tip]');
    const pickerContainer = editor.querySelector('[data-wa-variable-picker]');
    const bodyInput = editor.querySelector('[data-wa-body-input]');
    const bodyErrors = editor.querySelector('[data-wa-body-errors]');

    const previewTrigger = editor.querySelector('[data-wa-preview-trigger]');
    const previewFallback = editor.querySelector('[data-wa-preview-fallback]');
    const previewStatus = editor.querySelector('[data-wa-preview-status]');
    const previewOutput = editor.querySelector('[data-wa-preview-output]');
    const previewEmpty = editor.querySelector('[data-wa-preview-empty]');
    const charCountEl = editor.querySelector('[data-wa-char-count]');
    const urlLengthEl = editor.querySelector('[data-wa-url-length]');
    const maxUrlEl = editor.querySelector('[data-wa-max-url]');
    const warningsBox = editor.querySelector('[data-wa-preview-warnings]');

    if (!bodyInput || !previewUrl) {
        return;
    }

    const getCurrentContextId = () => {
        if (contextSelect) {
            return contextSelect.value;
        }
        return contextInput ? contextInput.value : '';
    };

    const getCurrentContextKey = () => {
        if (contextSelect) {
            const option = contextSelect.options[contextSelect.selectedIndex];
            return option ? option.getAttribute('data-context-key') || '' : '';
        }
        return editor.getAttribute('data-initial-context-key') || '';
    };

    const renderGuidance = (contextKey) => {
        const meta = contextsMeta[contextKey];
        if (!meta) {
            return;
        }
        if (guidanceWhen) {
            guidanceWhen.textContent = meta.when_used || '';
        }
        if (guidanceTip) {
            guidanceTip.textContent = meta.guidance || '';
        }
    };

    const buildVariableButton = (item) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.setAttribute('data-wa-insert-var', item.key);
        btn.className = 'adm-pick';

        const header = document.createElement('span');
        header.className = 'adm-pick__top';

        const labelSpan = document.createElement('span');
        labelSpan.className = 'adm-pick__label';
        labelSpan.textContent = item.label || item.key;

        const insertBadge = document.createElement('span');
        insertBadge.className = 'adm-pick__add';
        insertBadge.textContent = '+ Sisipkan';

        header.appendChild(labelSpan);
        header.appendChild(insertBadge);
        btn.appendChild(header);

        const desc = document.createElement('span');
        desc.className = 'adm-pick__desc';
        desc.textContent = item.human_description || item.description || '';
        btn.appendChild(desc);

        const metaRow = document.createElement('span');
        metaRow.className = 'adm-pick__meta';

        const badge = document.createElement('span');
        if (item.single_product_only) {
            badge.className = 'adm-tag adm-tag--warn';
            badge.textContent = 'Khusus 1 Menu';
        } else if (item.required) {
            badge.className = 'adm-tag adm-tag--ok';
            badge.textContent = 'Siap Pakai';
        } else {
            badge.className = 'adm-tag';
            badge.textContent = 'Opsional';
        }
        metaRow.appendChild(badge);

        if (item.example) {
            const ex = document.createElement('span');
            ex.className = 'adm-pick__ex';
            const truncated = item.example.length > 34 ? `${item.example.slice(0, 31)}...` : item.example;
            ex.textContent = `Contoh: ${truncated}`;
            metaRow.appendChild(ex);
        }

        btn.appendChild(metaRow);
        return btn;
    };

    const renderPicker = (contextKey) => {
        if (!pickerContainer) {
            return;
        }
        const items = variablesCatalog[contextKey] || [];
        pickerContainer.replaceChildren(...items.map(buildVariableButton));
    };

    const setErrors = (messages) => {
        if (!bodyErrors) {
            return;
        }
        if (!messages || messages.length === 0) {
            bodyErrors.replaceChildren();
            bodyErrors.classList.add('hidden');
            return;
        }
        const nodes = messages.map((msg) => {
            const p = document.createElement('p');
            p.textContent = msg;
            return p;
        });
        bodyErrors.replaceChildren(...nodes);
        bodyErrors.classList.remove('hidden');
    };

    const setWarnings = (messages) => {
        if (!warningsBox) {
            return;
        }
        if (!messages || messages.length === 0) {
            warningsBox.replaceChildren();
            warningsBox.classList.add('hidden');
            return;
        }
        const nodes = messages.map((msg) => {
            const div = document.createElement('div');
            div.className = 'adm-note';
            div.textContent = msg;
            return div;
        });
        warningsBox.replaceChildren(...nodes);
        warningsBox.classList.remove('hidden');
    };

    let previewTimer = null;
    let activeController = null;

    const runPreview = async () => {
        const contextId = getCurrentContextId();
        const bodyText = bodyInput.value;

        if (!contextId || bodyText.trim() === '') {
            if (previewOutput) previewOutput.textContent = '';
            if (previewEmpty) previewEmpty.classList.remove('hidden');
            if (charCountEl) charCountEl.textContent = '0';
            if (urlLengthEl) {
                urlLengthEl.textContent = '0';
                urlLengthEl.className = 'text-tinta';
            }
            if (previewStatus) previewStatus.textContent = 'Siap';
            setErrors([]);
            setWarnings([]);
            return;
        }

        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        if (previewStatus) {
            previewStatus.textContent = 'Memuat...';
        }

        try {
            const response = await fetch(previewUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    context_id: Number(contextId),
                    body: bodyText,
                }),
                signal: activeController.signal,
            });

            const data = await response.json();

            if (!response.ok) {
                const errList = (data && data.errors && data.errors.body) ? data.errors.body : ['Gagal memuat pratinjau pesan.'];
                setErrors(errList);
                setWarnings([]);
                if (previewStatus) previewStatus.textContent = 'Perlu Perbaikan';
                return;
            }

            setErrors([]);
            if (previewOutput) {
                previewOutput.textContent = data.preview || '';
            }
            if (previewEmpty) {
                previewEmpty.classList.toggle('hidden', Boolean(data.preview));
            }
            if (charCountEl) {
                charCountEl.textContent = String(data.char_count ?? data.length ?? 0);
            }
            if (urlLengthEl) {
                urlLengthEl.textContent = String(data.url_length ?? 0);
                urlLengthEl.className = data.url_exceeds_limit ? 'font-bold text-sambal' : 'text-tinta';
            }
            if (maxUrlEl && data.max_url_length) {
                maxUrlEl.textContent = String(data.max_url_length);
            }
            setWarnings(data.warnings || []);
            if (previewStatus) {
                previewStatus.textContent = (data.warnings && data.warnings.length > 0) ? 'Ada Catatan' : 'Siap';
            }
        } catch (err) {
            if (err && err.name === 'AbortError') {
                return;
            }
            if (previewStatus) {
                previewStatus.textContent = 'Gagal Memuat';
            }
        }
    };

    const schedulePreview = () => {
        window.clearTimeout(previewTimer);
        previewTimer = window.setTimeout(runPreview, 300);
    };

    if (contextSelect) {
        contextSelect.addEventListener('change', () => {
            const key = getCurrentContextKey();
            renderGuidance(key);
            renderPicker(key);
            schedulePreview();
        });
    }

    if (pickerContainer) {
        pickerContainer.addEventListener('click', (event) => {
            const button = event.target.closest('[data-wa-insert-var]');
            if (!button) {
                return;
            }
            const variableKey = button.getAttribute('data-wa-insert-var');
            if (!variableKey) {
                return;
            }

            const token = `{{${variableKey}}}`;
            const start = bodyInput.selectionStart ?? bodyInput.value.length;
            const end = bodyInput.selectionEnd ?? bodyInput.value.length;
            const current = bodyInput.value;

            bodyInput.value = `${current.slice(0, start)}${token}${current.slice(end)}`;
            const nextPos = start + token.length;
            bodyInput.focus();
            bodyInput.setSelectionRange(nextPos, nextPos);
            schedulePreview();
        });
    }

    bodyInput.addEventListener('input', schedulePreview);

    if (previewTrigger) {
        previewTrigger.addEventListener('click', runPreview);
    }

    if (previewFallback) {
        previewFallback.addEventListener('click', (event) => {
            event.preventDefault();
            runPreview();
        });
    }

    if (bodyInput.value.trim() !== '' && (!previewOutput || previewOutput.textContent.trim() === '')) {
        runPreview();
    }
});

/* Toast notification dismiss & auto-hide */
document.querySelectorAll('[data-adm-toast]').forEach((toast) => {
    const duration = Number(toast.getAttribute('data-toast-duration')) || 4800;
    const closeBtn = toast.querySelector('[data-adm-toast-close]');
    let remaining = duration;
    let startedAt = Date.now();
    let timerId = null;
    let dismissed = false;

    const dismiss = () => {
        if (dismissed) {
            return;
        }
        dismissed = true;
        window.clearTimeout(timerId);
        toast.classList.add('is-leaving');
        window.setTimeout(() => {
            const container = toast.parentElement;
            toast.remove();
            if (container && container.children.length === 0) {
                container.remove();
            }
        }, 280);
    };

    const startTimer = () => {
        startedAt = Date.now();
        timerId = window.setTimeout(dismiss, Math.max(0, remaining));
    };

    const pauseTimer = () => {
        window.clearTimeout(timerId);
        remaining = Math.max(0, remaining - (Date.now() - startedAt));
    };

    toast.addEventListener('mouseenter', pauseTimer);
    toast.addEventListener('mouseleave', startTimer);
    toast.addEventListener('focusin', pauseTimer);
    toast.addEventListener('focusout', startTimer);

    if (closeBtn) {
        closeBtn.addEventListener('click', dismiss);
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            dismiss();
        }
    });

    startTimer();
});

/* Subtle desktop parallax on hero showcase */
const parallaxScene = document.querySelector('[data-parallax-scene]');
if (parallaxScene && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const layers = Array.from(parallaxScene.querySelectorAll('[data-parallax]'));
    const desktopQuery = window.matchMedia('(min-width: 1024px)');
    if (layers.length > 0) {
        let ticking = false;

        const resetParallax = () => {
            layers.forEach((el) => {
                el.style.transform = '';
            });
        };

        const updateParallax = () => {
            ticking = false;
            if (!desktopQuery.matches) {
                resetParallax();
                return;
            }
            const rect = parallaxScene.getBoundingClientRect();
            const viewportH = window.innerHeight || 800;
            if (rect.bottom < -120 || rect.top > viewportH + 120) {
                return;
            }
            const scrollOffset = Math.max(-180, Math.min(360, -rect.top));
            layers.forEach((el) => {
                const speed = parseFloat(el.getAttribute('data-parallax') || '0');
                const y = (scrollOffset * speed).toFixed(1);
                el.style.transform = `translate3d(0, ${y}px, 0)`;
            });
        };

        const onScroll = () => {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(updateParallax);
            }
        };

        window.addEventListener('scroll', onScroll, { passive: true });
        desktopQuery.addEventListener('change', updateParallax);
        updateParallax();
    }
}
