/*
 Focus point picker of the media pool (`data-rex-focuspoint`): a click into the image or the arrow keys set the most
 important spot of the image, written as "x,y" in percent into the hidden field of the picker.
 */

const CENTER = {x: 50, y: 50};

function parse(value) {
    const match = /^\s*(\d{1,3}(?:\.\d+)?)\s*,\s*(\d{1,3}(?:\.\d+)?)\s*$/.exec(value ?? '');
    if (!match || parseFloat(match[1]) > 100 || parseFloat(match[2]) > 100) {
        return null;
    }

    return {x: parseFloat(match[1]), y: parseFloat(match[2])};
}

function clamp(value) {
    return Math.min(100, Math.max(0, value));
}

function init(picker) {
    const input = picker.querySelector('input[type="hidden"]');
    const image = picker.querySelector('.rex-focuspoint-image');
    const marker = picker.querySelector('.rex-focuspoint-marker');
    const output = picker.querySelector('output');
    const initial = input.value;

    function show() {
        const point = parse(input.value);
        const {x, y} = point ?? CENTER;
        marker.style.left = x + '%';
        marker.style.top = y + '%';
        marker.toggleAttribute('data-unset', !point);
        output.textContent = point ? `${x.toFixed(1)} % / ${y.toFixed(1)} %` : output.dataset.rexFocuspointNone;
    }

    function set(value) {
        input.value = 'string' === typeof value ? value : `${value.x.toFixed(1)},${value.y.toFixed(1)}`;
        input.dispatchEvent(new Event('change', {bubbles: true}));
        show();
    }

    image.addEventListener('click', event => {
        const rect = image.getBoundingClientRect();
        set({
            x: clamp((event.clientX - rect.left) / rect.width * 100),
            y: clamp((event.clientY - rect.top) / rect.height * 100),
        });
    });

    image.addEventListener('keydown', event => {
        const step = event.shiftKey ? 10 : 1;
        const move = {ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step]}[event.key];
        if (!move) {
            return;
        }
        event.preventDefault();
        const {x, y} = parse(input.value) ?? CENTER;
        set({x: clamp(x + move[0]), y: clamp(y + move[1])});
    });

    picker.addEventListener('click', event => {
        const action = event.target.closest('[data-rex-focuspoint-action]')?.dataset.rexFocuspointAction;
        if (action) {
            set('reset' === action ? initial : '');
        }
    });

    show();
}

document.addEventListener('rex:ready', event => {
    for (const picker of event.target.querySelectorAll('[data-rex-focuspoint]:not([data-rex-focuspoint-ready])')) {
        picker.dataset.rexFocuspointReady = '';
        init(picker);
    }
});
