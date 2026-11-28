import { Controller } from '@hotwired/stimulus';

// Shows the chosen image inside its dashed upload zone.
export default class extends Controller {
    static targets = ['input', 'preview'];

    show() {
        const file = this.inputTarget.files?.[0];
        if (!file || !file.type.startsWith('image/')) {
            this.clear();

            return;
        }

        this.revoke();
        this.objectUrl = URL.createObjectURL(file);
        this.previewTarget.src = this.objectUrl;
        this.previewTarget.hidden = false;
        this.element.classList.add('has-image');
    }

    clear() {
        this.revoke();
        this.previewTarget.removeAttribute('src');
        this.previewTarget.hidden = true;
        this.element.classList.remove('has-image');
    }

    disconnect() {
        this.revoke();
    }

    revoke() {
        if (this.objectUrl) {
            URL.revokeObjectURL(this.objectUrl);
            this.objectUrl = null;
        }
    }
}
