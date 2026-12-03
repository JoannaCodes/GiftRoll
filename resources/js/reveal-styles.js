const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const durations = { envelope: 1050, 'gift-flip': 1250, 'slot-machine': 1400 };

function scratch(stage, finish, signal) {
    const canvas = stage.querySelector('[data-reveal-scratch]');
    const context = canvas.getContext('2d', { willReadFrequently: true });
    const bounds = canvas.getBoundingClientRect();
    if (!context || !bounds.width || !bounds.height) {
        finish();
        return;
    }

    canvas.width = Math.ceil(bounds.width);
    canvas.height = Math.ceil(bounds.height);
    const { width, height } = canvas;
    const colors = getComputedStyle(stage);
    context.fillStyle = colors.getPropertyValue('--accent-soft').trim();
    context.fillRect(0, 0, width, height);
    context.globalAlpha = 0.17;
    context.strokeStyle = colors.getPropertyValue('--accent').trim();
    for (let x = -height; x < width; x += 12) {
        context.beginPath();
        context.moveTo(x, height);
        context.lineTo(x + height, 0);
        context.stroke();
    }
    context.globalAlpha = 1;
    context.fillStyle = colors.getPropertyValue('--accent-dark').trim();
    context.font = '600 15px system-ui';
    context.textAlign = 'center';
    context.textBaseline = 'middle';
    context.fillText('Scratch to reveal', width / 2, height / 2);

    context.globalCompositeOperation = 'destination-out';
    context.lineCap = 'round';
    context.lineJoin = 'round';
    context.lineWidth = 42;
    let pointer;
    let previous;

    function erase(event) {
        const rect = canvas.getBoundingClientRect();
        const x = (event.clientX - rect.left) * width / rect.width;
        const y = (event.clientY - rect.top) * height / rect.height;
        context.beginPath();
        context.moveTo(...(previous ?? [x - 0.01, y]));
        context.lineTo(x, y);
        context.stroke();
        previous = [x, y];
    }

    canvas.addEventListener('pointerdown', (event) => {
        if (pointer !== undefined || event.button !== 0) return;
        pointer = event.pointerId;
        canvas.setPointerCapture(pointer);
        erase(event);
    }, { signal });
    canvas.addEventListener('pointermove', (event) => {
        if (event.pointerId === pointer) erase(event);
    }, { signal });
    canvas.addEventListener('lostpointercapture', (event) => {
        if (event.pointerId !== pointer) return;
        pointer = previous = undefined;
        const pixels = context.getImageData(0, 0, width, height).data;
        let cleared = 0;
        for (let row = 0; row < 8; row++) {
            for (let column = 0; column < 16; column++) {
                const x = Math.floor((column + 0.5) * width / 16);
                const y = Math.floor((row + 0.5) * height / 8);
                if (pixels[(y * width + x) * 4 + 3] < 64) cleared++;
            }
        }
        if (cleared >= 58) finish();
    }, { signal });
}

function setupStage(stage, { details, onComplete } = {}) {
    const name = stage.querySelector('[data-match-name]');
    const bypass = stage.querySelector('[data-reveal-bypass]');
    let run;

    function play(style, focusAfter = false) {
        run?.abort();
        run = new AbortController();
        const { signal } = run;
        stage.dataset.style = style;
        delete stage.dataset.phase;

        const finish = () => {
            const focusName = focusAfter || document.activeElement === bypass;
            run.abort();
            delete stage.dataset.phase;
            name.removeAttribute('aria-hidden');
            bypass.hidden = true;
            if (details) {
                details.inert = false;
                details.removeAttribute('data-reveal-pending');
            }
            if (focusName) name.focus();
            onComplete?.();
        };

        if (reducedMotion.matches) {
            finish();
            return;
        }

        name.setAttribute('aria-hidden', 'true');
        if (details) {
            details.inert = true;
            details.setAttribute('data-reveal-pending', '');
        }
        reducedMotion.addEventListener('change', (event) => {
            if (event.matches) finish();
        }, { signal });

        if (style === 'scratch-off') {
            stage.dataset.phase = 'scratch';
            bypass.hidden = false;
            bypass.addEventListener('click', finish, { signal });
            if (focusAfter) bypass.focus();
            scratch(stage, finish, signal);
            return;
        }

        bypass.hidden = true;
        const duration = durations[style];
        stage.style.setProperty('--reveal-duration', duration + 'ms');
        // Flush the cleared phase so a preview or replay can restart the keyframes.
        stage.getBoundingClientRect();
        stage.dataset.phase = 'playing';
        const timeout = window.setTimeout(finish, duration);
        signal.addEventListener('abort', () => window.clearTimeout(timeout), { once: true });
    }

    return play;
}

const preview = document.querySelector('[data-reveal-preview]');
if (preview) {
    const trigger = preview.querySelector('[data-preview-trigger]');
    const panel = preview.querySelector('[data-preview-panel]');
    const play = setupStage(panel.querySelector('[data-reveal-stage]'));
    const options = preview.closest('form');
    const previewStyle = () => {
        const theme = options.querySelector('[name="theme"]:checked')?.value ?? 'evergreen';
        const style = preview.querySelector('[name="reveal_style"]:checked')?.value ?? 'envelope';
        panel.dataset.theme = theme;
        play(style);
    };

    trigger.hidden = false;
    trigger.addEventListener('click', () => {
        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        trigger.querySelector('[data-preview-label]').textContent = 'Replay preview';
        previewStyle();
    });
    options.addEventListener('change', (event) => {
        if (!panel.hidden && ['reveal_style', 'theme'].includes(event.target.name)) previewStyle();
    });
}

const result = document.querySelector('[data-reveal-result]');
if (result) {
    const stage = result.querySelector('[data-reveal-stage]');
    const details = result.querySelector('[data-match-details]');
    const replay = result.querySelector('[data-reveal-replay]');
    const style = stage.dataset.style;
    let saved = result.dataset.revealSeen === 'true';
    let saving = false;
    const play = setupStage(stage, {
        details,
        onComplete() {
            if (saved || saving) return;
            saving = true;
            fetch(result.dataset.revealUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': result.dataset.revealCsrf },
                body: JSON.stringify({ participant: result.dataset.revealGuest }),
                keepalive: true,
            }).then((response) => { saved = response.ok; })
                .catch(() => {})
                .finally(() => { saving = false; });
        },
    });
    replay.hidden = false;
    replay.addEventListener('click', () => play(style, true));
    if (!saved) play(style);
}
