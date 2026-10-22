/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

// The UI types, matched against the case names of riddleTypeEnum
// (RIDDLE_TYPE_TEXT, RIDDLE_TYPE_MCQ, RIDDLE_TYPE_QR, RIDDLE_TYPE_GPS).
// The first matching pattern wins, "text" is the fallback.
const TYPE_PATTERNS = [
    ['qcm', /mcq|qcm|choice|multiple/i],
    ['qr', /qr/i],
    ['gps', /gps|geo|location/i],
    ['text', /.*/],
];

// Labels shown in the type <select> (the option values are left untouched)
const TYPE_LABELS = { text: 'Texte', qcm: 'QCM', qr: 'QR Code', gps: 'GPS' };

const STATEMENT_PLACEHOLDERS = {
    text: 'Posez la question aux joueurs',
    qcm: 'Posez la question aux joueurs',
    qr: 'Décrivez où trouver le QR Code',
    gps: 'Décrivez ce que les joueurs doivent trouver',
};

const DEFAULT_CENTER = [46.6, 2.5]; // France
const DEFAULT_ZOOM = 5;
const POINT_ZOOM = 16;
const DEFAULT_CHOICES = 3;
const MAP_HINT = 'Cliquer sur la carte pour créer un lieu';

const pinIcon = (fill) => L.divIcon({
    className: 'riddle-pin',
    iconSize: [28, 36],
    iconAnchor: [14, 36],
    html: '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="36" viewBox="0 0 24 32">'
        + `<path d="M12 1C5.9 1 1 5.9 1 12c0 8.3 11 19 11 19s11-10.7 11-19C23 5.9 18.1 1 12 1z" fill="${fill}" stroke="#1f8f76" stroke-width="2"/>`
        + '<circle cx="12" cy="12" r="4.5" fill="#1f8f76"/></svg>',
});

const PIN = pinIcon('#f0d3b1'); // a Location that can be picked
const PIN_SELECTED = pinIcon('#2dc19f'); // the selected Location

// One riddle: shows the panels matching the selected type (and disables the hidden ones so
// they are not validated nor submitted), manages the QCM answers and the map of Locations.
export default class extends Controller {
    static targets = [
        'type', 'panel', 'statement',
        'choiceList', 'choice',
        'map', 'mapHint', 'location', 'radius',
    ];

    // The prototype of one QCM answer. Its index placeholder must be "__choice__"
    // (prototype_name option of the choices CollectionType), otherwise it would collide
    // with the "__name__" placeholder of the riddles prototype.
    static values = {
        choicePrototype: String,
        initialType: String,
        // POST endpoint creating a Location from a click on the map (see LocationController)
        createLocationUrl: String,
        createLocationToken: String,
    };

    connect() {
        this.choiceIndex = Date.now();
        this.relabelTypeOptions();

        if (this.initialTypeValue) {
            this.selectType(this.initialTypeValue);
            this.initialTypeValue = '';
        }

        this.sync();
    }

    disconnect() {
        this.map?.remove();
        this.map = null;
        this.markers = null;
        this.circle = null;
    }

    // ---------- Type ----------

    typeOf(label) {
        return TYPE_PATTERNS.find(([, pattern]) => pattern.test(label))[0];
    }

    relabelTypeOptions() {
        for (const option of this.typeTarget.options) {
            if (option.dataset.type) {
                continue;
            }
            const type = this.typeOf(option.textContent);
            option.dataset.type = type;
            option.textContent = TYPE_LABELS[type];
        }
    }

    currentType() {
        return this.typeTarget.selectedOptions[0]?.dataset.type ?? 'text';
    }

    selectType(type) {
        const option = [...this.typeTarget.options].find((candidate) => candidate.dataset.type === type);
        if (option) {
            this.typeTarget.value = option.value;
        }
    }

    sync() {
        const type = this.currentType();

        this.panelTargets.forEach((panel) => {
            const visible = panel.dataset.riddleTypes.split(' ').includes(type);
            panel.hidden = !visible;
            panel.querySelectorAll('input, select, textarea').forEach((field) => {
                field.disabled = !visible;
            });
        });

        if (this.hasStatementTarget) {
            this.statementTarget.placeholder = STATEMENT_PLACEHOLDERS[type];
        }

        if (type === 'qcm' && this.hasChoiceListTarget && this.choiceTargets.length === 0) {
            for (let i = 0; i < DEFAULT_CHOICES; i++) {
                this.addChoice();
            }
        }

        if (type === 'gps') {
            this.showMap();
        }
    }

    // ---------- QCM answers ----------

    addChoice() {
        if (!this.hasChoiceListTarget || !this.choicePrototypeValue) {
            return;
        }

        const html = this.choicePrototypeValue.replace(/__choice__/g, ++this.choiceIndex);
        this.choiceListTarget.insertAdjacentHTML('beforeend', html);
        this.renumberChoices();
    }

    removeChoice(event) {
        event.currentTarget.closest('[data-riddle-entry-target="choice"]').remove();
        this.renumberChoices();
    }

    // Only one correct answer: checking a circle unchecks the others
    markCorrect(event) {
        if (!event.target.checked) {
            return;
        }

        this.choiceListTarget.querySelectorAll('input[type="checkbox"]').forEach((box) => {
            if (box !== event.target) {
                box.checked = false;
            }
        });
    }

    renumberChoices() {
        this.choiceTargets.forEach((choice, position) => {
            const number = choice.querySelector('[data-choice-number]');
            if (number) {
                number.textContent = position + 1;
            }
        });
    }

    // ---------- Map of the Locations ----------

    showMap() {
        if (!this.hasMapTarget) {
            return;
        }

        if (!this.map) {
            this.initMap();
        }

        // Leaflet cannot measure a hidden container: recompute once the panel is visible
        requestAnimationFrame(() => {
            this.map?.invalidateSize();
            this.focusSelection(true);
        });
    }

    initMap() {
        // The map is locked to a single copy of the world: clicks always give a longitude in [-180, 180]
        this.map = L.map(this.mapTarget, {
            center: DEFAULT_CENTER,
            zoom: DEFAULT_ZOOM,
            minZoom: 2,
            maxBounds: [[-90, -180], [90, 180]],
            maxBoundsViscosity: 1,
            worldCopyJump: true,
        });

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            noWrap: true,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(this.map);

        // One pin per Location of the <select>
        this.markers = new Map();
        if (this.hasLocationTarget) {
            for (const option of this.locationTarget.options) {
                this.addMarker(option);
            }
        }

        // A click on an empty spot of the map creates a new Location there
        // wrap(): the map repeats horizontally, a click on another copy of the world
        // would otherwise give a longitude outside [-180, 180]
        this.map.on('click', (event) => this.askLabel(event.latlng.wrap()));

        this.refreshSelection();
    }

    addMarker(option) {
        const lat = this.readNumber(option.dataset.lat);
        const lng = this.readNumber(option.dataset.lng);
        if (!option.value || lat === null || lng === null || this.markers.has(option.value)) {
            return;
        }

        const name = option.textContent.trim();
        const marker = L.marker([lat, lng], { icon: PIN, title: name })
            .bindTooltip(name)
            .on('click', () => this.pick(option.value))
            .addTo(this.map);
        this.markers.set(option.value, marker);
    }

    // ---------- Creating a Location from the map ----------

    // Small popup (built with the DOM API, never with innerHTML) asking for the name of the place.
    // It is made of a <div>, not a <form>: the map lives inside the hunt <form>, and pressing Enter
    // must not submit it.
    askLabel(latlng) {
        if (!this.createLocationUrlValue) {
            return;
        }

        const box = document.createElement('div');
        box.className = 'location-popup';

        const title = document.createElement('strong');
        title.textContent = 'Nouveau lieu';

        const input = document.createElement('input');
        input.type = 'text';
        input.maxLength = 120;
        input.placeholder = 'Nom du lieu';
        input.className = 'form-control form-control-sm';
        input.setAttribute('aria-label', 'Nom du lieu');

        const error = document.createElement('div');
        error.className = 'location-popup-error';

        const create = document.createElement('button');
        create.type = 'button';
        create.className = 'btn btn-sm btn-chasse';
        create.textContent = 'Créer';

        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'btn btn-sm btn-chasse-outline';
        cancel.textContent = 'Annuler';

        const actions = document.createElement('div');
        actions.className = 'd-flex gap-2';
        actions.append(create, cancel);
        box.append(title, input, error, actions);

        const submit = async () => {
            const label = input.value.trim();
            if (!label) {
                error.textContent = 'Donnez un nom au lieu.';
                input.focus();

                return;
            }

            create.disabled = true;
            error.textContent = '';
            try {
                await this.createLocation(label, latlng);
            } catch (failure) {
                error.textContent = failure.message;
                create.disabled = false;
            }
        };

        create.addEventListener('click', submit);
        cancel.addEventListener('click', () => this.map.closePopup());
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                submit();
            }
        });
        L.DomEvent.disableClickPropagation(box);

        L.popup({ closeButton: false, minWidth: 200 }).setLatLng(latlng).setContent(box).openOn(this.map);
        setTimeout(() => input.focus(), 0);
    }

    async createLocation(label, latlng) {
        const round = (value) => Math.round(value * 1e6) / 1e6;

        let response;
        try {
            response = await fetch(this.createLocationUrlValue, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    label,
                    latitude: round(latlng.lat),
                    longitude: round(latlng.lng),
                    _token: this.createLocationTokenValue,
                }),
            });
        } catch {
            throw new Error('Serveur injoignable.');
        }

        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            //throw new Error(data.error || 'Création impossible.');
            throw new Error(data.error || `Création impossible (erreur serveur ${response.status}).`);
        }

        this.map.closePopup();

        // Every riddle of the page learns about the new Location (option + pin)...
        document.dispatchEvent(new CustomEvent('location:created', { detail: data }));
        // ...and this one selects it
        this.pick(String(data.id));
    }

    // Listens to "location:created" (data-action on the controller element, see _fields.html.twig)
    locationCreated(event) {
        if (!this.hasLocationTarget) {
            return;
        }

        const { id, label, latitude, longitude } = event.detail;
        const value = String(id);
        let option = [...this.locationTarget.options].find((candidate) => candidate.value === value);
        if (!option) {
            option = new Option(label, value);
            option.dataset.lat = latitude;
            option.dataset.lng = longitude;
            this.locationTarget.add(option);
        }

        if (this.map) {
            this.addMarker(option);
        }
    }

    // A pin was clicked: select the matching <option>
    pick(value) {
        this.locationTarget.value = value;
        this.locationTarget.dispatchEvent(new Event('change', { bubbles: true }));
    }

    // The <select> changed (by hand or through a pin)
    locationChanged() {
        if (!this.map) {
            return;
        }

        this.refreshSelection();
        this.focusSelection(false);
    }

    radiusChanged() {
        this.updateCircle();
    }

    selectedMarker() {
        return this.hasLocationTarget ? this.markers?.get(this.locationTarget.value) ?? null : null;
    }

    refreshSelection() {
        const selected = this.selectedMarker();
        this.markers?.forEach((marker) => marker.setIcon(marker === selected ? PIN_SELECTED : PIN));
        selected?.setZIndexOffset(1000);

        if (this.hasMapHintTarget) {
            this.mapHintTarget.hidden = selected !== null;
        }

        this.updateCircle();
    }

    // Center on the selected Location, otherwise on all the Locations
    focusSelection(initial) {
        if (!this.map) {
            return;
        }

        const selected = this.selectedMarker();
        if (selected) {
            this.map.setView(selected.getLatLng(), Math.max(this.map.getZoom(), POINT_ZOOM - 2));
        } else if (initial && this.markers?.size) {
            this.map.fitBounds(L.featureGroup([...this.markers.values()]).getBounds(), { padding: [30, 30], maxZoom: 14 });
        }
    }

    // The tolerance radius is drawn around the selected Location
    updateCircle() {
        const selected = this.selectedMarker();
        const radius = this.hasRadiusTarget ? this.readNumber(this.radiusTarget.value) : null;

        if (!selected || !radius || radius <= 0) {
            this.circle?.remove();
            this.circle = null;

            return;
        }

        if (this.circle) {
            this.circle.setLatLng(selected.getLatLng());
            this.circle.setRadius(radius);
        } else {
            this.circle = L.circle(selected.getLatLng(), {
                radius,
                color: '#1f8f76',
                weight: 2,
                fillColor: '#2dc19f',
                fillOpacity: 0.25,
            }).addTo(this.map);
        }
    }

    // Accepts "48.85" as well as "48,85"
    readNumber(value) {
        if (value === undefined || value === null || value === '') {
            return null;
        }

        const number = parseFloat(String(value).replace(',', '.'));

        return Number.isFinite(number) ? number : null;
    }
}
