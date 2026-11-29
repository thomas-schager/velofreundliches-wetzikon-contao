/*
 * velo_park_test's backend "Standort auf der Karte wählen" picker (see
 * src/Dca/VeloParkTestMapWidget.php). Loaded once via $GLOBALS['TL_JAVASCRIPT'] -- NOT embedded
 * as an inline <script> inside the field's own per-render HTML, on purpose:
 *
 * Contao 5's backend "Speichern" button (the one that stays on the edit view) submits and
 * re-renders the form WITHOUT a real page navigation -- the browser never re-parses a fresh
 * document, the existing one is updated in place. A <script> tag inserted that way (via
 * innerHTML/similar, rather than the browser's normal HTML parser) never executes, by a
 * long-standing universal DOM rule -- confirmed directly: after clicking Save, `typeof L` still
 * returned "object" (Leaflet itself, loaded once at the real initial page load, was still
 * there), yet the map stayed blank, because the field's OWN freshly re-rendered <script> block
 * (which would normally create the new Leaflet instance for the new map container) never ran.
 *
 * This file avoids that by being loaded exactly once, at the genuine initial page load, and
 * installing a MutationObserver that watches for `.vw-pt-map-field` elements appearing in the
 * DOM -- whether that's the first page load, or a Save re-render replacing the field's markup
 * with a fresh (script-less) copy afterwards. Either way, this observer (which, unlike an inline
 * <script>, keeps running for the page's whole lifetime) notices the new container and
 * initializes a map for it.
 */
(function () {
    var CARTO_API_KEY = 'cb1_2wxo_1_5095e615a6275239af744999'; // carto.com/basemaps/apikey

    function pinIcon() {
        var svg = '<svg viewBox="0 0 24 32" xmlns="http://www.w3.org/2000/svg">'
            + '<path d="M12 0C5.37 0 0 5.37 0 12c0 8.5 12 20 12 20S24 20.5 24 12C24 5.37 18.63 0 12 0z" fill="#dc3406"/>'
            + '<circle cx="12" cy="12" r="5" fill="rgba(255,255,255,0.35)"/>'
            + '</svg>';
        return L.divIcon({ html: '<div>' + svg + '</div>', iconSize: [24, 32], iconAnchor: [12, 32], popupAnchor: [0, -34], className: '' });
    }

    // Same Photon reverse-geocode call/parsing as the Backend admin's own
    // meldung_detail.html.twig (reverseGeocode()) -- &layer=house so a pin dropped a few metres
    // off a building still resolves to its housenumber instead of the nearest street centerline.
    function reverseGeocode(addressInput, lat, lng) {
        if (!addressInput) { return; }
        fetch('https://photon.komoot.io/reverse?lon=' + lng + '&lat=' + lat + '&lang=de&layer=house')
            .then(function (r) { return r.json(); })
            .then(function (data) {
                var feat = data.features && data.features[0];
                if (!feat) { return; }
                var p = feat.properties || {};
                var parts = [];
                var road = p.street || p.name || '';
                var hn = p.housenumber || '';
                var city = p.city || p.town || p.village || p.locality || '';
                if (road) { parts.push(road + (hn ? ' ' + hn : '')); }
                if (city) { parts.push(city); }
                var address = parts.length ? parts.join(', ') : (p.name || '');
                if (!address) { return; }
                addressInput.value = address;
                addressInput.dispatchEvent(new Event('input', { bubbles: true }));
            })
            .catch(function () { /* leave the existing Adresse value untouched */ });
    }

    function initField(root) {
        if (root.dataset.vwPtMapInit) { return; }
        root.dataset.vwPtMapInit = '1';

        var mapEl = root.querySelector('.vw-pt-map');
        var toggleEl = root.querySelector('.vw-pt-map-toggle');
        if (!mapEl || !toggleEl) { return; }

        var latInput = document.getElementById('ctrl_velo_pt_lat');
        var lngInput = document.getElementById('ctrl_velo_pt_lng');
        var addressInput = document.getElementById('ctrl_velo_pt_address');
        if (!latInput || !lngInput) { return; }

        var centerLat = parseFloat(mapEl.dataset.centerLat);
        var centerLng = parseFloat(mapEl.dataset.centerLng);
        var zoom = parseInt(mapEl.dataset.zoom, 10);
        var hasPoint = mapEl.dataset.hasPoint === '1';

        var map = L.map(mapEl, { center: [centerLat, centerLng], zoom: zoom });
        var LAYERS = {
            street: L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png?key=' + CARTO_API_KEY, { attribution: '&copy; OpenStreetMap contributors &copy; CARTO', subdomains: 'abcd', maxZoom: 19 }),
            satellite: L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { attribution: '&copy; Esri', maxZoom: 19 })
        };
        var current = 'street';
        LAYERS.street.addTo(map);
        L.control.zoom({ position: 'bottomright' }).addTo(map);

        // Belt-and-braces: re-measure if the container's size changes after creation (e.g. a
        // collapsed Contao legend being expanded) -- cheap, idempotent, safe to call repeatedly.
        if (typeof ResizeObserver !== 'undefined') {
            new ResizeObserver(function () { map.invalidateSize(); }).observe(mapEl);
        }

        L.DomEvent.disableClickPropagation(toggleEl);
        toggleEl.querySelectorAll('.vw-pt-map-toggle-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var name = btn.dataset.layer;
                if (name === current) { return; }
                map.removeLayer(LAYERS[current]);
                LAYERS[name].addTo(map);
                current = name;
                toggleEl.querySelectorAll('.vw-pt-map-toggle-btn').forEach(function (b) { b.classList.toggle('active', b === btn); });
            });
        });

        var marker = hasPoint ? L.marker([centerLat, centerLng], { draggable: true, icon: pinIcon() }).addTo(map) : null;

        function setFieldsFromLatLng(latlng) {
            latInput.value = latlng.lat.toFixed(6);
            lngInput.value = latlng.lng.toFixed(6);
            latInput.dispatchEvent(new Event('input', { bubbles: true }));
            lngInput.dispatchEvent(new Event('input', { bubbles: true }));
            reverseGeocode(addressInput, latlng.lat, latlng.lng);
        }

        function placeMarker(latlng) {
            if (!marker) {
                marker = L.marker(latlng, { draggable: true, icon: pinIcon() }).addTo(map);
                marker.on('dragend', function () { setFieldsFromLatLng(marker.getLatLng()); });
            } else {
                marker.setLatLng(latlng);
            }
            setFieldsFromLatLng(latlng);
        }

        map.on('click', function (e) { placeMarker(e.latlng); });
        if (marker) {
            marker.on('dragend', function () { setFieldsFromLatLng(marker.getLatLng()); });
        }

        // Manual edits to the two real coordinate fields move the pin back -- so pasting an
        // already-known coordinate still works exactly as before.
        function onFieldsChanged() {
            var lat = parseFloat(latInput.value);
            var lng = parseFloat(lngInput.value);
            if (isNaN(lat) || isNaN(lng)) { return; }
            var latlng = L.latLng(lat, lng);
            if (!marker) {
                marker = L.marker(latlng, { draggable: true, icon: pinIcon() }).addTo(map);
                marker.on('dragend', function () { setFieldsFromLatLng(marker.getLatLng()); });
            } else {
                marker.setLatLng(latlng);
            }
            map.setView(latlng, Math.max(map.getZoom(), 16));
            reverseGeocode(addressInput, lat, lng);
        }
        latInput.addEventListener('change', onFieldsChanged);
        lngInput.addEventListener('change', onFieldsChanged);
    }

    function scan(node) {
        if (node.nodeType !== 1) { return; }
        if (node.classList && node.classList.contains('vw-pt-map-field')) { initField(node); }
        if (node.querySelectorAll) {
            node.querySelectorAll('.vw-pt-map-field').forEach(initField);
        }
    }

    scan(document.documentElement);

    // Observing <html> rather than <body> on purpose: this script loads via TL_JAVASCRIPT,
    // which Contao emits in <head> -- <body> doesn't exist in the DOM yet at that point
    // (MutationObserver.observe() throws on a null target), but <html> always does, and
    // watching it with subtree:true still covers every element added anywhere under <body>
    // once that exists too.
    new MutationObserver(function (mutations) {
        mutations.forEach(function (m) {
            m.addedNodes.forEach(scan);
        });
    }).observe(document.documentElement, { childList: true, subtree: true });
})();
