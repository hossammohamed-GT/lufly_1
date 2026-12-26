(() => {
  'use strict';

  const root = document.querySelector('[data-agents-globe]');
  if (!root) return;

  const globeViewport = root.querySelector('#globe-viewport');
  const globeCanvas = root.querySelector('#globe-canvas');
  const globeLabelsEl = root.querySelector('#globe-labels');
  if (!globeViewport || !globeCanvas || !globeLabelsEl) return;

  const dataElement = root.querySelector('[data-globe-network]');
  let NETWORK_DATA;
  try {
    NETWORK_DATA = JSON.parse(dataElement?.textContent || '{}');
  } catch (error) {
    NETWORK_DATA = { agents: [], routes: [] };
  }
  if (!Array.isArray(NETWORK_DATA.agents) || NETWORK_DATA.agents.length === 0) return;
  if (!Array.isArray(NETWORK_DATA.routes)) NETWORK_DATA.routes = [];

  const agentMap = Object.fromEntries(NETWORK_DATA.agents.map((agent) => [agent.key, agent]));
  const worldAtlasUrl = root.dataset.worldAtlas || '';
  const earthTextureUrl = root.dataset.earthTexture || '';
  const mapErrorMessage = root.dataset.mapError || 'The interactive map could not be loaded.';
  const mapLoadingMessage = root.dataset.mapLoading || 'Loading interactive map…';
  const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const cards = [...root.querySelectorAll('[data-agent-card]')];
  const locationData = [...root.querySelectorAll('[data-agent-pin]')];
  const status = root.querySelector('[data-map-status]');
  let selectedKey = root.dataset.selected || NETWORK_DATA.agents[0].key;
  let globe = null;
  let currentMode = 'factory';
  let mapVisible = true;
  let globeInitializationStarted = false;

  if (!agentMap[selectedKey]) selectedKey = NETWORK_DATA.agents[0].key;

  function setMapStatus(message) {
    if (!status) return;
    status.textContent = message || '';
    status.hidden = !message;
  }

  function selectLocation(key, flyTo) {
    if (!agentMap[key]) return;
    selectedKey = key;
    cards.forEach((card) => {
      const selected = card.dataset.agentCard === key;
      card.hidden = !selected;
      if (!selected) return;

      const copyTargets = [...card.querySelectorAll('.home-copy-target')];
      copyTargets.forEach((target) => target.classList.remove('home-copy-visible'));
      window.requestAnimationFrame(() => {
        copyTargets.forEach((target) => target.classList.add('home-copy-visible'));
      });
    });
    locationData.forEach((location) => {
      location.setAttribute('aria-pressed', String(location.dataset.agentPin === key));
    });
    if (globe) {
      globe.highlightSelection(key);
      if (flyTo) globe.focusLocation(key);
      if (prefersReducedMotion) globe.render(0);
    }
  }

      const GLOBE_RADIUS = 1.88;
      // Each route has its own angular fan and relative midpoint distance.
      // The control point is derived from that midpoint, keeping both ends fixed.
      const ROUTE_FAN_PARAMS = {
        desktop: {
          'czechia:poland': [-60.000000, 0.736188],
          'czechia:italy': [20.830829, 0.401270],
          'czechia:spain': [14.827739, 0.693216],
          'turkey:egypt': [19.281373, 0.425514],
          'turkey:uae': [-32.644553, 0.913118],
          'turkey:morocco': [15.735175, 0.504784],
          'turkey:algeria': [6.971455, 0.597942],
          'turkey:libya': [3.664566, 0.471800],
          'turkey:jordan': [-35.885713, 0.415530],
          'turkey:saudi_arabia': [-16.216061, 0.606120],
          'turkey:bahrain': [-25.162599, 0.824983],
          'turkey:qatar': [-32.329830, 0.941820],
          'turkey:oman': [-35.456483, 0.984780],
          'turkey:kuwait': [-18.498574, 0.583688],
        },
        compact: {
          'czechia:poland': [-45.944817, 0.664996],
          'czechia:italy': [30.600136, 0.459421],
          'czechia:spain': [20.881387, 0.620914],
          'turkey:egypt': [26.835693, 0.418949],
          'turkey:uae': [-41.040236, 0.948487],
          'turkey:morocco': [14.846342, 0.529234],
          'turkey:algeria': [4.804626, 0.637756],
          'turkey:libya': [7.254495, 0.471800],
          'turkey:jordan': [-60.000000, 0.405691],
          'turkey:saudi_arabia': [-18.737691, 0.575962],
          'turkey:bahrain': [-33.068403, 0.835655],
          'turkey:qatar': [-40.916369, 0.954946],
          'turkey:oman': [-44.987588, 0.914509],
          'turkey:kuwait': [-25.498031, 0.591137],
        },
        medium: {
          'czechia:poland': [-60.000000, 0.754224],
          'czechia:italy': [39.787908, 0.411429],
          'czechia:spain': [23.650704, 0.632459],
          'turkey:egypt': [32.353199, 0.427108],
          'turkey:uae': [-44.047491, 0.922259],
          'turkey:morocco': [12.171998, 0.667101],
          'turkey:algeria': [3.957296, 0.821398],
          'turkey:libya': [9.929453, 0.612880],
          'turkey:jordan': [-40.000000, 0.500000],
          'turkey:saudi_arabia': [-19.830459, 0.524734],
          'turkey:bahrain': [-34.818990, 0.853368],
          'turkey:qatar': [-43.206245, 0.934103],
          'turkey:oman': [-47.466254, 0.990820],
          'turkey:kuwait': [-30.530232, 0.568119],
        },
        narrow: {
          'czechia:poland': [-60.000000, 0.754224],
          'czechia:italy': [39.787908, 0.411429],
          'czechia:spain': [23.650704, 0.632459],
          'turkey:egypt': [32.353199, 0.427108],
          'turkey:uae': [-44.047491, 0.922259],
          'turkey:morocco': [12.171998, 0.667101],
          'turkey:algeria': [3.957296, 0.821398],
          'turkey:libya': [9.929453, 0.612880],
          'turkey:jordan': [-60.000000, 0.326614],
          'turkey:saudi_arabia': [-19.830459, 0.524734],
          'turkey:bahrain': [-34.818990, 0.853368],
          'turkey:qatar': [-43.206245, 0.934103],
          'turkey:oman': [-47.466254, 0.990820],
          'turkey:kuwait': [-30.530232, 0.568119],
        },
      };
      // Zoom changes the projected fan slightly. These two compact lanes keep
      // Jordan and Saudi separated at both zoom extremes without flattening the
      // default mobile composition.
      const COMPACT_ZOOM_ROUTE_OVERRIDES = {
        'turkey:jordan': [-31.359758, 0.5],
        'turkey:saudi_arabia': [-17.630308, 0.6],
      };

      function latLonToVec3(lat, lon, r) {
        const phi = (90 - lat) * (Math.PI / 180);
        const theta = (lon + 180) * (Math.PI / 180);
        return new window.THREE.Vector3(
          -r * Math.sin(phi) * Math.cos(theta),
          r * Math.cos(phi),
          r * Math.sin(phi) * Math.sin(theta)
        );
      }

      function latLonToTargetRotation(lat, lon) {
        return {
          rotY: -((lon + 90) * Math.PI / 180),
          rotX: Math.max(-1.05, Math.min(1.05, lat * Math.PI / 180))
        };
      }

      const PIN_SVG = `<svg class="pin-drop" viewBox="0 0 24 28" fill="none"><path d="M12 1C6.2 1 1.5 5.7 1.5 11.5C1.5 19.2 12 27 12 27C12 27 22.5 19.2 22.5 11.5C22.5 5.7 17.8 1 12 1Z" fill="#ffffff" stroke="#169290" stroke-width="1.5"/><circle cx="12" cy="11.2" r="4.2" fill="#169290"/></svg>`;
      const PIN_SVG_GREEN = `<svg class="pin-drop" viewBox="0 0 24 28" fill="none"><path d="M12 1C6.2 1 1.5 5.7 1.5 11.5C1.5 19.2 12 27 12 27C12 27 22.5 19.2 22.5 11.5C22.5 5.7 17.8 1 12 1Z" fill="#ffffff" stroke="#0fa97a" stroke-width="1.5"/><circle cx="12" cy="11.2" r="4.2" fill="#0fa97a"/></svg>`;
      const FACTORY_ICON_SVG = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 20h20"/><path d="M4 20V9l5 3.5V9l5 3.5V4h6v16"/></svg>`;

      class Lufly3DGlobe {
        constructor() {
          this.isWebGL = false;
          this.visible = true;
          this.rafId = null;
          this.startTime = performance.now();

          // Open the first view over the whole network, not a close-up of the Gulf.
          // The screen-space label layout below keeps the pins readable at this scale.
          const initRot = latLonToTargetRotation(32.5, 24.0);
          this.rotY = initRot.rotY;
          this.rotX = initRot.rotX;
          this.targetRotY = initRot.rotY;
          this.targetRotX = initRot.rotX;
          this.fitCamZ = 5.2;
          this.camZ = 5.2;
          this.viewZoom = 1;
          this.targetViewZoom = 1;
          this.hasSized = false;
          this.compact = false;

          this.dragging = false;
          this.lastPtr = { x: 0, y: 0 };
          this.autoDrift = false; // Stay rock-steady on hero composition until dragged or toggled
          this.markerEntries = [];
          this.routeEntries = [];
          this.labelNodes = {};
          this.labelSizes = {};
          this.earthImage = null;
          this.earthImagePromise = null;

          this.init();
        }

        init() {
          if (typeof window.THREE === 'undefined') return;
          const THREE = window.THREE;

          try {
            this.renderer = new THREE.WebGLRenderer({
              canvas: globeCanvas,
              alpha: true,
              antialias: true,
              powerPreference: 'high-performance'
            });
            this.renderer.setClearColor(0x000000, 0);
            this.renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.75));

            this.scene = new THREE.Scene();
            this.camera = new THREE.PerspectiveCamera(42, 1, 0.1, 100);
            this.camera.position.set(0, 0, this.camZ);

            // Natural architectural studio lighting (warm ivory key, cool slate fill, subtle rim — zero harsh sci-fi glare)
            this.scene.add(new THREE.AmbientLight(0xd8e0dc, 0.82));
            const keyLight = new THREE.DirectionalLight(0xfff3de, 0.72);
            keyLight.position.set(4.8, 4.4, 5.2);
            this.scene.add(keyLight);
            const fillLight = new THREE.DirectionalLight(0x9ab8b8, 0.42);
            fillLight.position.set(-4.6, -1.8, 3.4);
            this.scene.add(fillLight);
            const rimLight = new THREE.DirectionalLight(0xeef5f4, 0.26);
            rimLight.position.set(0.4, 4.2, -4.5);
            this.scene.add(rimLight);

            this.globeGroup = new THREE.Group();
            this.globeGroup.rotation.y = this.rotY;
            this.globeGroup.rotation.x = this.rotX;
            this.scene.add(this.globeGroup);

            // 1) High-Resolution 2048x1024 Albedo + 3D Elevation BumpMap + SpecularMap
            this.texCanvas = document.createElement('canvas');
            this.texCanvas.width = 2048; this.texCanvas.height = 1024;
            this.bumpCanvas = document.createElement('canvas');
            this.bumpCanvas.width = 2048; this.bumpCanvas.height = 1024;
            this.specCanvas = document.createElement('canvas');
            this.specCanvas.width = 2048; this.specCanvas.height = 1024;
            this.paintBaseOcean();

            this.globeTexture = new THREE.CanvasTexture(this.texCanvas);
            this.bumpTexture  = new THREE.CanvasTexture(this.bumpCanvas);
            this.specTexture  = new THREE.CanvasTexture(this.specCanvas);
            this.globeTexture.anisotropy = 4;
            this.bumpTexture.anisotropy = 4;

            const sphereGeo = new THREE.SphereGeometry(GLOBE_RADIUS, 96, 96);
            const sphereMat = new THREE.MeshPhongMaterial({
              map: this.globeTexture,
              bumpMap: this.bumpTexture,
              bumpScale: 0.035,
              specularMap: this.specTexture,
              specular: new THREE.Color(0x1f535c),
              shininess: 20
            });
            this.sphereMesh = new THREE.Mesh(sphereGeo, sphereMat);
            this.globeGroup.add(this.sphereMesh);

            // 2) Restrained Natural Atmospheric Limb Depth (soft pale ice-teal horizon, zero neon)
            const atmoGeo = new THREE.SphereGeometry(GLOBE_RADIUS * 1.028, 64, 64);
            const atmoMat = new THREE.ShaderMaterial({
              side: THREE.BackSide,
              transparent: true,
              blending: THREE.NormalBlending,
              depthWrite: false,
              vertexShader: `
                varying vec3 vNormal; varying vec3 vView;
                void main() {
                  vNormal = normalize(normalMatrix * normal);
                  vec4 mv = modelViewMatrix * vec4(position, 1.0);
                  vView = normalize(-mv.xyz);
                  gl_Position = projectionMatrix * mv;
                }
              `,
              fragmentShader: `
                varying vec3 vNormal; varying vec3 vView;
                void main() {
                  float f = clamp(0.56 - dot(vNormal, vView), 0.0, 1.0);
                  float intensity = pow(f, 3.8);
                  vec3 col = mix(vec3(0.45, 0.76, 0.78), vec3(0.94, 0.97, 0.96), intensity);
                  gl_FragColor = vec4(col, clamp(intensity * 0.42, 0.0, 0.36));
                }
              `
            });
            this.scene.add(new THREE.Mesh(atmoGeo, atmoMat));

            // 3) Subtle Natural Front-Limb Atmospheric Depth Haze
            const hazeGeo = new THREE.SphereGeometry(GLOBE_RADIUS * 1.003, 64, 64);
            const hazeMat = new THREE.ShaderMaterial({
              transparent: true,
              blending: THREE.NormalBlending,
              depthWrite: false,
              vertexShader: `
                varying vec3 vNormal; varying vec3 vView;
                void main() {
                  vNormal = normalize(normalMatrix * normal);
                  vec4 mv = modelViewMatrix * vec4(position, 1.0);
                  vView = normalize(-mv.xyz);
                  gl_Position = projectionMatrix * mv;
                }
              `,
              fragmentShader: `
                varying vec3 vNormal; varying vec3 vView;
                void main() {
                  float rim = pow(1.0 - clamp(dot(vNormal, vView), 0.0, 1.0), 4.4);
                  vec3 col = mix(vec3(0.48, 0.78, 0.80), vec3(0.95, 0.96, 0.94), rim);
                  gl_FragColor = vec4(col, rim * 0.34);
                }
              `
            });
            this.scene.add(new THREE.Mesh(hazeGeo, hazeMat));

            // 4) Fine Champagne-Ivory Dotted Orbital Arc (delicate architectural framing)
            const orbitPts = [];
            const orbitR = GLOBE_RADIUS * 1.055;
            for (let i = 0; i <= 180; i++) {
              const a = (i / 180) * Math.PI * 2;
              orbitPts.push(new THREE.Vector3(Math.cos(a) * orbitR, Math.sin(a) * orbitR, 0));
            }
            const orbitLine = new THREE.Line(
              new THREE.BufferGeometry().setFromPoints(orbitPts),
              new THREE.LineDashedMaterial({ color: 0xf4ecdc, dashSize: 0.026, gapSize: 0.036, transparent: true, opacity: 0.52 })
            );
            orbitLine.computeLineDistances();
            orbitLine.rotation.y = 0.24;
            orbitLine.rotation.x = 0.14;
            this.scene.add(orbitLine);

            this.sparkTex = this.createSparkTexture();
            this.buildMarkers();
            this.buildRoutes();
            this.loadWorldAtlas();

            this.isWebGL = true;
            this.resize();
            this.render(0);
            this.bindPointer();
            if ('ResizeObserver' in window) {
              this.resizeObserver = new ResizeObserver(() => this.resize());
              this.resizeObserver.observe(globeViewport);
            }
            this.start();
          } catch (err) {
            this.isWebGL = false;
            console.error('Unable to initialize the interactive globe:', err);
          }
        }

        createSparkTexture() {
          const c = document.createElement('canvas');
          c.width = 64; c.height = 64;
          const ctx = c.getContext('2d');
          const g = ctx.createRadialGradient(32, 32, 0, 32, 32, 30);
          g.addColorStop(0, '#ffffff');
          g.addColorStop(0.25, '#a8fff6');
          g.addColorStop(0.6, 'rgba(94, 245, 235, 0.35)');
          g.addColorStop(1, 'rgba(94, 245, 235, 0)');
          ctx.fillStyle = g;
          ctx.fillRect(0, 0, 64, 64);
          return new window.THREE.CanvasTexture(c);
        }

        // Fast deterministic 2D noise for procedural 3D mountain terrain relief
        buildNoiseTile() {
          const tc = document.createElement('canvas');
          tc.width = 256; tc.height = 256;
          const tctx = tc.getContext('2d');
          const img = tctx.createImageData(256, 256);
          const d = img.data;
          const hash = (x, y) => {
            const n = Math.sin(x * 127.1 + y * 311.7) * 43758.5453;
            return n - Math.floor(n);
          };
          const vnoise = (x, y) => {
            const ix = Math.floor(x), iy = Math.floor(y);
            const fx = x - ix, fy = y - iy;
            const ux = fx * fx * (3 - 2 * fx), uy = fy * fy * (3 - 2 * fy);
            const a = hash(ix & 255, iy & 255), b = hash((ix + 1) & 255, iy & 255);
            const c = hash(ix & 255, (iy + 1) & 255), e = hash((ix + 1) & 255, (iy + 1) & 255);
            return a + (b - a) * ux + (c - a) * uy + (a - b - c + e) * ux * uy;
          };
          for (let y = 0; y < 256; y++) {
            for (let x = 0; x < 256; x++) {
              // Ridged multi-octave mountain heightfield
              let v = 0, amp = 0.52, freq = 0.045;
              for (let o = 0; o < 4; o++) {
                const n = vnoise(x * freq, y * freq);
                const ridge = 1.0 - Math.abs(n * 2.0 - 1.0);
                v += ridge * ridge * amp;
                freq *= 2.1; amp *= 0.5;
              }
              const val = Math.max(0, Math.min(255, Math.floor(v * 255)));
              const idx = (y * 256 + x) * 4;
              d[idx] = val; d[idx + 1] = val; d[idx + 2] = val; d[idx + 3] = 255;
            }
          }
          tctx.putImageData(img, 0, 0);
          return tc;
        }

        loadEarthImage() {
          if (!earthTextureUrl || typeof Image === 'undefined') return Promise.resolve(null);
          if (this.earthImagePromise) return this.earthImagePromise;
          this.earthImagePromise = new Promise((resolve) => {
            const image = new Image();
            image.onload = () => {
              this.earthImage = image;
              resolve(image);
            };
            image.onerror = () => {
              this.earthImage = null;
              resolve(null);
            };
            image.src = earthTextureUrl;
          });
          return this.earthImagePromise;
        }

        paintBaseOcean() {
          const ctx = this.texCanvas.getContext('2d');
          const bctx = this.bumpCanvas.getContext('2d');
          const sctx = this.specCanvas.getContext('2d');
          const W = this.texCanvas.width, H = this.texCanvas.height;

          // Exact IMAGE 2 deep, dark, moody slate-teal ocean (NO bright turquoise!)
          const grad = ctx.createLinearGradient(0, 0, 0, H);
          grad.addColorStop(0.0, '#071d23');
          grad.addColorStop(0.26, '#0c2f37');
          grad.addColorStop(0.50, '#103b44');
          grad.addColorStop(0.75, '#0b2c34');
          grad.addColorStop(1.0, '#061a20');
          ctx.fillStyle = grad;
          ctx.fillRect(0, 0, W, H);

          // Ultra-subtle natural ocean depth variation (dark slate-teal, zero cyan glare)
          const basins = [
            [0.54, 0.30, 0.16, 'rgba(24, 82, 92, 0.18)'],
            [0.45, 0.35, 0.20, 'rgba(18, 70, 80, 0.16)'],
            [0.62, 0.38, 0.14, 'rgba(20, 76, 86, 0.15)']
          ];
          basins.forEach(([bx, by, br, col]) => {
            const rg = ctx.createRadialGradient(bx * W, by * H, 0, bx * W, by * H, br * W);
            rg.addColorStop(0, col);
            rg.addColorStop(1, 'rgba(0, 0, 0, 0)');
            ctx.fillStyle = rg;
            ctx.fillRect(0, 0, W, H);
          });

          // A real Blue Marble texture supplies the terrain, coastlines and ocean
          // detail. The cool grade keeps it in the same architectural palette as
          // the rest of the page without turning the continents into flat stone.
          if (this.earthImage) {
            ctx.save();
            ctx.filter = 'saturate(.72) contrast(1.03) brightness(1.02)';
            ctx.drawImage(this.earthImage, 0, 0, W, H);
            ctx.filter = 'none';
            ctx.globalCompositeOperation = 'multiply';
            ctx.fillStyle = 'rgba(150, 170, 170, .25)';
            ctx.fillRect(0, 0, W, H);
            ctx.globalCompositeOperation = 'source-over';
            ctx.fillStyle = 'rgba(5, 27, 33, .04)';
            ctx.fillRect(0, 0, W, H);
            ctx.restore();
          }

          // Subtle fine meridian/parallel micro-lines like IMAGE 2's whisper-faint latitude hairlines
          ctx.strokeStyle = 'rgba(215, 228, 226, 0.055)';
          ctx.lineWidth = 0.7;
          ctx.setLineDash([4, 6]);
          for (let lon = -180; lon <= 180; lon += 20) {
            const x = ((lon + 180) / 360) * W;
            ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x, H); ctx.stroke();
          }
          for (let lat = -60; lat <= 60; lat += 20) {
            const y = ((90 - lat) / 180) * H;
            ctx.beginPath(); ctx.moveTo(0, y); ctx.lineTo(W, y); ctx.stroke();
          }
          ctx.setLineDash([]);

          bctx.fillStyle = '#060606';
          bctx.fillRect(0, 0, W, H);
          sctx.fillStyle = '#6e6e6e';
          sctx.fillRect(0, 0, W, H);
        }

        async loadWorldAtlas() {
          setMapStatus(mapLoadingMessage);
          if (!worldAtlasUrl || typeof window.topojson === 'undefined') { setMapStatus(mapErrorMessage); return; }
          try {
            const resp = await fetch(worldAtlasUrl);
            if (!resp.ok) {
              setMapStatus(mapErrorMessage);
              return;
            }
            const topo = await resp.json();
            await this.loadEarthImage();
            const countries = window.topojson.feature(topo, topo.objects.countries);

            this.paintBaseOcean();
            const ctx = this.texCanvas.getContext('2d');
            const bctx = this.bumpCanvas.getContext('2d');
            const sctx = this.specCanvas.getContext('2d');
            const W = this.texCanvas.width, H = this.texCanvas.height;

            const noiseTile = this.buildNoiseTile();
            const noisePat = ctx.createPattern(noiseTile, 'repeat');
            const bumpPat = bctx.createPattern(noiseTile, 'repeat');

            const traceFeat = (targetCtx, feat) => {
              const drawRing = (ring) => {
                let prevX = null;
                ring.forEach(([lon, lat], idx) => {
                  const x = ((lon + 180) / 360) * W;
                  const y = ((90 - lat) / 180) * H;
                  if (idx === 0 || (prevX !== null && Math.abs(x - prevX) > W * 0.5)) targetCtx.moveTo(x, y);
                  else targetCtx.lineTo(x, y);
                  prevX = x;
                });
                targetCtx.closePath();
              };
              targetCtx.beginPath();
              const g = feat.geometry;
              if (!g) return false;
              if (g.type === 'Polygon') g.coordinates.forEach(drawRing);
              else if (g.type === 'MultiPolygon') g.coordinates.forEach((p) => p.forEach(drawRing));
              return true;
            };

            // Pass 1: a restrained coastal shelf, drawn as a stroke so the
            // photographic land and ocean underneath remain visible.
            ctx.save();
            ctx.shadowColor = 'rgba(2, 16, 20, 0.62)';
            ctx.shadowBlur = 7;
            ctx.strokeStyle = 'rgba(8, 42, 50, 0.58)';
            ctx.lineWidth = 3;
            countries.features.forEach((f) => {
              if (!traceFeat(ctx, f)) return;
              ctx.stroke();
            });
            ctx.restore();

            // Pass 2: keep the NASA terrain and add only a translucent brand
            // grade, country borders, and the elevation/specular maps.
            countries.features.forEach((f) => {
              const idStr = String(f.id || '').padStart(3, '0');
              if (!traceFeat(ctx, f)) return;

              if (idStr === '792') {
                ctx.save();
                ctx.clip();
                ctx.fillStyle = 'rgba(218, 182, 108, .24)';
                ctx.fillRect(0, 0, W, H);
                ctx.restore();
              }

              ctx.save();
              ctx.clip();
              ctx.globalAlpha = 0.12;
              ctx.globalCompositeOperation = 'multiply';
              ctx.fillStyle = noisePat;
              ctx.fillRect(0, 0, W, H);
              ctx.restore();

              ctx.strokeStyle = idStr === '792' ? '#fff4d4' : 'rgba(224, 202, 155, 0.68)';
              ctx.lineWidth = idStr === '792' ? 1.8 : 0.85;
              ctx.stroke();

              // A low relief bump map adds depth without the old embossed-stone look.
              if (traceFeat(bctx, f)) {
                bctx.fillStyle = '#888888';
                bctx.fill();
                bctx.save();
                bctx.clip();
                bctx.globalAlpha = 0.58;
                bctx.globalCompositeOperation = 'screen';
                bctx.fillStyle = bumpPat;
                bctx.fillRect(0, 0, W, H);
                bctx.restore();
                bctx.strokeStyle = '#ffffff';
                bctx.lineWidth = 1.1;
                bctx.stroke();
              }

              if (traceFeat(sctx, f)) {
                sctx.fillStyle = '#181818';
                sctx.fill();
              }
            });

            // Pass 3: Radiant golden factory burst on Gaziantep, Türkiye
            ctx.save();
            ctx.globalCompositeOperation = 'lighter';
            const fx = ((37.3833 + 180) / 360) * W;
            const fy = ((90 - 37.0662) / 180) * H;
            const fg = ctx.createRadialGradient(fx, fy, 0, fx, fy, 42);
            fg.addColorStop(0, 'rgba(248, 232, 192, 0.52)');
            fg.addColorStop(0.45, 'rgba(210, 174, 108, 0.22)');
            fg.addColorStop(1, 'rgba(0,0,0,0)');
            ctx.fillStyle = fg;
            ctx.beginPath(); ctx.arc(fx, fy, 64, 0, Math.PI * 2); ctx.fill();
            ctx.restore();

            // Cache clean base texture & country features for live Miniature-Earth country highlighting
            this.countriesFeatures = countries.features;
            this.traceFeat = traceFeat;
            this.baseTexCanvas = document.createElement('canvas');
            this.baseTexCanvas.width = W;
            this.baseTexCanvas.height = H;
            this.baseTexCanvas.getContext('2d').drawImage(this.texCanvas, 0, 0);

            this.globeTexture.needsUpdate = true;
            this.bumpTexture.needsUpdate = true;
            this.specTexture.needsUpdate = true;
            this.redrawCountryHighlight();
            setMapStatus('');
          } catch (e) { setMapStatus(mapErrorMessage); }
        }

        redrawCountryHighlight() {
          if (!this.baseTexCanvas || !this.countriesFeatures || !this.traceFeat) return;
          const ISO_BY_KEY = {
            turkey: '792', czechia: '203', egypt: '818', uae: '784',
            saudi_arabia: '682', oman: '512', qatar: '634', bahrain: '048',
            jordan: '400', kuwait: '414', libya: '434', morocco: '504',
            algeria: '012', poland: '616', italy: '380', spain: '724'
          };
          const ctx = this.texCanvas.getContext('2d');
          ctx.clearRect(0, 0, this.texCanvas.width, this.texCanvas.height);
          ctx.drawImage(this.baseTexCanvas, 0, 0);

          const activeKey = this.hoveredKey || this.selectedKey;
          const activeIso = activeKey ? ISO_BY_KEY[activeKey] : null;
          if (activeIso && activeIso !== '792') {
            const feat = this.countriesFeatures.find((f) => String(f.id || '').padStart(3, '0') === activeIso);
            if (feat && this.traceFeat(ctx, feat)) {
              const isHub = activeKey === 'czechia';
              ctx.save();
              ctx.shadowColor = isHub ? 'rgba(214, 178, 104, 0.55)' : 'rgba(28, 139, 139, 0.55)';
              ctx.shadowBlur = 8;
              ctx.globalAlpha = 0.32;
              ctx.fillStyle = isHub ? '#d4b26a' : '#2c8c8b';
              ctx.fill();
              ctx.globalAlpha = 1;
              ctx.strokeStyle = '#f6eedc';
              ctx.lineWidth = 1.8;
              ctx.stroke();
              ctx.restore();
            }
          }
          this.globeTexture.needsUpdate = true;
        }

        createPinSpriteTexture(variant) {
          const c = document.createElement('canvas');
          const W = 128, H = 160;
          c.width = W; c.height = H;
          const ctx = c.getContext('2d');
          ctx.clearRect(0, 0, W, H);

          if (variant === 'factory') {
            // Exact IMAGE 2 Factory Hub Emblem: dark warm bronze-gold circle with crisp ivory border & white factory icon
            const cx = 64, cy = 76, r = 42;
            ctx.save();
            ctx.shadowColor = 'rgba(246, 214, 146, 0.72)';
            ctx.shadowBlur = 18;
            ctx.fillStyle = '#5c4628';
            ctx.beginPath(); ctx.arc(cx, cy, r, 0, Math.PI * 2); ctx.fill();
            ctx.lineWidth = 5;
            ctx.strokeStyle = '#fff1cc';
            ctx.stroke();
            ctx.restore();

            // Inner subtle gold ring
            ctx.strokeStyle = 'rgba(235, 198, 122, 0.55)';
            ctx.lineWidth = 2;
            ctx.beginPath(); ctx.arc(cx, cy, r - 6, 0, Math.PI * 2); ctx.stroke();

            // Crisp white minimalist factory silhouette inside
            ctx.fillStyle = '#ffffff';
            ctx.beginPath();
            ctx.moveTo(43, 92); ctx.lineTo(43, 69); ctx.lineTo(54, 76); ctx.lineTo(54, 69);
            ctx.lineTo(66, 76); ctx.lineTo(66, 69); ctx.lineTo(76, 76);
            ctx.lineTo(76, 56); ctx.lineTo(84, 56); ctx.lineTo(84, 92);
            ctx.closePath();
            ctx.fill();
          } else {
            // Exact IMAGE 2 Partner Teardrop Pin: refined warm ivory-white teardrop with LUFLY teal inner dot
            const cx = 64, cy = 58, r = 28;
            ctx.save();
            ctx.shadowColor = 'rgba(6, 18, 22, 0.45)';
            ctx.shadowBlur = 12;
            ctx.shadowOffsetY = 4;
            ctx.fillStyle = '#f8f6f0';
            ctx.beginPath();
            ctx.arc(cx, cy, r, Math.PI * 0.82, Math.PI * 0.18, false);
            ctx.quadraticCurveTo(cx + 12, cy + 36, cx, 134);
            ctx.quadraticCurveTo(cx - 12, cy + 36, cx - r * Math.cos(Math.PI * 0.18), cy + r * Math.sin(Math.PI * 0.18));
            ctx.closePath();
            ctx.fill();
            ctx.lineWidth = 3.5;
            ctx.strokeStyle = variant === 'hub' ? '#c8a562' : '#187c7a';
            ctx.stroke();
            ctx.restore();

            // Inner LUFLY teal (or warm champagne for Czechia hub) dot
            ctx.fillStyle = variant === 'hub' ? '#b38942' : '#157c7a';
            ctx.beginPath(); ctx.arc(cx, cy, 11.5, 0, Math.PI * 2); ctx.fill();
          }

          const tex = new window.THREE.CanvasTexture(c);
          tex.minFilter = window.THREE.LinearFilter;
          tex.anisotropy = 4;
          return tex;
        }

        create3DLabelTexture(title, subtitle, variant, active) {
          const c = document.createElement('canvas');
          const W = 512, H = subtitle ? 168 : 112;
          c.width = W; c.height = H;
          const ctx = c.getContext('2d');
          ctx.clearRect(0, 0, W, H);

          const isFactory = variant === 'factory';
          const isHub = variant === 'hub';

          ctx.textAlign = 'center';
          ctx.textBaseline = 'middle';

          const drawRoundRect = (x, y, w, h, r) => {
            ctx.beginPath();
            ctx.moveTo(x + r, y);
            ctx.arcTo(x + w, y, x + w, y + h, r);
            ctx.arcTo(x + w, y + h, x, y + h, r);
            ctx.arcTo(x, y + h, x, y, r);
            ctx.arcTo(x, y, x + w, y, r);
            ctx.closePath();
          };

          if (isFactory) {
            const pw = 408, ph = 122, px = (W - pw) / 2, py = (H - ph) / 2, r = 24;
            ctx.save();
            ctx.shadowColor = 'rgba(7, 20, 24, 0.52)';
            ctx.shadowBlur = 18;
            ctx.fillStyle = 'rgba(20, 34, 36, 0.94)';
            drawRoundRect(px, py, pw, ph, r);
            ctx.fill();
            ctx.lineWidth = 3;
            ctx.strokeStyle = active ? '#f3ddb0' : 'rgba(222, 194, 138, 0.85)';
            ctx.stroke();
            ctx.restore();

            ctx.font = '700 38px "Plus Jakarta Sans", Inter, system-ui, sans-serif';
            ctx.fillStyle = '#ffffff';
            ctx.fillText(title, W / 2, H / 2 - 19);

            ctx.font = '600 28px "Plus Jakarta Sans", Inter, system-ui, sans-serif';
            ctx.fillStyle = '#e2c488';
            ctx.fillText(subtitle, W / 2, H / 2 + 25);
          } else {
            ctx.font = '600 34px "Plus Jakarta Sans", Inter, system-ui, sans-serif';
            const tw = ctx.measureText(title).width;
            const pw = Math.min(W - 24, Math.max(150, tw + 64));
            const ph = 66;
            const px = (W - pw) / 2;
            const py = (H - ph) / 2;

            ctx.save();
            ctx.shadowColor = 'rgba(6, 18, 22, 0.45)';
            ctx.shadowBlur = 14;
            ctx.fillStyle = active ? 'rgba(18, 92, 92, 0.96)' : 'rgba(18, 38, 42, 0.90)';
            drawRoundRect(px, py, pw, ph, ph / 2);
            ctx.fill();
            ctx.lineWidth = active ? 3 : 2;
            ctx.strokeStyle = active
              ? '#f0d8a8'
              : isHub ? 'rgba(222, 194, 138, 0.72)' : 'rgba(218, 226, 224, 0.36)';
            ctx.stroke();
            ctx.restore();

            ctx.fillStyle = active ? '#ffffff' : isHub ? '#f5e4be' : '#f0f5f4';
            ctx.fillText(title, W / 2, H / 2 + 1);
          }

          const tex = new window.THREE.CanvasTexture(c);
          tex.minFilter = window.THREE.LinearFilter;
          tex.anisotropy = 4;
          return { tex, aspect: W / H };
        }

        buildMarkers() {
          const THREE = window.THREE;
          this.markersGroup = new THREE.Group();
          this.globeGroup.add(this.markersGroup);
          globeLabelsEl.innerHTML = '';

          this.hoveredKey = null;
          this.selectedKey = selectedKey;
          this.hitTargets = [];

          const pinTexFactory = this.createPinSpriteTexture('factory');
          const pinTexHub     = this.createPinSpriteTexture('hub');
          const pinTexPartner = this.createPinSpriteTexture('partner');

          const upVec = new THREE.Vector3(0, 1, 0);

          NETWORK_DATA.agents.forEach((agent) => {
            const isFactory = agent.key === 'turkey';
            const isGoldHub = agent.marker === 'gold_hub';
            const isGreen = agent.marker === 'green';

            const surfacePos = latLonToVec3(agent.latitude, agent.longitude, GLOBE_RADIUS + 0.003);
            const normal = surfacePos.clone().normalize();

            const pinRoot = new THREE.Group();
            pinRoot.position.copy(surfacePos);
            pinRoot.quaternion.setFromUnitVectors(upVec, normal);

            // 1) Subtle concentric warm champagne surface halos (exact IMAGE 2 destination node rings!)
            const glowDiscGeo = new THREE.CircleGeometry(isFactory ? 0.082 : 0.046, 28);
            const glowDiscMat = new THREE.MeshBasicMaterial({
              color: 0xe6c88a,
              transparent: true,
              opacity: isFactory ? 0.34 : 0.20,
              depthWrite: false
            });
            const glowDisc = new THREE.Mesh(glowDiscGeo, glowDiscMat);
            glowDisc.rotation.x = -Math.PI / 2;
            glowDisc.position.y = 0.002;
            pinRoot.add(glowDisc);

            const innerRingGeo = new THREE.RingGeometry(isFactory ? 0.056 : 0.030, isFactory ? 0.064 : 0.036, 32);
            const innerRingMat = new THREE.MeshBasicMaterial({
              color: 0xf2dbb0,
              transparent: true,
              opacity: isFactory ? 0.85 : 0.65,
              side: THREE.DoubleSide,
              depthWrite: false
            });
            const innerRing = new THREE.Mesh(innerRingGeo, innerRingMat);
            innerRing.rotation.x = -Math.PI / 2;
            innerRing.position.y = 0.004;
            pinRoot.add(innerRing);

            let pulseRing = null;
            if (isFactory || isGoldHub || isGreen) {
              const outerRingGeo = new THREE.RingGeometry(isFactory ? 0.088 : 0.048, isFactory ? 0.095 : 0.053, 32);
              const outerRingMat = new THREE.MeshBasicMaterial({
                color: 0xebd2a0,
                transparent: true,
                opacity: isFactory ? 0.55 : 0.34,
                side: THREE.DoubleSide,
                depthWrite: false
              });
              pulseRing = new THREE.Mesh(outerRingGeo, outerRingMat);
              pulseRing.rotation.x = -Math.PI / 2;
              pulseRing.position.y = 0.004;
              pinRoot.add(pulseRing);
            }

            // 2) Exact IMAGE 2 Pin Sprite (warm bronze factory emblem for Türkiye; white-and-teal teardrop pin for partners!)
            const pinBody = new THREE.Group();
            const pinTex = isFactory ? pinTexFactory : isGoldHub ? pinTexHub : pinTexPartner;
            const pinSpriteMat = new THREE.SpriteMaterial({
              map: pinTex,
              transparent: true,
              depthTest: true,
              depthWrite: false,
              sizeAttenuation: true
            });
            const pinSprite = new THREE.Sprite(pinSpriteMat);
            const pinH = isFactory ? 0.19 : 0.14;
            pinSprite.scale.set(pinH * (128 / 160), pinH, 1);
            pinSprite.position.y = isFactory ? 0.075 : 0.058;
            pinSprite.userData = { key: agent.key };
            pinBody.add(pinSprite);
            this.hitTargets.push(pinSprite);

            pinRoot.add(pinBody);
            this.markersGroup.add(pinRoot);

            // 3) Screen-space country plaque. Unlike a sprite fixed to the
            // sphere, this can move around its pin when the camera gets close.
            const variant = isFactory ? 'factory' : isGoldHub ? 'hub' : isGreen ? 'green' : 'agent';
            const labelTitle = isFactory ? (agent.name || 'LUFLY Factory') : (agent.label || agent.country);
            const labelSub = isFactory ? agent.country : '';
            const label = document.createElement('button');
            label.type = 'button';
            label.className = `globe-label globe-label--${variant}`;
            label.dataset.globeLabel = agent.key;
            label.setAttribute('aria-label', `${labelTitle}${labelSub ? `, ${labelSub}` : ''}`);
            label.setAttribute('aria-pressed', String(agent.key === selectedKey));
            const titleElement = document.createElement('span');
            titleElement.className = 'globe-label-title';
            titleElement.textContent = labelTitle;
            label.appendChild(titleElement);
            if (labelSub) {
              const subtitleElement = document.createElement('span');
              subtitleElement.className = 'globe-label-subtitle';
              subtitleElement.textContent = labelSub;
              label.appendChild(subtitleElement);
            }
            label.addEventListener('pointerdown', (event) => event.stopPropagation());
            label.addEventListener('click', (event) => {
              event.stopPropagation();
              selectLocation(agent.key, true);
            });
            globeLabelsEl.appendChild(label);
            this.labelNodes[agent.key] = label;
            this.labelSizes[agent.key] = { width: 0, height: 0 };

            this.markerEntries.push({
              agent,
              head: pinSprite,
              pinRoot,
              pinBody,
              pulseRing,
              labelElement: label,
              surfacePos,
              normal,
              lift: 0
            });
          });
        }

        buildRoutes() {
          this.routeCanvas = document.createElement('canvas');
          this.routeCanvas.className = 'globe-route-canvas';
          this.routeCanvas.setAttribute('aria-hidden', 'true');
          globeLabelsEl.prepend(this.routeCanvas);
          this.routeContext = this.routeCanvas.getContext('2d');

          NETWORK_DATA.routes.forEach((rt, idx) => {
            const fromA = agentMap[rt.from];
            const toA = agentMap[rt.to];
            if (!fromA || !toA) return;
            const isPrimary = rt.style === 'highlighted' || rt.from === 'turkey';
            this.routeEntries.push({
              rt,
              coreOpacity: isPrimary ? 0.98 : 0.86,
              glowOpacity: isPrimary ? 0.34 : 0.22,
              speed: isPrimary ? 0.16 : 0.12 + (idx % 4) * 0.015,
              offset: (idx * 0.19) % 1,
            });
          });
        }

        resizeRouteCanvas(width, height) {
          if (!this.routeCanvas || !this.routeContext) return;
          const ratio = Math.min(window.devicePixelRatio || 1, 2);
          this.routePixelRatio = ratio;
          this.routeWidth = width;
          this.routeHeight = height;
          this.routeCanvas.width = Math.max(1, Math.floor(width * ratio));
          this.routeCanvas.height = Math.max(1, Math.floor(height * ratio));
          this.routeCanvas.style.width = `${width}px`;
          this.routeCanvas.style.height = `${height}px`;
        }

        drawRoutes(t) {
          if (!this.routeContext || !this.routeCanvas || !this.markerEntries.length) return;
          const ctx = this.routeContext;
          const width = this.routeWidth || globeViewport.clientWidth;
          const height = this.routeHeight || globeViewport.clientHeight;
          const ratio = this.routePixelRatio || 1;
          ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
          ctx.clearRect(0, 0, width, height);
          ctx.lineCap = 'round';
          ctx.lineJoin = 'round';
          const markers = new Map(this.markerEntries.map((marker) => [marker.agent.key, marker]));

          this.routeEntries.forEach((route) => {
            const from = markers.get(route.rt.from);
            const to = markers.get(route.rt.to);
            if (!from || !to || from.facing <= 0.08 || to.facing <= 0.08) return;
            const start = { x: from.anchorScreenX ?? from.screenX, y: from.anchorScreenY ?? from.screenY };
            const end = { x: to.anchorScreenX ?? to.screenX, y: to.anchorScreenY ?? to.screenY };
            const dx = end.x - start.x;
            const dy = end.y - start.y;
            const distance = Math.hypot(dx, dy);
            if (distance < 1) return;
            const key = `${route.rt.from}:${route.rt.to}`;
            const routeWidth = globeViewport.clientWidth;
            const fanSet = !this.compact
              ? ROUTE_FAN_PARAMS.desktop
              : (routeWidth < 310 ? ROUTE_FAN_PARAMS.narrow : routeWidth < 350 ? ROUTE_FAN_PARAMS.medium : ROUTE_FAN_PARAMS.compact);
            let fanParams = fanSet[key] || [0, 0.65];
            const zoomOverride = COMPACT_ZOOM_ROUTE_OVERRIDES[key];
            if (fanSet === ROUTE_FAN_PARAMS.compact && zoomOverride) {
              const zoom = this.fitCamZ ? this.camZ / this.fitCamZ : 1;
              const blend = Math.min(1, Math.abs(zoom - 1) / 0.25);
              fanParams = [
                fanParams[0] + (zoomOverride[0] - fanParams[0]) * blend,
                fanParams[1] + (zoomOverride[1] - fanParams[1]) * blend,
              ];
            }
            const midAngle = Math.atan2(dy, dx) + fanParams[0] * Math.PI / 180;
            const midRadius = distance * fanParams[1];
            const mid = {
              x: start.x + Math.cos(midAngle) * midRadius,
              y: start.y + Math.sin(midAngle) * midRadius,
            };
            const control = {
              x: 2 * mid.x - (start.x + end.x) / 2,
              y: 2 * mid.y - (start.y + end.y) / 2,
            };
            const primary = route.rt.style === 'highlighted' || route.rt.from === 'turkey';
            const coreColor = primary ? '#fff3c4' : '#f4e3b5';
            const glowColor = primary ? '#f0bd64' : '#d8ae62';
            route.screenCurve = { start, control, end };

            ctx.beginPath();
            ctx.moveTo(start.x, start.y);
            ctx.quadraticCurveTo(control.x, control.y, end.x, end.y);
            const routeScale = this.compact ? 0.72 : 1;
            ctx.strokeStyle = glowColor;
            ctx.shadowColor = glowColor;
            ctx.shadowBlur = (primary ? 12 : 9) * routeScale;
            ctx.lineWidth = (primary ? 6 : 4.5) * routeScale;
            ctx.globalAlpha = Math.min(0.42, (route.glowOpacity || 0.2) * 0.72);
            ctx.stroke();

            ctx.strokeStyle = coreColor;
            ctx.shadowColor = coreColor;
            ctx.shadowBlur = 5 * routeScale;
            ctx.lineWidth = (primary ? 1.8 : 1.4) * routeScale;
            ctx.globalAlpha = route.coreOpacity ?? 0.9;
            ctx.stroke();

            const u = (t * route.speed + route.offset) % 1;
            const inv = 1 - u;
            const bead = {
              x: inv * inv * start.x + 2 * inv * u * control.x + u * u * end.x,
              y: inv * inv * start.y + 2 * inv * u * control.y + u * u * end.y,
            };
            ctx.beginPath();
            ctx.arc(bead.x, bead.y, (primary ? 2.2 : 1.6) * routeScale, 0, Math.PI * 2);
            ctx.fillStyle = primary ? '#fff7d6' : '#f4e3b5';
            ctx.shadowColor = coreColor;
            ctx.shadowBlur = 9 * routeScale;
            ctx.globalAlpha = 0.92;
            ctx.fill();
            ctx.globalAlpha = 1;
            ctx.shadowBlur = 0;
          });
        }

        focusLocation(key) {
          const a = agentMap[key];
          if (!a) return;
          const t = latLonToTargetRotation(a.latitude, a.longitude);
          this.targetRotY = t.rotY;
          this.targetRotX = t.rotX;
          this.targetViewZoom = key === 'turkey' ? 1 : 0.82;
          this.autoDrift = false;
        }

        showFactoryView() {
          const t = latLonToTargetRotation(32.5, 24.0);
          this.targetRotY = t.rotY;
          this.targetRotX = t.rotX;
          this.targetViewZoom = 1;
          this.autoDrift = false;
        }

        showGlobalView() {
          const t = latLonToTargetRotation(35.0, 22.0);
          this.targetRotY = t.rotY;
          this.targetRotX = t.rotX;
          this.targetViewZoom = 1;
          this.autoDrift = true;
        }

        zoomBy(delta) {
          this.targetViewZoom = Math.max(0.62, Math.min(1.4, this.targetViewZoom + delta / (this.fitCamZ || 5.2)));
        }

        highlightSelection(key) {
          this.selectedKey = key;
          Object.entries(this.labelNodes).forEach(([k, el]) => {
            el.classList.toggle('is-selected', k === key);
            el.setAttribute('aria-pressed', String(k === key));
          });
          this.redrawCountryHighlight();
          this.routeEntries.forEach((route) => {
            const connected = route.rt.from === key || route.rt.to === key;
            route.coreOpacity = connected ? 0.98 : 0.62;
            route.glowOpacity = connected ? 0.44 : 0.24;
          });
        }

        raycastPin(clientX, clientY) {
          if (!this.camera || !this.hitTargets || !this.hitTargets.length) return null;
          const rect = globeViewport.getBoundingClientRect();
          if (clientX < rect.left || clientX > rect.right || clientY < rect.top || clientY > rect.bottom) return null;
          const ndc = new window.THREE.Vector2(
            ((clientX - rect.left) / rect.width) * 2 - 1,
            -((clientY - rect.top) / rect.height) * 2 + 1
          );
          const ray = new window.THREE.Raycaster();
          ray.setFromCamera(ndc, this.camera);
          const hits = ray.intersectObjects(this.hitTargets, false);
          return hits.length > 0 ? hits[0].object.userData.key : null;
        }

        bindPointer() {
          let downPt = { x: 0, y: 0 };
          globeViewport.addEventListener('pointerdown', (e) => {
            if (e.target.closest('button')) return;
            this.dragging = true;
            this.autoDrift = false;
            this.lastPtr = { x: e.clientX, y: e.clientY };
            downPt = { x: e.clientX, y: e.clientY };
          });
          window.addEventListener('pointermove', (e) => {
            if (this.dragging) {
              const dx = e.clientX - this.lastPtr.x;
              const dy = e.clientY - this.lastPtr.y;
              this.lastPtr = { x: e.clientX, y: e.clientY };
              this.targetRotY += dx * 0.0052;
              this.targetRotX = Math.max(-1.05, Math.min(1.05, this.targetRotX + dy * 0.0052));
              if (prefersReducedMotion) this.render(0);
              return;
            }
            // Live Miniature-Earth 3D pin hover detection
            const hitKey = this.raycastPin(e.clientX, e.clientY);
            if (hitKey !== this.hoveredKey) {
              this.hoveredKey = hitKey;
              globeViewport.style.cursor = hitKey ? 'pointer' : 'grab';
              this.redrawCountryHighlight();
            }
          }, { passive: true });
          window.addEventListener('pointerup', (e) => {
            const wasDragging = this.dragging;
            this.dragging = false;
            if (!wasDragging) return;
            if (Math.hypot(e.clientX - downPt.x, e.clientY - downPt.y) < 6) {
              const hitKey = this.raycastPin(e.clientX, e.clientY);
              if (hitKey) selectLocation(hitKey, true);
            }
          }, { passive: true });
          globeViewport.addEventListener('wheel', (e) => {
            e.preventDefault();
            this.zoomBy(e.deltaY > 0 ? 0.28 : -0.28);
          }, { passive: false });
        }

        updateLabels() {
          if (!this.camera || !this.markerEntries.length) return;
          const width = globeViewport.clientWidth;
          const height = globeViewport.clientHeight;
          if (!width || !height) return;

          const margin = this.compact ? 6 : 12;
          const gap = this.compact ? 7 : 11;
          const pinRadius = this.compact ? 12 : 13;
          const padding = 4;
          const priority = [
            'turkey', 'czechia', 'egypt', 'uae', 'jordan', 'saudi_arabia',
            'kuwait', 'qatar', 'bahrain', 'oman', 'poland', 'italy', 'spain',
            'morocco', 'algeria', 'libya'
          ];
          const overlapArea = (a, b) => {
            const w = Math.min(a.x + a.w, b.x + b.w) - Math.max(a.x, b.x);
            const h = Math.min(a.y + a.h, b.y + b.h) - Math.max(a.y, b.y);
            return w > 0 && h > 0 ? w * h : 0;
          };
          const clamp = (value, min, max) => Math.max(min, Math.min(max, value));
          const entries = this.markerEntries.map((marker, index) => {
            const label = marker.labelElement;
            const key = marker.agent.key;
            let size = this.labelSizes[key];
            if (!size || !size.width || !size.height) {
              size = { width: label.offsetWidth, height: label.offsetHeight };
              this.labelSizes[key] = size;
            }
            const onScreen = marker.facing > 0.10 && marker.screenZ > -1 && marker.screenZ < 1
              && marker.screenX > -width * 0.15 && marker.screenX < width * 1.15
              && marker.screenY > -height * 0.15 && marker.screenY < height * 1.15;
            return {
              marker, label, key, index, size, onScreen,
              x: marker.screenX, y: marker.screenY,
              rank: key === selectedKey ? -3 : key === this.hoveredKey ? -2 : (priority.indexOf(key) < 0 ? priority.length : priority.indexOf(key)),
            };
          });

          const pinBoxes = entries.filter((entry) => entry.onScreen).map((entry) => ({
            x: entry.x - pinRadius - 3,
            y: entry.y - pinRadius - 6,
            w: (pinRadius + 3) * 2,
            h: (pinRadius + 6) * 2,
          }));
          const placed = [];
          const hidden = (entry) => {
            entry.label.style.visibility = 'hidden';
            entry.label.style.opacity = '0';
            entry.label.tabIndex = -1;
            entry.label.dataset.visible = 'false';
          };

          entries.sort((a, b) => a.rank - b.rank || a.index - b.index);

          entries.forEach((entry) => {
            if (!entry.onScreen || entry.size.width < 1 || entry.size.height < 1) {
              hidden(entry);
              return;
            }
            const { label, size, x, y, key } = entry;
            const candidates = [];
            const directions = [
              [1, 0], [-1, 0], [0, -1], [0, 1],
              [1, -1], [-1, -1], [1, 1], [-1, 1],
            ];
            const reaches = this.compact ? [0, 18, 38, 62, 90, 124] : [0, 18, 38, 62, 90];
            reaches.forEach((reach, ring) => {
              directions.forEach(([dx, dy], directionIndex) => {
                if (ring > 2 && dx !== 0 && dy !== 0) return;
                const horizontal = dx * (size.width / 2 + pinRadius + gap + reach);
                const vertical = dy * (size.height / 2 + pinRadius + gap + reach);
                let left = x + horizontal - size.width / 2;
                let top = y + vertical - size.height / 2;
                left = clamp(left, margin, Math.max(margin, width - margin - size.width));
                top = clamp(top, margin, Math.max(margin, height - margin - size.height));
                const rect = { x: left, y: top, w: size.width, h: size.height };
                const padded = {
                  x: left - padding, y: top - padding,
                  w: size.width + padding * 2, h: size.height + padding * 2,
                };
                let score = Math.hypot(left + size.width / 2 - x, top + size.height / 2 - y) * 0.08;
                score += directionIndex * 0.15 + ring * 0.4;
                let collision = false;
                pinBoxes.forEach((box) => {
                  const area = overlapArea(padded, box);
                  if (area > 0) {
                    collision = true;
                    score += 100000 + area * 20;
                  }
                });
                placed.forEach((other) => {
                  const area = overlapArea(padded, other);
                  if (area > 0) {
                    collision = true;
                    score += 100000 + area * 25;
                  }
                });
                candidates.push({ rect, score, collision });
              });
            });
            candidates.sort((a, b) => a.score - b.score);
            const best = candidates[0];
            // Never show a label on top of a pin or another label. At close zoom
            // a low-priority label may disappear, while the selected one gets first
            // choice of the available space.
            if (!best || best.collision) {
              hidden(entry);
              return;
            }
            const rect = best.rect;
            label.style.left = `${rect.x + rect.w / 2}px`;
            label.style.top = `${rect.y + rect.h / 2}px`;
            label.style.visibility = 'visible';
            label.style.opacity = '1';
            label.tabIndex = 0;
            label.dataset.visible = 'true';
            label.classList.toggle('is-selected', key === selectedKey);
            label.classList.toggle('is-hovered', key === this.hoveredKey);
            placed.push({
              x: rect.x - padding, y: rect.y - padding,
              w: rect.w + padding * 2, h: rect.h + padding * 2,
            });
          });
        }

        resize() {
          if (!this.renderer || !this.camera) return;
          const rect = globeViewport.getBoundingClientRect();
          const w = Math.max(1, Math.floor(rect.width));
          const h = Math.max(1, Math.floor(rect.height));
          this.renderer.setSize(w, h, false);
          this.resizeRouteCanvas(w, h);
          this.camera.aspect = w / h;
          this.compact = this.camera.aspect < 0.95;
          this.camera.updateProjectionMatrix();
          this.labelSizes = {};

          const verticalFov = window.THREE.MathUtils.degToRad(this.camera.fov * 0.5);
          const widthFactor = Math.min(1, this.camera.aspect);
          // Fill the wide desktop stage like the reference composition. Keep the
          // extra breathing room on narrow screens so labels remain usable.
          const fitRadius = GLOBE_RADIUS * (this.compact ? 1.22 : 1.05);
          this.fitCamZ = fitRadius / (Math.tan(verticalFov) * widthFactor);
          const targetZ = this.fitCamZ * this.targetViewZoom;
          if (!this.hasSized) {
            this.camZ = targetZ;
            this.hasSized = true;
          }
          if (prefersReducedMotion) this.render(0);
        }

        start() {
          if (this.rafId) return;
          if (prefersReducedMotion) { this.render(0); return; }
          const tick = (now) => {
            this.rafId = requestAnimationFrame(tick);
            if (!this.visible || document.hidden) return;
            this.render((now - this.startTime) * 0.001);
          };
          this.rafId = requestAnimationFrame(tick);
        }

        render(t) {
          if (!this.isWebGL) return;
          if (this.autoDrift && !this.dragging && !prefersReducedMotion) {
            this.targetRotY += 0.0004;
          }
          const desiredCamZ = this.fitCamZ * this.targetViewZoom;
          if (prefersReducedMotion) {
            this.rotY = this.targetRotY;
            this.rotX = this.targetRotX;
            this.camZ = desiredCamZ;
          } else {
            this.rotY += (this.targetRotY - this.rotY) * 0.085;
            this.rotX += (this.targetRotX - this.rotX) * 0.085;
            this.camZ += (desiredCamZ - this.camZ) * 0.09;
          }

          this.globeGroup.rotation.y = this.rotY;
          this.globeGroup.rotation.x = this.rotX;
          this.camera.position.z = this.camZ;
          this.globeGroup.updateMatrixWorld(true);

          // Animate the 3D pins and project their anchors for the DOM label layout.
          const worldNorm = new window.THREE.Vector3();
          const worldPos = new window.THREE.Vector3();
          const camDir = new window.THREE.Vector3();
          const projected = new window.THREE.Vector3();

          this.markerEntries.forEach((m, i) => {
            const isHot = m.agent.key === this.hoveredKey || m.agent.key === this.selectedKey;
            const targetLift = isHot ? 1 : 0;
            m.lift += (targetLift - m.lift) * 0.16;
            const sc = (this.compact ? 1.22 : 1) * (1 + m.lift * 0.26);
            m.pinBody.scale.set(sc, sc, sc);
            m.pinBody.position.y = m.lift * 0.025;

            if (m.pulseRing) {
              const p = (t * 0.85 + i * 0.23) % 1;
              const rs = 1 + p * 1.15;
              m.pulseRing.scale.set(rs, rs, 1);
              m.pulseRing.material.opacity = (1 - p) * (m.agent.key === 'turkey' ? 0.78 : 0.5);
            }

            m.head.getWorldPosition(worldPos);
            worldNorm.copy(m.normal).transformDirection(this.globeGroup.matrixWorld);
            camDir.copy(this.camera.position).sub(worldPos).normalize();
            m.facing = worldNorm.dot(camDir);
            projected.copy(worldPos).project(this.camera);
            m.screenX = (projected.x * 0.5 + 0.5) * globeViewport.clientWidth;
            m.screenY = (-projected.y * 0.5 + 0.5) * globeViewport.clientHeight;
            m.screenZ = projected.z;

            // Routes stay anchored to the country surface, not to the animated
            // pin sprite. Selection lift must not move a route endpoint.
            m.pinRoot.getWorldPosition(worldPos);
            projected.copy(worldPos).project(this.camera);
            m.anchorScreenX = (projected.x * 0.5 + 0.5) * globeViewport.clientWidth;
            m.anchorScreenY = (-projected.y * 0.5 + 0.5) * globeViewport.clientHeight;
          });

          this.drawRoutes(t);
          this.updateLabels();


          this.renderer.render(this.scene, this.camera);
        }
      }



  function initializeGlobe() {
    if (globeInitializationStarted || globe) return;
    if (document.documentElement.classList.contains('has-intro') && !prefersReducedMotion) return;

    globeInitializationStarted = true;
    setMapStatus(mapLoadingMessage);
    try {
      globe = new Lufly3DGlobe();
    } catch (error) {
      globe = null;
    }
    if (!globe || !globe.isWebGL) {
      setMapStatus(mapErrorMessage);
      return;
    }

    globe.visible = mapVisible;
    globe.highlightSelection(selectedKey);
    if (currentMode === 'factory') globe.showFactoryView();
    else globe.showGlobalView();
    if (prefersReducedMotion) globe.render(0);
  }

  const setMode = (mode) => {
    currentMode = mode;
    root.querySelectorAll('[data-globe-mode]').forEach((button) => {
      const active = button.dataset.globeMode === mode;
      button.classList.toggle('active', active);
      button.setAttribute('aria-selected', String(active));
    });
    if (mode === 'factory') selectLocation('turkey', false);
    if (!globe) return;
    if (mode === 'factory') globe.showFactoryView();
    else globe.showGlobalView();
    if (prefersReducedMotion) globe.render(0);
  };

  root.querySelectorAll('[data-globe-mode]').forEach((button) => {
    button.addEventListener('click', () => setMode(button.dataset.globeMode));
  });

  root.querySelector('#btn-center-factory')?.addEventListener('click', () => {
    setMode('factory');
    selectLocation('turkey', true);
  });
  root.querySelector('#globe-zoom-in')?.addEventListener('click', () => {
    globe?.zoomBy(-0.48);
    if (prefersReducedMotion) globe?.render(0);
  });
  root.querySelector('#globe-zoom-out')?.addEventListener('click', () => {
    globe?.zoomBy(0.48);
    if (prefersReducedMotion) globe?.render(0);
  });
  root.querySelector('#globe-reset')?.addEventListener('click', () => {
    setMode('factory');
  });

  locationData.forEach((location) => {
    const key = location.dataset.agentPin;
    location.addEventListener('click', () => selectLocation(key, true));
    location.addEventListener('focus', () => selectLocation(key, false));
    location.addEventListener('keydown', (event) => {
      if (event.key !== 'Enter' && event.key !== ' ') return;
      event.preventDefault();
      selectLocation(key, true);
    });
  });

  const detailsDialog = root.querySelector('[data-agent-details-dialog]');
  const detailsDialogContent = root.querySelector('[data-agent-details-dialog-content]');
  const closeDetailsDialog = () => {
    if (!detailsDialog) return;
    if (typeof detailsDialog.close === 'function') detailsDialog.close();
    else detailsDialog.removeAttribute('open');
  };
  root.querySelectorAll('[data-agent-details-open]').forEach((button) => {
    button.addEventListener('click', () => {
      const card = button.closest('[data-agent-card]');
      if (!card || !detailsDialog || !detailsDialogContent) return;
      const copy = card.cloneNode(true);
      copy.removeAttribute('id');
      copy.removeAttribute('data-agent-card');
      copy.removeAttribute('hidden');
      copy.classList.add('agents-map-card--dialog');
      copy.querySelectorAll('[id]').forEach((element) => element.removeAttribute('id'));
      copy.querySelectorAll('[data-agent-details-open]').forEach((element) => element.remove());
      detailsDialogContent.replaceChildren(copy);
      if (typeof detailsDialog.showModal === 'function') {
        if (!detailsDialog.open) detailsDialog.showModal();
      } else {
        detailsDialog.setAttribute('open', '');
      }
    });
  });
  root.querySelectorAll('[data-agent-details-close]').forEach((button) => {
    button.addEventListener('click', closeDetailsDialog);
  });
  detailsDialog?.addEventListener('click', (event) => {
    if (event.target === detailsDialog) closeDetailsDialog();
  });

  mapVisible = !('IntersectionObserver' in window);
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
      mapVisible = entries[0] ? entries[0].isIntersecting : true;
      // The finder remains available through its button, but its one-time promo
      // must not cover the representative card while this section is in view.
      document.body.classList.toggle('agents-map-in-view', mapVisible);
      if (globe) globe.visible = mapVisible;
      if (mapVisible) initializeGlobe();
    }, { threshold: 0.05, rootMargin: '300px 0px' });
    observer.observe(root);
  } else {
    initializeGlobe();
  }

  document.addEventListener('lufly:intro-finished', () => {
    if (mapVisible || !('IntersectionObserver' in window)) initializeGlobe();
  });

  let resizeRaf = null;
  window.addEventListener('resize', () => {
    if (resizeRaf) cancelAnimationFrame(resizeRaf);
    resizeRaf = requestAnimationFrame(() => globe?.resize());
  }, { passive: true });

  selectLocation(selectedKey, false);
  setMode('factory');
})();
