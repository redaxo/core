/* Picker widgets (media, media list, article, article list) and inputs with actions (`data-rex-widget="field"`) */

import {overlay} from './overlay.js';
import {pick} from './pickers.js';

function setValue(input, value) {
    input.value = value;
    input.dispatchEvent(new Event('change', {bubbles: true}));
}

/**
 * Sets the value of a widget with one value, and the text describing it (e.g. the picked article), for JS actions of
 * inputs with actions: `rex.setWidgetValue(widget, 'redaxo://5', 'Home [5]')`.
 */
export function setWidgetValue(widget, value, label = '') {
    const description = widget.querySelector('[data-rex-widget-label]');
    if (description) {
        description.textContent = label;
        description.hidden = '' === label;
    }
    setValue(widget.querySelector('[data-rex-widget-value]'), value);
}

function syncList(widget) {
    const options = [...widget.querySelector('[data-rex-widget-list]').options];
    setValue(widget.querySelector('[data-rex-widget-value]'), options.map(option => option.value).join(','));
}

// media lists show the filenames, like the saved entries
function byFilename(items) {
    return items.map(({value}) => ({value, label: value}));
}

function addToList(widget, items) {
    const list = widget.querySelector('[data-rex-widget-list]');
    for (const {value, label} of items) {
        list.add(new Option(label, value));
    }
    syncList(widget);
}

function moveInList(widget, direction) {
    const list = widget.querySelector('[data-rex-widget-list]');
    const option = list.selectedOptions[0];
    if (!option) {
        return;
    }
    switch (direction) {
        case 'top': list.prepend(option); break;
        case 'up': option.previousElementSibling?.before(option); break;
        case 'down': option.nextElementSibling?.after(option); break;
        case 'bottom': list.append(option); break;
    }
    syncList(widget);
}

function selectedValue(widget) {
    return widget.querySelector('[data-rex-widget-list]').selectedOptions[0]?.value;
}

/** JS actions of the widget buttons by widget type; addons register actions of their field actions in `field`. */
export const widgetActions = {
    media: {
        open: (widget, options) => pick('media', {...options, onPick: ([item]) => setValue(widget.querySelector('[data-rex-widget-value]'), item.value)}),
        add: (widget, options) => widgetActions.media.open(widget, {...options, upload: true}),
        view: (widget, options) => {
            const file = widget.querySelector('[data-rex-widget-value]').value;
            if (file) {
                widgetActions.media.open(widget, {...options, file});
            }
        },
        remove: widget => setValue(widget.querySelector('[data-rex-widget-value]'), ''),
    },
    medialist: {
        open: (widget, options) => pick('media', {...options, file: selectedValue(widget), multiple: true, onPick: items => addToList(widget, byFilename(items))}),
        add: (widget, options) => pick('media', {...options, upload: true, multiple: true, onPick: items => addToList(widget, byFilename(items))}),
        view: (widget, options) => {
            const file = selectedValue(widget);
            if (file) {
                widgetActions.medialist.open(widget, options);
            }
        },
        remove: widget => {
            widget.querySelector('[data-rex-widget-list]').selectedOptions[0]?.remove();
            syncList(widget);
        },
        move: (widget, options, direction) => moveInList(widget, direction),
    },
    article: {
        open: (widget, options) => pick('article', {...options, onPick: ([item]) => {
            widget.querySelector('[data-rex-widget-label]').value = item.label;
            setValue(widget.querySelector('[data-rex-widget-value]'), item.value);
        }}),
        remove: widget => {
            widget.querySelector('[data-rex-widget-label]').value = '';
            setValue(widget.querySelector('[data-rex-widget-value]'), '');
        },
    },
    articlelist: {
        open: (widget, options) => pick('article', {...options, multiple: true, onPick: items => addToList(widget, items)}),
        remove: (widget, options) => widgetActions.medialist.remove(widget, options),
        move: (widget, options, direction) => moveInList(widget, direction),
    },
    field: {
        'pick-article': (widget, options) => pick('article', {...options, onPick: ([item]) => setWidgetValue(widget, 'redaxo://' + item.value, item.label)}),
        'pick-media': (widget, options) => pick('media', {...options, onPick: ([item]) => setWidgetValue(widget, 'media://' + item.value)}),
        clear: widget => setWidgetValue(widget, ''),
    },
};

document.addEventListener('click', event => {
    const button = event.target.closest('[data-rex-widget-action]');
    const widget = button?.closest('[data-rex-widget]');
    if (!widget || button.disabled) {
        return;
    }
    event.preventDefault();
    const [action, argument] = button.dataset.rexWidgetAction.split(':');
    const options = {...JSON.parse(widget.dataset.rexWidgetOptions || '{}'), ...JSON.parse(button.dataset.rexWidgetActionOptions || '{}')};
    widgetActions[widget.dataset.rexWidget]?.[action]?.(widget, options, argument);
});

// type switch of inputs with actions ("Article | Address"): shows the buttons of the selected mode only
const modeValues = new WeakMap();

function modeOf(widget, value) {
    const scheme = /^([a-z][a-z0-9+.-]*):/i.exec(value)?.[1].toLowerCase();
    const keys = [...widget.querySelectorAll('[data-rex-widget-mode-key]')].map(button => button.dataset.rexWidgetModeKey);
    return keys.includes(scheme) ? scheme : (keys.includes('url') ? 'url' : null);
}

function selectMode(widget, key, focus = false) {
    const input = widget.querySelector('[data-rex-widget-value]');
    const previous = widget.dataset.rexWidgetMode;
    let option;
    for (const button of widget.querySelectorAll('[data-rex-widget-mode-key]')) {
        const selected = button.dataset.rexWidgetModeKey === key;
        button.setAttribute('aria-checked', String(selected));
        button.tabIndex = selected ? 0 : -1;
        option = selected ? button : option;
    }
    for (const button of widget.querySelectorAll('[data-rex-widget-action][data-rex-widget-mode]')) {
        button.classList.toggle('rex-u-hidden', button.dataset.rexWidgetMode !== key);
    }
    input.readOnly = !('rexWidgetModeEditable' in option.dataset);
    widget.dataset.rexWidgetMode = key;
    if (focus) {
        option.focus();
    }

    // the value of another mode is kept until the form is left, so switching back restores it
    if (previous !== key && modeOf(widget, input.value) !== key) {
        const values = modeValues.get(widget) ?? {};
        values[previous] = {value: input.value, label: widget.querySelector('[data-rex-widget-label]')?.textContent ?? ''};
        modeValues.set(widget, values);
        setWidgetValue(widget, values[key]?.value ?? option.dataset.rexWidgetModePrefix ?? '', values[key]?.label);
    }
}

document.addEventListener('rex:ready', event => {
    for (const modes of event.target.querySelectorAll('[data-rex-widget-modes]')) {
        const widget = modes.closest('[data-rex-widget]');
        modes.classList.remove('rex-u-hidden');
        selectMode(widget, widget.dataset.rexWidgetMode);
    }
});

document.addEventListener('click', event => {
    const button = event.target.closest('[data-rex-widget-mode-key]');
    if (button && !button.disabled) {
        selectMode(button.closest('[data-rex-widget]'), button.dataset.rexWidgetModeKey);
    }
});

// arrow keys move within the radio group
document.addEventListener('keydown', event => {
    const button = event.target.closest('[data-rex-widget-mode-key]');
    const step = {ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1}[event.key];
    if (!button || !step) {
        return;
    }
    event.preventDefault();
    const buttons = [...button.parentElement.querySelectorAll('[data-rex-widget-mode-key]:not(:disabled)')];
    const next = buttons[(buttons.indexOf(button) + step + buttons.length) % buttons.length];
    selectMode(button.closest('[data-rex-widget]'), next.dataset.rexWidgetModeKey, true);
});

// a typed value is no longer described by the text of a picked item
document.addEventListener('input', event => {
    const input = event.target.closest('[data-rex-widget="field"] [data-rex-widget-value]');
    const description = input?.closest('[data-rex-widget]').querySelector('[data-rex-widget-label]');
    if (description) {
        description.textContent = '';
        description.hidden = true;
    }
});

// media preview while hovering a media widget
function showPreview(widget) {
    const preview = widget.querySelector('.rex-js-media-preview');
    const file = 'medialist' === widget.dataset.rexWidget
        ? widget.querySelector('[data-rex-widget-list]').selectedOptions[0]?.value
        : widget.querySelector('[data-rex-widget-value]').value;
    if (!preview || !file) {
        preview?.replaceChildren();
        return;
    }
    const img = preview.querySelector('img') ?? preview.appendChild(document.createElement('img'));
    img.src = file.endsWith('.svg')
        ? '../media/' + encodeURIComponent(file)
        : 'index.php?' + new URLSearchParams({rex_media_type: 'rex_media_small', rex_media_file: file});
}

// while hovering or focusing it
for (const [show, hide] of [['mouseover', 'mouseout'], ['focusin', 'focusout']]) {
    document.addEventListener(show, event => {
        const widget = event.target.closest('[data-rex-widget][data-rex-widget-preview]');
        if (widget && !widget.contains(event.relatedTarget)) {
            showPreview(widget);
        }
    });
    document.addEventListener(hide, event => {
        const widget = event.target.closest('[data-rex-widget][data-rex-widget-preview]');
        if (widget && !widget.contains(event.relatedTarget)) {
            widget.querySelector('.rex-js-media-preview')?.replaceChildren();
        }
    });
}
document.addEventListener('change', event => {
    const widget = event.target.closest('[data-rex-widget="medialist"][data-rex-widget-preview]');
    if (widget) {
        showPreview(widget);
    }
});

// links of popup pages (e.g. the media pool in the main navigation) open in an overlay
document.addEventListener('click', event => {
    const link = event.target.closest('a[data-rex-overlay]');
    if (link && 0 === event.button && !event.metaKey && !event.ctrlKey && !event.shiftKey) {
        event.preventDefault();
        event.stopPropagation();
        overlay(link.href);
    }
});
