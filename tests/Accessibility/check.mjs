/**
 * Checks pages for accessibility problems a machine can find, with nothing but Node and Chrome.
 *
 *   node tests/Accessibility/check.mjs http://127.0.0.1:8000 / /impressum /tos
 *
 * Each page is opened in light and dark mode at phone and desktop width. Names and roles come from
 * the accessibility tree of the browser, so they are what a screen reader gets. It does not replace
 * the manual checks listed in docs/accessibility.md.
 */
import {spawn} from 'node:child_process';
import {mkdtempSync, rmSync} from 'node:fs';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
import {pathToFileURL} from 'node:url';

const VIEWS = [
    {theme: 'light', width: 1280},
    {theme: 'dark', width: 1280},
    {theme: 'light', width: 360},
];
const NAMED_ROLES = new Set([
    'button', 'link', 'textbox', 'searchbox', 'combobox', 'checkbox', 'radio', 'switch', 'slider',
    'spinbutton', 'tab', 'menuitem', 'dialog', 'image', 'Iframe',
]);

export const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

/** Starts a browser of its own and returns the few commands the checks need. */
export async function openBrowser() {
    const profile = mkdtempSync(join(tmpdir(), 'a11y-'));
    const chrome = spawn(process.env.CHROME_BIN ?? 'google-chrome', [
        '--headless=new', '--no-sandbox', '--no-first-run', '--mute-audio',
        `--user-data-dir=${profile}`, '--remote-debugging-port=0', 'about:blank',
    ], {stdio: ['ignore', 'ignore', 'pipe']});
    const origin = await new Promise((resolve, reject) => {
        chrome.once('error', reject);
        chrome.once('exit', () => reject(new Error('Chrome ended before it was ready.')));
        chrome.stderr.on('data', (text) => {
            const match = /ws:\/\/([^/]+)\//.exec(String(text));
            if (match) resolve(`http://${match[1]}`);
        });
    });
    const pages = await (await fetch(`${origin}/json`)).json();
    const socket = new WebSocket(pages.find((page) => page.type === 'page').webSocketDebuggerUrl);
    await new Promise((resolve) => socket.addEventListener('open', resolve, {once: true}));

    let lastId = 0;
    const waiting = new Map();
    const listeners = new Set();
    socket.addEventListener('message', ({data}) => {
        const message = JSON.parse(data);
        if (message.id) {
            waiting.get(message.id)(message);
            waiting.delete(message.id);
        } else {
            listeners.forEach((listener) => listener(message));
        }
    });
    const send = (method, params = {}) => new Promise((resolve, reject) => {
        waiting.set(++lastId, ({result, error}) => (error ? reject(new Error(`${method}: ${error.message}`)) : resolve(result)));
        socket.send(JSON.stringify({id: lastId, method, params}));
    });
    const run = async (expression) => {
        const {result, exceptionDetails} = await send('Runtime.evaluate', {
            expression, awaitPromise: true, returnByValue: true, userGesture: true,
        });
        if (exceptionDetails) throw new Error(exceptionDetails.exception?.description ?? exceptionDetails.text);
        return result.value;
    };
    const open = async (url) => {
        const loaded = new Promise((resolve) => {
            const listener = ({method}) => {
                if (method !== 'Page.loadEventFired') return;
                listeners.delete(listener);
                resolve();
            };
            listeners.add(listener);
        });
        await send('Page.navigate', {url});
        await Promise.race([loaded, sleep(20000)]);
        await sleep(500);
    };
    const close = async () => {
        socket.close();
        chrome.kill();
        await sleep(300);
        rmSync(profile, {recursive: true, force: true, maxRetries: 5});
    };
    for (const domain of ['Page', 'Runtime', 'DOM', 'CSS', 'Accessibility']) await send(`${domain}.enable`);
    await send('Emulation.setFocusEmulationEnabled', {enabled: true});

    return {send, run, open, close, listeners};
}

/** Structure and target sizes, evaluated inside the page. */
function structureProblems() {
    const problems = [];
    const visible = (element) => element.checkVisibility({visibilityProperty: true, opacityProperty: true});
    const describe = (element) => element.outerHTML.replace(/\s+/g, ' ').slice(0, 110);
    if (!document.documentElement.lang) problems.push('language of the page is missing');
    if (!document.title.trim()) problems.push('title is missing');
    if (document.querySelectorAll('main').length !== 1) problems.push('page needs exactly one <main>');

    const headings = [...document.querySelectorAll('h1,h2,h3,h4,h5,h6')].filter(visible);
    if (headings.filter((heading) => heading.tagName === 'H1').length !== 1) problems.push('page needs exactly one visible <h1>');
    headings.reduce((previous, heading) => {
        const level = Number(heading.tagName[1]);
        if (previous > 0 && level > previous + 1) problems.push(`heading level skipped: ${describe(heading)}`);
        return level;
    }, 0);

    const ids = [...document.querySelectorAll('[id]')].map((element) => element.id);
    for (const attribute of ['aria-labelledby', 'aria-describedby', 'aria-controls']) {
        for (const element of document.querySelectorAll(`[${attribute}]`)) {
            const isMissing = element.getAttribute(attribute).split(/\s+/).some((id) => id && !ids.includes(id));
            if (isMissing && attribute !== 'aria-controls') problems.push(`${attribute} points nowhere: ${describe(element)}`);
        }
    }

    // WCAG 2.2, 2.5.8: 24 pixels, or enough space around a smaller target. Links inside a text are exempt.
    const targets = [...document.querySelectorAll('a[href],button,input:not([type=hidden]),select,textarea,[role=button]')]
        .filter((element) => visible(element) && getComputedStyle(element).display !== 'inline')
        .map((element) => ({element, box: element.getBoundingClientRect()}))
        .filter(({box}) => box.width > 1 && box.height > 1);
    const isSmall = ({box}) => box.width < 24 || box.height < 24;
    const centre = ({box}) => [box.x + box.width / 2, box.y + box.height / 2];
    const isTooClose = (target, other) => {
        const [x, y] = centre(target);
        if (isSmall(other)) {
            const [otherX, otherY] = centre(other);
            if (Math.hypot(x - otherX, y - otherY) < 24) return true;
        }
        const nearestX = Math.max(other.box.left, Math.min(x, other.box.right));
        const nearestY = Math.max(other.box.top, Math.min(y, other.box.bottom));
        return Math.hypot(x - nearestX, y - nearestY) < 12;
    };
    for (const target of targets.filter(isSmall)) {
        const isNested = (other) => target.element.contains(other.element) || other.element.contains(target.element);
        if (targets.some((other) => other !== target && !isNested(other) && isTooClose(target, other))) {
            const {width, height} = target.box;
            problems.push(`target ${Math.round(width)}x${Math.round(height)} is too close to another: ${describe(target.element)}`);
        }
    }
    if (document.documentElement.scrollWidth > innerWidth + 1) {
        problems.push(`page scrolls sideways by ${document.documentElement.scrollWidth - innerWidth} pixels`);
    }

    return problems;
}

/** Focuses every element once and compares how it looks before and after. */
async function focusProblems() {
    const problems = [];
    const look = (element) => {
        const parts = [element, element.parentElement, element.closest('.fi-input-wrp'), ...element.children].filter(Boolean);
        return parts.map((part) => {
            const style = getComputedStyle(part);
            return [style.outlineStyle, style.outlineWidth, style.boxShadow, style.borderColor, style.backgroundColor, style.textDecorationLine, style.color].join();
        }).join('|');
    };
    document.documentElement.insertAdjacentHTML('beforeend', '<style id="a11y-still">*{transition:none!important}</style>');
    const elements = [...document.querySelectorAll('a[href],button:not([disabled]),input:not([type=hidden]):not([disabled]),select,textarea,[tabindex="0"]')]
        .filter((element) => element.checkVisibility({visibilityProperty: true, opacityProperty: true}));
    for (const element of elements) {
        document.activeElement?.blur();
        const before = look(element);
        element.focus({preventScroll: true, focusVisible: true});
        if (document.activeElement === element && look(element) === before) {
            problems.push(`focus is not visible: ${element.outerHTML.replace(/\s+/g, ' ').slice(0, 110)}`);
        }
    }
    document.activeElement?.blur();
    document.getElementById('a11y-still').remove();

    return problems;
}

async function nameProblems(browser) {
    const {nodes} = await browser.send('Accessibility.getFullAXTree');
    const problems = [];
    for (const node of nodes) {
        if (node.ignored || !NAMED_ROLES.has(node.role?.value) || node.name?.value?.trim()) continue;
        const {node: element} = await browser.send('DOM.describeNode', {backendNodeId: node.backendDOMNodeId});
        const attributes = (element.attributes ?? []).join(' ').slice(0, 110);
        problems.push(`${node.role.value} without a name: <${element.nodeName.toLowerCase()} ${attributes}>`);
    }

    return problems;
}

/** Collects texts with their colour; texts that look the same are measured up to three times. */
function collectTexts() {
    const context = document.createElement('canvas').getContext('2d', {willReadFrequently: true});
    const rgba = (color) => {
        context.clearRect(0, 0, 1, 1);
        context.fillStyle = color;
        context.fillRect(0, 0, 1, 1);
        const [red, green, blue, alpha] = context.getImageData(0, 0, 1, 1).data;
        return [red, green, blue, alpha / 255];
    };
    // Mixes the backgrounds of all ancestors; pictures and gradients are not considered.
    window.a11yBackdrop = (element) => {
        let mixed = [255, 255, 255];
        const chain = [];
        for (let node = element; node; node = node.parentElement) chain.unshift(node);
        for (const node of chain) {
            const [red, green, blue, alpha] = rgba(getComputedStyle(node).backgroundColor);
            mixed = [red, green, blue].map((channel, index) => channel * alpha + mixed[index] * (1 - alpha));
        }
        return mixed;
    };
    window.a11yRgba = rgba;
    // the background of a text outside its scroll area cannot be measured
    const isScrolledAway = (element, box) => {
        for (let parent = element.parentElement; parent && parent !== document.body; parent = parent.parentElement) {
            if (getComputedStyle(parent).overflow === 'visible') continue;
            const area = parent.getBoundingClientRect();
            if (box.bottom > area.bottom + 1 || box.top < area.top - 1 || box.right > area.right + 1 || box.left < area.left - 1) return true;
        }
        return false;
    };
    const seen = new Map();
    window.a11yTexts = [];
    for (const element of document.body.querySelectorAll('*')) {
        const text = [...element.childNodes].filter((node) => node.nodeType === 3).map((node) => node.data).join('').trim();
        const box = element.getBoundingClientRect();
        if (!text || box.width < 2 || box.height < 2 || element.closest('svg,script,style,[aria-hidden=true],:disabled,[aria-disabled=true]')) continue;
        if (!element.checkVisibility({visibilityProperty: true, opacityProperty: true}) || isScrolledAway(element, box)) continue;
        const style = getComputedStyle(element);
        const key = [style.color, element.tagName, element.className, element.parentElement.className].join();
        seen.set(key, (seen.get(key) ?? 0) + 1);
        if (seen.get(key) > 3) continue;
        const size = parseFloat(style.fontSize);
        window.a11yTexts.push({
            element,
            color: rgba(style.color),
            needed: size >= 24 || (size >= 18.66 && Number(style.fontWeight) >= 700) ? 3 : 4.5,
        });
    }

    return window.a11yTexts.map(({element, color, needed}) => ({
        color, needed, text: element.outerHTML.replace(/\s+/g, ' ').slice(0, 110),
    }));
}

/** Contrast ratio of two colours as WCAG defines it; a translucent text is mixed with its background. */
export function contrastRatio([red, green, blue, alpha = 1], background) {
    const mixed = [red, green, blue].map((channel, index) => channel * alpha + background[index] * (1 - alpha));
    const luminance = (color) => color.slice(0, 3)
        .map((channel) => channel / 255)
        .map((channel) => (channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4))
        .reduce((sum, channel, index) => sum + channel * [0.2126, 0.7152, 0.0722][index], 0);
    const [lighter, darker] = [luminance(mixed), luminance(background)].sort((a, b) => b - a);

    return (lighter + 0.05) / (darker + 0.05);
}

/** Contrast below WCAG AA. For gradients the worst colour counts. */
async function contrastProblems(browser) {
    const texts = await browser.run(`(${collectTexts})()`);
    await browser.send('DOM.getDocument', {depth: 0});
    const problems = await Promise.all(texts.map(async ({color, needed, text}, index) => {
        const {result} = await browser.send('Runtime.evaluate', {expression: `window.a11yTexts[${index}].element`});
        const {nodeId} = await browser.send('DOM.requestNode', {objectId: result.objectId});
        const {backgroundColors = []} = await browser.send('CSS.getBackgroundColors', {nodeId});
        // the browser may name colours in any notation, for example oklch
        const measured = await browser.run(`${JSON.stringify(backgroundColors)}.map(window.a11yRgba)`);
        const backgrounds = measured.some(([, , , alpha]) => alpha < 1)
            ? [await browser.run(`window.a11yBackdrop(window.a11yTexts[${index}].element)`)]
            : measured;
        const ratios = backgrounds.map((background) => contrastRatio(color, background));
        const worst = Math.min(...ratios);

        return worst < needed ? `contrast ${worst.toFixed(2)} of ${needed}: ${text}` : null;
    }));

    return problems.filter(Boolean);
}

/** Opens the page in light or dark mode; the public pages and the portal remember it under different keys. */
async function useTheme(browser, url, theme) {
    await browser.open(url);
    const status = await browser.run("performance.getEntriesByType('navigation')[0].responseStatus");
    if (status !== 200) throw new Error(`${url} answered with status ${status}.`);
    await browser.run(`['theme', 'filament:theme:mode'].forEach((key) => localStorage.setItem(key, '${theme}'))`);
    await browser.open(url);
    if (await browser.run("document.documentElement.classList.contains('dark')") !== (theme === 'dark')) {
        throw new Error(`${url} did not switch to the ${theme} theme.`);
    }
}

/** Checks what the browser shows right now, for example an open dialog. */
export async function problemsOnScreen(browser) {
    return [
        ...await browser.run(`(${structureProblems})()`),
        ...await nameProblems(browser),
        ...await contrastProblems(browser),
        ...await browser.run(`(${focusProblems})()`),
    ];
}

/** All problems of one page in every view, each listed once with the views it appears in. */
export async function checkPage(browser, url, views = VIEWS) {
    const found = new Map();
    for (const {theme, width} of views) {
        await browser.send('Emulation.setDeviceMetricsOverride', {width, height: 900, deviceScaleFactor: 1, mobile: width < 600});
        await useTheme(browser, url, theme);
        const problems = await problemsOnScreen(browser);
        problems.forEach((problem) => found.set(problem, [...(found.get(problem) ?? []), `${theme} ${width}`]));
    }

    return found;
}

if (import.meta.url === pathToFileURL(process.argv[1]).href) {
    const [base, ...paths] = process.argv.slice(2);
    const browser = await openBrowser();
    let count = 0;
    try {
        for (const path of paths) {
            const found = await checkPage(browser, new URL(path, base).href);
            count += found.size;
            console.log(`${found.size === 0 ? 'ok  ' : 'FAIL'} ${path}`);
            found.forEach((views, problem) => console.log(`     ${problem} [${[...new Set(views)].join(', ')}]`));
        }
    } finally {
        await browser.close();
    }
    console.log(count === 0 ? 'No problems found.' : `${count} problem(s) found.`);
    process.exitCode = count === 0 ? 0 : 1;
}
