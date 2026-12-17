import {Controller} from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['input', 'editBtn', 'editIcon', 'doneLabel'];
    static values = { label: String };

    connect() {
        this.setEditing(false);
        this.editBtnTarget.hidden = false;
    }

    toggle() {
        if (this.inputTarget.readOnly) {
            this.enableEdit();
        } else {
            this.disableEdit();
        }
    }

    enableEdit() {
        this.originalValue = this.inputTarget.value;
        this.setEditing(true);
        this.inputTarget.focus();

        if (this.inputTarget.selectionStart !== null) {
            const length = this.inputTarget.value.length;
            this.inputTarget.setSelectionRange(length, length);
        }
    }

    disableEdit() {
        if (!this.inputTarget.reportValidity()) {
            return;
        }

        this.setEditing(false);
        this.editBtnTarget.focus();
    }

    saveOnEnter(event) {
        if (event.isComposing) {
            return;
        }

        if (event.key === 'Enter') {
            event.preventDefault();
            if (!this.inputTarget.readOnly) {
                this.disableEdit();
            }
        } else if (event.key === 'Escape' && !this.inputTarget.readOnly) {
            event.preventDefault();
            this.inputTarget.value = this.originalValue;
            this.inputTarget.dispatchEvent(new Event('input', { bubbles: true }));
            this.setEditing(false);
            this.editBtnTarget.focus();
        }
    }

    setEditing(editing) {
        this.inputTarget.readOnly = !editing;
        this.editBtnTarget.setAttribute('aria-label', `${editing ? 'Finish editing' : 'Edit'} ${this.labelValue}`);
        this.editBtnTarget.setAttribute('aria-pressed', String(editing));
        this.editIconTarget.hidden = editing;
        this.doneLabelTarget.hidden = !editing;
    }
}
