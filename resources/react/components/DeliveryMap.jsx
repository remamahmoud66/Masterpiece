import { useEffect, useRef, useState } from 'react';
import loadScript from '../lib/loadScript.js';
import usePageStyle from '../lib/usePageStyle.js';
import { t } from '../lib/api.js';

// City centres, so the map moves when the city changes
export const CITIES = {
  Amman: [31.9539, 35.9106],
  Zarqa: [32.0728, 36.088],
  Irbid: [32.5556, 35.85],
  Aqaba: [29.5321, 35.0063],
  Salt: [32.0392, 35.7272],
  Madaba: [31.716, 35.7939],
  Jerash: [32.2803, 35.8993],
  Ajloun: [32.3326, 35.7517],
  Mafraq: [32.3416, 36.202],
  Karak: [31.1853, 35.7048],
  Tafilah: [30.8375, 35.6044],
  "Ma'an": [30.1962, 35.7341],
};

const PIN =
  '<svg width="34" height="44" viewBox="0 0 34 44"><path d="M17 43s15-14.6 15-26A15 15 0 0 0 2 17c0 11.4 15 26 15 26Z" fill="#C2603F"/><circle cx="17" cy="17" r="6" fill="#fff"/></svg>';

/**
 * Pin the exact place on a map (Leaflet + OpenStreetMap: free, no key).
 * view: where the map looks ({ center, zoom }); pin: { lat, lng, text } or null; onPin(lat, lng, text) when the customer moves it.
 * Leaflet works on the page directly, so it lives in refs; React only tells it where to look and where the pin is.
 */
export default function DeliveryMap({ view, pin, onPin, onError }) {
  usePageStyle('/vendor/leaflet/leaflet.min.css');
  const boxRef = useRef(null);
  const map = useRef(null);
  const marker = useRef(null);
  const onPinRef = useRef(onPin);
  const [ready, setReady] = useState(false);
  useEffect(() => {
    onPinRef.current = onPin;
  });

  useEffect(() => {
    let cancelled = false;
    loadScript('/vendor/leaflet/leaflet.min.js').then(() => {
      if (cancelled) return;
      const L = window.L;
      map.current = L.map(boxRef.current, { scrollWheelZoom: false }).setView(view.center, view.zoom);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
      }).addTo(map.current);
      map.current.on('click', (e) => onPinRef.current(e.latlng.lat, e.latlng.lng));
      setReady(true);
    });
    return () => {
      cancelled = true;
      map.current?.remove();
      map.current = null;
      marker.current = null;
    };
  }, []);

  useEffect(() => {
    if (ready) map.current.setView(view.center, view.zoom);
  }, [ready, view]);

  // the pin follows the state; dragging it reports the new place
  useEffect(() => {
    if (!ready || !pin) return;
    const L = window.L;
    if (!marker.current) {
      marker.current = L.marker([pin.lat, pin.lng], {
        draggable: true,
        icon: L.divIcon({ className: '', html: PIN, iconSize: [34, 44], iconAnchor: [17, 43] }),
      }).addTo(map.current);
      marker.current.on('dragend', () => {
        const at = marker.current.getLatLng();
        onPinRef.current(at.lat, at.lng);
      });
    } else {
      marker.current.setLatLng([pin.lat, pin.lng]);
    }
  }, [ready, pin]);

  function locate() {
    if (!navigator.geolocation) return onError(t('Your browser cannot share location.'));
    navigator.geolocation.getCurrentPosition(
      (pos) => {
        map.current?.setView([pos.coords.latitude, pos.coords.longitude], 16);
        onPin(pos.coords.latitude, pos.coords.longitude, t('Your current location'));
      },
      () => onError(t('Location permission was denied.')),
    );
  }

  // after being hidden ("let them choose"), the map measures its box again
  useEffect(() => {
    if (!ready) return;
    const observer = new ResizeObserver(() => map.current?.invalidateSize());
    observer.observe(boxRef.current);
    return () => observer.disconnect();
  }, [ready]);

  return (
    <>
      <div id="map" ref={boxRef}></div>
      <div className="map-bar">
        <span>
          {pin ? (
            <>
              <i className="bi bi-geo-alt-fill text-accent"></i> {pin.text || t('Location pinned')}{' '}
              <span dir="ltr">
                ({pin.lat.toFixed(4)}, {pin.lng.toFixed(4)})
              </span>
            </>
          ) : (
            t('Click on the map or drag the pin.')
          )}
        </span>
        <button type="button" className="link" onClick={locate}>
          <i className="bi bi-crosshair"></i>
          {t('Use my location')}
        </button>
      </div>
    </>
  );
}
