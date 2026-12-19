document.addEventListener('DOMContentLoaded', () => {
    const method = document.getElementById('delivery_method');
    const addressField = document.getElementById('delivery-address-field');
    const address = document.getElementById('delivery_address');
    const latitudeInput = document.getElementById('delivery_latitude');
    const longitudeInput = document.getElementById('delivery_longitude');
    const mapContainer = document.getElementById('delivery-map');
    const status = document.getElementById('delivery-map-status');

    if (!method || !addressField || !address || !latitudeInput || !longitudeInput || !mapContainer || !status) {
        return;
    }

    if (!window.L) {
        status.textContent = 'The map could not load. Please enter your delivery address manually.';
        return;
    }

    let map;
    let marker;
    let lookupSequence = 0;
    let lastLookupAt = 0;

    const savedLatitude = Number(latitudeInput.value);
    const savedLongitude = Number(longitudeInput.value);
    const hasSavedPin = latitudeInput.value !== '' && longitudeInput.value !== ''
        && Number.isFinite(savedLatitude) && Number.isFinite(savedLongitude);
    const defaultLocation = [3.139, 101.6869];
    const summaryDock = document.querySelector('.mobile-summary-dock');
    let dockUpdateScheduled = false;

    function updateSummaryDock() {
        if (!summaryDock) {
            return;
        }

        const mapBounds = mapContainer.getBoundingClientRect();
        const dockBounds = summaryDock.getBoundingClientRect();
        const overlaps = window.matchMedia('(max-width: 650px)').matches
            && !addressField.hidden
            && mapBounds.width > 0
            && mapBounds.bottom > dockBounds.top
            && mapBounds.top < dockBounds.bottom;

        summaryDock.classList.toggle('mobile-summary-dock--map-overlap', overlaps);
    }

    function scheduleDockUpdate() {
        if (dockUpdateScheduled) {
            return;
        }

        dockUpdateScheduled = true;
        window.requestAnimationFrame(() => {
            dockUpdateScheduled = false;
            updateSummaryDock();
        });
    }

    window.addEventListener('scroll', scheduleDockUpdate, { passive: true });
    window.addEventListener('resize', scheduleDockUpdate);

    function reverseGeocode(latitude, longitude) {
        const sequence = ++lookupSequence;
        const wait = Math.max(0, 1000 - (Date.now() - lastLookupAt));

        status.textContent = 'Looking up the address near this pin…';

        window.setTimeout(async () => {
            if (sequence !== lookupSequence) {
                return;
            }

            lastLookupAt = Date.now();
            const query = new URLSearchParams({
                format: 'jsonv2',
                lat: latitude.toString(),
                lon: longitude.toString(),
                zoom: '18',
                addressdetails: '1',
            });

            try {
                const response = await fetch(`https://nominatim.openstreetmap.org/reverse?${query}`, {
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) {
                    throw new Error(`Address lookup returned HTTP ${response.status}`);
                }

                const result = await response.json();
                if (sequence !== lookupSequence) {
                    return;
                }

                if (result.display_name) {
                    address.value = result.display_name;
                    status.textContent = 'Address suggested from the pin. Please check or edit it before continuing.';
                } else {
                    status.textContent = 'No address was found for this pin. Please enter the address manually.';
                }
            } catch (error) {
                if (sequence === lookupSequence) {
                    console.error('OpenStreetMap address lookup failed.', error);
                    status.textContent = 'The address lookup failed. Please enter the address manually.';
                }
            }
        }, wait);
    }

    function setPin(location, lookupAddress = true) {
        if (marker) {
            marker.setLatLng(location);
        } else {
            marker = window.L.marker(location, { draggable: true }).addTo(map);
            marker.on('dragend', () => {
                const point = marker.getLatLng();
                setPin([point.lat, point.lng]);
            });
        }

        const [latitude, longitude] = location;
        latitudeInput.value = latitude.toFixed(7);
        longitudeInput.value = longitude.toFixed(7);
        if (lookupAddress) {
            reverseGeocode(latitude, longitude);
        }
    }

    function initializeMap() {
        if (map) {
            map.invalidateSize();
            return;
        }

        const initialLocation = hasSavedPin ? [savedLatitude, savedLongitude] : defaultLocation;
        map = window.L.map(mapContainer, { scrollWheelZoom: false })
            .setView(initialLocation, hasSavedPin ? 16 : 11);

        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>',
        }).addTo(map);
        status.textContent = 'Click or drag the pin to choose a delivery location.';

        if (hasSavedPin) {
            setPin(initialLocation, false);
            status.textContent = 'Saved pin loaded. You can move it or edit the address.';
        }

        map.on('click', (event) => {
            setPin([event.latlng.lat, event.latlng.lng]);
        });
        scheduleDockUpdate();
    }

    if (method.value === 'home') {
        initializeMap();
    }

    method.addEventListener('change', () => {
        if (method.value === 'home') {
            initializeMap();
        }
        scheduleDockUpdate();
    });

    scheduleDockUpdate();
});
