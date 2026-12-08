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

document.querySelectorAll('[data-hero-showcase]').forEach((showcase) => {
    const slides = Array.from(showcase.querySelectorAll('[data-hero-slide]'));
    const thumbs = Array.from(showcase.querySelectorAll('[data-hero-thumb]'));
    const track = showcase.querySelector('[data-hero-track]');
    const stage = showcase.querySelector('[data-hero-stage]');
    const live = showcase.querySelector('[data-hero-live]');
    const prev = showcase.querySelector('[data-hero-prev]');
    const next = showcase.querySelector('[data-hero-next]');

    if (slides.length < 2 || thumbs.length !== slides.length) {
        return;
    }

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let current = 0;

    const show = (index, { scrollThumb = true } = {}) => {
        const target = (index + slides.length) % slides.length;
        if (target === current) {
            return;
        }

        slides[current].hidden = true;
        slides[target].hidden = false;

        thumbs[current].setAttribute('aria-pressed', 'false');
        thumbs[target].setAttribute('aria-pressed', 'true');

        current = target;

        if (scrollThumb) {
            thumbs[target].scrollIntoView({
                block: 'nearest',
                inline: 'center',
                behavior: reduceMotion.matches ? 'auto' : 'smooth',
            });
        }

        if (live) {
            live.textContent = `Menu ditampilkan: ${slides[target].getAttribute('data-product-name') || ''}`;
        }
    };

    thumbs.forEach((thumb, index) => {
        thumb.addEventListener('click', () => show(index));
    });

    if (prev) {
        prev.addEventListener('click', () => show(current - 1));
    }

    if (next) {
        next.addEventListener('click', () => show(current + 1));
    }

    if (track) {
        track.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
                return;
            }

            event.preventDefault();
            const step = event.key === 'ArrowRight' ? 1 : -1;
            show(current + step);
            thumbs[current].focus();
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

            if (Math.abs(dx) > 56 && Math.abs(dx) > Math.abs(dy) * 1.5) {
                show(current + (dx < 0 ? 1 : -1));
            }
        });

        stage.addEventListener('pointercancel', () => {
            startX = null;
            startY = null;
        });
    }
});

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

document.querySelectorAll('[data-hero-showcase]').forEach((showcase) => {
    const slides = Array.from(showcase.querySelectorAll('[data-hero-slide]'));
    const thumbs = Array.from(showcase.querySelectorAll('[data-hero-thumb]'));
    const live = showcase.querySelector('[data-hero-live]');

    if (slides.length <= 1 || thumbs.length === 0) {
        return;
    }

    const activate = (index) => {
        showcase.classList.add('has-switched');
        slides.forEach((slide, i) => {
            slide.hidden = i !== index;
        });
        thumbs.forEach((btn, i) => {
            btn.setAttribute('aria-pressed', i === index ? 'true' : 'false');
        });
        if (live && slides[index]) {
            const name = slides[index].getAttribute('data-product-name') || '';
            live.textContent = name ? `Menampilkan menu ${name}` : '';
        }
    };

    thumbs.forEach((btn, index) => {
        btn.addEventListener('click', () => activate(index));
    });
});
