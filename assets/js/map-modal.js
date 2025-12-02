/**
 * Map Modal - Quick view for coordinates in tables
 */

function showLocationOnMap(lat, lon, label = 'Location') {
    // Create modal HTML
    const modalHTML = `
        <div id="mapModal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 10000;">
            <div style="background: white; border-radius: 1rem; padding: 1.5rem; max-width: 800px; width: 90%; max-height: 90vh; overflow: auto;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="margin: 0; font-size: 1.5rem; font-weight: 600;">${label}</h3>
                    <button onclick="closeMapModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; padding: 0.5rem;">✕</button>
                </div>
                <div id="quickMap" style="height: 400px; border-radius: 0.5rem; overflow: hidden; margin-bottom: 1rem;"></div>
                <div style="background: #f3f4f6; padding: 1rem; border-radius: 0.5rem;">
                    <p style="margin: 0; font-size: 0.875rem; color: #4b5563;">
                        <strong>Coordinates:</strong> ${parseFloat(lat).toFixed(6)}, ${parseFloat(lon).toFixed(6)}
                    </p>
                </div>
            </div>
        </div>
    `;
    
    // Add modal to page
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    // Initialize map after a short delay to ensure DOM is ready
    setTimeout(() => {
        const map = L.map('quickMap').setView([lat, lon], 15);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(map);
        
        const markerIcon = L.divIcon({
            className: 'custom-map-marker',
            html: '<div style="font-size: 2.5rem; text-align: center; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));">📍</div>',
            iconSize: [50, 50],
            iconAnchor: [25, 50]
        });
        
        L.marker([lat, lon], { icon: markerIcon })
            .addTo(map)
            .bindPopup(label)
            .openPopup();
    }, 100);
}

function closeMapModal() {
    const modal = document.getElementById('mapModal');
    if (modal) {
        modal.remove();
    }
}

// Close modal on escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeMapModal();
    }
});