import { Controller } from '@hotwired/stimulus';

// Team discussion: opens the thread on the latest message and sends it with Enter (Shift+Enter adds a new line).
export default class extends Controller {
    static targets = ['thread'];

    connect() {
        this.threadTarget.scrollTop = this.threadTarget.scrollHeight;
    }

    submitOnEnter(event) {
        if (event.key !== 'Enter' || event.shiftKey || event.isComposing) {
            return;
        }

        event.preventDefault();
        if (event.target.value.trim() !== '') {
            event.target.form.requestSubmit();
        }
    }
}
