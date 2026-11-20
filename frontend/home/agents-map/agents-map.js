(() => {
  const mapElement = document.querySelector("[data-agents-map]");

  if (!mapElement) return;

  const status = mapElement.querySelector("[data-map-status]");
  const setStatus = (message) => {
    if (!status) return;
    status.textContent = message;
    status.hidden = message === "";
  };

  if (!window.L) {
    setStatus(mapElement.dataset.mapError || "");
    return;
  }

  const section = mapElement.closest(".agents-map-section");
  const cards = [...(section?.querySelectorAll("[data-agent-card]") ?? [])];
  const locationData = [...mapElement.querySelectorAll("[data-agent-pin]")];
  const factoryData = mapElement.querySelector("[data-map-factory]");

  if (!section || !factoryData || locationData.length === 0) return;

  const factory = L.latLng(
    Number(factoryData.dataset.latitude),
    Number(factoryData.dataset.longitude),
  );
  const map = L.map(mapElement, {
    // No attribution box in the corner of the map.
    attributionControl: false,
    zoomControl: false,
    scrollWheelZoom: false,
    minZoom: 2,
    maxZoom: 19,
    zoomSnap: 1,
    worldCopyJump: true,
  });
  map.setView(factory, 3);
  const locations = [];
  const markerElements = new Map();
  // Exact marker coordinates, keyed by location id. Route endpoints are always
  // resolved from this map so a line and its marker share one single source of truth.
  const markerCoordinates = new Map();
  // Every map label, so they can be laid out against each other on each view change.
  const labelEntries = [];
  /* Every drawn route, kept as its lat/lng points, so the label layout can keep a
     label off the lines as well as off the pins. An origin's lines all leave
     through one small doorway: a label parked in that doorway is what made the
     factory label look stuck to the traffic. */
  const routeLines = [];
  const tileLayer = L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
    attribution:
      '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap contributors</a>',
    minZoom: 2,
    maxZoom: 19,
    updateWhenIdle: true,
    keepBuffer: 2,
  });

  L.control.zoom({ position: "topright" }).addTo(map);
  L.control.scale({ position: "bottomleft", metric: true, imperial: false }).addTo(map);

  let loadingTiles = true;
  let tileErrors = 0;
  tileLayer.on("loading", () => {
    if (loadingTiles) setStatus(mapElement.dataset.mapLoading || "");
  });
  tileLayer.on("load", () => {
    loadingTiles = false;
    tileErrors = 0;
    setStatus("");
  });
  tileLayer.on("tileerror", () => {
    tileErrors += 1;
    if (tileErrors >= 3) setStatus(mapElement.dataset.mapError || "");
  });
  tileLayer.addTo(map);

  const selectAgent = (key) => {
    locationData.forEach((location) => {
      const selected = String(location.dataset.agentPin === key);
      location.setAttribute("aria-pressed", selected);
      markerElements
        .get(location.dataset.agentPin)
        ?.setAttribute("aria-pressed", selected);
    });

    cards.forEach((card) => {
      card.hidden = card.dataset.agentCard !== key;
      if (card.hidden) return;

      const copyTargets = [...card.querySelectorAll(".home-copy-target")];
      copyTargets.forEach((target) => target.classList.remove("home-copy-visible"));
      window.requestAnimationFrame(() => {
        copyTargets.forEach((target) => target.classList.add("home-copy-visible"));
      });
    });
  };

  const locationsForBounds = [factory];

  locationData.forEach((location) => {
    const key = location.dataset.agentPin;
    const pinType = location.dataset.pinType || "agent";
    const latitude = Number(location.dataset.latitude);
    const longitude = Number(location.dataset.longitude);
    const label = location.textContent.trim();
    const markerContent = document.createElement("span");
    markerContent.className = `agents-map-marker agents-map-marker--${pinType} agents-map-marker--${key}`;
    const markerDot = document.createElement("span");
    markerDot.className = "agents-map-marker-dot";
    markerDot.setAttribute("aria-hidden", "true");

    const markerLabel = document.createElement("span");
    markerLabel.className = "agents-map-marker-label";
    markerLabel.textContent = label;
    markerContent.append(markerDot, markerLabel);

    const marker = L.marker([latitude, longitude], {
      icon: L.divIcon({
        className: `agents-map-icon agents-map-${pinType}-icon`,
        html: markerContent,
        iconSize: [32, 32],
        iconAnchor: [16, 16],
      }),
      title: label,
      keyboard: true,
      riseOnHover: true,
      alt: location.getAttribute("aria-label") || label,
    }).addTo(map);

    const markerElement = marker.getElement();
    if (markerElement) {
      markerElement.setAttribute(
        "aria-label",
        location.getAttribute("aria-label") || label,
      );
      markerElement.setAttribute(
        "aria-controls",
        location.getAttribute("aria-controls") || "",
      );
      markerElement.setAttribute("aria-pressed", location.getAttribute("aria-pressed"));
      markerElements.set(key, markerElement);

      /* Enter / Space opens the country's panel, exactly like a click. Leaflet's
         own keyboard handling only opens popups, and this map has none, so a
         keyboard visitor needs this to reach the panel at all. */
      markerElement.addEventListener("keydown", (event) => {
        if (event.key !== "Enter" && event.key !== " ") return;
        event.preventDefault();
        selectAgent(key);
      });
    }

    markerCoordinates.set(key, L.latLng(latitude, longitude));
    labelEntries.push({
      key,
      latlng: L.latLng(latitude, longitude),
      label: markerLabel,
    });

    marker.on("mouseover", () => selectAgent(key));
    marker.on("focus", () => selectAgent(key));
    marker.on("click", () => {
      selectAgent(key);
      map.flyTo(marker.getLatLng(), Math.max(map.getZoom(), 5), {
        duration: 0.65,
      });
    });

    locations.push(marker);
    locationsForBounds.push(marker.getLatLng());
  });

  // Hubs (the Türkiye factory country and the Czechia coordination hub) are drawn
  // as the gold circle instead of a location pin. A hub is still a real location:
  // it owns a card, opens on click and carries its own label. Its circle never
  // restyles, so hovering it only swaps the details panel.
  const hubKeys = new Set(
    (mapElement.dataset.mapHubs || "")
      .split(",")
      .map((key) => key.trim())
      .filter(Boolean),
  );
  const factoryCountry = (mapElement.dataset.mapFactoryCountry || "").trim();
  if (factoryCountry) hubKeys.add(factoryCountry);

  hubKeys.forEach((key) => {
    const hubEl = markerElements.get(key);
    if (hubEl) hubEl.classList.add("agents-map-marker--europe-hub");
  });

  // Factory label, positioned by the shared label layout so it never covers a pin
  // or another label. The Türkiye circle itself is a normal location marker, so
  // this label only exists when no country owns the factory coordinates.
  const factoryLabelText = mapElement.dataset.mapFactoryLabel || "";
  const factoryOwnedByCountry = factoryCountry !== "" && markerElements.has(factoryCountry);

  /* A hub is drawn as the gold circle, so its label reads as a caption above the
     circle instead of another word inside the traffic. The label itself is the
     location marker's own label and is already in the layout: pushing it again
     would make the layout treat the first placement as an obstacle. */
  labelEntries.forEach((entry) => {
    if (hubKeys.has(entry.key)) entry.prefer = "top";
  });

  if (!factoryOwnedByCountry) {
    const factoryContent = document.createElement("span");
    factoryContent.className = "agents-map-factory-content";

    const factoryDot = document.createElement("span");
    factoryDot.className = "agents-map-factory-marker";
    factoryDot.setAttribute("aria-hidden", "true");

    const factoryLabel = document.createElement("span");
    factoryLabel.className = "agents-map-marker-label agents-map-factory-label";
    factoryLabel.textContent = factoryLabelText;

    factoryContent.append(factoryDot, factoryLabel);

    const factoryMarker = L.marker(factory, {
      icon: L.divIcon({
        className: "agents-map-icon agents-map-factory-icon",
        html: factoryContent,
        iconSize: [24, 24],
        iconAnchor: [12, 12],
      }),
      title: factoryLabelText,
      interactive: true,
      keyboard: false,
    }).addTo(map);

    factoryMarker.on("click", () => {
      map.flyTo(factory, Math.max(map.getZoom(), 5), {
        duration: 0.65,
      });
    });

    labelEntries.push({
      key: "factory",
      latlng: factory,
      label: factoryLabel,
      half: 12, // this icon is 24x24 with a 12,12 anchor
    });
  }

  // Parse directional routes configuration
  let routesConfig = null;
  try {
    if (mapElement.dataset.mapRoutes) {
      routesConfig = JSON.parse(mapElement.dataset.mapRoutes);
    }
  } catch (err) {
    console.warn("Failed to parse map routes config:", err);
  }

  if (!routesConfig || !routesConfig.origins) {
    routesConfig = {
      origins: {
        czechia: {
          id: "czechia",
          latitude: 50.0755,
          longitude: 14.4378,
          routes: {
            poland: { id: "poland", name: "Poland", latitude: 52.2297, longitude: 21.0122, style: "europe", curve_bend: -0.16, marker_color: "blue" },
            italy: { id: "italy", name: "Italy", latitude: 41.9028, longitude: 12.4964, style: "europe", curve_bend: 0.14, marker_color: "blue" },
            spain: { id: "spain", name: "Spain", latitude: 40.4168, longitude: -3.7038, style: "europe", curve_bend: 0.18, marker_color: "blue" },
          },
        },
        turkey: {
          id: "turkey",
          latitude: 37.0662,
          longitude: 37.3833,
          routes: {
            egypt: { id: "egypt", name: "Egypt", latitude: 30.0444, longitude: 31.2357, style: "highlighted", is_dealer: true, curve_bend: 0.16 },
            uae: { id: "uae", name: "Dubai", latitude: 25.2048, longitude: 55.2708, style: "highlighted", is_dealer: true, curve_bend: -0.13 },
            morocco: { id: "morocco", name: "Morocco", latitude: 33.5731, longitude: -7.5898, style: "europe", curve_bend: -0.19, marker_color: "blue" },
            algeria: { id: "algeria", name: "Algeria", latitude: 36.7538, longitude: 3.0588, style: "europe", curve_bend: 0.22, marker_color: "blue" },
            libya: { id: "libya", name: "Libya", latitude: 32.8872, longitude: 13.1913, style: "europe", curve_bend: 0.14, marker_color: "blue" },
            jordan: { id: "jordan", name: "Jordan", latitude: 31.9539, longitude: 35.9106, style: "europe", is_dealer: true, curve_bend: 0.03 },
            saudi_arabia: { id: "saudi_arabia", name: "Saudi Arabia", latitude: 24.7136, longitude: 46.6753, style: "europe", is_dealer: true, curve_bend: 0.22 },
            bahrain: { id: "bahrain", name: "Bahrain", latitude: 26.2285, longitude: 50.5860, style: "europe", is_dealer: true, curve_bend: 0.06 },
            qatar: { id: "qatar", name: "Qatar", latitude: 25.2854, longitude: 51.5310, style: "europe", is_dealer: true, curve_bend: 0.21 },
            oman: { id: "oman", name: "Oman", latitude: 23.5880, longitude: 58.3829, style: "europe", is_dealer: true, curve_bend: -0.22 },
            kuwait: { id: "kuwait", name: "Kuwait", latitude: 29.3759, longitude: 47.9774, style: "europe", curve_bend: -0.03, marker_color: "blue" },
          },
        },
      },
    };
  }

  // Quadratic Bezier curve calculation between two geographic coordinates
  const calculateCurvedPoints = (originLatLng, destLatLng, bend = 0.15) => {
    const z = 6;
    const p1 = map.project(originLatLng, z);
    const p2 = map.project(destLatLng, z);
    const dx = p2.x - p1.x;
    const dy = p2.y - p1.y;
    const dist = Math.hypot(dx, dy);

    if (dist === 0) {
      return { points: [originLatLng, destLatLng], angle: 0, arrowPos: destLatLng };
    }

    const nx = -dy / dist;
    const ny = dx / dist;
    const cx = (p1.x + p2.x) / 2 + nx * (dist * bend);
    const cy = (p1.y + p2.y) / 2 + ny * (dist * bend);

    const points = [];
    const steps = 36;
    for (let i = 0; i <= steps; i += 1) {
      const t = i / steps;
      const it = 1 - t;
      const x = it * it * p1.x + 2 * it * t * cx + t * t * p2.x;
      const y = it * it * p1.y + 2 * it * t * cy + t * t * p2.y;
      points.push(map.unproject(L.point(x, y), z));
    }

    const endDx = p2.x - cx;
    const endDy = p2.y - cy;
    const angle = (Math.atan2(endDy, endDx) * 180) / Math.PI;

    // Arrowhead position slightly before final marker center
    const arrowT = 0.94;
    const arrowIt = 1 - arrowT;
    const ax = arrowIt * arrowIt * p1.x + 2 * arrowIt * arrowT * cx + arrowT * arrowT * p2.x;
    const ay = arrowIt * arrowIt * p1.y + 2 * arrowIt * arrowT * cy + arrowT * arrowT * p2.y;
    const arrowPos = map.unproject(L.point(ax, ay), z);

    return { points, angle, arrowPos, end: destLatLng };
  };

  // Create a destination pin marker for non-dealer markets. It reuses the exact
  // location-pin design of the dealer markers (icon box 32x32, anchor 16,16 so the
  // pin centre sits on the coordinate) and only differs by its colour.
  const createDestinationPinMarker = (destLatLng, route, pinColor, onSelect) => {
    const label = route.name || route.city || route.id;
    const variant = pinColor === "blue" ? "europe" : "middle-east";

    const content = document.createElement("span");
    content.className = [
      "agents-map-marker",
      "agents-map-marker--destination",
      `agents-map-marker--${variant}`,
      `agents-map-marker--${route.id}`,
    ].join(" ");
    content.setAttribute("aria-pressed", "false");

    const dot = document.createElement("span");
    dot.className = "agents-map-marker-dot";
    dot.setAttribute("aria-hidden", "true");

    const text = document.createElement("span");
    text.className = "agents-map-marker-label";
    text.textContent = label;

    content.append(dot, text);
    labelEntries.push({ key: route.id, latlng: destLatLng, label: text });

    const marker = L.marker(destLatLng, {
      icon: L.divIcon({
        className: `agents-map-icon agents-map-destination-icon agents-map-destination-icon--${variant}`,
        html: content,
        iconSize: [32, 32],
        iconAnchor: [16, 16],
      }),
      title: label,
      keyboard: false,
      riseOnHover: true,
      interactive: true,
      alt: label,
    });

    // Every location answers a click the same way: its own card opens and the map
    // glides over and puts the clicked spot in the middle, exactly like the
    // dealer pins do.
    marker.on("mouseover", () => onSelect(route.id));
    marker.on("focus", () => onSelect(route.id));
    marker.on("click", () => {
      onSelect(route.id);
      map.flyTo(marker.getLatLng(), Math.max(map.getZoom(), 5), {
        duration: 0.65,
      });
    });

    const destElement = marker.getElement();
    markerElements.set(route.id, destElement);
    destElement?.addEventListener("keydown", (event) => {
      if (event.key !== "Enter" && event.key !== " ") return;
      event.preventDefault();
      onSelect(route.id);
    });
    return marker;
  };

  // Render multi-origin directional routes
  const origins = routesConfig.origins || {};
  Object.values(origins).forEach((origin) => {
    // Start the line on the real origin marker whenever one is rendered.
    const originLatLng =
      markerCoordinates.get(origin.id) ??
      L.latLng(Number(origin.latitude), Number(origin.longitude));
    const routes = Object.values(origin.routes || {});

    routes.forEach((route) => {
      // Use the exact destination marker coordinates so the line always terminates
      // in the centre of the marker, with no gap and no offset.
      const destLatLng =
        markerCoordinates.get(route.id) ??
        L.latLng(Number(route.latitude), Number(route.longitude));
      const style = route.style || "subtle";
      const bend = typeof route.curve_bend === "number" ? route.curve_bend : 0.15;
      const curve = calculateCurvedPoints(originLatLng, destLatLng, bend);

      let color = "#64748b";
      let weight = 1.2;
      let opacity = 0.52;
      let dashArray = "4 6";

      if (style === "highlighted") {
        color = "#c9974c";
        weight = 3.5;
        opacity = 0.95;
        dashArray = "9 6";
      } else if (style === "europe") {
        color = "#2563eb";
        weight = 2.1;
        opacity = 0.88;
        dashArray = "6 5";
      }

      // Keep the drawn geometry for the label layout (same points, same curve),
      // with the two endpoints it joins, so a label may sit at its own doorway.
      routeLines.push({ from: origin.id, to: route.id, points: curve.points });

      /* A wide, very faint copy of the line sits underneath the crisp dashes: the
         pair reads as one softly glowing route instead of a flat dash floating on
         the basemap. It is drawn first so it never covers anything. */
      L.polyline(curve.points, {
        className: "agents-map-route-halo",
        color,
        weight: weight * 4.2,
        opacity: style === "subtle" ? 0.05 : 0.1,
        interactive: false,
      }).addTo(map);

      // Add polyline route
      L.polyline(curve.points, {
        className: `agents-map-route agents-map-route--${style} agents-map-route--${route.id}`,
        color,
        weight,
        opacity,
        dashArray,
        interactive: false,
      }).addTo(map);

      // Arrowhead removed for cleaner lines

      // If the destination is not a dealer marker, render a pin on the very same
      // coordinate as the line endpoint (green for the Middle East, blue for Europe).
      // A market that already has its own location marker (and therefore its own
      // card) is skipped: one country, one pin, one panel.
      if (!route.is_dealer && !markerCoordinates.has(route.id)) {
        const pinColor = route.marker_color === "green" ? "green" : "blue";
        createDestinationPinMarker(destLatLng, route, pinColor, selectAgent).addTo(map);
        locationsForBounds.push(destLatLng);
      }
    });
  });

  // Comprehensive world view covering Europe, North Africa, Middle East, and Gulf
  const worldBounds = L.latLngBounds([
    [19.0, -11.0], // South-West corner (South of Morocco/Saudi/Oman, West of Spain)
    [54.5, 61.0],  // North-East corner (North of Poland, East of Oman)
  ]);

  const fitWorldMap = (animate = false) => {
    map.invalidateSize({ pan: false });
    map.fitBounds(worldBounds, {
      padding: [32, 32],
      maxZoom: 6,
      animate: Boolean(animate),
    });
  };

  /*
   * Label layout
   * -------------
   * Labels sit right next to their own pin (no more fixed 30–60px offsets) and each
   * one is pushed to the first free side of its pin, so a label never covers another
   * location marker, another label, or runs outside the map.
   * The layout is recomputed whenever the view settles, so it stays tidy at any zoom.
   */
  const LABEL_PRIORITY = [
    "factory", "turkey", "egypt", "uae", "czechia", "jordan", "saudi_arabia",
    "kuwait", "qatar", "bahrain", "oman", "poland", "italy", "spain", "morocco",
    "algeria", "libya",
  ];
  /* The first labels of the priority list are kept even on a cramped map. The
     list starts with the two hubs, so the factory wording survives on mobile
     without ever hiding a market label that has more space than it does. */
  const IMPORTANT_LABELS = 6;
  const PIN_HALF = 16; // iconSize 32 / iconAnchor 16,16 -> pin centre at (16,16)
  const LABEL_GAP_X = 11; // distance from the pin centre to a side label
  const LABEL_GAP_Y = 12; // distance from the pin centre to a top/bottom label
  const MAP_MARGIN = 7;

  const overlapArea = (a, b) => {
    const width = Math.min(a.x + a.w, b.x + b.w) - Math.max(a.x, b.x);
    const height = Math.min(a.y + a.h, b.y + b.h) - Math.max(a.y, b.y);
    return width > 0 && height > 0 ? width * height : 0;
  };

  const placeLabels = () => {
    if (labelEntries.length === 0) return;

    const mapSize = map.getSize();
    const pinPoints = labelEntries.map((entry) =>
      map.latLngToContainerPoint(entry.latlng),
    );
    /* The routes in container pixels, sampled every ~5px. A label must not sit on
       a line: the strokes are thin, so a plain bounding box would be far too
       coarse and would leave a label straddling an arc. */
    const projectedRoutes = routeLines.map((route) => ({
      from: route.from,
      to: route.to,
      points: route.points.map((point) => map.latLngToContainerPoint(point)),
    }));

    /* Samples a given label has to keep off. A route that starts or ends at the
       label's own pin is excused only for the few pixels of its doorway (the last
       stretch into the pin), never for the whole line.
       The doorway shrinks on a small map: at phone size the pins sit only a few
       pixels apart, so a fixed 22px would excuse a whole neighbouring line. */
    const compact = Math.min(mapSize.x, mapSize.y) < 560;
    const DOORWAY_ORIGIN = compact ? 12 : 22;
    const DOORWAY_DEST = compact ? 14 : 26;
    const offendingSamples = (key) => {
      const samples = [];
      projectedRoutes.forEach((route) => {
        const origin = route.points[0];
        const dest = route.points[route.points.length - 1];
        const fromOwn = route.from === key;
        const toOwn = route.to === key;
        for (let i = 1; i < route.points.length; i += 1) {
          const a = route.points[i - 1];
          const b = route.points[i];
          const steps = Math.max(1, Math.ceil(a.distanceTo(b) / 5));
          for (let step = 0; step < steps; step += 1) {
            const t = step / steps;
            const x = a.x + (b.x - a.x) * t;
            const y = a.y + (b.y - a.y) * t;
            if (fromOwn && Math.hypot(x - origin.x, y - origin.y) <= DOORWAY_ORIGIN) continue;
            if (toOwn && Math.hypot(x - dest.x, y - dest.y) <= DOORWAY_DEST) continue;
            samples.push({ x, y });
          }
        }
      });
      return samples;
    };
    // A pin's keep-out box: the dot plus the halo the label must not cover.
    const pinBoxes = pinPoints.map((point) => ({
      x: point.x - 11,
      y: point.y - 11,
      w: 22,
      h: 22,
    }));

    const order = labelEntries
      .map((entry, index) => ({
        index,
        rank: LABEL_PRIORITY.indexOf(entry.key),
      }))
      .sort(
        (a, b) =>
          (a.rank < 0 ? LABEL_PRIORITY.length : a.rank) -
            (b.rank < 0 ? LABEL_PRIORITY.length : b.rank) || a.index - b.index,
      );

    const placed = [];

    order.forEach(({ index, rank }) => {
      const entry = labelEntries[index];
      const label = entry.label;
      const width =
        label.offsetWidth || Math.max(24, label.textContent.length * 5.4 + 12);
      const height = label.offsetHeight || 14;
      const pin = pinPoints[index];
      const half = entry.half ?? PIN_HALF; // icon centre in icon-local pixels
      /* Very long labels (the factory wording) get their own narrower rings:
         the wide ring would push them off the map edge on a phone. */
      const wide = width > 110 ? 18 : 30;
      const mid = width > 110 ? 14 : 24;
      const near = width > 110 ? 12 : 20;

      const candidates = [
        { left: half + LABEL_GAP_X, top: half - height / 2, side: "right" },
        { left: half - LABEL_GAP_X - width, top: half - height / 2, side: "left" },
        { left: half - width / 2, top: half - LABEL_GAP_Y - height, side: "top" },
        { left: half - width / 2, top: half + LABEL_GAP_Y, side: "bottom" },
        { left: half + 8, top: half - height - 6, side: "right" }, // top-right
        { left: half + 8, top: half + 8, side: "right" }, // bottom-right
        { left: half - 8 - width, top: half - height - 6, side: "left" }, // top-left
        { left: half - 8 - width, top: half + 8, side: "left" }, // bottom-left
        // a wider ring first: on a cramped map a label has to step out far enough
        // to clear the neighbouring pins, not just the eight pixels it sits next to
        { left: half + wide, top: half - height / 2, side: "right", ring: 1 },
        { left: half - wide - width, top: half - height / 2, side: "left", ring: 1 },
        { left: half - width / 2, top: half - wide - 1 - height, side: "top", ring: 1 },
        { left: half - width / 2, top: half + wide + 1, side: "bottom", ring: 1 },
        { left: half + mid, top: half - height - 16, side: "right", ring: 1 },
        { left: half + mid, top: half + 16, side: "right", ring: 1 },
        { left: half - mid - width, top: half - height - 16, side: "left", ring: 1 },
        { left: half - mid - width, top: half + 16, side: "left", ring: 1 },
        /* Outward diagonals: in a crowded corner (the Gulf) the only free room is
           often up-and-away from the fan of lines rather than beside the pin. */
        { left: half + mid, top: half - mid - height, side: "right", ring: 2 },
        { left: half - mid - width, top: half - mid - height, side: "left", ring: 2 },
        { left: half + mid, top: half + mid, side: "right", ring: 2 },
        { left: half - mid - width, top: half + mid, side: "left", ring: 2 },
        { left: half + wide + 8, top: half - wide - height + 4, side: "right", ring: 2 },
        { left: half - wide - 8 - width, top: half - wide - height + 4, side: "left", ring: 2 },
        // and only then the tight ring, for a pin boxed in on every side
        { left: half + near, top: half - height / 2, side: "right", ring: 0 },
        { left: half - near - width, top: half - height / 2, side: "left", ring: 0 },
        { left: half - width / 2, top: half - near - 1 - height, side: "top", ring: 0 },
        { left: half - width / 2, top: half + near + 1, side: "bottom", ring: 0 },
      ];

      /* Hub labels are captions: a hub circle sits in the middle of a fan of
         lines, so its wording steps straight up until it clears them. Ordinary
         country labels never travel that far — staying near their own pin
         matters more than a spotless crossing. */
      if (entry.prefer === "top") {
        [30, 40, 52, 66, 80].forEach((reach) => {
          candidates.push({
            left: half - width / 2,
            top: half - reach - height,
            side: "top",
          });
        });
      }

      const obstacles = [];
      pinBoxes.forEach((box, pinIndex) => {
        if (pinIndex !== index) obstacles.push({ ...box, weight: 2.5 });
      });
      /* Another label is worse than a line: two labels on top of each other are
         unreadable, while a line touching a pill's edge still reads. */
      placed.forEach((box) => obstacles.push({ ...box, weight: 7 }));
      // Every route pixel this label has to keep off (its own doorway excepted).
      const lineObstacles = offendingSamples(entry.key);

      let best = null;
      candidates.forEach((candidate) => {
        const rect = {
          x: pin.x - half + candidate.left,
          y: pin.y - half + candidate.top,
          w: width,
          h: height,
        };

        const overlap = obstacles.reduce(
          (total, box) => total + overlapArea(rect, box) * box.weight,
          0,
        );

        /* Route strokes are expensive to cross: a label that lands on a line is
           exactly what reads as "stuck to the traffic", so one crossing costs
           more than a grazed neighbouring label and the layout will step out to
           an empty side instead. */
        let crossings = 0;
        for (let i = 0; i < lineObstacles.length; i += 1) {
          const sample = lineObstacles[i];
          if (
            sample.x >= rect.x && sample.x <= rect.x + rect.w &&
            sample.y >= rect.y && sample.y <= rect.y + rect.h
          ) crossings += 1;
        }

        const overflow =
          Math.max(0, MAP_MARGIN - rect.x) +
          Math.max(0, rect.x + rect.w - (mapSize.x - MAP_MARGIN)) +
          Math.max(0, MAP_MARGIN - rect.y) +
          Math.max(0, rect.y + rect.h - (mapSize.y - MAP_MARGIN));

        /* A hub label reads as a caption above its circle, so any candidate that
           is not above the pin pays a price. It is a strong preference, not a
           rule: on a phone, where the map is short, a side placement is still
           better than running off the frame. */
        const above =
          candidate.side === "top" && rect.y + rect.h <= pin.y - LABEL_GAP_Y + 2;
        const offSide = entry.prefer === "top" && !above ? 120 : 0;

        /* Staying near the pin matters: a label that drifts two rings out stops
           reading as *that* pin's label, however empty the spot is. */
        const ringCost = (candidate.ring || 0) * 26;

        const cost = overlap + crossings * 34 + overflow * 80 + offSide + ringCost;

        // keep the candidate order as the tie-breaker so the result is stable
        if (!best || cost < best.cost - 0.01) {
          best = { cost, overlap, crossings, candidate, rect };
        }
      });

      label.style.display = "";
      /* On a cramped map the low-priority labels step aside instead of touching
         a neighbouring pin or label. The important ones always stay: they take
         the free side with the least overlap, and if there is none they get the
         gentlest one rather than disappearing. */
      const important = rank >= 0 && rank < IMPORTANT_LABELS;
      if (
        !important &&
        best.crossings === 0 &&
        best.overlap > Math.min(compact ? 6 : 24, width * height * 0.02)
      ) {
        label.style.display = "none";
        return;
      }

      /* Which side the label ended up on is part of the label's look: the hub
         caption is the only one drawn with a hairline down to its circle. */
      label.dataset.anchor = best.candidate.side;
      label.style.left = `${best.candidate.left}px`;
      label.style.top = `${best.candidate.top}px`;
      label.style.right = "auto";
      label.style.transform = "none";
      placed.push(best.rect);
    });
  };

  let labelFrame = 0;
  const refreshLabels = () => {
    window.cancelAnimationFrame(labelFrame);
    labelFrame = window.requestAnimationFrame(placeLabels);
  };
  map.on("zoomend moveend", refreshLabels);

  let hasInteractedWithMap = false;
  const markMapAsInteracted = () => {
    hasInteractedWithMap = true;
  };
  mapElement.addEventListener("pointerdown", markMapAsInteracted, { once: true });
  mapElement.addEventListener("keydown", markMapAsInteracted, { once: true });

  if ("ResizeObserver" in window) {
    const mapResizeObserver = new ResizeObserver(() => {
      map.invalidateSize({ pan: false });
      if (!hasInteractedWithMap) {
        window.requestAnimationFrame(() => fitWorldMap(false));
      }
      refreshLabels();
    });
    mapResizeObserver.observe(mapElement);
  }

  window.addEventListener("load", () => {
    fitWorldMap(false);
    refreshLabels();
  }, { once: true });
  document.fonts?.ready.then(() => {
    if (!hasInteractedWithMap) fitWorldMap(false);
    refreshLabels();
  });

  const ResetControl = L.Control.extend({
    onAdd() {
      const button = L.DomUtil.create(
        "button",
        "agents-map-reset",
      );
      button.type = "button";
      button.title = mapElement.dataset.mapResetLabel || "";
      button.setAttribute("aria-label", button.title);
      button.innerHTML =
        '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10V4m0 0h6M4 4l5 5a8 8 0 1 1-2 7"/></svg>';
      L.DomEvent.disableClickPropagation(button);
      L.DomEvent.on(button, "click", () => fitWorldMap(true));
      return button;
    },
  });

  new ResetControl({ position: "topright" }).addTo(map);
  window.requestAnimationFrame(() => {
    fitWorldMap(false);
    refreshLabels();
  });
})();
