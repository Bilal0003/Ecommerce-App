import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['code', 'save', 'generate', 'verify', 'loading', 'status'];
    static values = { sendUrl: String, verifyUrl: String, token: String };

    connect() {
        this.update();
    }

    disconnect() {
        this.cancelCheck();
        this.sendRequest?.abort();
    }

    cancelCheck() {
        clearTimeout(this.debounce);
        clearTimeout(this.expiry);
        this.checkRequest?.abort();
        this.checkRequest = null;
        this.verifiedCode = null;
        this.saveTarget.disabled = true;
    }

    update() {
        this.cancelCheck();
        const code = this.codeTarget.value.trim();
        const complete = /^[0-9]{6}$/.test(code);
        this.verifyTarget.disabled = !complete;
        this.show('neutral', 'Enter the six-digit code from your email.');
        if (complete) {
            this.show('loading', 'Checking code…');
            this.debounce = setTimeout(() => this.check(code), 350);
        }
    }

    async check(code) {
        const request = new AbortController();
        this.checkRequest = request;
        try {
            const result = await this.post(this.verifyUrlValue, { code }, request.signal);
            // An older response must never unlock a newer input.
            if (request.signal.aborted || this.codeTarget.value.trim() !== code) return;
            this.show(result.valid ? 'valid' : 'invalid', result.message);
            if (result.valid) {
                this.verifiedCode = code;
                this.saveTarget.disabled = false;
                this.expiry = setTimeout(() => {
                    this.cancelCheck();
                    this.show('invalid', 'Your code has expired. Generate a new code.');
                }, result.expiresIn * 1000);
            }
        } catch (error) {
            if (!request.signal.aborted) {
                this.show('invalid', 'Unable to check the code. Click Verify code to try again.');
            }
        }
    }

    async generate() {
        this.cancelCheck();
        this.codeTarget.value = '';
        this.codeTarget.disabled = true;
        this.verifyTarget.disabled = true;
        this.generateTarget.disabled = true;
        this.generateTarget.textContent = 'Sending…';
        this.show('loading', 'Sending your code…');
        const request = new AbortController();
        this.sendRequest = request;
        try {
            const result = await this.post(this.sendUrlValue, {}, request.signal);
            if (request.signal.aborted) return;
            this.show(result.valid === false ? 'invalid' : 'neutral', result.message);
        } catch (error) {
            if (error.name !== 'AbortError') this.show('invalid', 'Unable to send the code. Please try again.');
        } finally {
            this.generateTarget.disabled = false;
            this.generateTarget.textContent = 'Generate code';
            this.codeTarget.disabled = false;
            if (!request.signal.aborted) this.codeTarget.focus();
        }
    }

    async post(url, data, signal) {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
            body: new URLSearchParams({ ...data, _token: this.tokenValue }),
            signal,
        });
        const result = await response.json();
        if (!response.ok && !result.message) throw new Error('Request failed');
        return result;
    }

    show(state, message) {
        this.loadingTarget.hidden = state !== 'loading';
        this.verifyTarget.disabled = state === 'loading' || !/^[0-9]{6}$/.test(this.codeTarget.value.trim());
        this.codeTarget.setAttribute('aria-busy', String(state === 'loading'));
        this.codeTarget.setAttribute('aria-invalid', String(state === 'invalid'));
        this.codeTarget.classList.toggle('is-valid', state === 'valid');
        this.codeTarget.classList.toggle('is-invalid', state === 'invalid');
        this.statusTarget.classList.toggle('text-success', state === 'valid');
        this.statusTarget.classList.toggle('text-danger', state === 'invalid');
        this.statusTarget.textContent = message;
    }

    submit(event) {
        if (this.saveTarget.disabled || this.verifiedCode !== this.codeTarget.value.trim()) {
            event.preventDefault();
            return;
        }
        this.saveTarget.disabled = true;
        this.saveTarget.textContent = 'Updating password…';
    }
}
