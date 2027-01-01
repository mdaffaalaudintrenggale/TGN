(() => {
    'use strict';

    const canvas = document.querySelector('canvas[data-topography]');
    const root = document.documentElement;

    if (!canvas || typeof canvas.getContext !== 'function') {
        return;
    }

    const CONFIG = {
        feature: 280,
        levels: 14,
        speed: 0.85,
        range: 0.95,
        frameInterval: 24
    };

    const motionQuery = typeof window.matchMedia === 'function'
        ? window.matchMedia('(prefers-reduced-motion: reduce)')
        : null;

    const prefersReducedMotion = () => Boolean(motionQuery && motionQuery.matches);
    const patternIsOn = () => root.dataset.pattern !== 'off';

    const vertexShaderSource = `
attribute vec2 aPosition;

void main() {
    gl_Position = vec4(aPosition, 0.0, 1.0);
}
`;

    const fragmentShaderSource = `
#extension GL_OES_standard_derivatives : enable

precision highp float;

uniform vec2 uSize;
uniform float uDpr;
uniform float uTime;
uniform float uFeature;
uniform float uStep;
uniform float uRange;
uniform float uAmount;
uniform vec3 uColor;
uniform float uOpacity;

float hash(vec3 p) {
    return fract(sin(dot(p, vec3(127.1, 311.7, 74.7))) * 43758.5453123);
}

vec3 gradient(vec3 cell) {
    return vec3(
        hash(cell),
        hash(cell + 17.0),
        hash(cell + 43.0)
    ) * 2.0 - 1.0;
}

float corner(vec3 cell, vec3 offset, vec3 f) {
    return dot(gradient(cell + offset), f - offset);
}

float gradientNoise(vec3 p) {
    vec3 cell = floor(p);
    vec3 f = fract(p);
    vec3 u = f * f * f * (f * (f * 6.0 - 15.0) + 10.0);

    float n000 = corner(cell, vec3(0.0, 0.0, 0.0), f);
    float n100 = corner(cell, vec3(1.0, 0.0, 0.0), f);
    float n010 = corner(cell, vec3(0.0, 1.0, 0.0), f);
    float n110 = corner(cell, vec3(1.0, 1.0, 0.0), f);
    float n001 = corner(cell, vec3(0.0, 0.0, 1.0), f);
    float n101 = corner(cell, vec3(1.0, 0.0, 1.0), f);
    float n011 = corner(cell, vec3(0.0, 1.0, 1.0), f);
    float n111 = corner(cell, vec3(1.0, 1.0, 1.0), f);

    float x00 = mix(n000, n100, u.x);
    float x10 = mix(n010, n110, u.x);
    float x01 = mix(n001, n101, u.x);
    float x11 = mix(n011, n111, u.x);

    return mix(mix(x00, x10, u.y), mix(x01, x11, u.y), u.z) * 1.6;
}

void main() {
    vec2 point = vec2(gl_FragCoord.x, uSize.y - gl_FragCoord.y) / uDpr;
    vec2 n = point / uFeature;

    float value = gradientNoise(vec3(n, uTime)) * 1.1
        + gradientNoise(vec3(n * 2.1, uTime * 1.7 + 11.0)) * 0.45;
    value *= uAmount;

    float level = (value + uRange) / uStep;
    float nearest = floor(level + 0.5);
    float slope = length(vec2(dFdx(level), dFdy(level)));
    float pixels = abs(level - nearest) / max(slope, 1e-6);
    bool major = mod(nearest, 5.0) == 0.0;
    float width = max(1.0, (major ? 1.5 : 1.0) * uDpr);
    float alpha = slope > 1e-6
        ? clamp(width * 0.5 + 0.5 - pixels, 0.0, 1.0) * (major ? 0.9 : 0.42) * uOpacity
        : 0.0;

    gl_FragColor = vec4(uColor * alpha, alpha);
}
`;

    const state = {
        enabled: false,
        rafId: 0,
        width: 0,
        height: 0,
        dpr: 1,
        elapsed: 0,
        lastFrame: null,
        lastPaint: 0,
        color: [0.9, 0.88, 0.97],
        opacity: 0.1
    };

    let gl = null;
    let program = null;
    let buffer = null;
    let uniforms = null;
    let resizeObserver = null;

    const parseColor = (value, fallback) => {
        const match = /^#([0-9a-f]{6})$/i.exec((value || '').trim());

        if (!match) {
            return fallback;
        }

        const hex = Number.parseInt(match[1], 16);

        return [((hex >> 16) & 255) / 255, ((hex >> 8) & 255) / 255, (hex & 255) / 255];
    };

    const readTheme = () => {
        const styles = window.getComputedStyle(root);
        const ink = parseColor(styles.getPropertyValue('--color-ink'), [0.95, 0.95, 0.97]);
        const muted = parseColor(styles.getPropertyValue('--color-muted'), [0.69, 0.68, 0.73]);
        const accent = parseColor(styles.getPropertyValue('--color-accent'), [0.78, 0.69, 1]);
        const silhouette = parseColor(styles.getPropertyValue('--color-silhouette'), null);
        const isLight = root.dataset.theme === 'light';
        const color = silhouette
            || (isLight
                ? muted
                : ink.map((channel, index) => channel * 0.72 + accent[index] * 0.28));
        const parsedOpacity = Number.parseFloat(styles.getPropertyValue('--pattern-opacity'));

        return {
            color,
            opacity: Number.isFinite(parsedOpacity) ? parsedOpacity : (isLight ? 0.2 : 0.1)
        };
    };

    const compileShader = (type, source) => {
        const shader = gl.createShader(type);

        if (!shader) {
            return null;
        }

        gl.shaderSource(shader, source);
        gl.compileShader(shader);

        if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) {
            gl.deleteShader(shader);

            return null;
        }

        return shader;
    };

    const initGl = () => {
        try {
            gl = canvas.getContext('webgl', {
                alpha: true,
                antialias: false,
                depth: false,
                stencil: false,
                premultipliedAlpha: true,
                preserveDrawingBuffer: false,
                powerPreference: 'low-power'
            }) || canvas.getContext('experimental-webgl');
        } catch (error) {
            gl = null;
        }

        if (!gl || !gl.getExtension('OES_standard_derivatives')) {
            gl = null;

            return false;
        }

        const vertex = compileShader(gl.VERTEX_SHADER, vertexShaderSource);
        const fragment = compileShader(gl.FRAGMENT_SHADER, fragmentShaderSource);

        if (!vertex || !fragment) {
            return false;
        }

        program = gl.createProgram();
        gl.attachShader(program, vertex);
        gl.attachShader(program, fragment);
        gl.linkProgram(program);
        gl.deleteShader(vertex);
        gl.deleteShader(fragment);

        if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
            gl.deleteProgram(program);
            program = null;

            return false;
        }

        gl.useProgram(program);

        buffer = gl.createBuffer();
        gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);

        const position = gl.getAttribLocation(program, 'aPosition');
        gl.enableVertexAttribArray(position);
        gl.vertexAttribPointer(position, 2, gl.FLOAT, false, 0, 0);

        uniforms = {};
        [
            'uSize', 'uDpr', 'uTime', 'uFeature', 'uStep', 'uRange', 'uAmount', 'uColor', 'uOpacity'
        ].forEach((name) => {
            uniforms[name] = gl.getUniformLocation(program, name);
        });

        gl.disable(gl.DEPTH_TEST);
        gl.disable(gl.BLEND);
        gl.clearColor(0, 0, 0, 0);

        return true;
    };

    const resize = () => {
        if (!gl) {
            return;
        }

        const width = Math.max(1, canvas.clientWidth || window.innerWidth);
        const height = Math.max(1, canvas.clientHeight || window.innerHeight);
        const preferred = 0.85 * Math.min(window.devicePixelRatio || 1, 1);
        const budget = Math.min(1, Math.sqrt(2200000 / (width * height * preferred * preferred)));
        const dpr = preferred * budget;
        const bufferWidth = Math.max(1, Math.round(width * dpr));
        const bufferHeight = Math.max(1, Math.round(height * dpr));

        state.width = width;
        state.height = height;
        state.dpr = dpr;

        if (canvas.width !== bufferWidth) {
            canvas.width = bufferWidth;
        }

        if (canvas.height !== bufferHeight) {
            canvas.height = bufferHeight;
        }

        gl.viewport(0, 0, bufferWidth, bufferHeight);
    };

    const paint = () => {
        if (!gl || !program || !uniforms) {
            return;
        }

        gl.useProgram(program);
        gl.uniform2f(uniforms.uSize, canvas.width, canvas.height);
        gl.uniform1f(uniforms.uDpr, state.dpr);
        gl.uniform1f(uniforms.uTime, 0.00005 * state.elapsed * CONFIG.speed);
        gl.uniform1f(uniforms.uFeature, CONFIG.feature);
        gl.uniform1f(uniforms.uStep, 1.9 / Math.max(2, Math.round(CONFIG.levels)));
        gl.uniform1f(uniforms.uRange, CONFIG.range);
        gl.uniform1f(uniforms.uAmount, 1);
        gl.uniform3f(uniforms.uColor, state.color[0], state.color[1], state.color[2]);
        gl.uniform1f(uniforms.uOpacity, state.opacity);
        gl.clear(gl.COLOR_BUFFER_BIT);
        gl.drawArrays(gl.TRIANGLES, 0, 3);
    };

    const frame = (now) => {
        state.rafId = 0;

        if (!gl || !state.enabled || !patternIsOn() || prefersReducedMotion() || document.hidden) {
            return;
        }

        if (state.lastPaint && now - state.lastPaint < CONFIG.frameInterval) {
            state.rafId = window.requestAnimationFrame(frame);

            return;
        }

        const dtMs = state.lastFrame === null ? 16 : Math.min(now - state.lastFrame, 64);

        state.lastFrame = now;
        state.lastPaint = now;
        state.elapsed += dtMs;

        paint();
        state.rafId = window.requestAnimationFrame(frame);
    };

    const stopLoop = () => {
        if (state.rafId) {
            window.cancelAnimationFrame(state.rafId);
        }

        state.rafId = 0;
        state.lastFrame = null;
    };

    const paintStaticFrame = () => {
        paint();
    };

    const startLoop = () => {
        if (!gl || !state.enabled || !patternIsOn()) {
            return;
        }

        if (prefersReducedMotion()) {
            stopLoop();
            paintStaticFrame();

            return;
        }

        if (state.rafId || document.hidden) {
            return;
        }

        state.lastFrame = null;
        state.rafId = window.requestAnimationFrame(frame);
    };

    const clearCanvas = () => {
        if (!gl) {
            return;
        }

        gl.clearColor(0, 0, 0, 0);
        gl.clear(gl.COLOR_BUFFER_BIT);
    };

    const syncTheme = () => {
        const theme = readTheme();

        state.color = theme.color;
        state.opacity = theme.opacity;

        if (!gl) {
            return;
        }

        if (!patternIsOn()) {
            stopLoop();
            clearCanvas();

            return;
        }

        if (prefersReducedMotion()) {
            stopLoop();
            paintStaticFrame();

            return;
        }

        if (!state.rafId) {
            paint();
        }

        startLoop();
    };

    const onVisibilityChange = () => {
        if (document.hidden) {
            stopLoop();
        } else {
            syncTheme();
        }
    };

    const onMotionChange = () => {
        stopLoop();
        syncTheme();
    };

    const onContextLost = (event) => {
        event.preventDefault();
        stopLoop();
        state.enabled = false;
        delete root.dataset.topography;
    };

    const onContextRestored = () => {
        if (initGl()) {
            resize();
            state.enabled = true;
            root.dataset.topography = 'ready';
            syncTheme();
        }
    };

    const observeResize = () => {
        const refresh = () => {
            if (!gl) {
                return;
            }

            resize();

            if (prefersReducedMotion() || !state.rafId) {
                paint();
            }
        };

        if (typeof ResizeObserver !== 'undefined') {
            resizeObserver = new ResizeObserver(refresh);
            resizeObserver.observe(canvas);
        } else {
            window.addEventListener('resize', refresh, { passive: true });
        }
    };

    const bootstrap = () => {
        if (!initGl()) {
            return false;
        }

        resize();
        observeResize();

        state.enabled = true;
        root.dataset.topography = 'ready';

        syncTheme();

        return true;
    };

    if (!bootstrap()) {
        return;
    }

    document.addEventListener('visibilitychange', onVisibilityChange);
    canvas.addEventListener('webglcontextlost', onContextLost);
    canvas.addEventListener('webglcontextrestored', onContextRestored);

    if (motionQuery) {
        if (typeof motionQuery.addEventListener === 'function') {
            motionQuery.addEventListener('change', onMotionChange);
        } else if (typeof motionQuery.addListener === 'function') {
            motionQuery.addListener(onMotionChange);
        }
    }

    new MutationObserver((mutations) => {
        const relevant = mutations.some((mutation) => mutation.attributeName === 'data-theme' || mutation.attributeName === 'data-pattern');

        if (relevant) {
            syncTheme();
        }
    }).observe(root, { attributes: true, attributeFilter: ['data-theme', 'data-pattern'] });
})();
