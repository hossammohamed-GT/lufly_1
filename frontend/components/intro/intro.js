(() => {
  'use strict';

  const root = document.documentElement;

  function notifyFinished() {
    document.dispatchEvent(new CustomEvent('lufly:intro-finished'));
  }

  const intro = document.getElementById('intro-stage');
  if (!intro) {
    root.classList.remove('has-intro');
    document.body?.classList.remove('intro-locked');
    notifyFinished();
    return;
  }

  const body = document.body;
  const inkCanvas = document.getElementById('ink-canvas');
  const logoWrap = document.getElementById('logo-wrap');
  const wipeCurtain = document.getElementById('wipe-curtain');
  if (!inkCanvas || !logoWrap || !wipeCurtain) {
    root.classList.remove('has-intro');
    body.classList.remove('intro-locked');
    notifyFinished();
    return;
  }

  const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const letterGroups = [0, 1, 2, 3, 4].map((index) =>
    Array.from(document.querySelectorAll(`.logo-part[data-letter="${index}"]`))
  );
  let inkEngine = null;
  let inkRafId = null;
  let introTimers = [];
  let introRunning = false;
  let finished = false;

      class WatercolorInkEngine {
        constructor(canvas) {
          this.canvas = canvas;
          this.gl = null;
          this.ctx2d = null;
          this.program = null;
          this.buf = null;
          this.u = {};
          this.init();
        }
        init() {
          const gl = this.canvas.getContext('webgl', { alpha: false, antialias: false, depth: false, stencil: false, powerPreference: 'high-performance' });
          if (!gl) { this.ctx2d = this.canvas.getContext('2d'); this.resize(); return; }
          this.gl = gl;
          const vsSrc = `attribute vec2 aPos; varying vec2 vUv; void main() { vUv = aPos * 0.5 + 0.5; gl_Position = vec4(aPos, 0.0, 1.0); }`;
          const fsSrc = `
            precision highp float;
            varying vec2 vUv;
            uniform vec2 uRes; uniform float uTime; uniform float uPhase;
            float hash(vec2 p) { p = fract(p * vec2(123.34, 456.21)); p += dot(p, p + 45.32); return fract(p.x * p.y); }
            float noise(vec2 p) {
              vec2 i = floor(p), f = fract(p), u = f * f * (3.0 - 2.0 * f);
              return mix(mix(hash(i), hash(i + vec2(1.0, 0.0)), u.x), mix(hash(i + vec2(0.0, 1.0)), hash(i + vec2(1.0, 1.0)), u.x), u.y);
            }
            float fbm(vec2 p) {
              float v = 0.0, a = 0.5; mat2 rot = mat2(0.80, 0.60, -0.60, 0.80);
              for (int i = 0; i < 5; i++) { v += a * noise(p); p = rot * p * 2.04 + vec2(1.7, 9.2); a *= 0.5; }
              return v;
            }
            float inkBlob(vec2 p, vec2 center, float radius, float seed, float t) {
              vec2 d = p - center; float dist = length(d); float ang = atan(d.y, d.x);
              float fibers = fbm(vec2(ang * 7.5 + seed, dist * 4.2 - t * 0.35));
              float fineFibers = noise(vec2(ang * 24.0 + seed * 2.1, dist * 14.0 - t * 0.6));
              vec2 warp = vec2(fbm(p * 2.7 + vec2(seed, t * 0.12)), fbm(p * 2.7 + vec2(seed + 4.3, -t * 0.10)));
              float cloud = fbm(p * 3.8 + warp * 1.45);
              float organicR = radius * (0.72 + 0.52 * cloud + 0.24 * fibers + 0.09 * fineFibers);
              return smoothstep(-0.08, 0.14, organicR - dist);
            }
            void main() {
              if (uPhase <= 0.0001) { gl_FragColor = vec4(1.0); return; }
              vec2 aspect = vec2(uRes.x / max(uRes.y, 1.0), 1.0);
              vec2 p = (vUv - 0.5) * aspect;
              vec3 cAqua = vec3(0.42, 0.90, 0.87); vec3 cTeal = vec3(0.11, 0.58, 0.58);
              vec3 cAmber = vec3(0.84, 0.39, 0.13); vec3 cOlive = vec3(0.24, 0.25, 0.14); vec3 cBlack = vec3(0.0);
              float pNorm = clamp(uPhase, 0.0, 1.0);
              vec3 wash = mix(cAqua, cTeal, smoothstep(0.06, 0.28, pNorm));
              wash = mix(wash, cAmber, smoothstep(0.24, 0.52, pNorm));
              wash = mix(wash, cOlive, smoothstep(0.50, 0.76, pNorm));
              wash = mix(wash, cBlack, smoothstep(0.72, 0.94, pNorm));
              wash *= (0.86 + 0.24 * fbm(p * 7.5 + vec2(uTime * 0.04, -uTime * 0.03)));
              float grow = pow(pNorm, 0.78);
              float r1 = 0.26 + grow * 1.42, r2 = 0.18 + grow * 1.38;
              float r3 = max(0.0, (grow - 0.12)) * 1.32, r4 = max(0.0, (grow - 0.22)) * 1.35;
              float b1 = inkBlob(p, vec2(-0.24,  0.04), r1, 1.3, uTime);
              float b2 = inkBlob(p, vec2( 0.42,  0.26), r2, 5.7, uTime);
              float b3 = inkBlob(p, vec2(-0.52, -0.34), r3, 9.1, uTime);
              float b4 = inkBlob(p, vec2( 0.28, -0.44), r4, 3.4, uTime);
              float inkMask = clamp(max(max(b1, b2), max(b3, b4)), 0.0, 1.0);
              float halo = clamp(max(inkBlob(p, vec2(-0.24, 0.04), r1 * 1.18, 2.7, uTime), inkBlob(p, vec2(0.42, 0.26), r2 * 1.15, 6.9, uTime)) - inkMask, 0.0, 1.0);
              vec3 col = mix(wash * (1.0 - halo * 0.46), vec3(0.0), smoothstep(0.18, 0.88, inkMask));
              col *= (1.0 - smoothstep(0.84, 0.98, pNorm));
              col = mix(vec3(1.0), col, smoothstep(0.0, 0.035, pNorm));
              gl_FragColor = vec4(col, 1.0);
            }
          `;
          const comp = (t, s) => { const sh = gl.createShader(t); gl.shaderSource(sh, s); gl.compileShader(sh); return sh; };
          const prog = gl.createProgram();
          gl.attachShader(prog, comp(gl.VERTEX_SHADER, vsSrc));
          gl.attachShader(prog, comp(gl.FRAGMENT_SHADER, fsSrc));
          gl.linkProgram(prog); gl.useProgram(prog);
          const buf = gl.createBuffer();
          gl.bindBuffer(gl.ARRAY_BUFFER, buf);
          gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
          const loc = gl.getAttribLocation(prog, 'aPos');
          gl.enableVertexAttribArray(loc); gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
          this.program = prog; this.buf = buf;
          this.u = { res: gl.getUniformLocation(prog, 'uRes'), time: gl.getUniformLocation(prog, 'uTime'), phase: gl.getUniformLocation(prog, 'uPhase') };
          this.resize();
        }
        resize() {
          const cssWidth = Math.max(1, window.innerWidth);
          const cssHeight = Math.max(1, window.innerHeight);
          const dpr = Math.min(window.devicePixelRatio || 1, 1.25);
          const pixelBudget = 180000;
          const scale = Math.min(1, Math.sqrt(pixelBudget / (cssWidth * cssHeight * dpr * dpr)));
          const w = Math.max(1, Math.floor(cssWidth * dpr * scale));
          const h = Math.max(1, Math.floor(cssHeight * dpr * scale));
          if (this.canvas.width !== w || this.canvas.height !== h) { this.canvas.width = w; this.canvas.height = h; }
          if (this.gl) this.gl.viewport(0, 0, w, h);
        }
        render(timeSec, phase) {
          this.lastTime = timeSec;
          this.lastPhase = phase;
          if (this.gl && this.program) {
            const gl = this.gl; gl.useProgram(this.program);
            gl.uniform2f(this.u.res, this.canvas.width, this.canvas.height);
            gl.uniform1f(this.u.time, timeSec); gl.uniform1f(this.u.phase, phase);
            gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
          } else if (this.ctx2d) {
            this.ctx2d.fillStyle = phase <= 0.001 ? '#ffffff' : '#000000';
            this.ctx2d.fillRect(0, 0, this.canvas.width, this.canvas.height);
          }
        }
        dispose() {
          if (this.gl) {
            if (this.buf) this.gl.deleteBuffer(this.buf);
            if (this.program) this.gl.deleteProgram(this.program);
            this.buf = null; this.program = null;
          }
        }
      }



  function clearIntro() {
    introTimers.forEach((id) => clearTimeout(id));
    introTimers = [];
    if (inkRafId) {
      cancelAnimationFrame(inkRafId);
      inkRafId = null;
    }
  }

  function disposeIntroGL() {
    if (inkEngine) {
      inkEngine.dispose();
      inkEngine = null;
    }
  }

  function resetCurtain() {
    wipeCurtain.classList.remove('step-up', 'step-left');
    wipeCurtain.style.transition = 'none';
    wipeCurtain.style.transform = 'translate3d(0, 102%, 0)';
  }

  function finish(animate) {
    if (finished) return;
    finished = true;
    introRunning = false;
    clearIntro();
    disposeIntroGL();
    intro.classList.add('is-hidden');
    body.classList.remove('intro-locked');
    root.classList.remove('has-intro');

    if (animate) {
      wipeCurtain.classList.remove('step-up');
      wipeCurtain.classList.add('step-left');
      introTimers.push(setTimeout(() => {
        resetCurtain();
        wipeCurtain.style.display = 'none';
        notifyFinished();
      }, 800));
    } else {
      resetCurtain();
      wipeCurtain.style.display = 'none';
      notifyFinished();
    }
  }

  function playIntro() {
    clearIntro();
    disposeIntroGL();
    finished = false;
    introRunning = true;
    root.classList.add('has-intro');
    body.classList.add('intro-locked');
    intro.classList.remove('is-hidden');
    wipeCurtain.style.display = '';
    logoWrap.classList.remove('ink-phase');
    resetCurtain();
    void wipeCurtain.offsetWidth;
    wipeCurtain.style.transition = '';
    wipeCurtain.style.transform = '';
    letterGroups.forEach((group) => group.forEach((element) => {
      element.classList.remove('in');
      void element.offsetWidth;
    }));

    try {
      inkEngine = new WatercolorInkEngine(inkCanvas);
      inkEngine.render(0, 0);
    } catch (error) {
      inkEngine = null;
    }

    const startTime = performance.now();
    const inkStart = 1750;
    const inkDuration = 3900;
    // Preserve the complete reveal and ink animation. Only the final hold is
    // tightened: a short pause after ink ends, then the existing curtain transition.
    const curtainStart = inkStart + inkDuration + 150;
    const finishAt = curtainStart + 600;
    letterGroups.forEach((group, index) => {
      introTimers.push(setTimeout(() => {
        group.forEach((element) => element.classList.add('in'));
      }, 40 + index * 105));
    });
    introTimers.push(setTimeout(() => logoWrap.classList.add('ink-phase'), inkStart + 20));
    introTimers.push(setTimeout(() => wipeCurtain.classList.add('step-up'), curtainStart));
    introTimers.push(setTimeout(() => finish(true), finishAt));
    introTimers.push(setTimeout(() => finish(false), 9000));

    const loop = (now) => {
      if (!introRunning || !inkEngine) return;
      const elapsed = now - startTime;
      const phase = elapsed >= inkStart ? Math.min(1, (elapsed - inkStart) / inkDuration) : 0;
      inkEngine.render(elapsed * 0.001, phase);
      if (elapsed < finishAt) inkRafId = requestAnimationFrame(loop);
    };
    inkRafId = requestAnimationFrame(loop);
  }

  if (!root.classList.contains('has-intro') || reducedMotion) {
    intro.classList.add('is-hidden');
    wipeCurtain.style.display = 'none';
    root.classList.remove('has-intro');
    body.classList.remove('intro-locked');
    notifyFinished();
    return;
  }

  intro.addEventListener('click', () => finish(false));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && introRunning) finish(false);
  });
  window.addEventListener('resize', () => {
    if (!introRunning || !inkEngine) return;
    inkEngine.resize();
    inkEngine.render(inkEngine.lastTime || 0, inkEngine.lastPhase || 0);
  }, { passive: true });
  playIntro();
})();
