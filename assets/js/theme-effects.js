/**
 * UFOSE HRM Global Christmas Snowfall & Festive System Sound Engine
 * Reads configuration from window.__UFOSE_THEME_CONFIG ({ snow: bool, sound: bool }).
 */
(function () {
    const cfg = window.__UFOSE_THEME_CONFIG || { snow: false, sound: false };

    // =========================================================================
    // 1. GENTLE NON-BLOCKING CHRISTMAS CANVAS SNOWFALL
    // =========================================================================
    const SnowEngine = {
        enabled: !!cfg.snow,
        canvas: null,
        ctx: null,
        flakes: [],
        rafId: null,
        angle: 0,

        setEnabled(val) {
            this.enabled = !!val;
            if (this.enabled) {
                this.start();
            } else {
                this.stop();
            }
        },

        initFlakes() {
            const count = Math.min(110, Math.max(55, Math.floor(window.innerWidth / 16)));
            this.flakes = [];
            for (let i = 0; i < count; i++) {
                this.flakes.push({
                    x: Math.random() * window.innerWidth,
                    y: Math.random() * window.innerHeight,
                    r: 1.6 + Math.random() * 3.4,
                    speedY: 0.65 + Math.random() * 1.45,
                    speedX: (Math.random() - 0.5) * 0.45,
                    swayAmp: 0.4 + Math.random() * 0.9,
                    phase: Math.random() * Math.PI * 2,
                    opacity: 0.48 + Math.random() * 0.45
                });
            }
        },

        resize() {
            if (!this.canvas) return;
            this.canvas.width = window.innerWidth;
            this.canvas.height = window.innerHeight;
        },

        start() {
            if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }
            if (!this.canvas) {
                const c = document.createElement('canvas');
                c.id = 'ufoseChristmasSnowCanvas';
                c.setAttribute('aria-hidden', 'true');
                c.style.cssText = 'position:fixed;inset:0;width:100vw;height:100vh;pointer-events:none;z-index:9990;';
                document.body.appendChild(c);
                this.canvas = c;
                this.ctx = c.getContext('2d');
                this.resize();
                this.initFlakes();
            }
            if (!this.rafId) {
                const tick = () => {
                    if (!this.enabled) return;
                    if (!document.hidden) {
                        this.drawFrame();
                    }
                    this.rafId = requestAnimationFrame(tick);
                };
                this.rafId = requestAnimationFrame(tick);
            }
        },

        stop() {
            if (this.rafId) {
                cancelAnimationFrame(this.rafId);
                this.rafId = null;
            }
            if (this.canvas && this.canvas.parentNode) {
                this.canvas.parentNode.removeChild(this.canvas);
                this.canvas = null;
                this.ctx = null;
            }
        },

        drawFrame() {
            if (!this.ctx || !this.canvas) return;
            const w = this.canvas.width;
            const h = this.canvas.height;
            this.ctx.clearRect(0, 0, w, h);
            this.angle += 0.008;

            for (let i = 0; i < this.flakes.length; i++) {
                const f = this.flakes[i];
                f.y += f.speedY;
                f.x += f.speedX + Math.sin(this.angle + f.phase) * f.swayAmp;

                if (f.y > h + 8) {
                    f.y = -8;
                    f.x = Math.random() * w;
                }
                if (f.x > w + 8) f.x = -8;
                if (f.x < -8) f.x = w + 8;

                // Soft ice halo so snow stays crisp over both white cards and emerald glass backgrounds
                const grad = this.ctx.createRadialGradient(f.x, f.y, 0, f.x, f.y, f.r * 1.9);
                grad.addColorStop(0, `rgba(255, 255, 255, ${f.opacity})`);
                grad.addColorStop(0.55, `rgba(219, 234, 254, ${f.opacity * 0.72})`);
                grad.addColorStop(1, 'rgba(191, 219, 254, 0)');

                this.ctx.fillStyle = grad;
                this.ctx.beginPath();
                this.ctx.arc(f.x, f.y, f.r * 1.9, 0, Math.PI * 2);
                this.ctx.fill();
            }
        }
    };

    // =========================================================================
    // 2. WEB AUDIO CHRISTMAS & SYSTEM SOUND EFFECTS ENGINE
    // =========================================================================
    const SoundEngine = {
        enabled: !!cfg.sound,
        ctx: null,
        lastPlayTs: 0,

        setEnabled(val) {
            this.enabled = !!val;
        },

        getAudioContext() {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return null;
            if (!this.ctx) {
                this.ctx = new AudioCtx();
            }
            if (this.ctx.state === 'suspended') {
                this.ctx.resume().catch(() => {});
            }
            return this.ctx;
        },

        tone(freq, startOffset, duration, vol, type, overtoneRatio) {
            const ctx = this.getAudioContext();
            if (!ctx) return;

            const t0 = ctx.currentTime + startOffset;
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = type || 'sine';
            osc.frequency.setValueAtTime(freq, t0);

            gain.gain.setValueAtTime(0.0001, t0);
            gain.gain.exponentialRampToValueAtTime(vol, t0 + 0.014);
            gain.gain.exponentialRampToValueAtTime(0.0001, t0 + duration);

            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(t0);
            osc.stop(t0 + duration + 0.02);

            if (overtoneRatio) {
                const bell = ctx.createOscillator();
                const bellGain = ctx.createGain();
                bell.type = 'sine';
                bell.frequency.setValueAtTime(freq * overtoneRatio, t0);
                bellGain.gain.setValueAtTime(0.0001, t0);
                bellGain.gain.exponentialRampToValueAtTime(vol * 0.28, t0 + 0.01);
                bellGain.gain.exponentialRampToValueAtTime(0.0001, t0 + duration * 0.75);
                bell.connect(bellGain);
                bellGain.connect(ctx.destination);
                bell.start(t0);
                bell.stop(t0 + duration + 0.02);
            }
        },

        play(kind, forcePreview) {
            if (!this.enabled && !forcePreview) return;
            const now = Date.now();
            if (!forcePreview && kind === 'click' && (now - this.lastPlayTs) < 85) {
                return;
            }
            this.lastPlayTs = now;

            try {
                switch (kind) {
                    case 'click':
                        // Subtle festive sleigh-bell crystal tap
                        this.tone(1318.5, 0.00, 0.11, 0.045, 'sine', 2.0);
                        break;

                    case 'nav':
                        // Soft navigation chime
                        this.tone(783.99, 0.00, 0.12, 0.045, 'triangle', 2.0);
                        this.tone(987.77, 0.05, 0.14, 0.04, 'sine', 2.0);
                        break;

                    case 'success':
                        // Celebratory Christmas sleigh-bell arpeggio (C5 -> E5 -> G5 -> C6)
                        this.tone(523.25, 0.00, 0.22, 0.06, 'triangle', 2.0);
                        this.tone(659.25, 0.07, 0.22, 0.06, 'sine', 2.0);
                        this.tone(783.99, 0.14, 0.24, 0.065, 'sine', 2.0);
                        this.tone(1046.50, 0.21, 0.36, 0.07, 'sine', 2.0);
                        break;

                    case 'notification':
                        // Warm holiday notification bell (E6 -> G6 -> C7)
                        this.tone(1318.51, 0.00, 0.22, 0.06, 'sine', 2.0);
                        this.tone(1567.98, 0.09, 0.24, 0.06, 'sine', 2.0);
                        this.tone(2093.00, 0.18, 0.35, 0.055, 'sine', 1.5);
                        break;

                    case 'fozzy':
                        // Magical Fozzy holiday chime (G5 -> B5 -> D6 -> G6)
                        this.tone(783.99, 0.00, 0.16, 0.055, 'sine', 2.0);
                        this.tone(987.77, 0.06, 0.18, 0.055, 'sine', 2.0);
                        this.tone(1174.66, 0.12, 0.22, 0.06, 'sine', 2.0);
                        this.tone(1567.98, 0.18, 0.30, 0.055, 'sine', 1.5);
                        break;

                    case 'clock':
                        // Work Tracker achievement chime (G4 -> C5 -> E5 -> G5)
                        this.tone(392.00, 0.00, 0.18, 0.06, 'triangle', 2.0);
                        this.tone(523.25, 0.07, 0.20, 0.065, 'sine', 2.0);
                        this.tone(659.25, 0.14, 0.24, 0.065, 'sine', 2.0);
                        this.tone(783.99, 0.22, 0.35, 0.07, 'sine', 2.0);
                        break;

                    case 'error':
                        // Soft gentle low chime (never harsh)
                        this.tone(392.00, 0.00, 0.18, 0.055, 'triangle', null);
                        this.tone(293.66, 0.11, 0.26, 0.06, 'triangle', null);
                        break;
                }
            } catch (e) {}
        }
    };

    window.UfoseThemeSnow = SnowEngine;
    window.UfoseThemeSound = SoundEngine;

    document.addEventListener('DOMContentLoaded', () => {
        if (SnowEngine.enabled) {
            SnowEngine.start();
        }
        window.addEventListener('resize', () => SnowEngine.resize());

        // Global system & festive click sounds on interactive UI controls
        document.addEventListener('click', (e) => {
            if (!SoundEngine.enabled) return;
            const target = e.target;
            if (!target || !target.closest) return;
            // Skip dedicated Theme test buttons which play their own specific sound
            if (target.closest('[onclick*="testThemeSound"]')) return;

            if (target.closest('.hr-robot-box')) {
                SoundEngine.play('fozzy');
            } else if (target.closest('.nav-link')) {
                SoundEngine.play('nav');
            } else if (target.closest('.btn, [data-bs-toggle="pill"], [data-bs-toggle="tab"], .notification-bell, .dropdown-item')) {
                SoundEngine.play('click');
            }
        }, true);

        // Work Tracker & Form submit chimes
        document.addEventListener('submit', (e) => {
            if (!SoundEngine.enabled) return;
            const action = (e.target && e.target.getAttribute) ? (e.target.getAttribute('action') || '') : '';
            if (action.includes('clock-in') || action.includes('clock-out') || action.includes('break-')) {
                SoundEngine.play('clock');
            } else {
                SoundEngine.play('click');
            }
        }, true);

        // Flash message sound after first user gesture unlocks Web Audio
        const playFlashOnce = () => {
            if (!SoundEngine.enabled) return;
            if (document.querySelector('.alert-success')) {
                SoundEngine.play('success');
            } else if (document.querySelector('.alert-danger')) {
                SoundEngine.play('error');
            }
        };
        if (SoundEngine.enabled && (document.querySelector('.alert-success') || document.querySelector('.alert-danger'))) {
            document.addEventListener('pointerdown', playFlashOnce, { once: true });
        }
    });
})();
