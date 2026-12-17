(function () {
    const root = document.documentElement;
    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const themeToggle = document.getElementById('theme-toggle');
    const menuToggle = document.getElementById('menu-toggle');
    const siteNav = document.getElementById('site-nav');

    // Theme toggle with localStorage persistence
    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            const current = root.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
            const next = current === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            try {
                localStorage.setItem('profile-theme', next);
            } catch (e) {}
        });
    }

    // Mobile navigation drawer
    if (menuToggle && siteNav) {
        menuToggle.addEventListener('click', function () {
            const isOpen = siteNav.classList.toggle('is-open');
            menuToggle.setAttribute('aria-expanded', String(isOpen));
        });

        siteNav.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                siteNav.classList.remove('is-open');
                menuToggle.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // Scroll progress bar & active navigation scroll-spy
    const progressBar = document.getElementById('scroll-progress');
    const navLinks = Array.from(document.querySelectorAll('.site-nav a[data-nav]'));
    const sections = navLinks
        .map(function (link) {
            return document.getElementById(link.getAttribute('data-nav'));
        })
        .filter(Boolean);

    function updateScrollState() {
        const scrollTop = window.scrollY || window.pageYOffset || 0;
        const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);

        if (progressBar) {
            const pct = Math.min(100, Math.max(0, (scrollTop / maxScroll) * 100));
            progressBar.style.width = pct.toFixed(2) + '%';
        }

        if (sections.length) {
            let activeId = sections[0].id;
            const offset = scrollTop + 160;
            sections.forEach(function (section) {
                if (section.offsetTop <= offset) {
                    activeId = section.id;
                }
            });

            navLinks.forEach(function (link) {
                link.classList.toggle('is-active', link.getAttribute('data-nav') === activeId);
            });
        }
    }

    window.addEventListener('scroll', updateScrollState, { passive: true });
    updateScrollState();

    // Scroll-triggered entrance reveals (safe progressive enhancement)
    const revealEls = Array.from(document.querySelectorAll('[data-reveal]'));
    if (revealEls.length && !prefersReducedMotion && 'IntersectionObserver' in window) {
        function revealVisibleFallback() {
            const viewBottom = window.innerHeight * 0.96;
            revealEls.forEach(function (el) {
                if (el.classList.contains('is-visible')) return;
                const rect = el.getBoundingClientRect();
                if (rect.top <= viewBottom) {
                    const delay = parseInt(el.getAttribute('data-reveal-delay') || '0', 10);
                    if (delay > 0) {
                        el.style.transitionDelay = delay + 'ms';
                    }
                    el.classList.add('is-visible');
                }
            });
        }

        // Reveal anything already in or above the viewport before enabling reveal-ready
        revealVisibleFallback();
        root.classList.add('reveal-ready');

        const observer = new IntersectionObserver(
            function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        const delay = parseInt(entry.target.getAttribute('data-reveal-delay') || '0', 10);
                        if (delay > 0) {
                            entry.target.style.transitionDelay = delay + 'ms';
                        }
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.05, rootMargin: '0px 0px -20px 0px' }
        );

        revealEls.forEach(function (el) {
            if (!el.classList.contains('is-visible')) {
                observer.observe(el);
            }
        });

        window.addEventListener('scroll', revealVisibleFallback, { passive: true });
    } else {
        revealEls.forEach(function (el) {
            el.classList.add('is-visible');
        });
    }

    // Kinetic role rotator in hero
    const kineticRole = document.getElementById('kinetic-role');
    if (kineticRole && !prefersReducedMotion) {
        const rawRoles = kineticRole.getAttribute('data-roles') || '';
        const roles = rawRoles.split('|').map(function (r) { return r.trim(); }).filter(Boolean);
        if (roles.length > 1) {
            let roleIdx = 0;
            window.setInterval(function () {
                kineticRole.classList.add('is-switching');
                window.setTimeout(function () {
                    roleIdx = (roleIdx + 1) % roles.length;
                    kineticRole.textContent = roles[roleIdx];
                    kineticRole.classList.remove('is-switching');
                }, 260);
            }, 3400);
        }
    }

    // Interactive Hero HUD console tabs
    const hudTabs = document.querySelectorAll('[data-hud-tab]');
    const hudPanels = document.querySelectorAll('[data-hud-panel]');
    hudTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            const target = tab.getAttribute('data-hud-tab');
            hudTabs.forEach(function (btn) {
                const active = btn === tab;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-selected', String(active));
            });
            hudPanels.forEach(function (panel) {
                const match = panel.getAttribute('data-hud-panel') === target;
                panel.classList.toggle('is-active', match);
                panel.hidden = !match;
            });
        });
    });

    // Global cursor spotlight & interactive card border glow
    const spotlight = document.getElementById('cursor-spotlight');
    const glowCards = document.querySelectorAll('.glow-card');
    if (!prefersReducedMotion && window.matchMedia('(pointer: fine)').matches) {
        document.addEventListener('pointermove', function (event) {
            if (spotlight) {
                spotlight.style.setProperty('--cursor-x', event.clientX + 'px');
                spotlight.style.setProperty('--cursor-y', event.clientY + 'px');
            }
        }, { passive: true });

        glowCards.forEach(function (card) {
            card.addEventListener('pointermove', function (event) {
                const rect = card.getBoundingClientRect();
                card.style.setProperty('--mx', (event.clientX - rect.left) + 'px');
                card.style.setProperty('--my', (event.clientY - rect.top) + 'px');
            }, { passive: true });
        });
    }

    // Ambient futuristic neural particle canvas
    const canvas = document.getElementById('ambient-canvas');
    if (canvas && !prefersReducedMotion) {
        const ctx = canvas.getContext('2d');
        if (ctx) {
            let width = 0;
            let height = 0;
            let rafId = 0;
            const mouse = { x: -9999, y: -9999 };
            let particles = [];

            function initCanvas() {
                const dpr = Math.min(window.devicePixelRatio || 1, 2);
                width = window.innerWidth;
                height = window.innerHeight;
                canvas.width = Math.floor(width * dpr);
                canvas.height = Math.floor(height * dpr);
                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

                const count = width < 768 ? 24 : 46;
                particles = Array.from({ length: count }, function () {
                    return {
                        x: Math.random() * width,
                        y: Math.random() * height,
                        vx: (Math.random() - 0.5) * 0.35,
                        vy: (Math.random() - 0.5) * 0.35,
                        r: Math.random() * 1.6 + 0.8,
                    };
                });
            }

            function renderCanvas() {
                if (document.hidden) {
                    rafId = 0;
                    return;
                }

                ctx.clearRect(0, 0, width, height);
                const isLight = root.getAttribute('data-theme') === 'light';
                const nodeColor = isLight ? 'rgba(15, 118, 110, 0.45)' : 'rgba(52, 211, 153, 0.55)';
                const maxDist = 135;

                for (let i = 0; i < particles.length; i++) {
                    const p = particles[i];
                    p.x += p.vx;
                    p.y += p.vy;

                    if (p.x < 0 || p.x > width) p.vx *= -1;
                    if (p.y < 0 || p.y > height) p.vy *= -1;

                    ctx.beginPath();
                    ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                    ctx.fillStyle = nodeColor;
                    ctx.fill();

                    for (let j = i + 1; j < particles.length; j++) {
                        const q = particles[j];
                        const dx = p.x - q.x;
                        const dy = p.y - q.y;
                        const dist = Math.hypot(dx, dy);
                        if (dist < maxDist) {
                            const alpha = (1 - dist / maxDist) * (isLight ? 0.14 : 0.18);
                            ctx.beginPath();
                            ctx.moveTo(p.x, p.y);
                            ctx.lineTo(q.x, q.y);
                            ctx.strokeStyle = 'rgba(34, 211, 238, ' + alpha.toFixed(3) + ')';
                            ctx.lineWidth = 0.8;
                            ctx.stroke();
                        }
                    }

                    const mdx = p.x - mouse.x;
                    const mdy = p.y - mouse.y;
                    const mDist = Math.hypot(mdx, mdy);
                    if (mDist < 170) {
                        const mAlpha = (1 - mDist / 170) * 0.28;
                        ctx.beginPath();
                        ctx.moveTo(p.x, p.y);
                        ctx.lineTo(mouse.x, mouse.y);
                        ctx.strokeStyle = 'rgba(52, 211, 153, ' + mAlpha.toFixed(3) + ')';
                        ctx.lineWidth = 0.9;
                        ctx.stroke();
                    }
                }

                rafId = window.requestAnimationFrame(renderCanvas);
            }

            window.addEventListener('resize', initCanvas);
            window.addEventListener('pointermove', function (e) {
                mouse.x = e.clientX;
                mouse.y = e.clientY;
            }, { passive: true });
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden && !rafId) {
                    rafId = window.requestAnimationFrame(renderCanvas);
                }
            });

            initCanvas();
            rafId = window.requestAnimationFrame(renderCanvas);
        }
    }

    // Skill category filter pills
    const filterButtons = document.querySelectorAll('.filter-btn');
    const skillCards = document.querySelectorAll('.skill-card');

    filterButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = btn.getAttribute('data-filter');

            filterButtons.forEach(function (other) {
                const active = other === btn;
                other.classList.toggle('is-active', active);
                other.setAttribute('aria-selected', String(active));
            });

            skillCards.forEach(function (card) {
                const category = card.getAttribute('data-category');
                const visible = target === 'all' || category === target;
                card.classList.toggle('is-hidden', !visible);
            });
        });
    });

    // Quick-select project scope chips & project CTA prefill
    const subjectInput = document.getElementById('subject');
    const messageInput = document.getElementById('message');
    const scopeChips = document.querySelectorAll('.scope-chip');
    const topicTriggers = document.querySelectorAll('[data-inquiry-topic]');

    topicTriggers.forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            const topic = trigger.getAttribute('data-inquiry-topic') || '';
            if (subjectInput && topic) {
                subjectInput.value = topic;
            }
            scopeChips.forEach(function (chip) {
                chip.classList.toggle('is-selected', chip === trigger);
            });
            if (trigger.classList.contains('project-cta') && messageInput) {
                window.setTimeout(function () {
                    messageInput.focus({ preventScroll: true });
                }, 350);
            }
        });
    });

    // Copy email helper
    const copyBtn = document.getElementById('copy-email-btn');
    if (copyBtn && navigator.clipboard) {
        copyBtn.addEventListener('click', async function () {
            const value = copyBtn.getAttribute('data-copy') || '';
            if (!value) return;
            try {
                await navigator.clipboard.writeText(value);
                const prev = copyBtn.textContent;
                copyBtn.textContent = 'Copied';
                window.setTimeout(function () {
                    copyBtn.textContent = prev;
                }, 1800);
            } catch (e) {}
        });
    }

    // Progressive enhancement for PHP contact form
    const contactForm = document.getElementById('contact-form');
    const formAlert = document.getElementById('form-alert');
    const submitBtn = document.getElementById('submit-btn');
    const csrfInput = document.getElementById('csrf_token');

    if (contactForm && formAlert && submitBtn) {
        const submitLabel = submitBtn.querySelector('span');

        contactForm.addEventListener('submit', async function (event) {
            event.preventDefault();

            document.querySelectorAll('[data-error-for]').forEach(function (el) {
                el.textContent = '';
            });
            formAlert.className = 'form-alert is-hidden';
            formAlert.textContent = '';

            const originalLabel = submitLabel ? submitLabel.textContent : submitBtn.textContent;
            submitBtn.disabled = true;
            if (submitLabel) {
                submitLabel.textContent = 'Transmitting...';
            } else {
                submitBtn.textContent = 'Transmitting...';
            }

            try {
                const response = await fetch('?ajax=1', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(contactForm),
                });

                const data = await response.json();

                if (data.csrf_token && csrfInput) {
                    csrfInput.value = data.csrf_token;
                }

                if (data.success) {
                    formAlert.className = 'form-alert is-success';
                    formAlert.textContent = data.message || 'Message sent successfully.';
                    contactForm.reset();
                    scopeChips.forEach(function (chip) {
                        chip.classList.remove('is-selected');
                    });
                } else {
                    const errors = data.errors || {};
                    Object.keys(errors).forEach(function (field) {
                        const errEl = document.querySelector('[data-error-for="' + field + '"]');
                        if (errEl) {
                            errEl.textContent = errors[field];
                        }
                    });
                    formAlert.className = 'form-alert is-error';
                    formAlert.textContent = errors.form || data.message || 'Please review your form entries.';
                }
            } catch (err) {
                formAlert.className = 'form-alert is-error';
                formAlert.textContent = 'Network error while submitting. Please try again.';
            } finally {
                submitBtn.disabled = false;
                if (submitLabel) {
                    submitLabel.textContent = originalLabel;
                } else {
                    submitBtn.textContent = originalLabel;
                }
            }
        });
    }
})();
