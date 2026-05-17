/**
 * Email Config Generator — vanilla JS.
 * Handles tutorial form submission, lightbox, and feedback voting.
 * No dependencies.
 */
(() => {
    'use strict';

    const form        = document.getElementById('tutorial-form');
    const result      = document.getElementById('tutorial-result');
    const lightbox    = document.getElementById('lightbox');
    const lightboxImg = lightbox?.querySelector('img');
    const lightboxClose = lightbox?.querySelector('.lightbox-close');

    /* ---------------------------------------------------------------------
       Tutorial form: AJAX submission, scroll-to-result, URL sync.
       --------------------------------------------------------------------- */
    if (form && result) {
        const submitBtn = form.querySelector('button[type="submit"]');

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!form.reportValidity()) return;

            const formData = new FormData(form);
            submitBtn.setAttribute('aria-busy', 'true');
            submitBtn.disabled = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: { 'Accept': 'text/html' },
                    credentials: 'same-origin',
                });
                const html = await response.text();
                result.innerHTML = html;
                requestAnimationFrame(() => {
                    result.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
                syncUrlFromForm(formData);
                refreshCsrfTokens();
            } catch (err) {
                result.innerHTML = errorAlert('Não foi possível gerar o tutorial. Verifique sua conexão e tente novamente.');
            } finally {
                submitBtn.setAttribute('aria-busy', 'false');
                submitBtn.disabled = false;
            }
        });

        /** Persist the current selection in the URL so the link is shareable. */
        function syncUrlFromForm(formData) {
            const slug = formData.get('tutorial');
            const email = formData.get('email');
            if (!slug || !email) return;
            const url = new URL(window.location.href);
            url.searchParams.set('tutorial', String(slug));
            url.searchParams.set('email', String(email));
            history.replaceState({}, '', url);
        }

        /**
         * The tutorial response embeds a fresh CSRF pair in the feedback partial
         * (the Slim CSRF Guard rotates tokens per request). Copy them back into
         * the home form so the next submission validates without a page reload.
         */
        function refreshCsrfTokens() {
            const feedbackForm = result.querySelector('.feedback form');
            if (!feedbackForm) return;
            const nextName  = feedbackForm.querySelector('input[name="csrf_name"]')?.value;
            const nextValue = feedbackForm.querySelector('input[name="csrf_value"]')?.value;
            if (!nextName || !nextValue) return;
            const nameInput  = form.querySelector('input[name="csrf_name"]');
            const valueInput = form.querySelector('input[name="csrf_value"]');
            if (nameInput)  nameInput.value  = nextName;
            if (valueInput) valueInput.value = nextValue;
        }

        function errorAlert(message) {
            return `
                <div class="alert">
                    <div class="alert-icon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                    </div>
                    <div class="alert-body">
                        <p class="alert-message">${escapeHtml(message)}</p>
                    </div>
                </div>`;
        }

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        // Auto-submit when the URL carries a tutorial+email pair (shareable links).
        const params = new URLSearchParams(window.location.search);
        if (params.get('tutorial') && params.get('email')) {
            // Defer one frame so animations don't compete with the network call.
            requestAnimationFrame(() => form.requestSubmit());
        }
    }

    /* ---------------------------------------------------------------------
       Feedback voting (delegated; works for dynamically-inserted partial).
       --------------------------------------------------------------------- */
    document.addEventListener('change', async (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || input.name !== 'util') return;
        const fbForm = input.closest('form');
        if (!fbForm) return;

        const data = new FormData();
        data.set('log', fbForm.querySelector('input[name="log"]')?.value || '');
        data.set('f', input.value);
        data.set('csrf_name',  fbForm.querySelector('input[name="csrf_name"]')?.value  || '');
        data.set('csrf_value', fbForm.querySelector('input[name="csrf_value"]')?.value || '');

        try {
            await fetch('/analytics', {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
            });
        } catch (_) {
            /* swallow — feedback is fire-and-forget */
        }

        const widget = fbForm.closest('.feedback');
        if (widget) {
            widget.innerHTML = `
                <p class="feedback-thanks">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 6 9 17l-5-5"/>
                    </svg>
                    Obrigado pelo feedback.
                </p>`;
        }
    });

    /* ---------------------------------------------------------------------
       Lightbox: intercept image clicks inside .tutorial-body.
       Uses the native <dialog> element; degrades to a new tab if unsupported.
       --------------------------------------------------------------------- */
    if (lightbox && lightboxImg && typeof lightbox.showModal === 'function') {
        document.addEventListener('click', (event) => {
            // Legacy markup: <a data-lightbox="..." href="..."><img></a>
            const link = event.target?.closest('a[data-lightbox]');
            if (link instanceof HTMLAnchorElement) {
                event.preventDefault();
                openLightbox(link.getAttribute('href') || '');
                return;
            }
            // Fallback: any <img> inside the tutorial body without an anchor wrapper.
            const img = event.target?.closest('.tutorial-body img');
            if (img instanceof HTMLImageElement) {
                if (img.closest('a[data-lightbox]')) return; // already handled above
                const src = img.getAttribute('src');
                if (!src || src.startsWith('data:')) return; // skip inline overlays
                event.preventDefault();
                openLightbox(src, img.alt);
            }
        });

        lightboxClose?.addEventListener('click', () => lightbox.close());

        lightbox.addEventListener('click', (event) => {
            // Click on the backdrop area (the dialog itself, not inner content) closes.
            if (event.target === lightbox) lightbox.close();
        });

        function openLightbox(src, alt = '') {
            if (!src) return;
            lightboxImg.src = src;
            lightboxImg.alt = alt;
            lightbox.showModal();
        }
    }
})();
