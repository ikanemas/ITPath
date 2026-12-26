const page = document.querySelector('[data-welcome-page]');

if (page) {
    initializeWelcomePage(page);
}

function initializeWelcomePage(page) {
    const experience = page.querySelector('[data-welcome-experience]');
    const journey = page.querySelector('[data-welcome-journey]');
    const earth = page.querySelector('[data-earth-positioner]');
    const earthFrame = page.querySelector('[data-earth-frame]');
    const panels = [...page.querySelectorAll('[data-journey-panel]')];
    const stepLinks = [...page.querySelectorAll('[data-step-link]')];
    const stepNavigation = [...page.querySelectorAll('.welcome-step-navigation > a')];
    const motionButton = page.querySelector('[data-motion-toggle]');
    const canvas = page.querySelector('[data-earth-signals]');
    const context = canvas.getContext('2d');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const shortScreen = window.matchMedia('(max-height: 640px)');
    const clamp = (value, minimum = 0, maximum = 1) => Math.min(maximum, Math.max(minimum, value));
    const interpolate = (start, end, progress) => start + (end - start) * progress;
    const ease = (value) => value * value * (3 - 2 * value);
    let animationFrame = null;
    let previousFrameTime = 0;
    let elapsedTime = 0;
    let isPaused = false;
    let isVisible = true;
    let isEnhanced = false;
    let needsScrollUpdate = true;
    let activeIndex = -1;
    let dimensions = {};

    const points = [
        [-0.58, -0.2], [-0.4, 0.35], [0.08, -0.48],
        [0.02, 0.08], [0.32, -0.14], [0.51, 0.12],
        [0.65, 0.35], [0.71, -0.29], [0.12, 0.62],
    ].map(([x, y]) => ({ x, y, z: Math.sqrt(1 - x * x - y * y) }));

    const connections = [
        [0, 2, 0.22], [2, 5, 0.2], [5, 6, 0.17], [3, 7, 0.24],
        [1, 3, 0.22], [8, 4, 0.2], [0, 4, 0.3], [2, 8, 0.23],
    ].map(([from, to, lift], index) => {
        const start = points[from];
        const end = points[to];
        const angle = Math.acos(clamp(start.x * end.x + start.y * end.y + start.z * end.z, -1, 1));
        const sine = Math.sin(angle);
        const samples = Array.from({ length: 65 }, (_, sample) => {
            const progress = sample / 64;
            const startWeight = Math.sin((1 - progress) * angle) / sine;
            const endWeight = Math.sin(progress * angle) / sine;
            const altitude = 1 + Math.sin(progress * Math.PI) * lift;

            return {
                x: (start.x * startWeight + end.x * endWeight) * altitude,
                y: (start.y * startWeight + end.y * endWeight) * altitude,
            };
        });

        return { samples, offset: index * 0.137, duration: 3.8 + index * 0.23 };
    });

    function measure() {
        isEnhanced = !reducedMotion.matches && !shortScreen.matches;
        page.classList.toggle('is-enhanced', isEnhanced);
        motionButton.hidden = reducedMotion.matches || !context;
        activeIndex = -1;

        const viewportWidth = document.documentElement.clientWidth;
        const viewportHeight = window.innerHeight;
        const isMobile = viewportWidth < 768;
        const heroHeight = experience.querySelector('.welcome-hero').offsetHeight;
        const earthSize = isMobile
            ? Math.min(viewportWidth * 1.15, 650)
            : Math.min(viewportWidth * 0.68, 928);

        dimensions = {
            viewportWidth,
            viewportHeight,
            isMobile,
            earthSize,
            experienceTop: experience.getBoundingClientRect().top + window.scrollY,
            journeyTop: journey.getBoundingClientRect().top + window.scrollY,
            journeyDistance: Math.max(1, journey.offsetHeight - viewportHeight),
            heroHeight,
        };

        earth.style.setProperty('--earth-size', `${earthSize}px`);

        if (context) {
            const pixelRatio = Math.min(window.devicePixelRatio || 1, 1.5);
            const resolution = Math.round(Math.min(earthSize, 900) * pixelRatio);

            if (canvas.width !== resolution || canvas.height !== resolution) {
                canvas.width = resolution;
                canvas.height = resolution;
            }
        }

        if (!isEnhanced) {
            panels.forEach((panel) => {
                panel.removeAttribute('aria-hidden');
                panel.inert = false;
            });
        }

        updateScroll();
        needsScrollUpdate = false;
        scheduleFrame();
    }

    function updateScroll() {
        if (!isEnhanced) {
            return;
        }

        const { viewportWidth, viewportHeight, isMobile, heroHeight } = dimensions;
        const scrollPosition = window.scrollY - dimensions.experienceTop;
        const earthProgress = ease(clamp(scrollPosition / heroHeight));
        const journeyProgress = clamp((window.scrollY - dimensions.journeyTop) / dimensions.journeyDistance);
        const startX = viewportWidth * (isMobile ? 0.62 : 0.71);
        const startY = isMobile ? Math.max(heroHeight * 0.69, 510) : viewportHeight * 0.54;
        const endX = viewportWidth * (isMobile ? 0.5 : 0.265);
        const endY = viewportHeight * (isMobile ? 0.27 : 0.51);
        const endScale = isMobile ? (viewportHeight < 750 ? 0.38 : 0.46) : 0.65;

        earth.style.setProperty('--earth-x', `${interpolate(startX, endX, earthProgress)}px`);
        earth.style.setProperty('--earth-y', `${interpolate(startY, endY, earthProgress)}px`);
        earth.style.setProperty('--earth-scale', interpolate(1, endScale, earthProgress).toFixed(4));
        earth.style.setProperty('--earth-label-opacity', (1 - earthProgress).toFixed(3));

        const nextIndex = Math.round(journeyProgress * 2);

        panels.forEach((panel, index) => {
            const distance = (journeyProgress - index * 0.5) / 0.5;
            const opacity = 1 - ease(clamp((Math.abs(distance) - 0.35) / 0.3));

            panel.style.setProperty('--panel-opacity', opacity.toFixed(3));
            panel.style.setProperty('--panel-offset', `${-distance * 55}px`);
            panel.toggleAttribute('data-transitioning', opacity > 0.01);
        });

        if (nextIndex !== activeIndex) {
            activeIndex = nextIndex;

            panels.forEach((panel, index) => {
                const isActive = index === activeIndex;

                panel.toggleAttribute('data-active', isActive);
                panel.setAttribute('aria-hidden', String(!isActive));
                panel.inert = !isActive;
            });

            stepNavigation.forEach((link, index) => {
                if (index === activeIndex) {
                    link.setAttribute('aria-current', 'step');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        }

        stepNavigation.forEach((link, index) => {
            const start = index === 0 ? 0 : index * 0.5 - 0.25;
            const end = index === 2 ? 1 : index * 0.5 + 0.25;

            link.style.setProperty('--step-progress', clamp((journeyProgress - start) / (end - start)).toFixed(3));
        });
    }

    function drawSignals(time) {
        if (!context) {
            return;
        }

        const size = canvas.width;
        const center = size / 2;
        const radius = size * 0.43;

        context.clearRect(0, 0, size, size);
        context.lineCap = 'round';

        for (const connection of connections) {
            const { samples } = connection;

            context.beginPath();
            samples.forEach((point, index) => {
                const x = center + point.x * radius;
                const y = center + point.y * radius;

                if (index === 0) {
                    context.moveTo(x, y);
                } else {
                    context.lineTo(x, y);
                }
            });
            context.strokeStyle = 'rgba(255, 249, 242, 0.23)';
            context.lineWidth = Math.max(0.7, size / 1100);
            context.shadowBlur = 0;
            context.stroke();

            const progress = (time / connection.duration + connection.offset) % 1;
            const samplePosition = progress * (samples.length - 1);
            const sampleIndex = Math.floor(samplePosition);
            const nextSample = Math.min(sampleIndex + 1, samples.length - 1);
            const fraction = samplePosition - sampleIndex;
            const pulse = {
                x: interpolate(samples[sampleIndex].x, samples[nextSample].x, fraction),
                y: interpolate(samples[sampleIndex].y, samples[nextSample].y, fraction),
            };

            for (let trail = 6; trail >= 0; trail--) {
                const trailIndex = sampleIndex - trail;

                if (trailIndex < 0) {
                    continue;
                }

                const point = trail === 0 ? pulse : samples[trailIndex];
                const opacity = (1 - trail / 7) * 0.9;

                context.beginPath();
                context.arc(center + point.x * radius, center + point.y * radius, size * (trail === 0 ? 0.0026 : 0.0014), 0, Math.PI * 2);
                context.fillStyle = `rgba(255, 255, 255, ${opacity})`;
                context.shadowColor = '#ffffff';
                context.shadowBlur = trail === 0 ? size * 0.015 : 0;
                context.fill();
            }
        }

        points.forEach((point, index) => {
            const x = center + point.x * radius;
            const y = center + point.y * radius;
            const pulse = (Math.sin(time * 1.5 + index * 0.9) + 1) / 2;

            context.beginPath();
            context.arc(x, y, size * (0.007 + pulse * 0.004), 0, Math.PI * 2);
            context.fillStyle = `rgba(255, 255, 255, ${0.025 + pulse * 0.04})`;
            context.shadowBlur = 0;
            context.fill();

            context.beginPath();
            context.arc(x, y, size * 0.0032, 0, Math.PI * 2);
            context.fillStyle = '#ffffff';
            context.shadowColor = '#ffffff';
            context.shadowBlur = size * 0.018;
            context.fill();
        });

        context.shadowBlur = 0;
    }

    function frame(timestamp) {
        animationFrame = null;

        if (!isVisible || document.hidden) {
            previousFrameTime = 0;

            return;
        }

        if (needsScrollUpdate) {
            updateScroll();
            needsScrollUpdate = false;
        }

        const isAnimating = !isPaused && !reducedMotion.matches;

        if (timestamp - previousFrameTime >= 1000 / 30 || previousFrameTime === 0) {
            if (isAnimating && previousFrameTime !== 0) {
                elapsedTime += Math.min((timestamp - previousFrameTime) / 1000, 0.1);
            }

            previousFrameTime = timestamp;
            drawSignals(elapsedTime);
        }

        if (isAnimating && context) {
            scheduleFrame();
        }
    }

    function scheduleFrame() {
        if (animationFrame === null && isVisible && !document.hidden) {
            animationFrame = requestAnimationFrame(frame);
        }
    }

    function scrollToStep(index, shouldFocus = false) {
        const target = panels[index];

        if (!target) {
            return;
        }

        if (isEnhanced) {
            window.scrollTo({
                top: dimensions.journeyTop + dimensions.journeyDistance * index / (panels.length - 1),
                behavior: 'smooth',
            });
        } else {
            target.scrollIntoView({ behavior: 'instant', block: 'start' });
        }

        if (shouldFocus) {
            const focusHeading = () => {
                const heading = target.querySelector('h2');

                heading.setAttribute('tabindex', '-1');
                heading.focus({ preventScroll: true });
            };

            if (isEnhanced) {
                window.addEventListener('scrollend', focusHeading, { once: true });
            } else {
                focusHeading();
            }
        }
    }

    stepLinks.forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            event.preventDefault();
            scrollToStep(Number(link.dataset.stepLink));
        });
    });

    page.querySelectorAll('a[href="#journey"], a[href="#your-next-step"], a[href="#welcome-heading"]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            const target = document.querySelector(link.getAttribute('href'));

            if (!target) {
                return;
            }

            event.preventDefault();

            if (target === journey && isEnhanced) {
                scrollToStep(0, link.classList.contains('welcome-skip-link'));
            } else {
                target.scrollIntoView({ behavior: reducedMotion.matches ? 'instant' : 'smooth', block: 'start' });
            }
        });
    });

    motionButton.addEventListener('click', () => {
        isPaused = !isPaused;
        const label = isPaused ? 'Resume signal animation' : 'Pause signal animation';

        motionButton.setAttribute('aria-pressed', String(isPaused));
        motionButton.setAttribute('aria-label', label);
        motionButton.title = label;
        motionButton.querySelector('[data-pause-icon]').toggleAttribute('hidden', isPaused);
        motionButton.querySelector('[data-play-icon]').toggleAttribute('hidden', !isPaused);
        previousFrameTime = 0;
        scheduleFrame();
    });

    window.addEventListener('scroll', () => {
        needsScrollUpdate = true;
        scheduleFrame();
    }, { passive: true });

    window.addEventListener('resize', measure, { passive: true });
    reducedMotion.addEventListener('change', measure);
    shortScreen.addEventListener('change', measure);

    experience.addEventListener('pointermove', (event) => {
        if (reducedMotion.matches || isPaused || event.pointerType !== 'mouse') {
            return;
        }

        earthFrame.style.setProperty('--earth-tilt-x', `${(event.clientY / window.innerHeight - 0.5) * -5}deg`);
        earthFrame.style.setProperty('--earth-tilt-y', `${(event.clientX / window.innerWidth - 0.5) * 7}deg`);
    }, { passive: true });

    experience.addEventListener('pointerleave', () => {
        earthFrame.style.setProperty('--earth-tilt-x', '0deg');
        earthFrame.style.setProperty('--earth-tilt-y', '0deg');
    });

    document.addEventListener('visibilitychange', () => {
        previousFrameTime = 0;
        scheduleFrame();
    });

    const observer = new IntersectionObserver(([entry]) => {
        isVisible = entry.isIntersecting;
        previousFrameTime = 0;

        if (isVisible) {
            needsScrollUpdate = true;
            scheduleFrame();
        }
    });

    observer.observe(experience);
    measure();

    const hashIndex = panels.findIndex((panel) => `#${panel.id}` === window.location.hash);

    if (hashIndex !== -1) {
        scrollToStep(hashIndex);
    }
}
