/**
 * E-PRO Aurora Auth Experience
 * Real-time Three.js + GLSL Aurora Borealis, 3D Snowy Mountains, Frozen Lake Reflection,
 * Shooting Stars, Snowfall, Light-Formation Constellation Intro, GSAP Choreography & Web Audio.
 */
(function () {
    'use strict';

    /* ------------------------------------------------------------------
     * 1. Generative Web Audio Soundscape (starts muted; unlocks on toggle)
     * ------------------------------------------------------------------ */
    class AuroraAudio {
        constructor(toggleBtn) {
            this.btn = toggleBtn;
            this.ctx = null;
            this.masterGain = null;
            this.isMuted = true;
            this.padNodes = [];
            this.pentatonic = [261.63, 293.66, 329.63, 392.0, 440.0, 523.25, 587.33, 659.25];
            this.noteIndex = 0;

            if (this.btn) {
                this.btn.addEventListener('click', () => this.toggle());
                this.syncIcon();
            }
        }

        ensureContext() {
            if (this.ctx) return true;
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return false;
            this.ctx = new AudioCtx();
            this.masterGain = this.ctx.createGain();
            this.masterGain.gain.value = 0.0;
            this.masterGain.connect(this.ctx.destination);
            this.startAmbientPad();
            return true;
        }

        startAmbientPad() {
            if (!this.ctx || this.padNodes.length) return;
            const freqs = [110.0, 164.81, 220.0]; // A2, E3, A3 airy fifths
            const filter = this.ctx.createBiquadFilter();
            filter.type = 'lowpass';
            filter.frequency.value = 480;
            filter.connect(this.masterGain);

            freqs.forEach((freq, idx) => {
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = idx === 0 ? 'sine' : 'triangle';
                osc.frequency.value = freq;
                gain.gain.value = idx === 0 ? 0.08 : 0.035;
                osc.connect(gain);
                gain.connect(filter);
                osc.start();
                this.padNodes.push({ osc, gain });
            });
        }

        toggle() {
            if (!this.ensureContext()) return;
            if (this.ctx.state === 'suspended') {
                this.ctx.resume();
            }
            this.isMuted = !this.isMuted;
            const now = this.ctx.currentTime;
            this.masterGain.gain.cancelScheduledValues(now);
            this.masterGain.gain.setTargetAtTime(this.isMuted ? 0.0 : 0.55, now, 0.18);
            this.syncIcon();
            if (!this.isMuted) {
                this.playKeyChime(0.45);
            }
        }

        syncIcon() {
            if (!this.btn) return;
            this.btn.classList.toggle('is-active', !this.isMuted);
            this.btn.setAttribute('aria-pressed', String(!this.isMuted));
            this.btn.setAttribute('title', this.isMuted ? 'Enable ambient aurora audio' : 'Mute ambient aurora audio');

            const mutedIcon = this.btn.querySelector('.icon-muted');
            const activeIcon = this.btn.querySelector('.icon-unmuted');
            if (mutedIcon && activeIcon) {
                mutedIcon.style.display = this.isMuted ? 'block' : 'none';
                activeIcon.style.display = this.isMuted ? 'none' : 'block';
            }
        }

        playKeyChime(panRatio) {
            if (this.isMuted || !this.ctx || this.ctx.state !== 'running') return;
            const now = this.ctx.currentTime;
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();
            const freq = this.pentatonic[this.noteIndex % this.pentatonic.length] * (panRatio > 0.5 ? 1.5 : 1.0);
            this.noteIndex += 1;

            osc.type = 'sine';
            osc.frequency.setValueAtTime(freq, now);
            gain.gain.setValueAtTime(0.0001, now);
            gain.gain.exponentialRampToValueAtTime(0.045, now + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.45);

            osc.connect(gain);
            gain.connect(this.masterGain);
            osc.start(now);
            osc.stop(now + 0.48);
        }

        playStorm() {
            if (this.isMuted || !this.ctx || this.ctx.state !== 'running') return;
            const now = this.ctx.currentTime;
            [92.5, 98.0].forEach((freq) => {
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'sawtooth';
                osc.frequency.setValueAtTime(freq, now);
                osc.frequency.exponentialRampToValueAtTime(52.0, now + 0.55);

                const filter = this.ctx.createBiquadFilter();
                filter.type = 'lowpass';
                filter.frequency.value = 320;

                gain.gain.setValueAtTime(0.001, now);
                gain.gain.linearRampToValueAtTime(0.09, now + 0.04);
                gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.65);

                osc.connect(filter);
                filter.connect(gain);
                gain.connect(this.masterGain);
                osc.start(now);
                osc.stop(now + 0.7);
            });
        }

        playSuccess() {
            if (this.isMuted || !this.ctx || this.ctx.state !== 'running') return;
            const now = this.ctx.currentTime;
            const chord = [261.63, 329.63, 392.0, 493.88, 587.33];
            chord.forEach((freq, i) => {
                const start = now + i * 0.065;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, start);
                gain.gain.setValueAtTime(0.0001, start);
                gain.gain.exponentialRampToValueAtTime(0.055, start + 0.05);
                gain.gain.exponentialRampToValueAtTime(0.0001, start + 1.25);
                osc.connect(gain);
                gain.connect(this.masterGain);
                osc.start(start);
                osc.stop(start + 1.3);
            });
        }
    }

    /* ------------------------------------------------------------------
     * 2. Three.js + GLSL Aurora Sky, 3D Mountains, Frozen Lake & Snow
     * ------------------------------------------------------------------ */
    class AuroraWebGLScene {
        constructor(canvas) {
            this.canvas = canvas;
            this.ready = false;
            this.state = {
                time: 0,
                pulse: 0,
                pulseProgress: 0,
                pulseX: 0,
                bloom: 0,
                storm: 0,
                stormTarget: 0,
                flash: 0,
                success: 0,
                successTarget: 0,
                mouseX: 0,
                mouseY: 0,
                targetMouseX: 0,
                targetMouseY: 0
            };
            this.stormTimer = null;
            this.rafId = null;

            if (!canvas || typeof window.THREE === 'undefined') {
                return;
            }

            try {
                this.initThree();
                this.ready = true;
            } catch (err) {
                console.warn('Aurora WebGL fallback active:', err);
                this.ready = false;
            }
        }

        initThree() {
            const THREE = window.THREE;
            const width = window.innerWidth;
            const height = window.innerHeight;
            const dpr = Math.min(window.devicePixelRatio || 1, 2);

            this.dpr = dpr;
            this.renderer = new THREE.WebGLRenderer({
                canvas: this.canvas,
                antialias: true,
                powerPreference: 'high-performance',
                alpha: false
            });
            this.renderer.setPixelRatio(dpr);
            this.renderer.setSize(width, height, false);
            this.renderer.setClearColor(0x020612, 1);

            this.scene = new THREE.Scene();

            const aspect = width / Math.max(1, height);
            const fov = aspect < 0.85 ? 52 : 44;
            this.camera = new THREE.PerspectiveCamera(fov, aspect, 0.1, 200);
            this.camera.position.set(0, 2.5, 16);
            this.camera.lookAt(0, 2.0, -14);

            this.reflectCamera = new THREE.PerspectiveCamera(fov, aspect, 0.1, 200);

            const rtWidth = Math.max(256, Math.floor(width * dpr * 0.65));
            const rtHeight = Math.max(256, Math.floor(height * dpr * 0.65));
            this.reflectionRT = new THREE.WebGLRenderTarget(rtWidth, rtHeight, {
                minFilter: THREE.LinearFilter,
                magFilter: THREE.LinearFilter,
                format: THREE.RGBAFormat
            });

            this.sharedUniforms = {
                uTime: { value: 0 },
                uPulse: { value: 0 },
                uPulseProgress: { value: 0 },
                uPulseX: { value: 0 },
                uBloom: { value: 0 },
                uStorm: { value: 0 },
                uFlash: { value: 0 },
                uSuccess: { value: 0 },
                uPixelResolution: { value: new THREE.Vector2(width * dpr, height * dpr) }
            };

            this.buildSkyAndAurora();
            this.buildMountains();
            this.buildFrozenLake();
            this.buildSnowfall();

            window.addEventListener('resize', () => this.onResize());
            window.addEventListener('pointermove', (e) => {
                this.state.targetMouseX = (e.clientX / Math.max(1, window.innerWidth) - 0.5) * 2;
                this.state.targetMouseY = (e.clientY / Math.max(1, window.innerHeight) - 0.5) * 2;
            }, { passive: true });

            this.lastTime = performance.now();
            this.animate(this.lastTime);
        }

        buildSkyAndAurora() {
            const THREE = window.THREE;
            const skyGeo = new THREE.PlaneGeometry(260, 110, 1, 1);
            const skyMat = new THREE.ShaderMaterial({
                depthWrite: false,
                uniforms: {
                    uTime: this.sharedUniforms.uTime,
                    uPulse: this.sharedUniforms.uPulse,
                    uPulseProgress: this.sharedUniforms.uPulseProgress,
                    uPulseX: this.sharedUniforms.uPulseX,
                    uBloom: this.sharedUniforms.uBloom,
                    uStorm: this.sharedUniforms.uStorm,
                    uFlash: this.sharedUniforms.uFlash,
                    uSuccess: this.sharedUniforms.uSuccess
                },
                vertexShader: `
                    varying vec3 vWorldPos;
                    void main() {
                        vec4 wp = modelMatrix * vec4(position, 1.0);
                        vWorldPos = wp.xyz;
                        gl_Position = projectionMatrix * viewMatrix * wp;
                    }
                `,
                fragmentShader: `
                    uniform float uTime;
                    uniform float uPulse;
                    uniform float uPulseProgress;
                    uniform float uPulseX;
                    uniform float uBloom;
                    uniform float uStorm;
                    uniform float uFlash;
                    uniform float uSuccess;
                    varying vec3 vWorldPos;

                    float hash21(vec2 p) {
                        p = fract(p * vec2(123.34, 456.21));
                        p += dot(p, p + 45.32);
                        return fract(p.x * p.y);
                    }

                    float noise(vec2 p) {
                        vec2 i = floor(p);
                        vec2 f = fract(p);
                        vec2 u = f * f * (3.0 - 2.0 * f);
                        float a = hash21(i);
                        float b = hash21(i + vec2(1.0, 0.0));
                        float c = hash21(i + vec2(0.0, 1.0));
                        float d = hash21(i + vec2(1.0, 1.0));
                        return mix(mix(a, b, u.x), mix(c, d, u.x), u.y);
                    }

                    float fbm(vec2 p) {
                        float v = 0.0;
                        float a = 0.5;
                        mat2 rot = mat2(0.8, 0.6, -0.6, 0.8);
                        for (int i = 0; i < 4; i++) {
                            v += a * noise(p);
                            p = rot * p * 2.02;
                            a *= 0.5;
                        }
                        return v;
                    }

                    float starLayer(vec2 uv, float scale, float density) {
                        vec2 gv = fract(uv * scale) - 0.5;
                        vec2 id = floor(uv * scale);
                        float h = hash21(id);
                        if (h < density) return 0.0;
                        vec2 offs = vec2(hash21(id + 13.7), hash21(id + 29.3)) - 0.5;
                        float d = length(gv - offs * 0.65);
                        float twinkle = 0.55 + 0.45 * sin(uTime * (1.8 + h * 4.0) + h * 62.0);
                        return (1.0 - smoothstep(0.0, 0.14, d)) * twinkle * (0.4 + 0.6 * fract(h * 19.7));
                    }

                    float shootingStar(vec2 p, float t, float seed) {
                        float cycle = 4.2 + seed * 2.4;
                        float localT = mod(t + seed * 11.3, cycle);
                        if (localT > 1.05) return 0.0;
                        float prog = localT / 1.05;
                        vec2 start = vec2(-1.1 + hash21(vec2(seed, floor((t + seed * 11.3) / cycle))) * 2.2, 0.58 + seed * 0.14);
                        vec2 dir = normalize(vec2(0.85, -0.45));
                        vec2 head = start + dir * prog * 1.15;
                        vec2 pa = p - head;
                        float proj = clamp(dot(pa, -dir), 0.0, 0.34);
                        float dist = length(pa + dir * proj);
                        float tail = (1.0 - proj / 0.34);
                        float fade = sin(prog * 3.14159);
                        return (1.0 - smoothstep(0.0005, 0.0085, dist)) * pow(tail, 2.2) * fade;
                    }

                    float auroraCurtain(vec2 p, float t, float speed, float freq, float baseH, float spread) {
                        float n1 = fbm(vec2(p.x * freq * 0.45 + t * speed * 0.28, t * 0.05 + baseH * 3.0));
                        float wave = sin(p.x * freq + t * speed + n1 * 3.2) * 0.12 + (n1 - 0.5) * 0.2;
                        float ridgeY = baseH + wave;
                        float dy = p.y - ridgeY;
                        float above = smoothstep(-0.045, 0.025, dy);
                        float heightFade = exp(-max(dy, 0.0) * spread);
                        float rays = 0.55 + 0.45 * noise(vec2(p.x * 13.0 + n1 * 4.0 + t * 0.18, p.y * 1.8 - t * 0.25));
                        float fineRays = 0.65 + 0.35 * sin(p.x * 28.0 + n1 * 9.0 + t * 0.4);
                        float envelope = 0.45 + 0.55 * noise(vec2(p.x * 0.85 - t * 0.08, baseH * 7.0));
                        return above * heightFade * rays * fineRays * envelope;
                    }

                    void main() {
                        float h = clamp((vWorldPos.y + 1.0) / 34.0, 0.0, 1.0);
                        vec2 p = vec2(vWorldPos.x * 0.032, h);

                        // Night sky gradient
                        vec3 skyTop = vec3(0.008, 0.018, 0.055);
                        vec3 skyHorizon = vec3(0.025, 0.082, 0.165);
                        vec3 skyCol = mix(skyHorizon, skyTop, pow(h, 0.65));

                        // Red storm sky atmosphere
                        vec3 stormHorizon = vec3(0.16, 0.025, 0.055);
                        skyCol = mix(skyCol, mix(stormHorizon, vec3(0.02, 0.008, 0.02), pow(h, 0.7)), uStorm * 0.75);

                        // Twinkling stars
                        float stars = starLayer(p * vec2(1.4, 1.0), 34.0, 0.87) * 0.9;
                        stars += starLayer(p * vec2(1.4, 1.0) + 4.1, 68.0, 0.91) * 0.65;
                        stars *= smoothstep(0.04, 0.32, h) * (1.0 - uStorm * 0.55);
                        skyCol += vec3(0.75, 0.88, 1.0) * stars;

                        // Shooting stars
                        float meteor = shootingStar(vec2(vWorldPos.x * 0.024, h), uTime, 0.0)
                                     + shootingStar(vec2(vWorldPos.x * 0.024, h), uTime, 1.7) * 0.8;
                        vec3 meteorCol = mix(vec3(0.55, 0.96, 1.0), vec3(1.0, 0.45, 0.55), uStorm);
                        skyCol += meteorCol * meteor * 1.35 * smoothstep(0.18, 0.45, h);

                        // Aurora Curtains
                        float speedBoost = 1.0 + uStorm * 1.9 + uSuccess * 0.85;
                        float t = uTime * speedBoost;
                        float spreadTight = mix(4.6, 2.2, clamp(uSuccess * 0.78 + uBloom * 0.35, 0.0, 1.0));

                        float c1 = auroraCurtain(p, t, 0.36, 1.7, 0.23 - uSuccess * 0.08, spreadTight);
                        float c2 = auroraCurtain(p + vec2(1.4, 0.0), t * 0.9, -0.27, 2.3, 0.33 - uSuccess * 0.07, spreadTight * 0.9);
                        float c3 = auroraCurtain(p - vec2(2.2, 0.0), t * 1.15, 0.24, 1.3, 0.42 - uSuccess * 0.06, spreadTight * 0.75);

                        // Keystroke ascending pulse wave
                        float pulseDist = abs(h - (0.14 + uPulseProgress * 0.78));
                        float pulseHoriz = exp(-abs(vWorldPos.x * 0.032 - uPulseX) * 0.9);
                        float pulseWave = exp(-pulseDist * 11.0) * uPulse * (0.45 + 0.55 * pulseHoriz);

                        // Calm emerald -> cyan -> violet palette
                        vec3 colGreen = vec3(0.14, 0.96, 0.68);
                        vec3 colCyan  = vec3(0.08, 0.78, 0.94);
                        vec3 colViolet = vec3(0.56, 0.30, 0.96);
                        vec3 colPink  = vec3(0.86, 0.30, 0.86);

                        vec3 calmA = mix(colGreen, colCyan, smoothstep(0.20, 0.52, h));
                        vec3 calmB = mix(colCyan, colViolet, smoothstep(0.28, 0.68, h));
                        vec3 calmC = mix(colViolet, colPink, smoothstep(0.38, 0.80, h));

                        // Storm crimson palette
                        vec3 stormA = vec3(1.0, 0.12, 0.26);
                        vec3 stormB = vec3(0.95, 0.28, 0.16);
                        vec3 stormC = vec3(0.75, 0.08, 0.45);

                        vec3 col1 = mix(calmA, stormA, uStorm);
                        vec3 col2 = mix(calmB, stormB, uStorm);
                        vec3 col3 = mix(calmC, stormC, uStorm);

                        float intensity = 1.12 + uSuccess * 1.9 + uBloom * 0.95 + pulseWave * 1.75 + uFlash * 1.1;
                        vec3 aurora = col1 * c1 * 1.2 + col2 * c2 * 1.0 + col3 * c3 * 0.8;
                        aurora *= intensity * smoothstep(0.02, 0.22, h);

                        // Formation center bloom (matching Frame 00:10 flare)
                        float centerGlow = exp(-dot(vec2(vWorldPos.x * 0.055, (h - 0.38) * 2.2), vec2(vWorldPos.x * 0.055, (h - 0.38) * 2.2)));
                        aurora += mix(vec3(0.24, 0.94, 0.86), vec3(0.72, 0.44, 1.0), h) * centerGlow * uBloom * 0.65;

                        // Subtle pulse rim boost
                        aurora += mix(vec3(0.32, 0.98, 0.82), vec3(1.0, 0.32, 0.42), uStorm) * pulseWave * (0.35 + (c1 + c2) * 0.6);

                        // Storm lightning flash across upper cloud/aurora veil
                        float flashMask = fbm(p * 3.5 + t * 0.4);
                        aurora += vec3(1.0, 0.25, 0.38) * uFlash * flashMask * 0.75;

                        vec3 finalColor = skyCol + aurora;
                        // Gentle tone curve to preserve saturated northern lights without harsh clipping
                        finalColor = finalColor / (1.0 + finalColor * 0.22);

                        gl_FragColor = vec4(finalColor, 1.0);
                    }
                `
            });

            this.skyMesh = new THREE.Mesh(skyGeo, skyMat);
            this.skyMesh.position.set(0, 22, -52);
            this.scene.add(this.skyMesh);
        }

        // Seeded deterministic 2D ridge noise for crisp 3D mountain peaks
        mountainHeight(x, z, ridge) {
            const hash = (nx, nz) => {
                const s = Math.sin(nx * 127.1 + nz * 311.7) * 43758.5453123;
                return s - Math.floor(s);
            };
            const vnoise = (nx, nz) => {
                const ix = Math.floor(nx);
                const iz = Math.floor(nz);
                const fx = nx - ix;
                const fz = nz - iz;
                const ux = fx * fx * (3 - 2 * fx);
                const uz = fz * fz * (3 - 2 * fz);
                const a = hash(ix, iz);
                const b = hash(ix + 1, iz);
                const c = hash(ix, iz + 1);
                const d = hash(ix + 1, iz + 1);
                return a + (b - a) * ux + (c - a) * uz + (a - b - c + d) * ux * uz;
            };
            const ridged = (nx, nz) => {
                let sum = 0;
                let amp = 0.56;
                let freq = 1.0;
                for (let i = 0; i < 4; i++) {
                    const n = vnoise(nx * freq, nz * freq);
                    const r = 1.0 - Math.abs(n * 2.0 - 1.0);
                    sum += Math.pow(r, 1.75) * amp;
                    freq *= 2.08;
                    amp *= 0.48;
                }
                return sum;
            };

            const base = ridged(x * ridge.freq + ridge.seed, z * ridge.freq * 1.4 + ridge.seed);
            // Sculpt a scenic valley dip slightly left of center so aurora peeks cleanly like the video
            const saddle = 1.0 - 0.36 * Math.exp(-Math.pow((x + 1.5) / 8.5, 2.0));
            const rightPeakBoost = 1.0 + 0.25 * Math.exp(-Math.pow((x - 10.5) / 7.0, 2.0));
            const leftPeakBoost = 1.0 + 0.22 * Math.exp(-Math.pow((x + 13.0) / 7.5, 2.0));

            // Cross-section falloff front & back of the ridge strip
            const zSpan = Math.max(0.0, 1.0 - Math.pow(Math.abs(z) / (ridge.depth * 0.5), 1.45));
            return base * ridge.height * saddle * rightPeakBoost * leftPeakBoost * zSpan - 0.25;
        }

        buildMountains() {
            const THREE = window.THREE;
            this.mountainMat = new THREE.ShaderMaterial({
                side: THREE.DoubleSide,
                uniforms: {
                    uTime: this.sharedUniforms.uTime,
                    uPulse: this.sharedUniforms.uPulse,
                    uBloom: this.sharedUniforms.uBloom,
                    uStorm: this.sharedUniforms.uStorm,
                    uFlash: this.sharedUniforms.uFlash,
                    uSuccess: this.sharedUniforms.uSuccess
                },
                vertexShader: `
                    varying vec3 vWorldPos;
                    varying vec3 vNormalDir;
                    void main() {
                        vec4 wp = modelMatrix * vec4(position, 1.0);
                        vWorldPos = wp.xyz;
                        vNormalDir = normalize(mat3(modelMatrix) * normal);
                        gl_Position = projectionMatrix * viewMatrix * wp;
                    }
                `,
                fragmentShader: `
                    uniform float uTime;
                    uniform float uPulse;
                    uniform float uBloom;
                    uniform float uStorm;
                    uniform float uFlash;
                    uniform float uSuccess;
                    varying vec3 vWorldPos;
                    varying vec3 vNormalDir;

                    void main() {
                        if (vWorldPos.y < -0.02) discard;

                        vec3 n = normalize(vNormalDir);
                        vec3 rockCol = vec3(0.032, 0.058, 0.115);
                        vec3 snowCol = vec3(0.56, 0.69, 0.84);

                        // Snow accumulates on higher slopes and flatter ridges
                        float heightMask = smoothstep(0.85, 3.6, vWorldPos.y);
                        float slopeMask = smoothstep(0.32, 0.72, n.y);
                        float snowAmount = clamp(heightMask * 0.72 + slopeMask * heightMask * 0.55, 0.0, 1.0);

                        // Moon / rim key light from upper sky
                        vec3 lightDir = normalize(vec3(-0.35, 0.82, -0.45));
                        float diff = max(dot(n, lightDir), 0.0);

                        // Dynamic aurora light bouncing onto snowy slopes
                        vec3 auroraTint = mix(
                            vec3(0.14, 0.86, 0.72),
                            vec3(0.98, 0.18, 0.34),
                            uStorm
                        );
                        auroraTint = mix(auroraTint, vec3(0.45, 0.98, 0.92), uSuccess * 0.65);

                        float auroraRim = smoothstep(0.0, 0.85, n.y) * (0.28 + uPulse * 0.35 + uBloom * 0.35 + uSuccess * 0.45 + uFlash * 0.55);

                        vec3 baseCol = mix(rockCol, snowCol, snowAmount);
                        vec3 lit = baseCol * (0.36 + 0.64 * diff) + auroraTint * auroraRim * (0.32 + snowAmount * 0.55);

                        // Subtle arctic distance haze near mountain bases & far ridges
                        float distFog = smoothstep(14.0, 40.0, abs(vWorldPos.z - 16.0));
                        vec3 fogCol = mix(vec3(0.024, 0.068, 0.145), vec3(0.14, 0.03, 0.06), uStorm * 0.7);
                        lit = mix(lit, fogCol, distFog * 0.48);

                        gl_FragColor = vec4(lit, 1.0);
                    }
                `
            });

            const ridges = [
                { z: -32, width: 170, depth: 15, segX: 210, segZ: 22, height: 11.2, freq: 0.075, seed: 4.2 },
                { z: -22, width: 145, depth: 12, segX: 190, segZ: 20, height: 7.9, freq: 0.105, seed: 11.7 },
                { z: -13.5, width: 120, depth: 9.5, segX: 170, segZ: 18, height: 5.1, freq: 0.14, seed: 23.1 }
            ];

            ridges.forEach((ridge) => {
                const geo = new THREE.PlaneGeometry(ridge.width, ridge.depth, ridge.segX, ridge.segZ);
                geo.rotateX(-Math.PI / 2);
                const pos = geo.attributes.position;
                for (let i = 0; i < pos.count; i++) {
                    const x = pos.getX(i);
                    const z = pos.getZ(i);
                    const y = this.mountainHeight(x, z, ridge);
                    pos.setY(i, y);
                }
                geo.computeVertexNormals();
                const mesh = new THREE.Mesh(geo, this.mountainMat);
                mesh.position.set(0, 0, ridge.z);
                this.scene.add(mesh);
            });
        }

        buildFrozenLake() {
            const THREE = window.THREE;
            const lakeGeo = new THREE.PlaneGeometry(240, 82, 1, 1);
            lakeGeo.rotateX(-Math.PI / 2);

            const lakeMat = new THREE.ShaderMaterial({
                uniforms: {
                    uReflection: { value: this.reflectionRT.texture },
                    uTime: this.sharedUniforms.uTime,
                    uPulse: this.sharedUniforms.uPulse,
                    uStorm: this.sharedUniforms.uStorm,
                    uSuccess: this.sharedUniforms.uSuccess,
                    uPixelResolution: this.sharedUniforms.uPixelResolution
                },
                vertexShader: `
                    varying vec3 vWorldPos;
                    void main() {
                        vec4 wp = modelMatrix * vec4(position, 1.0);
                        vWorldPos = wp.xyz;
                        gl_Position = projectionMatrix * viewMatrix * wp;
                    }
                `,
                fragmentShader: `
                    uniform sampler2D uReflection;
                    uniform float uTime;
                    uniform float uPulse;
                    uniform float uStorm;
                    uniform float uSuccess;
                    uniform vec2 uPixelResolution;
                    varying vec3 vWorldPos;

                    float hash21(vec2 p) {
                        p = fract(p * vec2(234.34, 435.345));
                        p += dot(p, p + 34.23);
                        return fract(p.x * p.y);
                    }

                    float noise(vec2 p) {
                        vec2 i = floor(p);
                        vec2 f = fract(p);
                        vec2 u = f * f * (3.0 - 2.0 * f);
                        return mix(
                            mix(hash21(i), hash21(i + vec2(1.0, 0.0)), u.x),
                            mix(hash21(i + vec2(0.0, 1.0)), hash21(i + vec2(1.0, 1.0)), u.x),
                            u.y
                        );
                    }

                    void main() {
                        vec2 screenUV = gl_FragCoord.xy / max(uPixelResolution, vec2(1.0));
                        vec2 reflUV = vec2(screenUV.x, 1.0 - screenUV.y);

                        // Subtle icy frozen-lake horizontal shimmer and micro-ripple distortion
                        float distZ = clamp((-vWorldPos.z + 10.0) / 24.0, 0.0, 1.0);
                        float rippleWave = sin(vWorldPos.z * 3.8 + uTime * 0.75 + vWorldPos.x * 0.25);
                        float microIce = noise(vWorldPos.xz * vec2(1.6, 5.2) + vec2(0.0, uTime * 0.08)) - 0.5;
                        float distortionX = (rippleWave * 0.0022 + microIce * 0.0055) * (0.4 + 0.6 * (1.0 - distZ));
                        float distortionY = microIce * 0.004;

                        vec2 uv1 = clamp(reflUV + vec2(distortionX, distortionY), vec2(0.002), vec2(0.998));
                        vec2 uv2 = clamp(reflUV + vec2(-distortionX * 0.6, distortionY + 0.004), vec2(0.002), vec2(0.998));
                        vec2 uv3 = clamp(reflUV + vec2(distortionX * 0.4, distortionY - 0.004), vec2(0.002), vec2(0.998));

                        vec3 refl = (texture2D(uReflection, uv1).rgb * 0.5
                                   + texture2D(uReflection, uv2).rgb * 0.25
                                   + texture2D(uReflection, uv3).rgb * 0.25);

                        // Dark frozen lake surface & Fresnel reflectivity
                        vec3 iceBase = mix(vec3(0.014, 0.032, 0.068), vec3(0.055, 0.015, 0.03), uStorm * 0.65);
                        float fresnel = mix(0.68, 0.94, pow(distZ, 0.85));
                        vec3 lakeCol = mix(iceBase, refl * (0.76 + uSuccess * 0.24 + uPulse * 0.12), fresnel);

                        // Fine frost flecks & specular ice grains on foreground frozen lake (matching Frame 00:08)
                        float frostCell = noise(vWorldPos.xz * vec2(2.8, 3.8));
                        float speckle = pow(hash21(floor(vWorldPos.xz * vec2(5.5, 7.5))), 26.0);
                        float iceGrain = smoothstep(0.62, 0.92, frostCell) * 0.045 + speckle * 0.35 * (1.0 - distZ * 0.75);
                        vec3 frostTint = mix(vec3(0.55, 0.86, 0.98), vec3(0.98, 0.45, 0.55), uStorm * 0.6);
                        lakeCol += frostTint * iceGrain;

                        // Subtle shoreline mist line
                        float shoreMist = smoothstep(0.75, 1.0, distZ) * 0.14;
                        lakeCol += mix(vec3(0.12, 0.55, 0.68), vec3(0.75, 0.16, 0.28), uStorm) * shoreMist;

                        gl_FragColor = vec4(lakeCol, 1.0);
                    }
                `
            });

            this.lakeMesh = new THREE.Mesh(lakeGeo, lakeMat);
            this.lakeMesh.position.set(0, 0, -14);
            this.scene.add(this.lakeMesh);
        }

        buildSnowfall() {
            const THREE = window.THREE;
            const count = 520;
            const positions = new Float32Array(count * 3);
            const sizes = new Float32Array(count);
            const phases = new Float32Array(count);
            const speeds = new Float32Array(count);

            for (let i = 0; i < count; i++) {
                positions[i * 3] = (Math.random() - 0.5) * 68;
                positions[i * 3 + 1] = Math.random() * 28;
                positions[i * 3 + 2] = -24 + Math.random() * 35;
                sizes[i] = 1.6 + Math.random() * 3.2;
                phases[i] = Math.random() * Math.PI * 2;
                speeds[i] = 0.7 + Math.random() * 1.4;
            }

            const snowGeo = new THREE.BufferGeometry();
            snowGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
            snowGeo.setAttribute('aSize', new THREE.BufferAttribute(sizes, 1));
            snowGeo.setAttribute('aPhase', new THREE.BufferAttribute(phases, 1));
            snowGeo.setAttribute('aSpeed', new THREE.BufferAttribute(speeds, 1));

            const snowMat = new THREE.ShaderMaterial({
                transparent: true,
                depthWrite: false,
                blending: THREE.AdditiveBlending,
                uniforms: {
                    uTime: this.sharedUniforms.uTime,
                    uStorm: this.sharedUniforms.uStorm,
                    uSuccess: this.sharedUniforms.uSuccess,
                    uPixelRatio: { value: this.dpr }
                },
                vertexShader: `
                    attribute float aSize;
                    attribute float aPhase;
                    attribute float aSpeed;
                    uniform float uTime;
                    uniform float uStorm;
                    uniform float uSuccess;
                    uniform float uPixelRatio;
                    varying float vAlpha;

                    void main() {
                        vec3 pos = position;
                        float fallRate = aSpeed * (1.0 + uStorm * 2.2);
                        float h = 28.0;
                        pos.y = mod(pos.y - uTime * fallRate, h);
                        pos.x += sin(uTime * 0.7 + aPhase) * (0.65 + uStorm * 2.6) + uStorm * mod(uTime * 4.5 + aPhase, 12.0) * 0.25;
                        pos.x = mod(pos.x + 34.0, 68.0) - 34.0;

                        vec4 mvPos = modelViewMatrix * vec4(pos, 1.0);
                        gl_PointSize = aSize * uPixelRatio * (20.0 / max(-mvPos.z, 2.0));
                        gl_Position = projectionMatrix * mvPos;

                        float edgeFade = smoothstep(0.0, 2.5, pos.y) * (1.0 - smoothstep(23.0, 28.0, pos.y));
                        vAlpha = (0.42 + 0.35 * sin(uTime + aPhase)) * edgeFade * (0.85 + uSuccess * 0.35);
                    }
                `,
                fragmentShader: `
                    uniform float uStorm;
                    uniform float uSuccess;
                    varying float vAlpha;

                    void main() {
                        float d = length(gl_PointCoord - vec2(0.5));
                        float alpha = (1.0 - smoothstep(0.08, 0.5, d)) * vAlpha;
                        vec3 col = mix(vec3(0.86, 0.95, 1.0), vec3(1.0, 0.62, 0.68), uStorm * 0.65);
                        col = mix(col, vec3(0.68, 1.0, 0.92), uSuccess * 0.5);
                        gl_FragColor = vec4(col, alpha);
                    }
                `
            });

            this.snowPoints = new THREE.Points(snowGeo, snowMat);
            this.scene.add(this.snowPoints);
        }

        triggerPulse(xRatio = 0.5) {
            this.state.pulse = 1.0;
            this.state.pulseProgress = 0.0;
            this.state.pulseX = (xRatio - 0.5) * 1.4;
        }

        triggerBloom() {
            this.state.bloom = 1.0;
        }

        triggerStorm() {
            this.state.flash = 1.0;
        }

        calmStorm() {
            this.state.stormTarget = 0.0;
        }

        triggerSuccess() {
            this.calmStorm();
            this.state.successTarget = 1.0;
        }

        setReactiveFx(fxState) {
            if (!fxState) return;
            this.state.stormTarget = Math.max(0, Math.min(1, Number(fxState.storm) || 0));
            this.state.successTarget = Math.max(0, Math.min(1, Number(fxState.flow) || 0));
        }

        onResize() {
            if (!this.renderer || !this.camera) return;
            const width = window.innerWidth;
            const height = window.innerHeight;
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            this.dpr = dpr;

            const aspect = width / Math.max(1, height);
            const fov = aspect < 0.85 ? 52 : 44;
            this.camera.fov = fov;
            this.camera.aspect = aspect;
            this.camera.updateProjectionMatrix();

            this.reflectCamera.fov = fov;
            this.reflectCamera.aspect = aspect;
            this.reflectCamera.updateProjectionMatrix();

            this.renderer.setPixelRatio(dpr);
            this.renderer.setSize(width, height, false);
            this.sharedUniforms.uPixelResolution.value.set(width * dpr, height * dpr);

            if (this.snowPoints && this.snowPoints.material.uniforms.uPixelRatio) {
                this.snowPoints.material.uniforms.uPixelRatio.value = dpr;
            }

            if (this.reflectionRT) {
                this.reflectionRT.setSize(
                    Math.max(256, Math.floor(width * dpr * 0.65)),
                    Math.max(256, Math.floor(height * dpr * 0.65))
                );
            }
        }

        animate(now) {
            this.rafId = requestAnimationFrame((t) => this.animate(t));
            const dt = Math.min(0.05, Math.max(0.001, (now - this.lastTime) / 1000));
            this.lastTime = now;

            const reduced = Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
            this.state.time += dt * (reduced ? 0.22 : 1.0);

            // Smooth mouse parallax (toned down for reduced motion)
            const parallaxScale = reduced ? 0.25 : 1.0;
            this.state.mouseX += (this.state.targetMouseX * parallaxScale - this.state.mouseX) * 0.04;
            this.state.mouseY += (this.state.targetMouseY * parallaxScale - this.state.mouseY) * 0.04;

            const camX = this.state.mouseX * 0.45;
            const camY = 2.5 - this.state.mouseY * 0.22;
            const lookY = 2.0 - this.state.mouseY * 0.12;

            this.camera.position.set(camX, camY, 16);
            this.camera.lookAt(camX * 0.3, lookY, -14);

            // Exact planar mirror across lake y = 0
            this.reflectCamera.position.set(camX, -camY, 16);
            this.reflectCamera.lookAt(camX * 0.3, -lookY, -14);

            // Pulse & bloom progression
            if (this.state.pulse > 0.001) {
                this.state.pulse = Math.max(0, this.state.pulse - dt * 1.15);
                this.state.pulseProgress = Math.min(1.15, this.state.pulseProgress + dt * 1.45);
            }
            if (this.state.bloom > 0.001) {
                this.state.bloom = Math.max(0, this.state.bloom - dt * 0.85);
            }

            // Storm & flash interpolation
            this.state.storm += (this.state.stormTarget - this.state.storm) * Math.min(1, dt * 4.5);
            this.state.flash = Math.max(0, this.state.flash - dt * 2.4);
            if (this.state.storm > 0.55 && Math.random() < dt * 1.4) {
                this.state.flash = 0.65 + Math.random() * 0.35;
            }

            // Success flood interpolation
            this.state.success += (this.state.successTarget - this.state.success) * Math.min(1, dt * 2.8);

            this.sharedUniforms.uTime.value = this.state.time;
            this.sharedUniforms.uPulse.value = this.state.pulse;
            this.sharedUniforms.uPulseProgress.value = this.state.pulseProgress;
            this.sharedUniforms.uPulseX.value = this.state.pulseX;
            this.sharedUniforms.uBloom.value = this.state.bloom;
            this.sharedUniforms.uStorm.value = this.state.storm;
            this.sharedUniforms.uFlash.value = this.state.flash;
            this.sharedUniforms.uSuccess.value = this.state.success;

            // Pass 1: Render sky, aurora, mountains & snow into reflectionRT from mirrored camera
            if (this.lakeMesh && this.reflectionRT) {
                this.lakeMesh.visible = false;
                this.renderer.setRenderTarget(this.reflectionRT);
                this.renderer.clear();
                this.renderer.render(this.scene, this.reflectCamera);
                this.renderer.setRenderTarget(null);
                this.lakeMesh.visible = true;
            }

            // Pass 2: Main scene render
            this.renderer.render(this.scene, this.camera);
        }
    }

    /* ------------------------------------------------------------------
     * 3. 2D Beam Formation, Constellation Rays & Reactive Sparks
     * ------------------------------------------------------------------ */
    class AuroraOverlayFX {
        constructor(card, canvas, burstCanvas, auroraScene) {
            this.card = card;
            this.canvas = canvas;
            this.burstCanvas = burstCanvas || canvas;
            this.auroraScene = auroraScene;
            this.ctx = (canvas && canvas.getContext) ? canvas.getContext('2d') : null;
            this.burstCtx = (this.burstCanvas && this.burstCanvas.getContext) ? this.burstCanvas.getContext('2d') : this.ctx;
            this.width = window.innerWidth;
            this.height = window.innerHeight;
            this.dpr = Math.min(window.devicePixelRatio || 1, 2);
            this.beams = [];
            this.sparks = [];
            this.burstSparks = [];
            this.rings = [];
            this.formation = null;
            this.rafId = null;

            this.palette = [
                { r: 62, g: 248, b: 198 },  // Neon mint-cyan
                { r: 34, g: 211, b: 238 },  // Electric aqua
                { r: 168, g: 85, b: 247 },  // Vivid violet
                { r: 244, g: 114, b: 182 }  // Neon pink-magenta
            ];

            if ((this.canvas && this.ctx) || (this.burstCanvas && this.burstCtx)) {
                this.resize();
                window.addEventListener('resize', () => this.resize());
            }
        }

        resize() {
            this.dpr = Math.min(window.devicePixelRatio || 1, 2);
            this.width = window.innerWidth;
            this.height = window.innerHeight;
            [
                [this.canvas, this.ctx],
                [this.burstCanvas, this.burstCtx]
            ].forEach(([el, context]) => {
                if (!el || !context) return;
                el.width = Math.floor(this.width * this.dpr);
                el.height = Math.floor(this.height * this.dpr);
                context.setTransform(this.dpr, 0, 0, this.dpr, 0, 0);
            });
        }

        ensureLoop() {
            if (!this.rafId && (this.ctx || this.burstCtx)) {
                this.rafId = requestAnimationFrame((now) => this.tick(now));
            }
        }

        collectCardTargets(rect) {
            const targets = [];
            const perimeterCount = 96;
            for (let i = 0; i < perimeterCount; i++) {
                const t = i / perimeterCount;
                let tx, ty;
                if (t < 0.25) {
                    tx = rect.left + (t / 0.25) * rect.width;
                    ty = rect.top;
                } else if (t < 0.5) {
                    tx = rect.right;
                    ty = rect.top + ((t - 0.25) / 0.25) * rect.height;
                } else if (t < 0.75) {
                    tx = rect.right - ((t - 0.5) / 0.25) * rect.width;
                    ty = rect.bottom;
                } else {
                    tx = rect.left;
                    ty = rect.bottom - ((t - 0.75) / 0.25) * rect.height;
                }
                targets.push({ x: tx, y: ty });
            }

            if (this.card) {
                this.card.querySelectorAll('.aurora-brand-badge, .aurora-title, .aurora-input, .aurora-submit-btn').forEach((el) => {
                    const er = el.getBoundingClientRect();
                    if (!er.width) return;
                    for (let k = 0; k < 12; k++) {
                        targets.push({
                            x: er.left + (k / 11) * er.width,
                            y: er.top + (k % 2 === 0 ? 0 : er.height)
                        });
                    }
                });
            }
            return targets;
        }

        startFormation(skipFormation) {
            if (!this.card) return;
            if (skipFormation || !this.ctx) {
                this.card.classList.remove('is-forming', 'is-wireframe');
                this.card.style.opacity = '';
                this.card.style.transform = '';
                return;
            }

            this.card.classList.remove('is-wireframe');
            this.card.classList.add('is-forming');
            const rect = this.card.getBoundingClientRect();
            if (!rect.width || !rect.height) {
                this.card.classList.remove('is-forming', 'is-wireframe');
                return;
            }

            const targets = this.collectCardTargets(rect);
            const cx = rect.left + rect.width * 0.5;
            const cy = rect.top + rect.height * 0.45;
            const beamCount = Math.max(targets.length, 210);

            this.beams = [];
            for (let i = 0; i < beamCount; i++) {
                const tgt = targets[i % targets.length];
                const col = this.palette[i % this.palette.length];
                // Spawn from sky, left/right wings, and horizon so rays shoot dramatically across the whole upper sky & card
                const originMode = i % 3;
                let sx, sy;
                if (originMode === 0) {
                    sx = Math.random() * this.width;
                    sy = Math.random() * (this.height * 0.42);
                } else if (originMode === 1) {
                    sx = (i % 2 === 0 ? -40 : this.width + 40) + (Math.random() - 0.5) * 140;
                    sy = Math.random() * (this.height * 0.72);
                } else {
                    const ang = Math.random() * Math.PI * 2;
                    const dist = Math.max(this.width, this.height) * (0.28 + Math.random() * 0.36);
                    sx = cx + Math.cos(ang) * dist;
                    sy = Math.min(this.height * 0.74, cy + Math.sin(ang) * dist * 0.7);
                }

                // Mid-flight waypoint creates dramatic crisscrossing intersecting rays (Frame 00:08)
                const crossOffsetAngle = Math.atan2(tgt.y - sy, tgt.x - sx) + (Math.random() - 0.5) * 1.45;
                const crossDist = 90 + Math.random() * 210;
                const mx = tgt.x + Math.cos(crossOffsetAngle) * crossDist;
                const my = tgt.y + Math.sin(crossOffsetAngle) * crossDist * 0.75;

                this.beams.push({
                    sx,
                    sy,
                    mx,
                    my,
                    tx: tgt.x,
                    ty: tgt.y,
                    x: sx,
                    y: sy,
                    trail: [{ x: sx, y: sy }],
                    vx: (tgt.x - sx) * 0.012 + (Math.random() - 0.5) * 4.5,
                    vy: -1.4 - Math.random() * 3.4,
                    col,
                    size: 1.6 + Math.random() * 2.2,
                    delay: Math.random() * 0.32
                });
            }

            this.formation = {
                startTime: performance.now(),
                revealedWireframe: false,
                revealedSolid: false,
                aborted: false
            };

            this.card.addEventListener('pointerdown', () => this.abortFormation(), { once: true });
            this.ensureLoop();
        }

        abortFormation() {
            if (this.card) {
                this.card.classList.remove('is-forming', 'is-wireframe');
            }
            if (!this.formation || this.formation.aborted) return;
            this.formation.aborted = true;
            this.beams = [];
            if (this.card) {
                this.card.style.opacity = '';
                this.card.style.transform = '';
            }
            if (this.ctx && this.sparks.length === 0) {
                this.ctx.clearRect(0, 0, this.width, this.height);
            }
        }

        spawnKeyPulse(inputEl) {
            if (!this.ctx || !inputEl) return;
            const rect = inputEl.getBoundingClientRect();
            const count = 4;
            for (let i = 0; i < count; i++) {
                const sx = rect.left + (0.15 + Math.random() * 0.7) * rect.width;
                const sy = rect.top + 4;
                const col = this.palette[Math.floor(Math.random() * 3)]; // Mint, Cyan, Violet
                this.sparks.push({
                    x: sx,
                    y: sy,
                    vx: (Math.random() - 0.5) * 2.4,
                    vy: -(6.5 + Math.random() * 5.5),
                    trail: [{ x: sx, y: sy }],
                    col,
                    size: 1.8 + Math.random() * 1.6,
                    life: 0,
                    maxLife: 0.68 + Math.random() * 0.25
                });
            }
            this.ensureLoop();
        }

        emitCardEdgeBurst(cardEl, opts) {
            if (!this.burstCtx || !cardEl) return;
            const rect = cardEl.getBoundingClientRect();
            if (!rect.width || !rect.height) return;

            const palette = opts.palette || this.palette;
            const total = opts.count || 96;
            const speedMin = opts.speedMin || 3.5;
            const speedSpan = opts.speedSpan || 6.5;
            const withConfetti = Boolean(opts.withConfetti);
            const includeCenter = Boolean(opts.includeCenter);
            const cx = rect.left + rect.width * 0.5;
            const cy = rect.top + rect.height * 0.5;

            for (let i = 0; i < total; i++) {
                const useCenter = includeCenter && (i % 5 === 0);
                let sx, sy, vx, vy;
                const speed = speedMin + Math.random() * speedSpan;

                if (useCenter) {
                    const ang = Math.random() * Math.PI * 2;
                    sx = cx + (Math.random() - 0.5) * rect.width * 0.45;
                    sy = cy + (Math.random() - 0.5) * rect.height * 0.45;
                    vx = Math.cos(ang) * speed * 1.15;
                    vy = Math.sin(ang) * speed * 1.15;
                } else {
                    const edge = i % 4;
                    const u = Math.random();
                    if (edge === 0) {
                        sx = rect.left + u * rect.width;
                        sy = rect.top + 2;
                        vx = (u - 0.5) * 5.2 + (Math.random() - 0.5) * 2.6;
                        vy = -speed;
                    } else if (edge === 1) {
                        sx = rect.right - 2;
                        sy = rect.top + u * rect.height;
                        vx = speed;
                        vy = (u - 0.5) * 5.0 - 0.9 + (Math.random() - 0.5) * 2.4;
                    } else if (edge === 2) {
                        sx = rect.left + u * rect.width;
                        sy = rect.bottom - 2;
                        vx = (u - 0.5) * 5.2 + (Math.random() - 0.5) * 2.6;
                        vy = speed * 0.85;
                    } else {
                        sx = rect.left + 2;
                        sy = rect.top + u * rect.height;
                        vx = -speed;
                        vy = (u - 0.5) * 5.0 - 0.9 + (Math.random() - 0.5) * 2.4;
                    }
                }

                const isConfetti = withConfetti && (i % 2 === 1);
                this.burstSparks.push({
                    x: sx,
                    y: sy,
                    vx,
                    vy,
                    gravity: isConfetti ? 0.14 : 0.045,
                    drag: isConfetti ? 0.972 : 0.98,
                    trail: [{ x: sx, y: sy }],
                    col: palette[i % palette.length],
                    size: isConfetti ? (3.4 + Math.random() * 3.2) : (2.2 + Math.random() * 2.3),
                    shape: isConfetti ? 'confetti' : 'orb',
                    rot: Math.random() * Math.PI * 2,
                    rotSpeed: (Math.random() - 0.5) * 0.3,
                    life: 0,
                    maxLife: 0.78 + Math.random() * 0.42
                });
            }

            if (opts.ringColor) {
                this.rings.push({
                    x: rect.left,
                    y: rect.top,
                    w: rect.width,
                    h: rect.height,
                    radius: 24,
                    col: opts.ringColor,
                    life: 0,
                    maxLife: 0.55
                });
            }

            this.ensureLoop();
        }

        spawnEdgeParticleBurst(cardEl, reducedMotion) {
            this.emitCardEdgeBurst(cardEl, {
                palette: [
                    { r: 94, g: 242, b: 200 },
                    { r: 56, g: 189, b: 248 },
                    { r: 45, g: 212, b: 191 },
                    { r: 129, g: 140, b: 248 },
                    { r: 167, g: 243, b: 208 }
                ],
                count: reducedMotion ? 56 : 116,
                speedMin: reducedMotion ? 2.5 : 3.6,
                speedSpan: reducedMotion ? 4.2 : 7.4,
                withConfetti: true,
                includeCenter: false,
                ringColor: { r: 94, g: 242, b: 200 }
            });
        }

        drawLaserBeam(ctx, trail, x, y, col, size, alpha) {
            if (!ctx) return;
            if (trail.length >= 2) {
                const tail = trail[0];
                if (Math.hypot(x - tail.x, y - tail.y) > 0.5) {
                    const grad = ctx.createLinearGradient(tail.x, tail.y, x, y);
                    grad.addColorStop(0, `rgba(${col.r}, ${col.g}, ${col.b}, 0)`);
                    grad.addColorStop(0.55, `rgba(${col.r}, ${col.g}, ${col.b}, ${alpha * 0.55})`);
                    grad.addColorStop(1, `rgba(255, 255, 255, ${Math.min(1, alpha * 0.95)})`);

                    ctx.beginPath();
                    ctx.moveTo(trail[0].x, trail[0].y);
                    for (let k = 1; k < trail.length; k++) {
                        ctx.lineTo(trail[k].x, trail[k].y);
                    }
                    ctx.lineTo(x, y);
                    ctx.strokeStyle = grad;
                    ctx.lineWidth = size * 0.95;
                    ctx.stroke();
                }
            }

            // Soft outer neon halo + crisp white-hot star node
            ctx.beginPath();
            ctx.arc(x, y, size * 2.3, 0, Math.PI * 2);
            ctx.fillStyle = `rgba(${col.r}, ${col.g}, ${col.b}, ${alpha * 0.25})`;
            ctx.fill();

            ctx.beginPath();
            ctx.arc(x, y, size, 0, Math.PI * 2);
            ctx.fillStyle = `rgba(245, 255, 255, ${Math.min(1, alpha)})`;
            ctx.fill();
        }

        tick(now) {
            this.rafId = null;
            if (!this.ctx && !this.burstCtx) return;

            const dt = this.lastTick ? Math.min(0.05, Math.max(0.001, (now - this.lastTick) / 1000)) : (1 / 60);
            this.lastTick = now;
            const frameScale = dt * 60;

            if (this.ctx) {
                this.ctx.clearRect(0, 0, this.width, this.height);
                this.ctx.globalCompositeOperation = 'lighter';
            }
            if (this.burstCtx && this.burstCtx !== this.ctx) {
                this.burstCtx.clearRect(0, 0, this.width, this.height);
                this.burstCtx.globalCompositeOperation = 'lighter';
            }

            // 1. Formation beams animation (0.0s -> 2.42s)
            if (this.ctx && this.formation && !this.formation.aborted) {
                const elapsed = (now - this.formation.startTime) / 1000;

                if (elapsed > 0.72 && !this.formation.revealedWireframe) {
                    this.formation.revealedWireframe = true;
                    this.card.classList.remove('is-forming');
                    this.card.classList.add('is-wireframe');
                }

                if (elapsed > 1.48 && !this.formation.revealedSolid) {
                    this.formation.revealedSolid = true;
                    this.card.classList.remove('is-wireframe');
                    if (this.auroraScene && this.auroraScene.ready) {
                        this.auroraScene.triggerBloom();
                    }
                    if (typeof window.gsap !== 'undefined') {
                        window.gsap.fromTo(
                            this.card,
                            { opacity: 0.72, scale: 0.99 },
                            { opacity: 1, scale: 1, duration: 0.65, ease: 'power3.out', clearProps: 'opacity,transform' }
                        );
                        window.gsap.fromTo(
                            this.card.querySelectorAll('.aurora-brand-badge, .aurora-title, .aurora-subtitle, .aurora-field, .aurora-row, .aurora-submit-btn, .aurora-footer'),
                            { y: 8, opacity: 0.25 },
                            { y: 0, opacity: 1, duration: 0.5, stagger: 0.045, ease: 'power2.out', clearProps: 'transform,opacity' }
                        );
                    }
                }

                const dissolveAlpha = elapsed > 1.48 ? Math.max(0, 1 - (elapsed - 1.48) / 0.92) : 1;

                for (let i = 0; i < this.beams.length; i++) {
                    const b = this.beams[i];
                    if (elapsed <= 1.48) {
                        const tRaw = Math.max(0, Math.min(1, (elapsed - b.delay) / (1.35 - b.delay * 0.45)));
                        const ease = 1 - Math.pow(1 - tRaw, 2.5);
                        const inv = 1 - ease;
                        b.x = inv * inv * b.sx + 2 * inv * ease * b.mx + ease * ease * b.tx;
                        b.y = inv * inv * b.sy + 2 * inv * ease * b.my + ease * ease * b.ty;
                    } else {
                        b.x += b.vx * frameScale;
                        b.y += b.vy * frameScale;
                        b.vy -= 0.045 * frameScale;
                    }

                    b.trail.push({ x: b.x, y: b.y });
                    if (b.trail.length > 13) b.trail.shift();

                    const alpha = dissolveAlpha * (elapsed < 0.14 ? elapsed / 0.14 : 1);
                    if (alpha > 0.02) {
                        this.drawLaserBeam(this.ctx, b.trail, b.x, b.y, b.col, b.size, alpha);
                    }
                }

                // Luminous constellation edges bridging converging beams (Frames 00:08 & 00:09)
                if (elapsed > 0.12 && elapsed < 1.9 && dissolveAlpha > 0.05) {
                    const maxDist = 96;
                    for (let i = 0; i < this.beams.length; i += 2) {
                        const a = this.beams[i];
                        for (let j = i + 1; j < Math.min(this.beams.length, i + 16); j++) {
                            const b = this.beams[j];
                            const dx = a.x - b.x;
                            const dy = a.y - b.y;
                            const d2 = dx * dx + dy * dy;
                            if (d2 < maxDist * maxDist) {
                                const lineAlpha = (1 - Math.sqrt(d2) / maxDist) * 0.32 * dissolveAlpha;
                                this.ctx.beginPath();
                                this.ctx.moveTo(a.x, a.y);
                                this.ctx.lineTo(b.x, b.y);
                                this.ctx.strokeStyle = `rgba(${a.col.r}, ${a.col.g}, ${a.col.b}, ${lineAlpha})`;
                                this.ctx.lineWidth = 0.9;
                                this.ctx.stroke();
                            }
                        }
                    }
                }

                if (elapsed >= 2.42) {
                    this.formation = null;
                    this.beams = [];
                    this.card.classList.remove('is-forming', 'is-wireframe');
                }
            }

            // 2. Keystroke upward sky pulses (#auroraFormationCanvas)
            if (this.ctx) {
                for (let i = this.sparks.length - 1; i >= 0; i--) {
                    const s = this.sparks[i];
                    s.life += dt;
                    if (s.life >= s.maxLife) {
                        this.sparks.splice(i, 1);
                        continue;
                    }
                    s.x += s.vx * frameScale;
                    s.y += s.vy * frameScale;
                    s.vx *= Math.pow(0.985, frameScale);
                    s.trail.push({ x: s.x, y: s.y });
                    if (s.trail.length > 10) s.trail.shift();

                    const alpha = 1 - s.life / s.maxLife;
                    this.drawLaserBeam(this.ctx, s.trail, s.x, s.y, s.col, s.size, alpha);
                }
            }

            // 3. Expanding shockwave rings & card-edge bursts (#fx-burst)
            if (this.burstCtx) {
                for (let i = this.rings.length - 1; i >= 0; i--) {
                    const r = this.rings[i];
                    r.life += dt;
                    if (r.life >= r.maxLife) {
                        this.rings.splice(i, 1);
                        continue;
                    }
                    const prog = r.life / r.maxLife;
                    const expand = prog * 34;
                    const alpha = (1 - prog) * 0.72;
                    this.burstCtx.save();
                    this.burstCtx.beginPath();
                    if (this.burstCtx.roundRect) {
                        this.burstCtx.roundRect(r.x - expand, r.y - expand, r.w + expand * 2, r.h + expand * 2, r.radius + expand * 0.45);
                    } else {
                        this.burstCtx.rect(r.x - expand, r.y - expand, r.w + expand * 2, r.h + expand * 2);
                    }
                    this.burstCtx.strokeStyle = `rgba(${r.col.r}, ${r.col.g}, ${r.col.b}, ${alpha})`;
                    this.burstCtx.lineWidth = 2.5 * (1 - prog * 0.6);
                    this.burstCtx.stroke();
                    this.burstCtx.restore();
                }

                for (let i = this.burstSparks.length - 1; i >= 0; i--) {
                    const s = this.burstSparks[i];
                    s.life += dt;
                    if (s.life >= s.maxLife) {
                        this.burstSparks.splice(i, 1);
                        continue;
                    }
                    s.x += s.vx * frameScale;
                    s.y += s.vy * frameScale;
                    s.vy += (s.gravity || 0) * frameScale;
                    const drag = Math.pow(s.drag || 0.985, frameScale);
                    s.vx *= drag;
                    s.vy *= drag;
                    s.trail.push({ x: s.x, y: s.y });
                    if (s.trail.length > 10) s.trail.shift();

                    const alpha = 1 - s.life / s.maxLife;
                    if (s.shape === 'confetti') {
                        s.rot += (s.rotSpeed || 0.1) * frameScale;
                        this.burstCtx.save();
                        this.burstCtx.translate(s.x, s.y);
                        this.burstCtx.rotate(s.rot);
                        this.burstCtx.fillStyle = `rgba(${s.col.r}, ${s.col.g}, ${s.col.b}, ${alpha * 0.92})`;
                        this.burstCtx.shadowColor = `rgba(${s.col.r}, ${s.col.g}, ${s.col.b}, ${alpha * 0.7})`;
                        this.burstCtx.shadowBlur = 8;
                        this.burstCtx.fillRect(-s.size * 0.65, -s.size * 0.35, s.size * 1.3, s.size * 0.7);
                        this.burstCtx.restore();
                    } else {
                        this.drawLaserBeam(this.burstCtx, s.trail, s.x, s.y, s.col, s.size, alpha);
                    }
                }
            }

            if ((this.formation && !this.formation.aborted) || this.sparks.length > 0 || this.burstSparks.length > 0 || this.rings.length > 0) {
                this.ensureLoop();
            } else {
                this.lastTick = 0;
            }
        }
    }

    /* ------------------------------------------------------------------
     * 4. Page Boot & Interactive Auth Wiring
     * ------------------------------------------------------------------ */
    document.addEventListener('DOMContentLoaded', () => {
        const webglCanvas = document.getElementById('auroraCanvas');
        const formationCanvas = document.getElementById('auroraFormationCanvas');
        const fxBurstCanvas = document.getElementById('fx-burst');
        const vigOverlay = document.getElementById('vig');
        const card = document.getElementById('auroraCard');
        const form = document.getElementById('auroraAuthForm');
        const alertBox = document.getElementById('auroraAlert');
        const alertText = document.getElementById('auroraAlertText');
        const audioBtn = document.getElementById('auroraAudioToggle');
        const badgeBtn = document.getElementById('auroraBrandBadge');
        const helpToggle = document.getElementById('auroraForgotBtn');
        const helpNote = document.getElementById('auroraHelpNote');

        const reducedMotionQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
        const isReducedMotion = () => Boolean(reducedMotionQuery && reducedMotionQuery.matches);

        const auroraScene = new AuroraWebGLScene(webglCanvas);
        const auroraAudio = new AuroraAudio(audioBtn);
        const overlayFX = new AuroraOverlayFX(card, formationCanvas, fxBurstCanvas, auroraScene);

        // Reactive state object animated via GSAP
        const fx = { storm: 0, flow: 0 };
        let stormCalmTimer = null;

        const syncFx = () => {
            document.documentElement.style.setProperty('--fx-storm', fx.storm.toFixed(3));
            document.documentElement.style.setProperty('--fx-flow', fx.flow.toFixed(3));
            if (auroraScene.ready) {
                auroraScene.setReactiveFx(fx);
            }
        };

        const hasInitialError = card && card.dataset.hasError === '1';
        overlayFX.startFormation(hasInitialError || isReducedMotion());

        const clearStormUI = () => {
            clearTimeout(stormCalmTimer);
            document.body.classList.remove('is-storm-bg');
            if (card) {
                card.classList.remove('is-storm', 'lv-storm', 'shake');
            }
            if (typeof window.gsap !== 'undefined') {
                window.gsap.to(fx, { storm: 0, duration: 0.45, ease: 'power2.out', onUpdate: syncFx });
            } else {
                fx.storm = 0;
                syncFx();
            }
            if (auroraScene.ready) {
                auroraScene.calmStorm();
            }
        };

        function storm() {
            const reduced = isReducedMotion();
            const amp = reduced ? 0.35 : 1;
            const vigPeak = reduced ? 0.35 : 0.85;

            overlayFX.abortFormation();
            clearTimeout(stormCalmTimer);
            document.body.classList.remove('is-success-bg');
            document.body.classList.add('is-storm-bg');

            if (card) {
                card.classList.remove('is-success', 'lv-flow', 'shake');
                card.classList.add('is-storm', 'lv-storm');

                if (typeof window.gsap !== 'undefined') {
                    window.gsap.killTweensOf(card);
                    window.gsap.to(card, {
                        keyframes: [
                            { x: -12 * amp, duration: 0.09 },
                            { x: 11 * amp, duration: 0.095 },
                            { x: -8 * amp, duration: 0.095 },
                            { x: 6 * amp, duration: 0.095 },
                            { x: -3 * amp, duration: 0.095 },
                            { x: 0, duration: 0.11 }
                        ],
                        ease: 'power2.out',
                        clearProps: 'transform'
                    });
                } else {
                    card.classList.remove('shake');
                    void card.offsetWidth;
                    card.classList.add('shake');
                }
            }

            if (vigOverlay) {
                if (typeof window.gsap !== 'undefined') {
                    window.gsap.killTweensOf(vigOverlay);
                    window.gsap.fromTo(
                        vigOverlay,
                        { opacity: 0 },
                        {
                            keyframes: [
                                { opacity: vigPeak, duration: 0.12 },
                                { opacity: 0, duration: 0.52 }
                            ],
                            ease: 'power2.out'
                        }
                    );
                } else {
                    vigOverlay.style.opacity = String(vigPeak);
                    setTimeout(() => { vigOverlay.style.opacity = '0'; }, 350);
                }
            }

            if (typeof window.gsap !== 'undefined') {
                window.gsap.killTweensOf(fx);
                window.gsap.to(fx, {
                    storm: 1,
                    flow: 0,
                    duration: 0.28,
                    ease: 'power2.out',
                    onUpdate: syncFx
                });
            } else {
                fx.storm = 1;
                fx.flow = 0;
                syncFx();
            }

            if (auroraScene.ready) {
                auroraScene.triggerStorm();
            }
            auroraAudio.playStorm();

            stormCalmTimer = setTimeout(() => {
                document.body.classList.remove('is-storm-bg');
                if (card) card.classList.remove('lv-storm', 'is-storm');
                if (typeof window.gsap !== 'undefined') {
                    window.gsap.to(fx, { storm: 0, duration: 1.1, ease: 'power2.out', onUpdate: syncFx });
                } else {
                    fx.storm = 0;
                    syncFx();
                }
            }, 2500);
        }

        function auroraFlow() {
            const reduced = isReducedMotion();
            overlayFX.abortFormation();
            clearTimeout(stormCalmTimer);
            document.body.classList.remove('is-storm-bg');
            document.body.classList.add('is-success-bg');

            if (card) {
                card.classList.remove('is-storm', 'lv-storm', 'shake', 'lv-flow-fallback');
                card.classList.add('is-success', 'lv-flow');

                if (typeof window.gsap !== 'undefined') {
                    window.gsap.killTweensOf(card);
                    window.gsap.fromTo(
                        card,
                        { scale: 1 },
                        {
                            keyframes: [
                                { scale: reduced ? 1.008 : 1.024, duration: 0.22 },
                                { scale: 1, duration: 0.38 }
                            ],
                            ease: 'power2.out',
                            clearProps: 'transform'
                        }
                    );
                } else {
                    void card.offsetWidth;
                    card.classList.add('lv-flow-fallback');
                }
            }

            if (typeof window.gsap !== 'undefined') {
                window.gsap.killTweensOf(fx);
                window.gsap.to(fx, {
                    storm: 0,
                    flow: 1,
                    duration: 0.55,
                    ease: 'power2.out',
                    onUpdate: syncFx
                });
            } else {
                fx.storm = 0;
                fx.flow = 1;
                syncFx();
            }

            if (auroraScene.ready) {
                auroraScene.triggerSuccess();
            }
            overlayFX.spawnEdgeParticleBurst(card, reduced);
            auroraAudio.playSuccess();
        }

        window.eproAuroraFX = { fx, storm, auroraFlow };

        if (hasInitialError) {
            setTimeout(() => storm(), 140);
        }

        const showError = (msg) => {
            if (!alertBox || !alertText) return;
            alertText.textContent = msg;
            alertBox.classList.remove('is-info');
            alertBox.hidden = false;
            storm();
        };

        // Brand badge: click sends a sky pulse; double-click replays the light-formation entrance
        if (badgeBtn) {
            badgeBtn.addEventListener('click', () => {
                if (auroraScene.ready) auroraScene.triggerPulse(0.5);
                overlayFX.spawnKeyPulse(badgeBtn);
                auroraAudio.playKeyChime(0.5);
            });
            badgeBtn.addEventListener('dblclick', () => {
                overlayFX.startFormation(false);
            });
        }

        // Password visibility toggle(s)
        document.querySelectorAll('.aurora-eye-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetId = btn.getAttribute('data-target');
                const input = targetId ? document.getElementById(targetId) : null;
                if (!input) return;
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', String(show));
                const eyeOpen = btn.querySelector('.eye-open');
                const eyeOff = btn.querySelector('.eye-off');
                if (eyeOpen && eyeOff) {
                    eyeOpen.style.display = show ? 'none' : 'block';
                    eyeOff.style.display = show ? 'block' : 'none';
                }
            });
        });

        // Forgot password inline guidance
        if (helpToggle && helpNote) {
            helpToggle.addEventListener('click', () => {
                const willShow = helpNote.hidden;
                helpNote.hidden = !willShow;
                if (auroraScene.ready) auroraScene.triggerPulse(0.65);
            });
        }

        // Keystroke sky pulses & 30-second password-inactivity session refresh
        const sessionNote = document.getElementById('auroraSessionNote');
        const sessionText = document.getElementById('auroraSessionText');
        let isSubmittingSuccess = false;

        if (form) {
            const inputs = form.querySelectorAll('.aurora-input');
            const passField = form.querySelector('input[name="password"]');
            const timeoutSec = parseInt(form.dataset.sessionTimeout || '30', 10) || 30;
            let deadlineMs = Date.now() + timeoutSec * 1000;
            let wasRefreshedNotice = false;

            try {
                if (window.sessionStorage.getItem('epro_session_refreshed') === '1') {
                    window.sessionStorage.removeItem('epro_session_refreshed');
                    wasRefreshedNotice = true;
                }
            } catch (e) { /* ignore storage errors */ }

            const triggerSessionRefresh = () => {
                if (isSubmittingSuccess) return;
                try {
                    window.sessionStorage.setItem('epro_session_refreshed', '1');
                } catch (e) { /* ignore */ }
                window.location.reload();
            };

            const updateSessionUI = () => {
                if (isSubmittingSuccess) return;
                const hasPassword = !!(passField && passField.value.length > 0);

                if (hasPassword) {
                    if (sessionNote) {
                        sessionNote.classList.remove('is-warning');
                        sessionNote.classList.add('is-active');
                    }
                    if (sessionText) {
                        sessionText.innerHTML = 'Password entered &bull; session active';
                    }
                    return;
                }

                if (sessionNote) {
                    sessionNote.classList.remove('is-active');
                }

                const remainingMs = deadlineMs - Date.now();
                const remainingSec = Math.max(0, Math.ceil(remainingMs / 1000));

                if (remainingSec <= 0) {
                    triggerSessionRefresh();
                    return;
                }

                if (sessionNote) {
                    sessionNote.classList.toggle('is-warning', remainingSec <= 5);
                }
                if (sessionText) {
                    const prefix = wasRefreshedNotice
                        ? 'Session refreshed (30s idle) &bull; Refresh in '
                        : 'Session auto-refresh in ';
                    sessionText.innerHTML = `${prefix}<strong>${remainingSec}s</strong> if no password is entered`;
                }
            };

            if (passField) {
                let prevHadPassword = passField.value.length > 0;
                passField.addEventListener('input', () => {
                    const nowHasPassword = passField.value.length > 0;
                    wasRefreshedNotice = false;
                    if (!nowHasPassword && prevHadPassword) {
                        deadlineMs = Date.now() + timeoutSec * 1000;
                    }
                    prevHadPassword = nowHasPassword;
                    updateSessionUI();
                });
            }

            updateSessionUI();
            setInterval(updateSessionUI, 250);
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    updateSessionUI();
                }
            });
            window.addEventListener('focus', updateSessionUI);

            inputs.forEach((inp) => {
                inp.addEventListener('input', () => {
                    clearStormUI();
                    const len = inp.value.length;
                    const ratio = ((len % 14) / 13) * 0.7 + 0.15;
                    if (auroraScene.ready) {
                        auroraScene.triggerPulse(ratio);
                    }
                    overlayFX.spawnKeyPulse(inp);
                    auroraAudio.playKeyChime(ratio);
                });
            });

            // Progressive AJAX submit for instant Red Storm / Success Sky Flood
            form.addEventListener('submit', async (e) => {
                if (form.dataset.bypassAjax === '1') return;
                e.preventDefault();

                const submitBtn = form.querySelector('.aurora-submit-btn');
                const btnLabel = submitBtn ? submitBtn.querySelector('.btn-label') : null;
                const mode = form.dataset.mode || 'login';

                // Client validation matching backend rules
                const emailInput = form.querySelector('input[name="email"]');
                const passInput = form.querySelector('input[name="password"]');
                const nameInput = form.querySelector('input[name="name"]');

                if (nameInput && !nameInput.value.trim()) {
                    showError('Please enter your full name!');
                    nameInput.focus();
                    return;
                }
                if (!emailInput || !emailInput.value.trim()) {
                    showError('Please fill in all fields!');
                    if (emailInput) emailInput.focus();
                    return;
                }
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailInput.value.trim())) {
                    showError('Invalid email format!');
                    emailInput.focus();
                    return;
                }
                if (!passInput || !passInput.value.trim()) {
                    showError('Please fill in all fields!');
                    if (passInput) passInput.focus();
                    return;
                }
                if (mode === 'signup' && passInput.value.trim().length < 4) {
                    showError('Password must be at least 4 characters!');
                    passInput.focus();
                    return;
                }

                clearStormUI();
                if (alertBox) alertBox.hidden = true;

                const originalLabel = btnLabel ? btnLabel.textContent : '';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    if (btnLabel) {
                        btnLabel.innerHTML = '<span class="aurora-spinner" aria-hidden="true"></span><span>Sending verification code...</span>';
                    }
                }

                try {
                    const formData = new FormData(form);
                    if (submitBtn && submitBtn.name) {
                        formData.append(submitBtn.name, submitBtn.value || '1');
                    }

                    const resp = await fetch(form.getAttribute('action') || window.location.href, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });

                    const contentType = resp.headers.get('content-type') || '';
                    if (resp.redirected && resp.url && !contentType.includes('application/json')) {
                        isSubmittingSuccess = true;
                        auroraFlow();
                        setTimeout(() => {
                            window.location.assign(resp.url);
                        }, 1200);
                        return;
                    }

                    const rawText = await resp.text();
                    let data = null;
                    try {
                        data = JSON.parse(rawText);
                    } catch (parseErr) {
                        data = null;
                    }

                    if (!data) {
                        throw new Error('Non-JSON server response');
                    }

                    if (!data.ok) {
                        if (data.refresh) {
                            showError(data.error || 'Session refreshed after 30s without password.');
                            setTimeout(() => window.location.reload(), 900);
                            return;
                        }
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            if (btnLabel) btnLabel.textContent = originalLabel;
                        }
                        showError(data.error || 'Unable to continue. Please try again.');
                        return;
                    }

                    // Success! auroraFlow() + edge burst + redirect to OTP
                    isSubmittingSuccess = true;
                    if (submitBtn && btnLabel) {
                        btnLabel.textContent = 'Sky answered — verifying...';
                    }
                    auroraFlow();

                    setTimeout(() => {
                        window.location.assign(data.redirect || (mode === 'signup' ? 'verify_otp.php?purpose=signup' : 'verify_otp.php?purpose=login'));
                    }, 1250);
                } catch (err) {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        if (btnLabel) btnLabel.textContent = originalLabel;
                    }
                    showError('Unable to reach server or verify right now. Please try again.');
                }
            });
        }
    });
})();
