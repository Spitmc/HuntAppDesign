import { Controller } from '@hotwired/stimulus';

// Manages the list of riddle cards inside the hunt form:
// adding (from the "Add a riddle" modal), removing and numbering them.
export default class extends Controller {
    static targets = ['list', 'count', 'typeOption'];
    static values = { prototype: String };

    connect() {
        // Indexes of new entries start far above the indexes of existing ones (0, 1, 2...)
        this.index = Date.now();
        this.selectedType = 'text';
        this.renumber();
    }

    // Click on one of the type cards in the modal
    selectType(event) {
        this.selectedType = event.currentTarget.dataset.type;
        this.typeOptionTargets.forEach((option) => {
            const active = option === event.currentTarget;
            option.classList.toggle('active', active);
            option.setAttribute('aria-pressed', String(active));
        });
    }

    // "Create the riddle" button of the modal (the modal itself closes through data-bs-dismiss)
    add() {
        const html = this.prototypeValue.replace(/__name__/g, ++this.index);
        const template = document.createElement('template');
        template.innerHTML = html.trim();
        const entry = template.content.firstElementChild;

        // Read by the riddle-entry controller when it connects
        entry.querySelector('[data-controller~="riddle-entry"]').dataset.riddleEntryInitialTypeValue = this.selectedType;

        this.listTarget.append(entry);
        this.renumber();

        // Wait for the modal fade-out so the scroll is not blocked by the modal-open state
        setTimeout(() => entry.scrollIntoView({ behavior: 'smooth', block: 'center' }), 400);
    }

    remove(event) {
        event.currentTarget.closest('[data-riddle-entry]').remove();
        this.renumber();
    }

    moveUp(event) {
        const entry = event.currentTarget.closest('[data-riddle-entry]');
        const previous = entry.previousElementSibling;
        if (previous) {
            previous.before(entry);
            this.renumber();
        }
    }

    moveDown(event) {
        const entry = event.currentTarget.closest('[data-riddle-entry]');
        const next = entry.nextElementSibling;
        if (next) {
            next.after(entry);
            this.renumber();
        }
    }

    renumber() {
        const entries = this.listTarget.querySelectorAll('[data-riddle-entry]');
        entries.forEach((entry, position) => {
            entry.querySelectorAll('[data-riddle-number]').forEach((number) => {
                number.textContent = position + 1;
            });

            // The order sent to the server: the position follows the order of the cards on screen
            const input = entry.querySelector('input[data-riddle-position]');
            if (input) {
                input.value = position + 1;
            }
        });

        if (this.hasCountTarget) {
            this.countTarget.textContent = `${entries.length} énigme${entries.length > 1 ? 's' : ''}`;
        }
    }
}
