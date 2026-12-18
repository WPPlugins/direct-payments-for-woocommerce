/* Framework-independent checkout views. All payment values are rendered as text. */
(function () {
    'use strict';
    const checkout = (window.DigagesCheckout = window.DigagesCheckout || {});
    function element(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }
    function icon(name) {
        const node = element('i', 'ph ph-' + name);
        node.setAttribute('aria-hidden', 'true');
        return node;
    }
    function successIcon() {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 40 40');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');
        svg.classList.add('dgc-success-icon');
        const circle = document.createElementNS(svg.namespaceURI, 'circle');
        circle.setAttribute('cx', '20');
        circle.setAttribute('cy', '20');
        circle.setAttribute('r', '20');
        circle.setAttribute('fill', 'currentColor');
        const tick = document.createElementNS(svg.namespaceURI, 'path');
        tick.setAttribute('d', 'M11 20l6 6 12-13');
        tick.setAttribute('fill', 'none');
        tick.setAttribute('stroke', 'var(--dgc-success-check, #fff)');
        tick.setAttribute('stroke-width', '3.5');
        svg.append(circle, tick);
        return svg;
    }
    function button(label, action, className) {
        const node = element('button', className || 'dgc-button', label);
        node.type = 'button';
        node.dataset.action = action;
        return node;
    }
    function brand(method) {
        if (!method.logo) return icon(method.icon || 'wallet');
        const image = element('img', 'dgc-brand');
        image.src = method.logo;
        image.alt = '';
        image.addEventListener('error', () => image.replaceWith(icon(method.icon || 'wallet')), {
            once: true,
        });
        return image;
    }

    class View {
        constructor(labels, renderNote) {
            this.labels = labels;
            this.renderNote = renderNote;
            this.objectUrl = '';
            this.dialog = element('dialog', 'dgc-dialog');
            this.dialog.setAttribute('aria-label', labels.payWith);
            this.surface = element('div', 'dgc-surface');
            this.sidebar = element('aside', 'dgc-sidebar');
            this.sidebar.append(element('p', 'dgc-nav-title', labels.payWith));
            this.nav = element('nav', 'dgc-methods');
            this.nav.setAttribute('aria-label', labels.payWith);
            this.sidebar.append(this.nav);
            this.main = element('main', 'dgc-main');
            this.header = element('header', 'dgc-summary');
            const title = element('p');
            title.append(document.createTextNode(labels.pay + ' '));
            this.amount = element('strong');
            title.append(this.amount);
            this.email = element('p', 'dgc-email');
            this.header.append(title, this.email);
            this.body = element('div', 'dgc-body');
            this.feedback = element('p', 'dgc-feedback');
            this.feedback.setAttribute('role', 'status');
            this.feedback.setAttribute('aria-live', 'polite');
            this.timer = element('p', 'dgc-timer');
            this.timer.append(document.createTextNode(labels.expires + ' '));
            this.time = element('strong');
            this.timer.append(this.time);
            this.main.append(this.header, this.body, this.feedback, this.timer);
            this.surface.append(this.sidebar, this.main);
            const close = button('', 'close', 'dgc-close');
            close.setAttribute('aria-label', labels.closeLabel);
            close.append(icon('x'));
            this.mobileBack = button('', 'methods', 'dgc-mobile-back');
            this.mobileBack.setAttribute('aria-label', labels.changeMethod);
            this.mobileBack.append(icon('caret-left'));
            this.dialog.append(this.surface, close, this.mobileBack);
        }
        disposeContent() {
            if (this.objectUrl) URL.revokeObjectURL(this.objectUrl);
            this.objectUrl = '';
            this.body.replaceChildren();
            this.feedback.textContent = '';
        }
        summary(amount, email) {
            this.amount.textContent = amount || '';
            this.email.textContent = email || '';
        }
        navigation(groups, selected, locked, showSidebar) {
            this.nav.replaceChildren();
            for (const group of groups) {
                const item = button('', 'select', 'dgc-method');
                item.dataset.methodId = group.methods[0].id;
                item.append(brand(group.methods[0]), element('span', '', group.label));
                item.classList.toggle('is-active', group.id === selected?.group);
                item.setAttribute('aria-current', group.id === selected?.group ? 'true' : 'false');
                item.disabled = locked;
                this.nav.append(item);
            }
            this.dialog.classList.toggle('is-single', !showSidebar);
        }
        render(state) {
            this.disposeContent();
            const labels = this.labels;
            this.dialog.dataset.phase = state.phase;
            const previousStep = ['proof', 'cancel'].includes(state.phase);
            this.mobileBack.hidden =
                !previousStep &&
                (state.groups.length < 2 || !['details', 'gateway', 'accounts'].includes(state.phase));
            this.mobileBack.dataset.action =
                state.phase === 'proof' ? 'back' : state.phase === 'cancel' ? 'continue' : 'methods';
            this.mobileBack.setAttribute(
                'aria-label',
                state.phase === 'proof' ? labels.back : labels.changeMethod
            );
            this.navigation(
                state.groups,
                state.method,
                ['proof', 'success'].includes(state.phase) || state.busy,
                state.showSidebar
            );
            this.timer.hidden = !state.session?.expiresAt || state.session.showTimer === false || state.phase === 'success';
            if (state.phase === 'methods' || state.phase === 'accounts') {
                this.body.append(element('h2', 'dgc-choose-heading', labels.choose));
                const list = element('div', 'dgc-account-list');
                const methods =
                    state.phase === 'accounts'
                        ? state.methods.filter((method) => method.group === state.method.group)
                        : state.groups.map((group) => group.methods[0]);
                for (const method of methods) {
                    const item = button('', 'select', 'dgc-method dgc-method-choice');
                    item.dataset.methodId = method.id;
                    item.append(
                        brand(method),
                        element('span', '', state.phase === 'accounts' ? method.name : method.groupName),
                        icon('caret-right')
                    );
                    list.append(item);
                }
                this.body.append(list);
            } else if (state.phase === 'loading') {
                const loading=element('div','dgc-loading'); loading.setAttribute('role','status');loading.setAttribute('aria-label',labels.loading);loading.append(element('span','dgc-spinner'));this.body.append(loading);
                this.body.setAttribute('aria-busy', 'true');
            } else if (state.phase === 'details') this.details(state);
            else if (state.phase === 'proof') this.proof(state);
            else if (state.phase === 'gateway') {
                const host = element('div', 'dgc-gateway');
                host.dataset.gatewayHost = '';
                this.body.append(
                    host,
                    element(
                        'small',
                        'dgc-card-security',
                        state.method.type === 'stripe' ? labels.cardSecurity : ''
                    )
                );
                this.body.append(
                    button(
                        state.method.type === 'stripe' ? labels.payNow : labels.gatewayContinue,
                        'pay-gateway',
                        'dgc-button dgc-primary'
                    )
                );
            } else if (state.phase === 'cancel') {
                this.body.append(
                    (() => { const warning = icon('warning'); warning.className = 'ph ph-fill ph-warning'; return warning; })(),
                    element('p', 'dgc-cancel-message', labels.incomplete),
                    button(labels.continue, 'continue', 'dgc-button dgc-primary'),
                    button(labels.cancel, 'cancel', 'dgc-button dgc-cancel')
                );
            } else if (state.phase === 'success') {
                this.body.append(
                    successIcon(),
                    element('h2', 'dgc-success-title', state.result.confirmation || labels.success)
                );
                this.body.append(element('p', 'dgc-success-copy', state.result.message || ''));
                if (state.result.receiptEmail) {
                    const mail = element('a', 'dgc-success-email', state.result.receiptEmail);
                    mail.href = 'mailto:' + state.result.receiptEmail;
                    this.body.append(mail);
                }
                this.body.append(button(labels.close, 'finish', 'dgc-button'));
                this.autoClose = element('p', 'dgc-auto-close');
                this.body.append(this.autoClose);
            } else if (state.phase === 'expired') {
                this.body.append(
                    icon('clock'),
                    element('p', 'dgc-cancel-message', labels.expired),
                    button(labels.close, 'cancel', 'dgc-button')
                );
            } else {
                this.body.append(
                    element('p', 'dgc-cancel-message', state.error || labels.error),
                    button(labels.retry, 'retry', 'dgc-button dgc-primary')
                );
            }
            if (state.phase !== 'loading') this.body.removeAttribute('aria-busy');
        }
        details(state) {
            const data = state.session.details;
            const labels = this.labels;
            this.body.append(element('p', 'dgc-instructions', data.instructions));
            const card = element('div', 'dgc-details-card');
            if (state.qr && data.qr?.image) {
                const image = element('img', 'dgc-qr-image');
                image.addEventListener('load', () => {
                    card.classList.toggle('is-tall-qr', image.naturalHeight > image.naturalWidth);
                }, { once: true });
                image.src = data.qr.image;
                image.alt = labels.qr;
                image.addEventListener(
                    'error',
                    () => {
                        this.feedback.textContent = labels.qrUnavailable;
                    },
                    { once: true }
                );
                card.classList.add('is-qr');
                card.append(image);
            } else {
                for (const row of data.rows || []) {
                    if (!row.value) continue;
                    const line = element('div', 'dgc-detail');
                    const value = element('div', 'dgc-detail-value', row.value);
                    if (row.emphasis) value.classList.add('is-amount');
                    if (row.provider && data.logo) {
                        const image = element('img', 'dgc-detail-logo');
                        image.src = data.logo;
                        image.alt = '';
                        value.prepend(image);
                    }
                    const text = element('div', 'dgc-detail-text');
                    text.append(element('span', 'dgc-detail-label', row.label), value);
                    line.append(text);
                    if (row.copy) {
                        const copy = button('', 'copy', 'dgc-copy');
                        copy.dataset.value = row.value;
                        copy.append(icon('copy'), document.createTextNode(labels.copy));
                        line.append(copy);
                    } else if (
                        row.provider &&
                        state.methods.filter((method) => method.group === state.method.group).length > 1
                    ) {
                        const change = button(labels.change, 'accounts', 'dgc-change');
                        change.append(icon('caret-right'));
                        line.append(change);
                    }
                    card.append(line);
                }
            }
            this.body.append(card);
            const qr = data.qr;
            if (qr?.image && qr.display !== 'hideqrcode' && qr.display !== 'onlyqrcode') {
                const toggle = button('', 'qr', 'dgc-text-button dgc-qr-toggle');
                toggle.append(
                    icon(state.qr ? 'clipboard-text' : 'qr-code'),
                    element('span', 'dgc-qr-toggle-label', state.qr ? labels.details : labels.qr)
                );
                this.body.append(toggle);
            }
            if (qr?.link) {
                const link = element('a', 'dgc-text-button', labels.gatewayContinue);
                link.href = qr.link;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                this.body.append(link);
            }
            if (data.note) {
                const note = element('div', 'dgc-note');
                if (this.renderNote) note.append(this.renderNote(data));
                else note.textContent = data.note;
                this.body.append(note);
            }
            this.body.append(button(labels.madePayment, 'proof', 'dgc-button dgc-primary'));
            if (state.groups.length > 1) {
                const change = button('', 'methods', 'dgc-button dgc-change-method');
                change.append(icon('arrows-clockwise'), document.createTextNode(labels.changeMethod));
                this.body.append(change);
            }
        }
        proof(state) {
            const labels = this.labels;
            const modes = element('fieldset', 'dgc-proof-modes');
            const legend = element('legend', 'dgc-sr-only', labels.upload + ' / ' + labels.reference);
            modes.append(legend);
            for (const [value, label] of [
                ['file', labels.upload],
                ['reference', labels.reference],
            ]) {
                if (!(state.session.proofOptions || ['file','reference']).includes(value)) continue;
                const option = element('label');
                const radio = element('input');
                radio.type = 'radio';
                radio.name = 'dgc-proof-' + state.instance;
                radio.value = value;
                radio.checked = state.proof.kind === value;
                radio.dataset.proofMode = '';
                option.append(radio, document.createTextNode(label));
                modes.append(option);
            }
            this.filePanel = element('div', 'dgc-proof-panel');
            this.filePanel.dataset.proofPanel = 'file';
            const chooser = element('label', 'dgc-file-chooser');
            const file = element('input', 'dgc-file-input');
            file.type = 'file';
            file.accept = '.jpg,.jpeg,.png,.gif,.webp,.pdf';
            file.dataset.proofFile = '';
            file.setAttribute('aria-label', labels.chooseFile);
            chooser.append(
                icon('upload-simple'),
                element('span', '', labels.chooseFile),
                element(
                    'small',
                    '',
                    labels.maxSize +
                        ': ' +
                        Math.round((state.session.proofMaxBytes / 1048576) * 10) / 10 +
                        ' MB'
                ),
                file
            );
            const selected = element('div', 'dgc-file-selected');
            selected.dataset.proofSelected = '';
            this.filePanel.append(chooser, element('p', 'dgc-proof-help', labels.uploadHelp), selected);
            this.referencePanel = element('div', 'dgc-proof-panel');
            this.referencePanel.dataset.proofPanel = 'reference';
            const inputWrap = element('div', 'dgc-reference-input');
            const input = element('input');
            input.type = 'text';
            input.maxLength = 255;
            input.autocomplete = 'off';
            input.placeholder = labels.referencePlaceholder;
            input.setAttribute('aria-label', labels.reference);
            input.value = state.proof.reference;
            input.dataset.proofReference = '';
            const paste = button('', 'paste', 'dgc-text-button');
            paste.append(icon('clipboard-text'), document.createTextNode(labels.paste));
            inputWrap.append(input, paste);
            this.referencePanel.append(inputWrap, element('p', 'dgc-proof-help', labels.referenceHelp));
            const back = button('', 'back', 'dgc-text-button dgc-proof-back');
            back.append(icon('caret-left'), document.createTextNode(labels.back));
            this.complete = button(labels.complete, 'complete', 'dgc-button dgc-primary');
            this.body.append(modes, this.filePanel, this.referencePanel, back, this.complete);
            this.showProofMode(state.proof.kind);
            this.renderFile(state.proof.file);
        }
        showProofMode(kind) {
            this.filePanel.hidden = kind !== 'file';
            this.referencePanel.hidden = kind !== 'reference';
        }
        renderFile(file) {
            const selected = this.body.querySelector('[data-proof-selected]');
            if (!selected) return;
            if (this.objectUrl) URL.revokeObjectURL(this.objectUrl);
            this.objectUrl = '';
            selected.replaceChildren();
            selected.hidden = !file;
            if (!file) return;
            const preview = element('span', 'dgc-file-preview');
            if (file.type.startsWith('image/')) {
                const image = element('img');
                this.objectUrl = URL.createObjectURL(file);
                image.src = this.objectUrl;
                image.alt = '';
                preview.append(image);
            } else preview.append(icon('file-text'));
            const text = element('span', 'dgc-file-meta');
            text.append(
                element('span', '', file.name),
                element('small', '', Math.max(1, Math.round(file.size / 1024)) + ' KB')
            );
            const remove = button('', 'remove-file', 'dgc-file-remove');
            remove.append(icon('x'));
            remove.setAttribute('aria-label', this.labels.removeFile);
            selected.append(preview, text, remove);
        }
        setBusy(busy, message) {
            for (const control of this.dialog.querySelectorAll('button,input')) control.disabled = busy;
            this.feedback.textContent = message || '';
            this.dialog.setAttribute('aria-busy', String(busy));
        }
        destroy() {
            if (this.objectUrl) URL.revokeObjectURL(this.objectUrl);
            this.dialog.remove();
        }
    }
    checkout.View = View;
})();
