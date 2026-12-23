/*
 Overlays load backend pages into stacked <dialog> elements of the same document, so overlays, widgets and the page
 below talk to each other through plain DOM events.
 */

import {ready} from './ready.js';
import {announce} from './announce.js';

const stack = [];
let skipPopstate = 0;
let overlayCount = 0;

function pageOf(url) {
    return new URL(url, location.href).searchParams.get('page') ?? '';
}

/** Top-level page an overlay stays in, e.g. `mediapool`; links to other pages leave the overlay. */
function scopeOf(url) {
    return pageOf(url).split('/')[0];
}

/** Stylesheets and scripts of this document and those loaded for overlays, keyed by their URL without cache buster. */
const loadedAssets = new Map();

function assetKey(url) {
    url = new URL(url);
    url.searchParams.delete('buster');

    return url.toString();
}

function assetsOf(root, base, skip = null) {
    return [...root.querySelectorAll('link[rel~="stylesheet"][href], script[src]')]
        .filter(element => !skip?.contains(element))
        .map(element => {
            const url = new URL(element.getAttribute('href') ?? element.getAttribute('src'), base).toString();

            return {element, url, key: assetKey(url)};
        });
}

for (const {key} of assetsOf(document, location.href)) {
    loadedAssets.set(key, Promise.resolve());
}

/**
 * Loads the stylesheets and scripts a page adds to its head (`Asset::addCssFile()`, `Asset::addJsFile()`) and this
 * document doesn't have yet, in their order; resolves once all are loaded, so their `rex:ready` listeners see the page.
 */
function loadAssets(doc, main, base) {
    // the nonce of this document, so the loaded files pass its content security policy like its own files
    const nonce = document.querySelector('script[nonce]')?.nonce ?? '';

    return Promise.all(assetsOf(doc, base, main).map(({element, url, key}) => {
        if (!loadedAssets.has(key)) {
            const asset = 'LINK' === element.tagName
                ? Object.assign(document.createElement('link'), {rel: 'stylesheet', href: url, media: element.media || 'all'})
                // inserted scripts run as soon as they are loaded, unless `async` is turned off: they keep their order
                : Object.assign(document.createElement('script'), {src: url, type: element.type || 'text/javascript', async: element.hasAttribute('async')});
            asset.nonce = nonce;
            // a file that fails to load doesn't keep the page from showing, like in a page of its own
            loadedAssets.set(key, new Promise(resolve => {
                asset.addEventListener('load', resolve, {once: true});
                asset.addEventListener('error', resolve, {once: true});
            }));
            document.head.append(asset);
        }

        return loadedAssets.get(key);
    }));
}

/** Adds the JS properties of a loaded page (`Asset::setJsProperty()`) that this document doesn't have yet to `rex`. */
function adoptProperties(doc) {
    const json = doc.getElementById('rex-js-properties')?.textContent;
    if (!json) {
        return;
    }
    for (const [key, value] of Object.entries(JSON.parse(json))) {
        if (!(key in window.rex)) {
            window.rex[key] = value;
        }
    }
}

class Overlay {
    /**
     * @param {string|URL} url
     * @param {{multiple?: boolean, modal?: boolean, onPick?: (items: Array<{value: string, label: string}>) => void}} options
     */
    constructor(url, {multiple = false, modal = false, onPick = null} = {}) {
        url = new URL(url, location.href);
        // a modal is a compact overlay for a form above its page; the page knows by the parameter, so it can tell
        // when it is done (`data-rex-overlay-done`)
        this.modal = modal;
        if (modal) {
            url.searchParams.set('modal', '1');
        }
        // whether another page was loaded into the overlay, e.g. by saving a form
        this.changed = false;
        this.url = url.toString();
        this.scope = scopeOf(this.url);
        this.multiple = multiple;
        this.onPick = onPick;
        this.picked = [];
        this.closed = new Promise(resolve => this.resolveClosed = resolve);

        this.dialog = document.createElement('dialog');
        this.dialog.className = 'rex-overlay';
        if (modal) {
            this.dialog.dataset.variant = 'modal';
        }
        this.dialog.setAttribute('aria-labelledby', `rex-overlay-title-${++overlayCount}`);
        this.dialog.innerHTML = `
            <header class="rex-overlay-header">
                <h2 class="rex-overlay-title" id="rex-overlay-title-${overlayCount}"></h2>
                <button type="button" class="rex-overlay-close" data-rex-overlay-close></button>
            </header>
            <div class="rex-overlay-body"></div>`;
        this.title = this.dialog.querySelector('.rex-overlay-title');
        // the target of the focus after loading another page into the overlay
        this.title.tabIndex = -1;
        this.body = this.dialog.querySelector('.rex-overlay-body');
        // focus the scrollable content on open, so keys scroll it and the close button shows no focus ring
        this.body.tabIndex = -1;
        this.body.autofocus = true;
        const close = this.dialog.querySelector('.rex-overlay-close');
        close.setAttribute('aria-label', window.rex.i18n?.overlay_close ?? 'Close');
        close.innerHTML = '<i class="rex-icon rex-icon-close" aria-hidden="true"></i>';

        this.dialog.addEventListener('cancel', event => {
            event.preventDefault();
            this.close();
        });
        this.dialog.addEventListener('click', event => this.onClick(event));

        document.body.append(this.dialog);
        this.dialog.showModal();
        stack.push(this);
        history.pushState({rexOverlay: stack.length}, '');

        this.load(this.url);
    }

    async load(url, init = {}) {
        // a newer load replaces one still running, so a slow older response can't overwrite it (e.g. a filter changed twice)
        this.loading?.abort();
        const loading = this.loading = new AbortController();
        const initial = !this.body.hasChildNodes();
        this.dialog.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, {credentials: 'same-origin', ...init, signal: loading.signal});
            if (401 === response.status || 'login' === pageOf(response.url)) {
                location.href = response.url;
                return;
            }
            // parsed in an inert template, as DOMParser checks the loaded page's styles against this page's CSP nonce
            const template = document.createElement('template');
            template.innerHTML = await response.text();
            if (loading.signal.aborted) {
                return;
            }
            const doc = template.content;
            const main = doc.getElementById('rex-js-page-main') ?? doc;

            // the page heading moves into the overlay header
            const heading = main.querySelector('.rex-pageheader-title');
            this.title.textContent = heading?.textContent.trim() || (doc.querySelector('title')?.textContent ?? '').split(' · ')[0];
            heading?.remove();

            // a modal that is done closes, and the page below loads the URL it hands over
            const done = main.querySelector('[data-rex-overlay-done]');
            if (done) {
                this.close(false, done.dataset.rexOverlayDone);
                return;
            }

            // a page in an overlay works like on its own: its JS properties and files are there before it is shown
            adoptProperties(doc);
            await loadAssets(doc, main, response.url);
            if (loading.signal.aborted) {
                return;
            }

            this.changed ||= !initial;
            this.url = response.url;
            this.body.replaceChildren(...main.childNodes);
            this.body.scrollTop = 0;
            ready(this.body);

            // the clicked link or button is gone with the old page, so the focus moves to the new page's title
            if (!initial && !this.body.contains(document.activeElement)) {
                this.title.focus();
                announce(this.title.textContent);
            }

            const auto = [...this.body.querySelectorAll('[data-rex-pick-auto]')];
            if (auto.length) {
                this.pick(auto[0], auto.map(itemOf));
            }
        } catch (error) {
            if (loading.signal.aborted) {
                return;
            }
            const alert = Object.assign(document.createElement('div'), {className: 'rex-alert', textContent: String(error)});
            alert.dataset.variant = 'danger';
            alert.setAttribute('role', 'alert');
            this.body.replaceChildren(alert);
        } finally {
            if (this.loading === loading) {
                this.loading = null;
                this.dialog.removeAttribute('aria-busy');
            }
        }
    }

    /** Whether a URL is loaded inside this overlay (instead of leaving it for the main window). */
    keeps(url) {
        return url.origin === location.origin
            && url.pathname === new URL(this.url).pathname
            && scopeOf(url) === this.scope;
    }

    onClick(event) {
        if (event.target.closest('[data-rex-overlay-close]')) {
            this.close();
            return;
        }

        const trigger = event.target.closest('[data-rex-pick], [data-rex-pick-checked]');
        if (trigger) {
            event.preventDefault();
            const items = trigger.hasAttribute('data-rex-pick-checked')
                ? [...this.body.querySelectorAll(`input[name="${CSS.escape(trigger.dataset.rexPickChecked)}"]:checked`)]
                    .map(input => ({value: input.value, label: input.value}))
                : [itemOf(trigger)];
            this.pick(trigger, items);
            return;
        }

        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey
            || link.target || link.hasAttribute('download') || link.hasAttribute('data-rex-overlay')) {
            return;
        }
        const href = link.getAttribute('href');
        if (href.startsWith('#') || href.startsWith('javascript:')) {
            return;
        }

        event.stopPropagation();

        const url = new URL(href, this.url);
        if (this.keeps(url)) {
            event.preventDefault();
            this.load(url);
        } else if (url.origin === location.origin && url.pathname !== new URL(this.url).pathname) {
            // files like media open beside the backend, so the page underneath keeps its unsaved input
            event.preventDefault();
            window.open(url, '_blank', 'noopener');
        } else if (url.origin === location.origin) {
            event.preventDefault();
            closeAll(true);
            location.href = url;
        }
    }

    onSubmit(event) {
        const form = event.target;
        const url = new URL(event.submitter?.getAttribute('formaction') || form.getAttribute('action') || this.url, this.url);
        if (event.defaultPrevented || form.target || !this.keeps(url)) {
            return;
        }

        event.preventDefault();

        const data = new FormData(form, event.submitter);
        // a second click or Enter would send the form again, the loaded page replaces the buttons
        [...form.elements].filter(element => element.matches('button:not([type]), [type="submit"], [type="image"]')).forEach(button => button.disabled = true);
        const method = (event.submitter?.getAttribute('formmethod') || form.getAttribute('method') || 'get').toUpperCase();
        if ('GET' === method) {
            url.search = new URLSearchParams([...data].filter(([, value]) => 'string' === typeof value)).toString();
            this.load(url);
        } else {
            this.load(url, {method, body: data});
        }
    }

    /** Hands the items to the opener, unless a `rex:pick` listener cancels; a single picker closes afterwards. */
    pick(trigger, items) {
        if (!items.length) {
            return;
        }
        const event = new CustomEvent('rex:pick', {bubbles: true, cancelable: true, detail: {items, overlay: this}});
        if (!trigger.dispatchEvent(event)) {
            return;
        }

        this.picked.push(...items);
        this.onPick?.(items);
        trigger.dataset.rexPicked = '';
        if (this.multiple) {
            announce(items.map(item => item.label).join(', ') + ': ' + (window.rex.i18n?.picker_picked ?? 'picked'));
        }
        if (!this.multiple) {
            this.close();
        }
    }

    /**
     * @param {boolean} fromHistory
     * @param {string|null} doneUrl URL the page below loads, handed over by a modal that is done
     */
    close(fromHistory = false, doneUrl = null) {
        const index = stack.indexOf(this);
        if (index < 0) {
            return;
        }
        stack.splice(index, 1);
        this.loading?.abort();
        this.dialog.close();
        this.dialog.remove();
        this.resolveClosed(this.picked);

        // a modal changed what the page below shows, so that page is loaded again
        const reload = this.modal && (null !== doneUrl || this.changed);
        const below = stack.at(-1);
        if (reload && !below) {
            // replaces the history entry of the overlay, unless the back button already removed it
            location.replace(doneUrl ?? withoutMessages(location.href));
            return;
        }
        if (!fromHistory) {
            ++skipPopstate;
            history.back();
        }
        if (reload) {
            below.load(doneUrl ?? withoutMessages(below.url));
        }
    }
}

/** URL without the one-time messages of the last action, so loading it again doesn't repeat them. */
function withoutMessages(url) {
    url = new URL(url);
    url.searchParams.delete('info');
    url.searchParams.delete('warning');

    return url.toString();
}

function itemOf(element) {
    return {value: element.dataset.rexPick, label: element.dataset.rexPickLabel || element.dataset.rexPick};
}

function closeAll(keepHistory = false) {
    while (stack.length) {
        stack.at(-1).close(keepHistory);
    }
}

// on the window in the bubble phase, so submit listeners of addons on the document run first and can cancel the
// submit; the overlay only takes it over if nobody did
window.addEventListener('submit', event => {
    stack.findLast(overlay => overlay.dialog.contains(event.target))?.onSubmit(event);
});

window.addEventListener('popstate', () => {
    if (skipPopstate > 0) {
        --skipPopstate;
        return;
    }
    stack.at(-1)?.close(true);
});

/** Opens a backend page in an overlay. */
export function overlay(url, options = {}) {
    return new Overlay(url, options);
}
