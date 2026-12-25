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

          // Geographically focused, large-scale framing centered on Europe, North Africa, Middle East & Gulf
          const initRot = latLonToTargetRotation(35.2, 23.8);
          this.rotY = initRot.rotY;
          this.rotX = initRot.rotX;
          this.targetRotY = initRot.rotY;
          this.targetRotX = initRot.rotX;
          this.fitCamZ = 4.62;
          this.camZ = 4.62;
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

          // Hand-tuned screen-space label offsets (px) so ALL 16 countries display cleanly without overlap!
          this.labelOffsets = {
            spain:        { dx:  18, dy:  -2 },
            morocco:      { dx:  16, dy:  14 },
            algeria:      { dx:  18, dy:   0 },
            libya:        { dx:  18, dy:   8 },
            egypt:        { dx:  16, dy:  14 },
            jordan:       { dx:  16, dy: -14 },
            saudi_arabia: { dx: -62, dy:  22 },
            kuwait:       { dx:  20, dy: -18 },
            bahrain:      { dx:  24, dy:  -4 },
            qatar:        { dx:  28, dy:  10 },
            uae:          { dx: -16, dy:  22 },
            oman:         { dx:  26, dy:  24 },
            italy:        { dx:  16, dy:   8 },
            czechia:      { dx: -36, dy: -24 },
            poland:       { dx:  18, dy: -14 }
          };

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
            this.camera.position.set(0, 0.28, this.camZ);

            // Natural architectural studio lighting (warm ivory key, cool slate fill, subtle rim — zero harsh sci-fi glare)
            this.scene.add(new THREE.AmbientLight(0xc8d2d2, 0.56));
            const keyLight = new THREE.DirectionalLight(0xfff3de, 0.96);
            keyLight.position.set(4.8, 4.4, 5.2);
            this.scene.add(keyLight);
            const fillLight = new THREE.DirectionalLight(0x7aa6ad, 0.34);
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
              bumpScale: 0.118,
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
            this.bindPointer();
            if ('ResizeObserver' in window) {
              this.resizeObserver = new ResizeObserver(() => this.resize());
              this.resizeObserver.observe(globeViewport);
            }
            this.start();
          } catch (err) {
            this.isWebGL = false;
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

            // Pass 1: Subtle dark bathymetric coastal shelf (exact IMAGE 2 moody depth — NO bright turquoise!)
            ctx.save();
            ctx.shadowColor = 'rgba(14, 58, 66, 0.55)';
            ctx.shadowBlur = 14;
            countries.features.forEach((f) => {
              if (!traceFeat(ctx, f)) return;
              ctx.fillStyle = '#0a2d35';
              ctx.fill();
            });
            ctx.restore();

            ctx.save();
            ctx.shadowColor = 'rgba(2, 16, 20, 0.92)';
            ctx.shadowBlur = 10;
            ctx.shadowOffsetX = 4;
            ctx.shadowOffsetY = 5;
            countries.features.forEach((f) => {
              if (!traceFeat(ctx, f)) return;
              ctx.fillStyle = '#062b32';
              ctx.fill();
            });
            ctx.restore();

            // Pass 2: Exact IMAGE 2 Muted Natural Earth & Weathered Stone Continents (rich contrast for ivory routes!)
            const stoneGrad = ctx.createLinearGradient(0, 0, W, H);
            stoneGrad.addColorStop(0.0, '#827c6c');
            stoneGrad.addColorStop(0.35, '#736d5e');
            stoneGrad.addColorStop(0.68, '#5f5b4f');
            stoneGrad.addColorStop(1.0, '#6e6859');

            countries.features.forEach((f) => {
              const idStr = String(f.id || '').padStart(3, '0');
              if (!traceFeat(ctx, f)) return;

              // Base travertine fill
              if (idStr === '792') {
                // Türkiye highlighted in refined warm champagne-gold with crisp ivory border
                ctx.save();
                ctx.shadowColor = 'rgba(218, 182, 108, 0.72)';
                ctx.shadowBlur = 14;
                ctx.fillStyle = '#c5a56a';
                ctx.fill();
                ctx.restore();
              } else {
                ctx.fillStyle = stoneGrad;
                ctx.fill();
              }

              // Overlay subtle topographic mountain-ridge shading onto landmass
              ctx.save();
              ctx.clip();
              ctx.globalAlpha = idStr === '792' ? 0.22 : 0.46;
              ctx.globalCompositeOperation = 'multiply';
              ctx.fillStyle = noisePat;
              ctx.fillRect(0, 0, W, H);
              ctx.restore();

              // Embossed golden-bronze country borders (exact tactile look of image_666699.png)
              ctx.strokeStyle = idStr === '792' ? '#fff4d4' : 'rgba(214, 188, 134, 0.78)';
              ctx.lineWidth = idStr === '792' ? 2.4 : 1.05;
              ctx.stroke();

              // Paint elevated 3D bump heightfield + mountain ridges into bumpCanvas
              if (traceFeat(bctx, f)) {
                bctx.fillStyle = '#888888';
                bctx.fill();
                bctx.save();
                bctx.clip();
                bctx.globalAlpha = 0.78;
                bctx.globalCompositeOperation = 'screen';
                bctx.fillStyle = bumpPat;
                bctx.fillRect(0, 0, W, H);
                bctx.restore();
                bctx.strokeStyle = '#ffffff';
                bctx.lineWidth = 1.4;
                bctx.stroke();
              }

              // Landmasses are matte stone (dark in specularMap so only ocean water gleams!)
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
              ctx.shadowBlur = 12;
              ctx.fillStyle = isHub ? '#d4b26a' : '#2c8c8b';
              ctx.fill();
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

          const label3DOffsets = {
            turkey:       { e:  0.17, n:  0.14, r: 0.21 },
            czechia:      { e:  0.14, n: -0.02, r: 0.14 },
            poland:       { e:  0.14, n:  0.04, r: 0.14 },
            italy:        { e: -0.14, n:  0.01, r: 0.14 },
            spain:        { e:  0.14, n:  0.00, r: 0.14 },
            morocco:      { e:  0.16, n: -0.02, r: 0.14 },
            algeria:      { e:  0.15, n: -0.03, r: 0.14 },
            libya:        { e:  0.14, n: -0.03, r: 0.14 },
            egypt:        { e:  0.13, n: -0.04, r: 0.14 },
            jordan:       { e:  0.14, n: -0.02, r: 0.14 },
            saudi_arabia: { e:  0.18, n: -0.03, r: 0.14 },
            kuwait:       { e:  0.14, n:  0.04, r: 0.14 },
            bahrain:      { e:  0.17, n:  0.00, r: 0.14 },
            qatar:        { e:  0.17, n: -0.04, r: 0.14 },
            uae:          { e: -0.04, n: -0.09, r: 0.15 },
            oman:         { e:  0.16, n: -0.07, r: 0.14 }
          };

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
            const pinH = isFactory ? 0.165 : 0.115;
            pinSprite.scale.set(pinH * (128 / 160), pinH, 1);
            pinSprite.position.y = isFactory ? 0.065 : 0.048;
            pinSprite.userData = { key: agent.key };
            pinBody.add(pinSprite);
            this.hitTargets.push(pinSprite);

            pinRoot.add(pinBody);
            this.markersGroup.add(pinRoot);

            // 3) Crisp 3D WebGL country plaque inside globeGroup
            const variant = isFactory ? 'factory' : isGoldHub ? 'hub' : isGreen ? 'green' : 'agent';
            const labelTitle = isFactory ? (agent.name || 'LUFLY Factory') : (agent.label || agent.country);
            const labelSub = isFactory ? agent.country : '';
            const texIdle = this.create3DLabelTexture(labelTitle, labelSub, variant, false);
            const texHot  = this.create3DLabelTexture(labelTitle, labelSub, variant, true);

            const spriteMat = new THREE.SpriteMaterial({
              map: texIdle.tex,
              transparent: true,
              depthTest: true,
              depthWrite: false,
              sizeAttenuation: true
            });
            const labelSprite = new THREE.Sprite(spriteMat);

            const worldUp = new THREE.Vector3(0, 1, 0);
            const east = new THREE.Vector3().crossVectors(worldUp, normal).normalize();
            const north = new THREE.Vector3().crossVectors(normal, east).normalize();
            const off = label3DOffsets[agent.key] || { e: 0.13, n: 0.02, r: 0.14 };
            const spritePos = normal.clone()
              .multiplyScalar(GLOBE_RADIUS + off.r)
              .addScaledVector(east, off.e)
              .addScaledVector(north, off.n);
            labelSprite.position.copy(spritePos);

            const baseH = isFactory ? 0.21 : 0.095;
            labelSprite.scale.set(baseH * texIdle.aspect, baseH, 1);
            labelSprite.userData = { key: agent.key };
            this.markersGroup.add(labelSprite);
            this.hitTargets.push(labelSprite);

            this.markerEntries.push({
              agent,
              head: pinSprite,
              pinRoot,
              pinBody,
              pulseRing,
              labelSprite,
              texIdle: texIdle.tex,
              texHot: texHot.tex,
              baseLabelW: baseH * texIdle.aspect,
              baseLabelH: baseH,
              surfacePos,
              normal,
              lift: 0
            });
          });
        }

        buildRoutes() {
          const THREE = window.THREE;
          this.routesGroup = new THREE.Group();
          this.globeGroup.add(this.routesGroup);

          NETWORK_DATA.routes.forEach((rt, idx) => {
            const fromA = agentMap[rt.from];
            const toA = agentMap[rt.to];
            if (!fromA || !toA) return;

            const start = latLonToVec3(fromA.latitude, fromA.longitude, GLOBE_RADIUS + 0.008);
            const end = latLonToVec3(toA.latitude, toA.longitude, GLOBE_RADIUS + 0.008);
            const dist = start.distanceTo(end);

            const mid = start.clone().add(end).multiplyScalar(0.5);
            const chord = end.clone().sub(start).normalize();
            const radial = mid.clone().normalize();
            const side = new THREE.Vector3().crossVectors(radial, chord).normalize();

            const altitude = GLOBE_RADIUS + Math.min(0.48, 0.14 + dist * 0.24);
            const control = mid.clone().normalize().multiplyScalar(altitude).addScaledVector(side, rt.curve_bend * dist * 0.30);
            const curve = new THREE.QuadraticBezierCurve3(start, control, end);

            const isFromFactory = rt.from === 'turkey';
            const isPrimary = rt.style === 'highlighted' || isFromFactory;

            // 1) Subtle surface shadow trace right on the globe to ground 3D arc height
            const shadowPts = [];
            for (let s = 0; s <= 36; s++) {
              shadowPts.push(curve.getPoint(s / 36).normalize().multiplyScalar(GLOBE_RADIUS + 0.003));
            }
            const shadowCurve = new THREE.CatmullRomCurve3(shadowPts);
            const shadowGeo = new THREE.TubeGeometry(shadowCurve, 36, 0.0036, 6, false);
            const shadowMat = new THREE.MeshBasicMaterial({
              color: 0x051418,
              transparent: true,
              opacity: 0.24,
              depthWrite: false
            });
            this.routesGroup.add(new THREE.Mesh(shadowGeo, shadowMat));

            // 2) Exact IMAGE 2 unified warm ivory/champagne primary routes + subtle muted champagne-teal secondary routes
            const coreColor = isPrimary ? '#fff2d2' : '#d6e3df';
            const casingColor = isPrimary ? '#e2be7a' : '#89aca8';

            const coreGeo = new THREE.TubeGeometry(curve, 64, isPrimary ? 0.0056 : 0.0042, 8, false);
            const coreMat = new THREE.MeshBasicMaterial({
              color: new THREE.Color(coreColor),
              transparent: true,
              opacity: isPrimary ? 0.94 : 0.78
            });
            this.routesGroup.add(new THREE.Mesh(coreGeo, coreMat));

            // Restrained warm champagne outer glow sheath (soft, elegant, zero neon!)
            const glowGeo = new THREE.TubeGeometry(curve, 64, isPrimary ? 0.015 : 0.010, 8, false);
            const glowMat = new THREE.MeshBasicMaterial({
              color: new THREE.Color(casingColor),
              transparent: true,
              opacity: isPrimary ? 0.28 : 0.16,
              depthWrite: false
            });
            this.routesGroup.add(new THREE.Mesh(glowGeo, glowMat));

            // 3) Subtle warm ivory traveling pulse bead along the geodesic curve
            const beadGeo = new THREE.SphereGeometry(isPrimary ? 0.011 : 0.008, 10, 10);
            const beadMat = new THREE.MeshBasicMaterial({
              color: new THREE.Color(isPrimary ? '#fff9ea' : '#e6f0ee'),
              transparent: true,
              opacity: isPrimary ? 0.92 : 0.72
            });
            const packet = new THREE.Mesh(beadGeo, beadMat);
            this.routesGroup.add(packet);

            this.routeEntries.push({
              rt, curve, coreMat, glowMat, arrowMat: null, packet,
              speed: isPrimary ? 0.16 : 0.12 + (idx % 4) * 0.015,
              offset: (idx * 0.19) % 1
            });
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
          const t = latLonToTargetRotation(35.2, 23.8);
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
          this.targetViewZoom = Math.max(0.62, Math.min(1.4, this.targetViewZoom + delta / 4.62));
        }

        highlightSelection(key) {
          this.selectedKey = key;
          Object.entries(this.labelNodes).forEach(([k, el]) => {
            el.classList.toggle('is-selected', k === key);
          });
          this.redrawCountryHighlight();
          this.routeEntries.forEach(({ rt, coreMat, glowMat, arrowMat }) => {
            const connected = rt.from === key || rt.to === key;
            coreMat.opacity = connected ? 0.98 : 0.45;
            glowMat.opacity = connected ? 0.44 : 0.16;
            if (arrowMat) arrowMat.opacity = connected ? 0.98 : 0.45;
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

        resize() {
          if (!this.renderer || !this.camera) return;
          const rect = globeViewport.getBoundingClientRect();
          const w = Math.max(1, Math.floor(rect.width));
          const h = Math.max(1, Math.floor(rect.height));
          this.renderer.setSize(w, h, false);
          this.camera.aspect = w / h;
          this.compact = this.camera.aspect < 0.95;
          this.camera.updateProjectionMatrix();

          const verticalFov = window.THREE.MathUtils.degToRad(this.camera.fov * 0.5);
          const widthFactor = Math.min(1, this.camera.aspect);
          const fitRadius = GLOBE_RADIUS * 1.14;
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

          // Animate 3D pins + TRUE 3D country labels (depth-occluded, perspective-scaled in WebGL!)
          const worldNorm = new window.THREE.Vector3();
          const worldPos = new window.THREE.Vector3();
          const camDir = new window.THREE.Vector3();
          const labelWorldPos = new window.THREE.Vector3();
          const labelNdc = new window.THREE.Vector3();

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

            if (m.labelSprite) {
              worldPos.copy(m.surfacePos).applyMatrix4(this.globeGroup.matrixWorld);
              worldNorm.copy(m.normal).transformDirection(this.globeGroup.matrixWorld);
              camDir.copy(this.camera.position).sub(worldPos).normalize();
              const facing = worldNorm.dot(camDir);
              const targetMap = isHot ? m.texHot : m.texIdle;
              if (m.labelSprite.material.map !== targetMap) {
                m.labelSprite.material.map = targetMap;
                m.labelSprite.material.needsUpdate = true;
              }
              const lblScale = (this.compact ? 1.55 : 1) * (1 + m.lift * 0.14);
              m.labelSprite.scale.set(m.baseLabelW * lblScale, m.baseLabelH * lblScale, 1);
              m.labelSprite.material.opacity = Math.max(0, Math.min(1, (facing - 0.12) * 3.8));
              m.labelSprite.getWorldPosition(labelWorldPos);
              labelNdc.copy(labelWorldPos).project(this.camera);
              const compactLabel = !this.compact || m.agent.key === 'turkey' || m.agent.key === 'czechia' || m.agent.key === this.selectedKey || m.agent.key === this.hoveredKey;
              const insideViewport = !this.compact || (Math.abs(labelNdc.x) < 0.72 && Math.abs(labelNdc.y) < 0.78 && labelNdc.z < 1);
              m.labelSprite.visible = facing > 0.10 && compactLabel && insideViewport;
            }
          });

          this.routeEntries.forEach((r) => {
            const u = (t * r.speed + r.offset) % 1;
            r.packet.position.copy(r.curve.getPointAt(u));
          });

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

  mapVisible = !('IntersectionObserver' in window);
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
      mapVisible = entries[0] ? entries[0].isIntersecting : true;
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
