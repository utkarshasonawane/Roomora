/**
 * ROOMORA - Maps Integration (Google Maps Platform + OpenStreetMap Fallback)
 * Supports:
 * 1) Multi-property map with yellow/black rent markers + info cards
 * 2) College/Campus pin & distance/directions link
 * 3) Owner location picker map (click to set lat/lng)
 */

window.RoomoraMapState = {
    instances: [],
    googleLoaded: false
};

function formatInrClient(num) {
    return '₹' + Number(num || 0).toLocaleString('en-IN');
}

/**
 * Initialize a multi-property discovery map.
 */
function renderRoomoraPropertyMap(containerId, properties, centerLat, centerLng, collegePin = null) {
    const el = document.getElementById(containerId);
    if (!el) return;

    const apiKey = window.ROOMORA_CONFIG?.googleMapsApiKey || '';
    if (apiKey !== '') {
        window.RoomoraMapState.instances.push({ type: 'discovery', containerId, properties, centerLat, centerLng, collegePin });
        if (window.google && window.google.maps) {
            mountGoogleDiscoveryMap(containerId, properties, centerLat, centerLng, collegePin);
        }
        return;
    }

    // Fallback to interactive Leaflet + OpenStreetMap so Map View works out of the box
    if (typeof L !== 'undefined') {
        const map = L.map(containerId).setView([centerLat, centerLng], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        const bounds = [];

        if (collegePin && collegePin.lat && collegePin.lng) {
            const collegeIcon = L.divIcon({
                className: 'roomora-college-pin',
                html: `<div style="background:#171717;color:#FACC15;border:2px solid #FACC15;padding:4px 9px;border-radius:999px;font-weight:700;font-size:11px;white-space:nowrap;box-shadow:0 4px 10px rgba(0,0,0,.3);">🎓 ${collegePin.name}</div>`,
                iconSize: [140, 28]
            });
            L.marker([collegePin.lat, collegePin.lng], { icon: collegeIcon }).addTo(map);
            bounds.push([collegePin.lat, collegePin.lng]);
        }

        properties.forEach((p) => {
            const lat = parseFloat(p.latitude);
            const lng = parseFloat(p.longitude);
            if (!lat || !lng) return;

            const icon = L.divIcon({
                className: 'roomora-price-pin',
                html: `<div style="background:#FACC15;color:#171717;border:2px solid #171717;padding:4px 9px;border-radius:999px;font-weight:800;font-size:12px;white-space:nowrap;box-shadow:0 4px 12px rgba(0,0,0,.25);">${formatInrClient(p.monthly_rent)}</div>`,
                iconSize: [78, 28]
            });

            const marker = L.marker([lat, lng], { icon }).addTo(map);
            const distText = p.distance_km !== undefined ? `<br><span style="color:#16A34A;font-weight:600;">${p.distance_km} km • ${p.travel_time}</span>` : '';
            marker.bindPopup(`
                <div style="min-width:200px;font-family:Inter,sans-serif;">
                    <strong style="font-size:14px;">${escapeHtml(p.title)}</strong><br>
                    <span style="color:#737373;font-size:12px;">${escapeHtml(p.locality)}, ${escapeHtml(p.city)}</span><br>
                    <span style="background:#FACC15;padding:2px 6px;border-radius:4px;font-weight:700;font-size:13px;display:inline-block;margin-top:4px;">${formatInrClient(p.monthly_rent)}/mo</span>
                    ${distText}
                    <div style="margin-top:8px;">
                        <a href="property.php?id=${p.id}" style="background:#171717;color:#FACC15;padding:5px 10px;border-radius:6px;font-size:12px;font-weight:700;display:inline-block;text-decoration:none;">View Stay &rarr;</a>
                    </div>
                </div>
            `);
            bounds.push([lat, lng]);
        });

        if (bounds.length > 1) {
            map.fitBounds(bounds, { padding: [35, 35] });
        }
    } else {
        el.innerHTML = `<div style="padding:32px;text-align:center;">Interactive map unavailable offline. Add Google Maps API key in <code>config/config.php</code>.</div>`;
    }
}

function mountGoogleDiscoveryMap(containerId, properties, centerLat, centerLng, collegePin) {
    const el = document.getElementById(containerId);
    if (!el || !window.google) return;

    const map = new google.maps.Map(el, {
        center: { lat: Number(centerLat), lng: Number(centerLng) },
        zoom: 12,
        mapTypeControl: false,
        streetViewControl: false
    });

    const infoWindow = new google.maps.InfoWindow();
    const bounds = new google.maps.LatLngBounds();

    if (collegePin && collegePin.lat && collegePin.lng) {
        const cPos = { lat: Number(collegePin.lat), lng: Number(collegePin.lng) };
        new google.maps.Marker({
            position: cPos,
            map,
            title: collegePin.name,
            label: { text: 'C', color: '#FACC15', fontWeight: 'bold' },
            icon: {
                path: google.maps.SymbolPath.CIRCLE,
                scale: 12,
                fillColor: '#171717',
                fillOpacity: 1,
                strokeColor: '#FACC15',
                strokeWeight: 3
            }
        });
        bounds.extend(cPos);
    }

    properties.forEach((p) => {
        const lat = parseFloat(p.latitude);
        const lng = parseFloat(p.longitude);
        if (!lat || !lng) return;

        const pos = { lat, lng };
        const marker = new google.maps.Marker({
            position: pos,
            map,
            title: p.title,
            label: {
                text: formatInrClient(p.monthly_rent),
                color: '#171717',
                fontWeight: 'bold',
                fontSize: '11px'
            },
            icon: {
                path: google.maps.SymbolPath.BACKWARD_CLOSED_ARROW,
                scale: 6,
                fillColor: '#FACC15',
                fillOpacity: 1,
                strokeColor: '#171717',
                strokeWeight: 2
            }
        });

        marker.addListener('click', () => {
            infoWindow.setContent(`
                <div style="min-width:210px;font-family:Inter,sans-serif;color:#171717;">
                    <strong>${escapeHtml(p.title)}</strong><br>
                    <span style="color:#737373;font-size:12px;">${escapeHtml(p.locality)}, ${escapeHtml(p.city)}</span><br>
                    <strong style="background:#FACC15;padding:2px 6px;border-radius:4px;display:inline-block;margin:6px 0;">${formatInrClient(p.monthly_rent)}/mo</strong><br>
                    <a href="property.php?id=${p.id}" style="background:#171717;color:#FACC15;padding:5px 10px;border-radius:6px;text-decoration:none;font-size:12px;font-weight:700;display:inline-block;">View Details &rarr;</a>
                </div>
            `);
            infoWindow.open(map, marker);
        });

        bounds.extend(pos);
    });

    if (properties.length > 0) {
        map.fitBounds(bounds);
    }
}

/**
 * Initialize a coordinate picker map for Add/Edit Property forms.
 */
function renderRoomoraPickerMap(containerId, latInputId, lngInputId, initLat, initLng) {
    const el = document.getElementById(containerId);
    const latInput = document.getElementById(latInputId);
    const lngInput = document.getElementById(lngInputId);
    if (!el || !latInput || !lngInput) return;

    const apiKey = window.ROOMORA_CONFIG?.googleMapsApiKey || '';
    if (apiKey !== '') {
        window.RoomoraMapState.instances.push({ type: 'picker', containerId, latInputId, lngInputId, initLat, initLng });
        if (window.google && window.google.maps) {
            mountGooglePickerMap(containerId, latInputId, lngInputId, initLat, initLng);
        }
        return;
    }

    if (typeof L !== 'undefined') {
        const map = L.map(containerId).setView([initLat, initLng], 14);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        const marker = L.marker([initLat, initLng], { draggable: true }).addTo(map);
        const updateInputs = (latlng) => {
            latInput.value = latlng.lat.toFixed(6);
            lngInput.value = latlng.lng.toFixed(6);
        };
        marker.on('dragend', () => updateInputs(marker.getLatLng()));
        map.on('click', (e) => {
            marker.setLatLng(e.latlng);
            updateInputs(e.latlng);
        });
    }
}

function mountGooglePickerMap(containerId, latInputId, lngInputId, initLat, initLng) {
    const el = document.getElementById(containerId);
    const latInput = document.getElementById(latInputId);
    const lngInput = document.getElementById(lngInputId);
    if (!el || !window.google) return;

    const pos = { lat: Number(initLat), lng: Number(initLng) };
    const map = new google.maps.Map(el, { center: pos, zoom: 14 });
    const marker = new google.maps.Marker({ position: pos, map, draggable: true });

    const sync = (ll) => {
        latInput.value = ll.lat().toFixed(6);
        lngInput.value = ll.lng().toFixed(6);
    };
    marker.addListener('dragend', (e) => sync(e.latLng));
    map.addListener('click', (e) => {
        marker.setPosition(e.latLng);
        sync(e.latLng);
    });
}

window.initRoomoraGoogleMaps = function () {
    window.RoomoraMapState.googleLoaded = true;
    window.RoomoraMapState.instances.forEach((inst) => {
        if (inst.type === 'discovery') {
            mountGoogleDiscoveryMap(inst.containerId, inst.properties, inst.centerLat, inst.centerLng, inst.collegePin);
        } else if (inst.type === 'picker') {
            mountGooglePickerMap(inst.containerId, inst.latInputId, inst.lngInputId, inst.initLat, inst.initLng);
        }
    });
};

function escapeHtml(str) {
    return String(str || '').replace(/[&<>"']/g, (m) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
}
