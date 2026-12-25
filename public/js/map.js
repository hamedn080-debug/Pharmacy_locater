'use strict';

/* A thin layer over Leaflet. If the library did not load (weak connection,
   blocked address) PharmaMap.create() returns null and the page goes on without it. */
const PharmaMap = {
    create(node, { lat, lng, zoom }) {
        if (!window.L) {
            node.replaceChildren(el('p.empty', {}, t('map_failed')));
            return null;
        }
        const map = L.map(node).setView([lat, lng], zoom);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(map);
        return map;
    },

    /** Pins that are far apart stay pins; crowded ones become one circle with a number. */
    layer(map) {
        const group = L.markerClusterGroup
            ? L.markerClusterGroup({
                maxClusterRadius: 45,
                showCoverageOnHover: false,
                iconCreateFunction: (c) => L.divIcon({ className: 'pin-box', html: el('span.pin.cluster', {}, String(c.getChildCount())), iconSize: null }),
            })
            : L.layerGroup();
        return group.addTo(map);
    },

    pin({ lat, lng, text, kind, title }) {
        return L.marker([lat, lng], {
            title, alt: title, keyboard: true,
            icon: L.divIcon({ className: 'pin-box', html: el('span.pin.' + kind, {}, text), iconSize: null }),
        });
    },
};
