import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['field', 'save'];
    static values = { initial: Object };

    connect() {
        this.update();
    }

    update() {
        this.saveTarget.disabled = !this.fieldTargets.some((field) =>
            field.value.trim() !== this.initialValue[field.dataset.profileFormKey]
        );
    }

    submit(event) {
        this.update();
        if (this.saveTarget.disabled) {
            event.preventDefault();
        }
    }
}
