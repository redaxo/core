/**
 * REDAXO Visual Regression testing
 *
 * 1. Install the npm dependencies with `npm install`
 * 2. Start a local web server, see `apache.conf` and `php-fpm.conf` (`php -S` rejects too large uploads itself since PHP 8.6)
 * 3. Make sure a database server is running
 * 4. Make sure a admin-user with login `myusername` and password `mypassword` exists
 * 5. Make sure the REDAXO instance running at START_URL is accessible and login screen appears on the url
 * 6. Start the visual recording with `node .tools/visual-tests/visual-record.js`
 *
 * The migration pages need instance states the regular run must not be left in - an empty database, no user -
 * so they are recorded by separate runs, see SCOPES below.
 */

import playwright from 'playwright';
import AxeBuilder from '@axe-core/playwright';
import pixelmatch from 'pixelmatch';
import fs from 'fs';
import {mkdirp} from 'mkdirp';

const viewportWidth = 1280;
const viewportHeight = 800;

const START_URL = 'http://localhost:8080/redaxo/index.php';
const DEBUGGING = false;
const WORKING_DIR = '.tests-visual/';
const GOLDEN_SAMPLES_DIR = '.tools/visual-tests/screenshots/';
// matches REX_MIGRATE_TOKEN as the workflow sets it for the migration runs
const MIGRATE_TOKEN = 'visual-test-token';

// Each scope records its own set of screenshots, recognizable by the file prefix, and cleans up stale files
// only within that set. Without a scope everything else is recorded.
const SCOPES = {
    'migrate-install': 'migrate_install',
    'migrate-update': 'migrate_update',
};

const myArgs = process.argv.slice(2);
const scope = myArgs.find(arg => arg in SCOPES) ?? null;
let minDiffPixels = 1;
//  overall exit-code
let exitCode = 0;
const expectedFiles = new Set();
// blank page whose browser decodes the screenshots
let decoderPage;

if (myArgs.includes('regenerate-all')) {
    // force sample-regeneration, even if pixelmatch() thinks nothing changed
    minDiffPixels = 0;
}
const MIN_DIFF_PIXELS = minDiffPixels;

function isRecordedByThisRun(file) {
    return scope
        ? file.startsWith(SCOPES[scope])
        : !Object.values(SCOPES).some(prefix => file.startsWith(prefix));
}

// all pages
const allPages = {
    'structure_category_edit.webp': START_URL + '?page=structure&category_id=0&article_id=0&language=1&edit_id=1&function=edit_cat&catstart=0',
    'structure_article_edit.webp': START_URL + '?page=content/edit&category_id=1&article_id=1&language=1&mode=edit',
    'structure_article_functions.webp': START_URL + '?page=content/functions&article_id=1&category_id=1&language=1&content_section_id=1',
    'structure_slice_edit.webp': START_URL + '?page=content/edit&article_id=1&slice_id=3&language=1&content_section_id=1&function=edit#slice3',

    'linkmap.webp': START_URL + '?page=linkmap&category_id=1&language=1',

    'mediapool_media.webp': START_URL + '?page=mediapool/media',
    'mediapool_media_file.webp': START_URL + '?page=mediapool/media&file_id=1&rex_file_category=0',
    'mediapool_structure.webp': START_URL + '?page=mediapool/structure',

    'users_users.webp': START_URL + '?page=users/users',
    'users_roles.webp': START_URL + '?page=users/roles',
    'users_role_add.webp': START_URL + '?page=users/roles&func=add',

    'markdown.webp': START_URL + '?page=system/markdown',
    'form.webp': START_URL + '?page=system/form',

    'system_settings.webp': START_URL + '?page=system/settings',
    'system_lang.webp': START_URL + '?page=system/lang',
    'system_log.webp': START_URL + '?page=system/log/redaxo',
    'system_log_cronjob.webp': START_URL + '?page=system/log/cronjob',
    'system_report.webp': START_URL + '?page=system/report/html',
};

async function decodeImage(path) {
    return decoderPage.evaluate(async (base64) => {
        const bytes = Uint8Array.from(atob(base64), (char) => char.charCodeAt(0));
        const bitmap = await createImageBitmap(new Blob([bytes], { type: 'image/webp' }));
        const context = new OffscreenCanvas(bitmap.width, bitmap.height).getContext('2d');
        context.drawImage(bitmap, 0, 0);
        const { data, width, height } = context.getImageData(0, 0, bitmap.width, bitmap.height);

        return { data: new Uint8Array(data.buffer), width, height };
    }, fs.readFileSync(path, 'base64'));
}

async function countDiffPixels(img1path, img2path) {
    if (!fs.existsSync(img2path)) {
        // no reference image
        // we assume a new reference screenshot will be added
        return MIN_DIFF_PIXELS;
    }

    if (fs.readFileSync(img1path).equals(fs.readFileSync(img2path))) {
        return 0;
    }

    const img1 = await decodeImage(img1path);
    const img2 = await decodeImage(img2path);

    if (img1.width !== img2.width || img1.height !== img2.height) {
        // different image sizes
        // we assume a new reference screenshot will be added
        return MIN_DIFF_PIXELS;
    }

    // tolerates the ±1 color jitter of the rasterization at rounded corners, but catches even subtle color changes
    return pixelmatch(img1.data, img2.data, null, img1.width, img1.height, {threshold: 0.01});
}

async function processScreenshot(page, screenshotName) {
    mkdirp.sync(WORKING_DIR);

    await page.waitForSelector('body');
    await page.evaluate(() => {
        // disable spellchecker to prevent red wavy underlines in inputs
        document.documentElement.setAttribute('spellcheck', 'false');
        // hide blinking cursor/icon
        // disable animations / transitions
        // render sticky footers in place, a full page screenshot would show them over the content at viewport height
        // pin the top bar to the top, a full page screenshot of a scrolled page would show it at the scroll position
        // stretch the sidebar over the full page, a full page screenshot keeps its 100vh at the viewport height
        const style = document.createElement('style');
        // the backend CSP blocks inline styles without the nonce of the page
        style.nonce = document.querySelector('[nonce]')?.nonce ?? '';
        style.textContent = `
            input { caret-color: transparent !important; }
            * { animation: initial !important; transition: none !important; }
            #rex-js-nav-top { position: absolute !important; transform: none !important; box-shadow: none !important; }
            @media (min-width: 992px) {
                .rex-sidebar { position: static !important; height: auto !important; }
            }
            .rex-slice .rex-section-footer, .rex-sticky-table-footer, .rex-sticky-table-footer th, .rex-sticky-table-footer td { position: static !important; }
        `;
        document.body.append(style);
    });

    // mask dynamic content, to make it not appear like change (visual noise)
    await page.evaluate(function() {
        var changingElements = [
            '.rex-footer-list li:last-child',
            'td[data-title="Letzter Login"]',
            '#rex-form-exportfilename',
            '#rex-page-system-settings .rex-grid > div:last-child td',
            '#rex-page-system-report-html .rex-grid td',
            'td[data-title="Version"]',
            'td[data-title="Erstellt am"]',
            'td[data-title="Zuletzt verwendet"]',
            'td[data-title="Zeit"] small:first-child', // system log items
            'td[data-title="Startzeit"]',
            'td[data-title="Letzte Aktivität"]'
        ];

        changingElements.forEach(function (selector) {
            var els = document.querySelectorAll(selector);

            els.forEach(function (el) {
                if (el) {
                    el.innerHTML = 'XXX';
                    el.value = 'XXX'; // handle input elements
                }
            });
        });
    });

    // images with `loading="lazy"` do not delay the load event, and `fullPage` screenshots don't scroll them into
    // view either. Load them eagerly and wait until every image is decoded, otherwise slow ones (media manager
    // thumbnails) randomly end up missing in the screenshot.
    await page.evaluate(() => {
        for (const img of document.images) {
            img.loading = 'eager';
        }
    });
    await page.waitForFunction(() => [...document.images].every((img) => img.complete), null, { timeout: 30000 });
    await page.evaluate(() => Promise.all([...document.images].map((img) => img.decode().catch(() => {}))));

    // webp is lossless with the default quality of 100
    await page.screenshot({ path: WORKING_DIR + screenshotName, fullPage: true, animations: 'disabled' });

    // make sure we only create changes in .tools/visual-tests/screenshots/ on substential screenshot changes.
    // this makes sure to prevent endless loops within the github action
    let diffPixels = await countDiffPixels(WORKING_DIR + screenshotName, GOLDEN_SAMPLES_DIR + screenshotName);
    console.log("DIFF-PIXELS: "+ screenshotName + ":" +diffPixels);
    if (diffPixels >= MIN_DIFF_PIXELS) {
        fs.renameSync(WORKING_DIR + screenshotName, GOLDEN_SAMPLES_DIR + screenshotName);
    }
}

// every recorded page is checked with axe in both color schemes; serious and critical violations are A11Y-ERROR, the
// workflow fails on them after all screenshots are recorded. Each scope writes its own log, emptied when it starts, so
// old violations don't stay while the runs of one recording keep theirs
const AXE_TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const A11Y_LOG = WORKING_DIR + (scope ? `a11y-${scope}.log` : 'a11y.log');
fs.mkdirSync(WORKING_DIR, { recursive: true });
fs.writeFileSync(A11Y_LOG, '');

async function checkAccessibility(page, name) {
    // the debug page is the unmodified ui of Clockwork, a third-party app
    if (name.startsWith('debug_clockwork')) {
        return;
    }
    const results = await new AxeBuilder({ page })
        .withTags(AXE_TAGS)
        // the output of modules is frontend content
        .exclude('.rex-slice-output .rex-section-body')
        .analyze();
    for (const violation of results.violations) {
        const level = ['serious', 'critical'].includes(violation.impact) ? 'A11Y-ERROR' : 'A11Y-WARNING';
        const line = `${level}: ${name}: ${violation.id} (${violation.impact}): ${violation.nodes.map(node => node.target.join(' ')).join(', ')}`;
        console.log(line);
        fs.appendFileSync(A11Y_LOG, line + '\n');
    }
}

async function createScreenshots(page, screenshotName) {
    const darkName = screenshotName.replace('.webp', '--dark.webp');
    expectedFiles.add(screenshotName);
    expectedFiles.add(darkName);

    await page.emulateMedia({ colorScheme: 'light' });
    await processScreenshot(page, screenshotName);
    await checkAccessibility(page, screenshotName);

    await page.emulateMedia({ colorScheme: 'dark' });
    await processScreenshot(page, darkName);
    await checkAccessibility(page, darkName);
}

async function logIntoBackend(page, username = 'myusername', password = 'mypassword') {
    await goToUrlOrThrow(page, START_URL, { waitUntil: 'load' });
    await page.type('#rex-id-login-user', username);
    await page.type('#rex-id-login-password', password);
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'load' }),
        page.$eval('#rex-form-login', form => form.submit()),
    ]);
}

async function goToUrlOrThrow(page, url, options, maxretries = 5) {
    if(0 === maxretries) {
        console.error('Failing too hard.... abort');
        process.exit(1);
        return;
    }

    // prevent timeouts on slower pages
    options.timeout = 0;

    let response;
    try {
      response = await page.goto(url, options);
      if (!response.ok() && response.status() != 304) {
        const error = `Failed to load ${url}: the server responded with a status of ${response.status()} (${response.statusText()})`;
        console.error("::error ::" +error);
        exitCode = 1;
      }
      await response;
    } catch (e) {
        console.error(e);
        if (response) {
            console.error(response.status);
            console.error(response.statusText());
        }
        console.log('Request failed, retry ' + maxretries + ' more times');
        await goToUrlOrThrow(page, url, options, --maxretries);
    }
}

const CONCURRENCY = 4;

function setupPageConsoleLogging(page) {
    page.on('console', function(msg) {
        const text = msg.text();
        if (text.indexOf("Unrecognized feature: 'interest-cohort'.") !== -1) {
            return;
        }

        if (text.indexOf("Error with Permissions-Policy header: Origin trial controlled feature not enabled: 'interest-cohort'") !== -1) {
            return;
        }

        // ajax requests
        const origin = msg.location().url;
        if (origin) {
            console.log(`BROWSER-CONSOLE: "${origin}" (Ajax)`, text);
            return;
        }

        console.log('BROWSER-CONSOLE:', text);
    });
}

async function createWorker(browser) {
    const context = await browser.newContext();
    const page = await context.newPage();
    setupPageConsoleLogging(page);
    await page.setViewportSize({ width: viewportWidth, height: viewportHeight });
    await logIntoBackend(page);
    return { context, page };
}

async function processAllPagesParallel(browser) {
    const entries = Object.entries(allPages);

    // create workers sequentially to avoid race conditions during login (cache dir creation)
    const workers = [];
    for (let i = 0; i < CONCURRENCY; i++) {
        workers.push(await createWorker(browser));
    }

    let index = 0;

    async function runWorker(page) {
        while (index < entries.length) {
            const currentIndex = index++;
            const [fileName, url] = entries[currentIndex];
            await goToUrlOrThrow(page, url, { waitUntil: 'load' });
            await createScreenshots(page, fileName);
        }
    }

    await Promise.all(workers.map(({ page }) => runWorker(page)));

    // close worker contexts
    await Promise.all(workers.map(({ context }) => context.close()));
}

async function main() {
    const browser = await playwright.chromium.launch(
        DEBUGGING ? { headless: false } : {}
    );
    decoderPage = await browser.newPage();
    const context = await browser.newContext();

    let page = await context.newPage();
    setupPageConsoleLogging(page);
    await page.setViewportSize({ width: viewportWidth, height: viewportHeight });

    if (scope) {
        await recordMigrationPages(page);

        await page.close();
        await context.close();
        await browser.close();

        cleanUpStaleScreenshots();
        process.exit(exitCode);
    }

    // login page
    await goToUrlOrThrow(page, START_URL, { waitUntil: 'load' });
    await createScreenshots(page, 'login.webp');

    // login successful
    await logIntoBackend(page);
    await createScreenshots(page, 'index.webp');

    // run through all pages in parallel
    await processAllPagesParallel(browser);

    // pages with grids in narrower windows, where the navigation is closed (below 992px) or beside the content
    for (const width of [800, 1024]) {
        await page.setViewportSize({ width, height: viewportHeight });
        for (const name of ['system_settings', 'mediapool_media_file', 'structure_article_edit']) {
            await goToUrlOrThrow(page, allPages[name + '.webp'], { waitUntil: 'load' });
            await createScreenshots(page, `${name}--${width}.webp`);
        }
    }
    await page.setViewportSize({ width: viewportWidth, height: viewportHeight });

    // the grid component in fixed widths, as grids follow their own width (.tools/visual-tests/fixtures/grid.html is
    // generated from the component); served under the instance, so it loads the built backend styles
    const gridFixtureUrl = new URL('/grid-fixture.html', START_URL).href;
    const serveGridFixture = route => route.fulfill({ contentType: 'text/html', body: fs.readFileSync('.tools/visual-tests/fixtures/grid.html', 'utf8') });
    await page.route(gridFixtureUrl, serveGridFixture);
    await goToUrlOrThrow(page, gridFixtureUrl, { waitUntil: 'load' });
    await createScreenshots(page, 'grid.webp');
    await page.unroute(gridFixtureUrl, serveGridFixture);

    // the following steps have side effects and must run sequentially on a single page

    await goToUrlOrThrow(page, START_URL + '?page=users/users&user_id=1', { waitUntil: 'load' });
    await createScreenshots(page, 'users_edit.webp');

    await goToUrlOrThrow(page, START_URL + '?page=profile', { waitUntil: 'load' });
    await page.waitForSelector('form[data-auth-add-passkey]:not(.rex-u-hidden)'); // shown asynchronously
    await createScreenshots(page, 'profile.webp');

    // upload exceeding post_max_size (8M, see php-fpm.conf), so PHP discards the whole request body; the drop zone would keep
    // the form from being sent, so its validation is bypassed to reach the message of the server
    await goToUrlOrThrow(page, START_URL + '?page=mediapool/upload', { waitUntil: 'load' });
    await page.setInputFiles('#rex-mediapool-choose-file', {
        name: 'too-large.jpg',
        mimeType: 'image/jpeg',
        buffer: Buffer.alloc(10 * 1024 * 1024),
    });
    await page.$eval('#rex-mediapool-choose-file', input => input.form.noValidate = true);
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'load' }),
        page.click('button[name="save"]'),
    ]);
    await page.waitForSelector('.rex-alert[data-variant="danger"]');
    await createScreenshots(page, 'mediapool_upload.webp');

    // test debug
    const debugApiPattern = /rex-api-call=debug/;
    const abortDebugApi = route => route.abort();
    await page.route(debugApiPattern, abortDebugApi);
    await goToUrlOrThrow(page, START_URL + '?page=debug', { waitUntil: 'load' });
    await createScreenshots(page, 'debug_clockwork.webp');
    await page.unroute(debugApiPattern, abortDebugApi);

    // the debug page is the bare clockwork ui, so get back to a page that has the backend chrome
    await goToUrlOrThrow(page, START_URL + '?page=structure', { waitUntil: 'load' });

    // logout
    await page.click('a[href*="rex_logout=1"]');
    await page.waitForSelector('#rex-form-login');
    await createScreenshots(page, 'logout.webp');

    await page.close();

    await context.close();
    await browser.close();

    cleanUpStaleScreenshots();
    process.exit(exitCode);
}

function cleanUpStaleScreenshots() {
    if (!fs.existsSync(GOLDEN_SAMPLES_DIR)) {
        return;
    }

    for (const file of fs.readdirSync(GOLDEN_SAMPLES_DIR)) {
        if (expectedFiles.has(file) || !isRecordedByThisRun(file)) {
            continue;
        }
        console.log('DELETING STALE SCREENSHOT: ' + file);
        fs.unlinkSync(GOLDEN_SAMPLES_DIR + file);
    }
}

/**
 * The token-gated migration endpoint, in the two states it appears in: on a fresh instance, where it also
 * creates the first admin, and on an instance that is only being brought up to date.
 */
async function recordMigrationPages(page) {
    const endpointUrl = START_URL + '?rex_migrate=' + MIGRATE_TOKEN;

    if ('migrate-install' === scope) {
        // this run works against an empty database, so the backend shows the way instead of a login
        await goToUrlOrThrow(page, START_URL, { waitUntil: 'load' });
        await createScreenshots(page, 'migrate_install_notice.webp');

        await goToUrlOrThrow(page, endpointUrl, { waitUntil: 'load' });
        await createScreenshots(page, 'migrate_install_form.webp');

        await page.fill('#login', 'myusername');
        await page.fill('#password', 'mypassword');
        await submitForm(page);
        await createScreenshots(page, 'migrate_install_result.webp');

        return;
    }

    await goToUrlOrThrow(page, endpointUrl, { waitUntil: 'load' });
    await createScreenshots(page, 'migrate_update_form.webp');

    await submitForm(page);
    await createScreenshots(page, 'migrate_update_result.webp');
}

async function submitForm(page) {
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'load' }),
        page.$eval('form', form => form.submit()),
    ]);
}

// print uncaught exceptions and make github action fail
main().catch(error => {
    console.error("::error ::" +
        error.toString()
             .replace(/%/g, '%25')
             .replace(/\r/g, '%0D')
             .replace(/\n/g, '%0A')
    );
    process.exit(1);
});
