/*
 Drop zones (`data-rex-dropzone`): files are dropped onto the zone around a file input or chosen with it, the chosen
 ones are listed. An input without `multiple` takes a single file, dropping several is refused with a message.
 */

function zoneOf(event) {
    return event.target.closest?.('[data-rex-dropzone]');
}

function hasFiles(event) {
    return [...event.dataTransfer?.types ?? []].includes('Files');
}

function bytes(size) {
    const units = ['B', 'KB', 'MB', 'GB'];
    let unit = 0;
    while (size >= 1024 && unit < units.length - 1) {
        size /= 1024;
        ++unit;
    }

    return `${size.toLocaleString(document.documentElement.lang || undefined, {maximumFractionDigits: unit ? 1 : 0})} ${units[unit]}`;
}

function showError(zone, message) {
    const error = zone.querySelector('.rex-dropzone-error');
    error.textContent = message;
    error.hidden = !message;
}

/** Lists the chosen files; those above the upload limit of the server are marked, as their upload will fail. */
function listFiles(zone, files) {
    const list = zone.querySelector('.rex-dropzone-files');
    const maxSize = Number(zone.dataset.rexDropzoneMaxSize) || Infinity;
    let tooLarge = false;
    list.replaceChildren(...[...files].map(file => {
        const item = document.createElement('li');
        const size = Object.assign(document.createElement('span'), {className: 'rex-u-text-muted', textContent: bytes(file.size)});
        item.append(file.name + ' ', size);
        if (file.size > maxSize) {
            item.dataset.invalid = '';
            tooLarge = true;
        }

        return item;
    }));
    list.hidden = !files.length;
    showError(zone, tooLarge ? zone.dataset.rexDropzoneTooLarge : '');
}

for (const type of ['dragenter', 'dragover']) {
    document.addEventListener(type, event => {
        const zone = zoneOf(event);
        if (zone && hasFiles(event)) {
            // without it the browser would open the dropped file instead
            event.preventDefault();
            event.dataTransfer.dropEffect = 'copy';
            zone.dataset.dragover = '';
        }
    });
}

document.addEventListener('dragleave', event => {
    const zone = zoneOf(event);
    if (zone && !zone.contains(event.relatedTarget)) {
        delete zone.dataset.dragover;
    }
});

document.addEventListener('drop', event => {
    const zone = zoneOf(event);
    if (!zone || !hasFiles(event)) {
        return;
    }
    event.preventDefault();
    delete zone.dataset.dragover;

    const input = zone.querySelector('input[type="file"]');
    const files = event.dataTransfer.files;
    if (!input.multiple && files.length > 1) {
        showError(zone, zone.dataset.rexDropzoneTooMany);

        return;
    }

    input.files = files;
    input.dispatchEvent(new Event('change', {bubbles: true}));
});

document.addEventListener('change', event => {
    const zone = zoneOf(event);
    if (zone && event.target.matches('input[type="file"]')) {
        listFiles(zone, event.target.files);
    }
});
