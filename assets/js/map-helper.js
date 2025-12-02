/**
 * OSRH Map Helper - Leaflet.js Integration
 * Provides interactive map functionality for coordinate selection and display
 */

// Default center (you can change this to your city's coordinates)
const DEFAULT_CENTER = [35.15, 33.35]; // Example: Cyprus
const DEFAULT_ZOOM = 13;

/**
 * Initialize a map picker for selecting coordinates
 * @param {string} mapId - ID of the map container element
 * @param {string} latInputId - ID of latitude input field
 * @param {string} lonInputId - ID of longitude input field
 * @param {object} options - Additional options (initialLat, initialLon, markerColor)
 */
function initMapPicker(mapId, latInputId, lonInputId, options = {}) {
    const initialLat = options.initialLat || DEFAULT_CENTER[0];
    const initialLon = options.initialLon || DEFAULT_CENTER[1];
    const markerColor = options.markerColor || 'blue';
    const markerIcon = options.markerIcon || '📍';
    
    // Create map
    const map = L.map(mapId).setView([initialLat, initialLon], DEFAULT_ZOOM);
    
    // Add OpenStreetMap tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);
    
    // Create custom marker icon
    const customIcon = L.divIcon({
        className: 'custom-map-marker',
        html: `<div style="font-size: 2rem; text-align: center;">${markerIcon}</div>`,
        iconSize: [40, 40],
        iconAnchor: [20, 40]
    });
    
    // Add marker
    let marker = L.marker([initialLat, initialLon], {
        draggable: true,
        icon: customIcon
    }).addTo(map);
    
    // Update inputs when marker is dragged
    marker.on('dragend', function(e) {
        const position = marker.getLatLng();
        updateCoordinateInputs(latInputId, lonInputId, position.lat, position.lng);
    });
    
    // Add marker on map click
    map.on('click', function(e) {
        marker.setLatLng(e.latlng);
        updateCoordinateInputs(latInputId, lonInputId, e.latlng.lat, e.latlng.lng);
    });
    
    // Update marker when inputs change
    const latInput = document.getElementById(latInputId);
    const lonInput = document.getElementById(lonInputId);
    
    if (latInput && lonInput) {
        const updateMarkerFromInputs = () => {
            const lat = parseFloat(latInput.value);
            const lon = parseFloat(lonInput.value);
            if (!isNaN(lat) && !isNaN(lon)) {
                marker.setLatLng([lat, lon]);
                map.setView([lat, lon], DEFAULT_ZOOM);
            }
        };
        
        latInput.addEventListener('change', updateMarkerFromInputs);
        lonInput.addEventListener('change', updateMarkerFromInputs);
    }
    
    // Add "Detect My Location" button
    if (options.showLocationButton !== false) {
        addDetectLocationButton(map, marker, latInputId, lonInputId);
    }
    
    // Add search control
    addSearchControl(map, marker, latInputId, lonInputId);
    
    // Add fullscreen button
    addFullscreenButton(map, mapId, options.fullscreenLabel || 'Map View');
    
    return { map, marker };
}

/**
 * Initialize a display-only map showing a location
 * @param {string} mapId - ID of the map container element
 * @param {number} lat - Latitude
 * @param {number} lon - Longitude
 * @param {object} options - Additional options
 */
function initDisplayMap(mapId, lat, lon, options = {}) {
    const markerIcon = options.markerIcon || '📍';
    const popupText = options.popupText || '';
    
    const map = L.map(mapId).setView([lat, lon], options.zoom || 14);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);
    
    const customIcon = L.divIcon({
        className: 'custom-map-marker',
        html: `<div style="font-size: 2rem; text-align: center;">${markerIcon}</div>`,
        iconSize: [40, 40],
        iconAnchor: [20, 40]
    });
    
    const marker = L.marker([lat, lon], { icon: customIcon }).addTo(map);
    
    if (popupText) {
        marker.bindPopup(popupText).openPopup();
    }
    
    // Add search control (read-only, just for viewing)
    addSearchControl(map, null, null, null, true);
    
    // Add fullscreen button
    addFullscreenButton(map, mapId, options.fullscreenLabel || 'Location View');
    
    return { map, marker };
}

/**
 * Initialize a route map showing pickup, dropoff, and optional waypoints
 * @param {string} mapId - ID of the map container element
 * @param {object} locations - Object containing pickup, dropoff, and optional waypoints
 */
function initRouteMap(mapId, locations) {
    const { pickup, dropoff, waypoints = [] } = locations;
    
    // Calculate bounds to fit all points
    const allPoints = [pickup, dropoff, ...waypoints.filter(w => w.lat && w.lon)];
    const bounds = L.latLngBounds(allPoints.map(p => [p.lat, p.lon]));
    
    const map = L.map(mapId).fitBounds(bounds, { padding: [50, 50] });
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);
    
    // Add pickup marker
    const pickupIcon = L.divIcon({
        className: 'custom-map-marker',
        html: '<div style="font-size: 2rem; text-align: center;">🟢</div>',
        iconSize: [40, 40],
        iconAnchor: [20, 40]
    });
    L.marker([pickup.lat, pickup.lon], { icon: pickupIcon })
        .addTo(map)
        .bindPopup(`<b>Pickup</b><br>${pickup.label || ''}`);
    
    // Add waypoint markers
    waypoints.forEach((waypoint, index) => {
        if (waypoint.lat && waypoint.lon) {
            const waypointIcon = L.divIcon({
                className: 'custom-map-marker',
                html: `<div style="font-size: 1.5rem; text-align: center; background: white; border-radius: 50%; width: 30px; height: 30px; line-height: 30px; border: 2px solid #3b82f6;">${index + 1}</div>`,
                iconSize: [30, 30],
                iconAnchor: [15, 30]
            });
            L.marker([waypoint.lat, waypoint.lon], { icon: waypointIcon })
                .addTo(map)
                .bindPopup(`<b>Stop ${index + 1}</b><br>${waypoint.label || ''}`);
        }
    });
    
    // Add dropoff marker
    const dropoffIcon = L.divIcon({
        className: 'custom-map-marker',
        html: '<div style="font-size: 2rem; text-align: center;">🔴</div>',
        iconSize: [40, 40],
        iconAnchor: [20, 40]
    });
    L.marker([dropoff.lat, dropoff.lon], { icon: dropoffIcon })
        .addTo(map)
        .bindPopup(`<b>Dropoff</b><br>${dropoff.label || ''}`);
    
    // Draw route line
    const routePoints = allPoints.map(p => [p.lat, p.lon]);
    L.polyline(routePoints, {
        color: '#3b82f6',
        weight: 4,
        opacity: 0.7,
        dashArray: '10, 10'
    }).addTo(map);
    
    // Add search control for route maps
    addSearchControl(map, null, null, null, true);
    
    // Add fullscreen button
    addFullscreenButton(map, mapId, 'Route Map');
    
    return map;
}

/**
 * Add detect location button to map
 * @param {object} map - Leaflet map instance
 * @param {object} marker - Marker to update
 * @param {string} latInputId - Latitude input ID
 * @param {string} lonInputId - Longitude input ID
 */
function addDetectLocationButton(map, marker, latInputId, lonInputId) {
    const locationButton = L.control({position: 'topleft'});
    
    locationButton.onAdd = function() {
        const container = L.DomUtil.create('div', 'leaflet-bar leaflet-control');
        
        const button = L.DomUtil.create('a', 'detect-location-btn', container);
        button.href = '#';
        button.title = 'Detect my location';
        button.innerHTML = '📍';
        button.style.width = '34px';
        button.style.height = '34px';
        button.style.lineHeight = '34px';
        button.style.textAlign = 'center';
        button.style.fontSize = '20px';
        button.style.display = 'block';
        button.style.textDecoration = 'none';
        button.style.position = 'relative';
        
        // Prevent map interactions
        L.DomEvent.disableClickPropagation(container);
        
        button.onclick = function(e) {
            e.preventDefault();
            detectUserLocation(map, marker, latInputId, lonInputId, button);
        };
        
        return container;
    };
    
    locationButton.addTo(map);
}

/**
 * Detect user's current location using browser geolocation
 * @param {object} map - Leaflet map instance
 * @param {object} marker - Marker to update
 * @param {string} latInputId - Latitude input ID
 * @param {string} lonInputId - Longitude input ID
 * @param {HTMLElement} button - Button element for visual feedback
 */
function detectUserLocation(map, marker, latInputId, lonInputId, button) {
    // Check if geolocation is supported
    if (!navigator.geolocation) {
        showLocationNotification('Geolocation is not supported by your browser', 'error');
        return;
    }
    
    // Show loading state
    const originalHTML = button.innerHTML;
    button.innerHTML = '🔄';
    button.style.animation = 'spin 1s linear infinite';
    button.style.pointerEvents = 'none';
    
    showLocationNotification('Detecting your location...', 'info');
    
    // Get current position with high accuracy
    navigator.geolocation.getCurrentPosition(
        function(position) {
            // Success
            const lat = position.coords.latitude;
            const lon = position.coords.longitude;
            const accuracy = position.coords.accuracy;
            
            // Update marker and map
            if (marker) {
                marker.setLatLng([lat, lon]);
                map.setView([lat, lon], 16);
                
                // Update input fields
                if (latInputId && lonInputId) {
                    updateCoordinateInputs(latInputId, lonInputId, lat, lon);
                }
                
                // Add accuracy circle
                const accuracyCircle = L.circle([lat, lon], {
                    radius: accuracy,
                    color: '#3b82f6',
                    fillColor: '#3b82f6',
                    fillOpacity: 0.1,
                    weight: 2,
                    dashArray: '5, 5'
                }).addTo(map);
                
                // Remove accuracy circle after 3 seconds
                setTimeout(() => {
                    map.removeLayer(accuracyCircle);
                }, 3000);
                
                // Show popup with location info
                marker.bindPopup(`
                    <div style="text-align: center;">
                        <div style="font-size: 1.5rem; margin-bottom: 5px;">📍</div>
                        <b>Your Location</b><br>
                        <span style="font-size: 12px; color: #666;">
                            Accuracy: ±${Math.round(accuracy)}m
                        </span>
                    </div>
                `).openPopup();
            }
            
            // Reset button
            button.innerHTML = originalHTML;
            button.style.animation = '';
            button.style.pointerEvents = '';
            
            showLocationNotification('✓ Location detected successfully!', 'success');
            
            // Reverse geocode to get address
            reverseGeocode(lat, lon, marker);
        },
        function(error) {
            // Error handling
            button.innerHTML = originalHTML;
            button.style.animation = '';
            button.style.pointerEvents = '';
            
            let errorMessage = 'Unable to detect location';
            
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    errorMessage = 'Location permission denied. Please enable location access in your browser settings.';
                    break;
                case error.POSITION_UNAVAILABLE:
                    errorMessage = 'Location information unavailable. Please try again.';
                    break;
                case error.TIMEOUT:
                    errorMessage = 'Location request timed out. Please try again.';
                    break;
            }
            
            showLocationNotification(errorMessage, 'error');
        },
        {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0
        }
    );
}

/**
 * Reverse geocode coordinates to get address
 * @param {number} lat - Latitude
 * @param {number} lon - Longitude
 * @param {object} marker - Marker to update with address
 */
function reverseGeocode(lat, lon, marker) {
    const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lon}&zoom=18&addressdetails=1`;
    
    fetch(url, {
        headers: {
            'User-Agent': 'OSRH-RideHailing-App'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.display_name && marker) {
            marker.bindPopup(`
                <div>
                    <div style="font-size: 1.5rem; text-align: center; margin-bottom: 5px;">📍</div>
                    <b>Your Location</b><br>
                    <span style="font-size: 13px; color: #333; line-height: 1.4;">
                        ${data.display_name}
                    </span>
                </div>
            `).openPopup();
        }
    })
    .catch(error => {
        console.log('Reverse geocoding failed:', error);
    });
}

/**
 * Show location notification
 * @param {string} message - Notification message
 * @param {string} type - Notification type (info, success, error)
 */
function showLocationNotification(message, type = 'info') {
    // Remove existing notification
    const existing = document.getElementById('locationNotification');
    if (existing) {
        existing.remove();
    }
    
    // Create notification
    const notification = document.createElement('div');
    notification.id = 'locationNotification';
    notification.style.position = 'fixed';
    notification.style.top = '20px';
    notification.style.left = '50%';
    notification.style.transform = 'translateX(-50%)';
    notification.style.zIndex = '10001';
    notification.style.padding = '12px 24px';
    notification.style.borderRadius = '8px';
    notification.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
    notification.style.fontWeight = '500';
    notification.style.fontSize = '14px';
    notification.style.maxWidth = '400px';
    notification.style.animation = 'slideDown 0.3s ease';
    
    // Set colors based on type
    const colors = {
        info: { bg: '#eff6ff', text: '#1e40af', border: '#3b82f6' },
        success: { bg: '#f0fdf4', text: '#166534', border: '#10b981' },
        error: { bg: '#fef2f2', text: '#991b1b', border: '#ef4444' }
    };
    
    const color = colors[type] || colors.info;
    notification.style.background = color.bg;
    notification.style.color = color.text;
    notification.style.border = `2px solid ${color.border}`;
    
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Auto-remove after 3 seconds
    setTimeout(() => {
        notification.style.animation = 'fadeOut 0.3s ease';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 300);
    }, 3000);
}

/**
 * Add search control to map for geocoding addresses
 * @param {object} map - Leaflet map instance
 * @param {object} marker - Marker to update (null for display-only maps)
 * @param {string} latInputId - Latitude input ID (null for display-only)
 * @param {string} lonInputId - Longitude input ID (null for display-only)
 * @param {boolean} viewOnly - If true, only pan to location without updating marker
 */
function addSearchControl(map, marker, latInputId, lonInputId, viewOnly = false) {
    const searchControl = L.control({position: 'topright'});
    
    searchControl.onAdd = function() {
        const container = L.DomUtil.create('div', 'leaflet-bar leaflet-control leaflet-control-custom');
        container.style.background = 'white';
        container.style.padding = '5px';
        container.style.borderRadius = '4px';
        container.style.boxShadow = '0 2px 4px rgba(0,0,0,0.2)';
        
        const searchBox = L.DomUtil.create('input', '', container);
        searchBox.type = 'text';
        searchBox.placeholder = '🔍 Search address...';
        searchBox.style.width = '200px';
        searchBox.style.padding = '5px 10px';
        searchBox.style.border = '1px solid #ddd';
        searchBox.style.borderRadius = '4px';
        searchBox.style.fontSize = '14px';
        
        const resultsDiv = L.DomUtil.create('div', 'search-results', container);
        resultsDiv.style.display = 'none';
        resultsDiv.style.position = 'absolute';
        resultsDiv.style.top = '40px';
        resultsDiv.style.left = '0';
        resultsDiv.style.right = '0';
        resultsDiv.style.background = 'white';
        resultsDiv.style.border = '1px solid #ddd';
        resultsDiv.style.borderRadius = '4px';
        resultsDiv.style.maxHeight = '300px';
        resultsDiv.style.overflowY = 'auto';
        resultsDiv.style.zIndex = '1000';
        resultsDiv.style.boxShadow = '0 4px 6px rgba(0,0,0,0.1)';
        
        let searchTimeout;
        
        // Prevent map interactions when using search box
        L.DomEvent.disableClickPropagation(container);
        L.DomEvent.disableScrollPropagation(container);
        
        searchBox.addEventListener('input', function(e) {
            clearTimeout(searchTimeout);
            const query = e.target.value.trim();
            
            if (query.length < 2) {
                resultsDiv.style.display = 'none';
                return;
            }
            
            // Show loading state immediately
            resultsDiv.innerHTML = '<div style="padding: 10px; text-align: center; color: #666;"><span style="display: inline-block; animation: spin 1s linear infinite;">🔄</span> Searching...</div>';
            resultsDiv.style.display = 'block';
            
            // Reduced timeout for faster suggestions (300ms instead of 500ms)
            searchTimeout = setTimeout(() => {
                searchAddressAutocomplete(query, resultsDiv, map, marker, latInputId, lonInputId, viewOnly);
            }, 300);
        });
        
        searchBox.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const query = e.target.value.trim();
                if (query.length >= 3) {
                    searchAddress(query, resultsDiv, map, marker, latInputId, lonInputId, viewOnly);
                }
            }
        });
        
        return container;
    };
    
    searchControl.addTo(map);
}

/**
 * Search for address with autocomplete using Nominatim geocoding
 * @param {string} query - Search query
 * @param {HTMLElement} resultsDiv - Results container
 * @param {object} map - Leaflet map instance
 * @param {object} marker - Marker to update
 * @param {string} latInputId - Latitude input ID
 * @param {string} lonInputId - Longitude input ID
 * @param {boolean} viewOnly - If true, only pan without updating marker
 */
function searchAddressAutocomplete(query, resultsDiv, map, marker, latInputId, lonInputId, viewOnly) {
    // Use Nominatim autocomplete API with addressdetails for better results
    const url = `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}&limit=8&addressdetails=1`;
    
    fetch(url, {
        headers: {
            'User-Agent': 'OSRH-RideHailing-App'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.length === 0) {
            resultsDiv.innerHTML = `
                <div style="padding: 15px; text-align: center; color: #666;">
                    <div style="font-size: 2rem; margin-bottom: 5px;">🔍</div>
                    <div>No results found</div>
                    <div style="font-size: 12px; margin-top: 5px; color: #999;">Try a different search term</div>
                </div>
            `;
            return;
        }
        
        resultsDiv.innerHTML = '';
        
        data.forEach((result, index) => {
            const resultItem = document.createElement('div');
            resultItem.style.padding = '12px 15px';
            resultItem.style.cursor = 'pointer';
            resultItem.style.borderBottom = index < data.length - 1 ? '1px solid #eee' : 'none';
            resultItem.style.transition = 'all 0.2s';
            
            // Get icon based on type
            const typeIcon = getLocationIcon(result.type, result.class);
            
            // Format address parts
            const mainName = result.display_name.split(',')[0];
            const addressParts = result.display_name.split(',').slice(1).join(',').trim();
            
            resultItem.innerHTML = `
                <div style="display: flex; align-items: start; gap: 10px;">
                    <div style="font-size: 1.5rem; flex-shrink: 0;">${typeIcon}</div>
                    <div style="flex: 1; min-width: 0;">
                        <div style="font-weight: 600; color: #1f2937; margin-bottom: 3px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${mainName}</div>
                        <div style="font-size: 12px; color: #6b7280; line-height: 1.4;">${addressParts}</div>
                        ${result.address ? `<div style="font-size: 11px; color: #9ca3af; margin-top: 2px;">${formatAddressType(result)}</div>` : ''}
                    </div>
                </div>
            `;
            
            resultItem.addEventListener('mouseenter', function() {
                this.style.background = '#eff6ff';
                this.style.transform = 'translateX(3px)';
            });
            
            resultItem.addEventListener('mouseleave', function() {
                this.style.background = 'white';
                this.style.transform = 'translateX(0)';
            });
            
            resultItem.addEventListener('click', function() {
                const lat = parseFloat(result.lat);
                const lon = parseFloat(result.lon);
                
                // Pan map to location
                map.setView([lat, lon], 16);
                
                if (!viewOnly && marker) {
                    // Update marker position
                    marker.setLatLng([lat, lon]);
                    
                    // Update input fields if provided
                    if (latInputId && lonInputId) {
                        updateCoordinateInputs(latInputId, lonInputId, lat, lon);
                    }
                    
                    // Show popup with address
                    marker.bindPopup(`<b>${result.display_name.split(',')[0]}</b><br>${result.display_name}`).openPopup();
                } else {
                    // For view-only maps, add a temporary marker
                    const tempMarkerIcon = L.divIcon({
                        className: 'custom-map-marker',
                        html: '<div style="font-size: 2rem; text-align: center; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));">📍</div>',
                        iconSize: [40, 40],
                        iconAnchor: [20, 40]
                    });
                    
                    L.marker([lat, lon], { icon: tempMarkerIcon })
                        .addTo(map)
                        .bindPopup(`<b>${result.display_name.split(',')[0]}</b><br>${result.display_name}`)
                        .openPopup();
                }
                
                // Hide results
                resultsDiv.style.display = 'none';
            });
            
            resultsDiv.appendChild(resultItem);
        });
    })
    .catch(error => {
        console.error('Geocoding error:', error);
        resultsDiv.innerHTML = `
            <div style="padding: 15px; text-align: center; color: #ef4444;">
                <div style="font-size: 2rem; margin-bottom: 5px;">⚠️</div>
                <div style="font-weight: 500;">Search failed</div>
                <div style="font-size: 12px; margin-top: 5px;">Please check your connection and try again</div>
            </div>
        `;
    });
}

/**
 * Get appropriate icon for location type
 * @param {string} type - Location type
 * @param {string} locationClass - Location class
 * @returns {string} Emoji icon
 */
function getLocationIcon(type, locationClass) {
    const iconMap = {
        // Buildings
        'house': '🏠',
        'building': '🏢',
        'residential': '🏘️',
        'apartments': '🏢',
        'hotel': '🏨',
        'hospital': '🏥',
        'school': '🏫',
        'university': '🎓',
        
        // Transportation
        'airport': '✈️',
        'aerodrome': '✈️',
        'station': '🚉',
        'bus_stop': '🚌',
        'parking': '🅿️',
        
        // Places
        'city': '🏙️',
        'town': '🏘️',
        'village': '🏡',
        'suburb': '🏘️',
        'neighbourhood': '🏘️',
        'quarter': '🏘️',
        
        // Roads
        'road': '🛣️',
        'street': '🛣️',
        'highway': '🛣️',
        'motorway': '🛣️',
        'path': '🚶',
        
        // Amenities
        'restaurant': '🍽️',
        'cafe': '☕',
        'bar': '🍺',
        'shop': '🏪',
        'supermarket': '🛒',
        'mall': '🏬',
        'bank': '🏦',
        'atm': '🏧',
        'pharmacy': '💊',
        'fuel': '⛽',
        
        // Leisure
        'park': '🌳',
        'garden': '🌺',
        'playground': '🎪',
        'stadium': '🏟️',
        'cinema': '🎬',
        'theatre': '🎭',
        'museum': '🏛️',
        
        // Natural
        'water': '💧',
        'river': '🌊',
        'lake': '🏞️',
        'beach': '🏖️',
        'mountain': '⛰️',
        'forest': '🌲',
        
        // Default
        'default': '📍'
    };
    
    // Check type first, then class
    return iconMap[type] || iconMap[locationClass] || iconMap['default'];
}

/**
 * Format address type for display
 * @param {object} result - Geocoding result
 * @returns {string} Formatted type string
 */
function formatAddressType(result) {
    if (!result.address) return '';
    
    const addr = result.address;
    const parts = [];
    
    if (addr.road) parts.push(addr.road);
    if (addr.suburb || addr.neighbourhood) parts.push(addr.suburb || addr.neighbourhood);
    if (addr.city || addr.town || addr.village) parts.push(addr.city || addr.town || addr.village);
    if (addr.country) parts.push(addr.country);
    
    return parts.slice(0, 2).join(' • ');
}

/**
 * Add fullscreen button to any map
 * @param {object} map - Leaflet map instance
 * @param {string} mapId - ID of the map container
 * @param {string} label - Label for the fullscreen modal
 */
function addFullscreenButton(map, mapId, label = 'Map') {
    const fullscreenButton = L.control({position: 'topleft'});
    fullscreenButton.onAdd = function() {
        const div = L.DomUtil.create('div', 'leaflet-bar leaflet-control');
        div.innerHTML = '<a href="#" title="Fullscreen" style="width: 30px; height: 30px; line-height: 30px; text-align: center; font-size: 18px; font-weight: bold;">⛶</a>';
        div.onclick = function(e) {
            e.preventDefault();
            openFullscreenMap(mapId, label);
        };
        return div;
    };
    fullscreenButton.addTo(map);
}

/**
 * Open map in fullscreen modal
 * @param {string} originalMapId - ID of the original map container
 * @param {string} label - Label for the modal
 */
function openFullscreenMap(originalMapId, label) {
    // Get the original map container
    const originalContainer = document.getElementById(originalMapId);
    if (!originalContainer) return;
    
    // Clone the map container's HTML
    const mapHTML = originalContainer.innerHTML;
    
    // Create fullscreen modal
    const modalHTML = `
        <div id="fullscreenMapModal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.95); z-index: 10000; display: flex; flex-direction: column;">
            <div style="background: white; padding: 1rem; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.2);">
                <h3 style="margin: 0; font-size: 1.5rem; font-weight: 600; color: #1f2937;">📍 ${label}</h3>
                <button onclick="closeFullscreenMap()" style="background: #ef4444; color: white; border: none; font-size: 1rem; cursor: pointer; padding: 0.5rem 1rem; border-radius: 0.5rem; font-weight: 500;">✕ Close</button>
            </div>
            <div style="flex: 1; position: relative;">
                <div id="fullscreenMapContainer" style="width: 100%; height: 100%;"></div>
            </div>
        </div>
    `;
    
    // Add modal to page
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    // Get the original map's Leaflet instance
    const originalMapContainer = document.getElementById(originalMapId);
    let originalMap = null;
    
    // Try to find the Leaflet map instance
    if (originalMapContainer._leaflet_id) {
        originalMap = originalMapContainer._leaflet_map || L.map._leaflet_map;
    }
    
    // Initialize new fullscreen map
    setTimeout(() => {
        const fullscreenMap = L.map('fullscreenMapContainer');
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(fullscreenMap);
        
        // Copy all layers from original map if available
        if (originalMap) {
            const center = originalMap.getCenter();
            const zoom = originalMap.getZoom();
            fullscreenMap.setView(center, zoom);
            
            // Copy markers and other layers
            originalMap.eachLayer(function(layer) {
                if (layer instanceof L.Marker) {
                    const newMarker = L.marker(layer.getLatLng(), {
                        icon: layer.options.icon
                    }).addTo(fullscreenMap);
                    
                    // Copy popup if exists
                    if (layer.getPopup()) {
                        newMarker.bindPopup(layer.getPopup().getContent());
                    }
                } else if (layer instanceof L.Polyline && !(layer instanceof L.TileLayer)) {
                    L.polyline(layer.getLatLngs(), layer.options).addTo(fullscreenMap);
                }
            });
        } else {
            // Fallback: set default view
            fullscreenMap.setView(DEFAULT_CENTER, DEFAULT_ZOOM);
        }
        
        // Invalidate size to ensure proper rendering
        setTimeout(() => fullscreenMap.invalidateSize(), 100);
    }, 100);
}

/**
 * Close fullscreen map modal
 */
function closeFullscreenMap() {
    const modal = document.getElementById('fullscreenMapModal');
    if (modal) {
        modal.remove();
    }
}

// Close fullscreen map on escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeFullscreenMap();
    }
});

/**
 * Update coordinate input fields
 */
function updateCoordinateInputs(latInputId, lonInputId, lat, lon) {
    const latInput = document.getElementById(latInputId);
    const lonInput = document.getElementById(lonInputId);
    
    if (latInput) latInput.value = lat.toFixed(6);
    if (lonInput) lonInput.value = lon.toFixed(6);
}

/**
 * Format coordinates for display
 */
function formatCoordinates(lat, lon) {
    return `${parseFloat(lat).toFixed(6)}, ${parseFloat(lon).toFixed(6)}`;
}