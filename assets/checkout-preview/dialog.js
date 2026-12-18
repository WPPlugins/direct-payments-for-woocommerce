/* Reusable checkout controller. Hosts provide prepare, complete, and gateway adapters. */
(function () {
    'use strict';
    const checkout = (window.DigagesCheckout = window.DigagesCheckout || {});
    // Only color and opacity variables are accepted; a host cannot inject arbitrary CSS.
    checkout.applyTheme = function (dialog, theme = {}) {
        for (const [key, raw] of Object.entries(theme || {})) {
            const value = String(raw);
            if (/^--dgc-[a-z-]+$/.test(key) && /^(?:#[a-f\d]{3}|#[a-f\d]{6}|0(?:\.\d+)?|1(?:\.0+)?)$/i.test(value)) {
                dialog.style.setProperty(key, value);
            }
        }
    };
    /**
     * @typedef {Object} PaymentMethod
     * @property {string} id Stable account or gateway identifier supplied by the host.
     * @property {'manual'|'stripe'|'paystack'} type
     * @property {string} group Methods sharing a group appear in an account chooser.
     * @property {string} groupName
     * @property {string} name
     * @property {string} [logo]
     * @property {string} [icon]
     *
     * @typedef {Object} PreparedPayment
     * @property {number} amount Server-calculated total, including configured fees.
     * @property {string} currency
     * @property {string} email
     * @property {number|null} [expiresAt] Unix timestamp in seconds.
     * @property {boolean} [proofRequired]
     * @property {number} [proofMaxBytes]
     * @property {Object} [details] Display rows, instructions, and optional QR metadata.
     *
     * @typedef {Object} CheckoutOptions
     * @property {Object<string,string>} labels Translated interface strings.
     * @property {Object<string,string>} [theme] Validated popup color and opacity variables.
     * @property {function(PaymentMethod, {signal: AbortSignal}): Promise<PreparedPayment>} prepare
     * @property {function(PreparedPayment, {file: File|null, reference: string}): Promise<Object>} complete
     * @property {Object} [gateway] Provider field mount, pay, and unmount callbacks.
     * @property {function(Object): void} [onComplete] Runs once after server-confirmed completion.
     * @property {function(Object): void} [onFinish] Runs when a completed dialog closes.
     */
    let sequence = 0;
    const currency = (value, code) => {
        try {
            return new Intl.NumberFormat(undefined, {
                style: 'currency',
                currency: code,
                currencyDisplay: 'narrowSymbol',
            }).format(value);
        } catch (_) {
            return code + ' ' + Number(value).toFixed(2);
        }
    };
    class Dialog {
        /** @param {CheckoutOptions} options */
        constructor(options) {
            this.options = options;
            this.labels = options.labels;
            this.view = new checkout.View(this.labels, options.renderNote);
            this.view.dialog.style.setProperty('--dgc-accent', options.accent || '#7060df');
            checkout.applyTheme(this.view.dialog, options.theme);
            this.abortEvents = new AbortController();
            this.revision = 0;
            this.timer = null;
            this.state = {
                instance: ++sequence,
                phase: 'methods',
                methods: [],
                groups: [],
                method: null,
                session: null,
                busy: false,
                qr: false,
                proof: { kind: 'file', file: null, reference: '' },
            };
            document.body.append(this.view.dialog);
            const signal = this.abortEvents.signal;
            this.view.dialog.addEventListener(
                'click',
                (event) => {
                    const action = event.target.closest('[data-action]');
                    if (!action || action.disabled) return;
                    this.action(action.dataset.action, action);
                },
                { signal }
            );
            this.view.dialog.addEventListener(
                'cancel',
                (event) => {
                    event.preventDefault();
                    this.requestClose();
                },
                { signal }
            );
            this.view.dialog.addEventListener(
                'change',
                (event) => {
                    if (event.target.matches('[data-proof-mode]')) {
                        this.state.proof.kind = event.target.value;
                        this.view.showProofMode(event.target.value);
                        this.validateProof();
                    }
                    if (event.target.matches('[data-proof-file]'))
                        this.setFile(event.target.files[0] || null);
                },
                { signal }
            );
            this.view.dialog.addEventListener(
                'input',
                (event) => {
                    if (!event.target.matches('[data-proof-reference]')) return;
                    this.state.proof.reference = event.target.value;
                    this.validateProof();
                },
                { signal }
            );
            this.view.dialog.addEventListener(
                'dragover',
                (event) => {
                    if (!event.target.closest('.dgc-file-chooser') || this.state.busy) return;
                    event.preventDefault();
                },
                { signal }
            );
            this.view.dialog.addEventListener(
                'drop',
                (event) => {
                    if (!event.target.closest('.dgc-file-chooser') || this.state.busy) return;
                    event.preventDefault();
                    this.setFile(event.dataTransfer.files[0] || null);
                },
                { signal }
            );
            this.media = matchMedia('(max-width:640px)');
            this.media.addEventListener(
                'change',
                () => {
                    if (this.view.dialog.open && this.state.phase === 'methods' && !this.media.matches)
                        this.select(this.state.methods[0].id);
                },
                { signal }
            );
        }
        open({ methods, selected, amount, email, showSidebar = methods.length > 1 }) {
            if (!methods.length) throw new Error(this.labels.error);
            this.returnFocus = document.activeElement;
            this.state.methods = methods;
            this.state.showSidebar = showSidebar;
            const groups = new Map();
            for (const method of methods) {
                if (!groups.has(method.group))
                    groups.set(method.group, { id: method.group, label: method.groupName, methods: [] });
                groups.get(method.group).methods.push(method);
            }
            this.state.groups = Array.from(groups.values());
            this.view.summary(amount, email);
            if (!this.view.dialog.open) this.view.dialog.showModal();
            document.body.classList.add('dgc-checkout-open');
            clearInterval(this.timer);
            this.timer = setInterval(() => this.tick(), 1000);
            if (!selected && this.media.matches && groups.size > 1) {
                this.state.phase = 'methods';
                this.render();
            } else return this.select(selected || methods[0].id);
        }
        render() {
            this.view.render(this.state);
            this.tick();
            this.validateProof();
        }
        async select(id) {
            if (this.state.busy && this.state.phase !== 'loading') return;
            const method = this.state.methods.find((item) => item.id === id);
            if (!method) return;
            const revision = ++this.revision;
            this.request?.abort();
            this.request = new AbortController();
            this.state.method = method;
            this.state.phase = 'loading';
            this.state.busy = true;
            this.state.session = null;
            this.state.proof = { kind: 'file', file: null, reference: '' };
            this.render();
            try {
                const session = await this.options.prepare(method, { signal: this.request.signal });
                if (revision !== this.revision || !this.view.dialog.open) return;
                this.state.session = session;
                this.state.phase = method.type === 'manual' ? 'details' : 'gateway';
                this.state.qr = Boolean(
                    session.details?.qr?.image &&
                    ['qrcodefirst', 'onlyqrcode'].includes(session.details.qr.display)
                );
                this.state.busy = false;
                this.view.summary(currency(session.amount, session.currency), session.email);
                this.render();
                if (method.type !== 'manual') await this.mountGateway();
            } catch (error) {
                if (revision !== this.revision || error.name === 'AbortError') return;
                this.state.busy = false;
                this.state.phase = 'error';
                this.state.error = error.message || this.labels.error;
                this.render();
            }
        }
        async mountGateway() {
            if (!this.options.gateway) throw new Error(this.labels.error);
            await this.options.gateway.mount(
                this.state.method,
                this.state.session,
                this.view.body.querySelector('[data-gateway-host]')
            );
        }
        async payGateway() {
            if (this.state.busy) return;
            this.state.busy = true;
            this.view.setBusy(true, this.labels.saving);
            try {
                const result = await this.options.gateway.pay(this.state.method, this.state.session);
                if (result) this.succeed(result);
            } catch (error) {
                this.view.feedback.textContent = error.message || this.labels.error;
            } finally {
                this.state.busy = false;
                if (this.state.phase !== 'success') this.view.setBusy(false, this.view.feedback.textContent);
            }
        }
        showProof() {
            if (!this.state.session?.proofRequired) {
                this.complete();
                return;
            }
            const allowed = this.state.session.proofOptions || ['file','reference'];
            if (!allowed.includes(this.state.proof.kind)) this.state.proof.kind = allowed[0];
            this.state.phase = 'proof';
            this.render();
        }
        validateProof() {
            if (this.state.phase !== 'proof' || !this.view.complete) return;
            const proof = this.state.proof;
            this.view.complete.disabled =
                this.state.busy ||
                (this.state.session.proofRequired &&
                    !(proof.kind === 'file' ? proof.file : proof.reference.trim()));
        }
        setFile(file) {
            const allowed =
                file &&
                /\.(jpe?g|png|webp|gif|pdf)$/i.test(file.name) &&
                file.size > 0 &&
                file.size <= this.state.session.proofMaxBytes;
            if (file && !allowed) {
                this.state.proof.file = null;
                this.view.renderFile(null);
                const input = this.view.body.querySelector('[data-proof-file]');
                if (input) input.value = '';
                this.view.feedback.textContent = this.labels.uploadError;
                this.validateProof();
                return;
            }
            this.state.proof.file = file;
            this.view.renderFile(file);
            this.view.feedback.textContent = '';
            this.validateProof();
        }
        async complete() {
            if (this.state.busy || this.state.phase === 'success') return;
            const proof = this.state.proof;
            if (
                this.state.session.proofRequired &&
                !(proof.kind === 'file' ? proof.file : proof.reference.trim())
            )
                return;
            this.state.busy = true;
            this.view.setBusy(true, this.labels.saving);
            try {
                const result = await this.options.complete(this.state.session, {
                    file: proof.kind === 'file' ? proof.file : null,
                    reference: proof.kind === 'reference' ? proof.reference.trim() : '',
                });
                this.succeed(result);
            } catch (error) {
                this.view.feedback.textContent = error.message || this.labels.error;
            } finally {
                this.state.busy = false;
                if (this.state.phase !== 'success') {
                    this.view.setBusy(false, this.view.feedback.textContent);
                    this.validateProof();
                }
            }
        }
        succeed(result) {
            this.state.result = result;
            this.state.phase = 'success';
            this.state.busy = false;
            this.closeAt = Date.now() + 5000;
            this.view.setBusy(false, '');
            this.render();
            this.options.onComplete?.(result);
        }
        requestClose() {
            if (this.state.busy && this.state.phase !== 'loading') return;
            if (this.state.phase === 'success') {
                this.finish();
                return;
            }
            if (!this.state.session) {
                this.close();
                return;
            }
            if (this.options.closeAction === 'close') {
                this.options.onCancel?.();
                this.close();
                return;
            }
            if (this.state.phase === 'cancel') return;
            this.previousPhase = this.state.phase;
            this.state.phase = 'cancel';
            this.render();
        }
        async action(name, control) {
            if (name === 'select') this.select(control.dataset.methodId);
            else if (name === 'qr') {
                this.state.qr = !this.state.qr;
                this.render();
            } else if (name === 'accounts') {
                this.state.phase = 'accounts';
                this.render();
            } else if (name === 'methods') {
                this.state.phase = 'methods';
                this.render();
            } else if (name === 'proof') this.showProof();
            else if (name === 'back') {
                this.state.phase = 'details';
                this.render();
            } else if (name === 'complete') this.complete();
            else if (name === 'pay-gateway') this.payGateway();
            else if (name === 'close') this.requestClose();
            else if (name === 'cancel') {
                this.options.onCancel?.();
                this.close();
            } else if (name === 'finish') this.finish();
            else if (name === 'retry') this.select(this.state.method.id);
            else if (name === 'continue') {
                this.state.phase = this.previousPhase || 'details';
                this.render();
                if (this.state.phase === 'gateway') {
                    try {
                        await this.mountGateway();
                    } catch (error) {
                        this.view.feedback.textContent = error.message;
                    }
                }
            } else if (name === 'remove-file') {
                this.setFile(null);
                const file = this.view.body.querySelector('[data-proof-file]');
                if (file) file.value = '';
            } else if (name === 'copy') {
                try {
                    await navigator.clipboard.writeText(control.dataset.value);
                    control.lastChild.textContent = this.labels.copied;
                } catch (_) {
                    this.view.feedback.textContent = this.labels.copyError;
                }
            } else if (name === 'paste') {
                try {
                    const text = (await navigator.clipboard.readText()).slice(0, 255);
                    const input = this.view.body.querySelector('[data-proof-reference]');
                    input.value = text;
                    this.state.proof.reference = text;
                    this.validateProof();
                } catch (_) {
                    this.view.feedback.textContent = this.labels.pasteError;
                }
            }
        }
        tick() {
            if (!this.view.dialog.open) return;
            if (this.state.phase === 'success') {
                const seconds = Math.max(0, Math.ceil((this.closeAt - Date.now()) / 1000));
                if (this.view.autoClose)
                    this.view.autoClose.textContent = this.labels.closes.replace('%s', seconds);
                if (!seconds) this.finish();
                return;
            }
            const deadline = this.state.session?.expiresAt;
            if (!deadline) return;
            const seconds = Math.max(0, Math.ceil(deadline - Date.now() / 1000));
            const minutes = Math.floor(seconds / 60);
            this.view.time.textContent = minutes + ':' + String(seconds % 60).padStart(2, '0');
            if (!seconds && !this.state.busy && this.state.phase !== 'expired') {
                const action = this.state.session.expirationAction || 'expire';
                if (action === 'none') return;
                if (action === 'close') { this.options.onCancel?.(); this.close(); return; }
                this.state.phase = 'expired';
                this.render();
            }
        }
        finish() {
            const result = this.state.result;
            this.close();
            this.options.onFinish?.(result);
        }
        close() {
            ++this.revision;
            this.request?.abort();
            this.options.gateway?.unmount();
            clearInterval(this.timer);
            this.view.dialog.close();
            this.view.disposeContent();
            this.state.session = null;
            this.state.busy = false;
            this.state.phase = 'methods';
            this.state.method = null;
            this.state.result = null;
            this.state.proof = { kind: 'file', file: null, reference: '' };
            if (!document.querySelector('.dgc-dialog[open]'))
                document.body.classList.remove('dgc-checkout-open');
            if (this.returnFocus?.isConnected) this.returnFocus.focus();
        }
        destroy() {
            this.close();
            this.abortEvents.abort();
            this.view.destroy();
        }
    }
    checkout.Dialog = Dialog;
    checkout.formatCurrency = currency;
})();
