import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['list'];
    static values = { prototype: String };
    add() {
        // __name__ est remplacé (partout, d'où le /g) par un index unique
        const html = this.prototypeValue.replace(/__name__/g, Date.now());
        this.listTarget.insertAdjacentHTML('beforeend', html);
    }

    remove(event) {
        event.target.closest('[data-riddle-entry]').remove();
    }
}
