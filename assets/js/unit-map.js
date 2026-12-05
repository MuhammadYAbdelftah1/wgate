(() => {
  const ready = (fn) => {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn);
    else fn();
  };

  const waitLeaflet = (cb, tries = 40) => {
    if (window.L) return cb();
    if (tries <= 0) return;
    setTimeout(() => waitLeaflet(cb, tries - 1), 50);
  };

  const initPicker = (root) => {
    const canvas = root.querySelector('.unit-map-canvas');
    const latInput = root.querySelector('.unit-map-lat');
    const lngInput = root.querySelector('.unit-map-lng');
    const addressInput = root.querySelector('.unit-map-address');
    const coordsLabel = root.querySelector('.unit-map-coords-label');
    const clearBtn = root.querySelector('.unit-map-clear');
    const searchInput = root.querySelector('.unit-map-search-input');
    const searchBtn = root.querySelector('.unit-map-search-btn');
    const results = root.querySelector('.unit-map-search-results');
    if (!canvas || !latInput || !lngInput || !window.L) return;

    const lang = root.dataset.lang || 'ar';
    const defLat = parseFloat(root.dataset.defaultLat || '30.58768');
    const defLng = parseFloat(root.dataset.defaultLng || '31.502');
    const zoom = parseInt(root.dataset.zoom || '13', 10);
    let lat = root.dataset.lat ? parseFloat(root.dataset.lat) : null;
    let lng = root.dataset.lng ? parseFloat(root.dataset.lng) : null;
    const hasPoint = Number.isFinite(lat) && Number.isFinite(lng);

    const map = L.map(canvas, { scrollWheelZoom: false }).setView(
      [hasPoint ? lat : defLat, hasPoint ? lng : defLng],
      hasPoint ? 16 : zoom
    );
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap',
    }).addTo(map);

    let marker = null;
    const setPoint = (nextLat, nextLng, opts = {}) => {
      lat = nextLat;
      lng = nextLng;
      latInput.value = String(nextLat);
      lngInput.value = String(nextLng);
      if (!marker) {
        marker = L.marker([nextLat, nextLng], { draggable: true }).addTo(map);
        marker.on('dragend', () => {
          const p = marker.getLatLng();
          setPoint(p.lat, p.lng, { pan: false });
        });
      } else {
        marker.setLatLng([nextLat, nextLng]);
      }
      if (opts.pan !== false) map.setView([nextLat, nextLng], Math.max(map.getZoom(), 16));
      if (coordsLabel) {
        coordsLabel.textContent = lang === 'ar'
          ? `الإحداثيات: ${nextLat.toFixed(5)}، ${nextLng.toFixed(5)}`
          : `Coordinates: ${nextLat.toFixed(5)}, ${nextLng.toFixed(5)}`;
      }
      if (clearBtn) clearBtn.hidden = false;
      if (opts.address && addressInput && !addressInput.value) {
        addressInput.value = opts.address;
      }
    };

    const clearPoint = () => {
      lat = null;
      lng = null;
      latInput.value = '';
      lngInput.value = '';
      if (marker) {
        map.removeLayer(marker);
        marker = null;
      }
      if (coordsLabel) {
        coordsLabel.textContent = lang === 'ar'
          ? 'لم يُحدد موقع بعد — انقر على الخريطة'
          : 'No pin yet — click the map';
      }
      if (clearBtn) clearBtn.hidden = true;
    };

    if (hasPoint) setPoint(lat, lng, { pan: false });

    map.on('click', (e) => setPoint(e.latlng.lat, e.latlng.lng));
    if (clearBtn) clearBtn.addEventListener('click', clearPoint);

    const hideResults = () => {
      if (!results) return;
      results.hidden = true;
      results.innerHTML = '';
    };

    const search = async () => {
      if (!searchInput || !results) return;
      const q = (searchInput.value || '').trim();
      if (q.length < 2) return;
      results.hidden = false;
      results.innerHTML = `<li class="muted">${lang === 'ar' ? 'جاري البحث…' : 'Searching…'}</li>`;
      try {
        const url = 'https://nominatim.openstreetmap.org/search?format=json&limit=6&countrycodes=eg&q='
          + encodeURIComponent(q + (q.includes('الزقازيق') || q.toLowerCase().includes('zagazig') ? '' : ' الزقازيق'));
        const res = await fetch(url, {
          headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        results.innerHTML = '';
        if (!Array.isArray(data) || !data.length) {
          results.innerHTML = `<li class="muted">${lang === 'ar' ? 'لا نتائج' : 'No results'}</li>`;
          return;
        }
        data.forEach((item) => {
          const li = document.createElement('li');
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.textContent = item.display_name;
          btn.addEventListener('click', () => {
            setPoint(parseFloat(item.lat), parseFloat(item.lon), { address: item.display_name });
            hideResults();
          });
          li.appendChild(btn);
          results.appendChild(li);
        });
      } catch (e) {
        results.innerHTML = `<li class="muted">${lang === 'ar' ? 'تعذر البحث' : 'Search failed'}</li>`;
      }
    };

    if (searchBtn) searchBtn.addEventListener('click', search);
    if (searchInput) {
      searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          search();
        }
      });
    }
    document.addEventListener('click', (e) => {
      if (!root.contains(e.target)) hideResults();
    });

    setTimeout(() => map.invalidateSize(), 120);
  };

  const initViewer = (root) => {
    const canvas = root.querySelector('.unit-map-canvas');
    const lat = parseFloat(root.dataset.lat || '');
    const lng = parseFloat(root.dataset.lng || '');
    if (!canvas || !window.L || !Number.isFinite(lat) || !Number.isFinite(lng)) return;
    const map = L.map(canvas, { scrollWheelZoom: false, dragging: true }).setView([lat, lng], 16);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap',
    }).addTo(map);
    const marker = L.marker([lat, lng]).addTo(map);
    if (root.dataset.title) marker.bindPopup(root.dataset.title);
    setTimeout(() => map.invalidateSize(), 120);
  };

  ready(() => {
    waitLeaflet(() => {
      document.querySelectorAll('[data-unit-map-picker]').forEach(initPicker);
      document.querySelectorAll('[data-unit-map-viewer]').forEach(initViewer);
    });
  });
})();
