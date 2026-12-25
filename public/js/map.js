'use strict';

/* A thin layer over Leaflet. If the library did not load (weak connection,
   blocked address) PharmaMap.create() returns null and the page goes on without it. */
const PharmaMap = {
    create(node, { lat, lng, zoom }) {
        if (!window.L) {
            node.replaceChildren(el('p.empty', {}, t('map_failed')));
            return null;
        }
        const map = L.map(node, { zoomControl: false }).setView([lat, lng], zoom);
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
                maxClusterRadius: 34,
                showCoverageOnHover: false,
                iconCreateFunction: (c) => L.divIcon({ className: 'pin-box', html: el('span.cluster', {}, String(c.getChildCount())), iconSize: [40, 40] }),
            })
            : L.layerGroup();
        return group.addTo(map);
    },

    /** kind: available, limited, ask, none, shut, plain, me (the colour is explained in app.css) */
    pin({ lat, lng, kind, title }) {
        return L.marker([lat, lng], {
            title, alt: title, keyboard: true,
            icon: L.divIcon({ className: 'pin-box', html: el('span.pin.' + kind, {}, icon('pin')), iconSize: [34, 44], iconAnchor: [17, 43] }),
        });
    },

    /** The glowing dot: here you are. */
    dot({ lat, lng }) {
        return L.marker([lat, lng], { title: t('you'), alt: t('you'), icon: L.divIcon({ className: 'pin-box', html: el('span.dot'), iconSize: [22, 22] }) });
    },

    /** A straight line, not a street route: a real route needs a paid or limited service. */
    line(from, to) {
        return L.polyline([[from.lat, from.lng], [to.lat, to.lng]], { color: '#ff7f6b', weight: 4, className: 'route', interactive: false });
    },
};
