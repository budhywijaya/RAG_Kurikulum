import {test} from 'node:test';
import assert from 'node:assert/strict';
import {spawn, spawnSync} from 'node:child_process';
import {existsSync, readFileSync, writeFileSync, mkdtempSync, rmSync} from 'node:fs';
import path from 'node:path';
import {fileURLToPath, pathToFileURL} from 'node:url';
import {setTimeout as delay} from 'node:timers/promises';

// Actual Blade output, stylesheet and script in isolated Chromium; no AI or application writes.
test('sidebar — browser interaction and responsive layout', {timeout: 60000}, async t => {
    assert.ok(process.env.TMPDIR, 'Set TMPDIR to the Hermes scratch directory');
    const work = mkdtempSync(path.join(process.env.TMPDIR, 'sidebar-browser-'));
    const web = fileURLToPath(new URL('../', import.meta.url));
    const fixture = path.join(work, 'rendered.html');
    const php = spawnSync('php.exe', ['vendor/phpunit/phpunit/phpunit', '--filter=SidebarNavigationTest::test_layout_exposes_accessible_menu_controls', '--no-progress'], {
        cwd: web, env: {...process.env, SIDEBAR_FIXTURE_PATH: fixture}, encoding: 'utf8', timeout: 30000,
    });
    assert.equal(php.status, 0, php.stdout + php.stderr);
    const styles = ['app.css', 'sidebar.css'].map(name => readFileSync(path.join(web, 'public/css', name), 'utf8')).join('\n');
    const scriptPath = path.join(web, 'public/js/sidebar.js');
    const script = existsSync(scriptPath) ? readFileSync(scriptPath, 'utf8') : '';
    const markup = readFileSync(fixture, 'utf8').replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, '').replace(/<link\b[^>]*>/gi, '')
        .replace('</head>', `<style>${styles}</style></head>`);
    const pages = {};
    for (const [name, code] of Object.entries({normal: script, native: '', blocked: `Object.defineProperty(window, 'sessionStorage', {get() {throw new DOMException('Blocked', 'SecurityError');}});\n${script}`})) {
        pages[name] = path.join(work, `${name}.html`);
        writeFileSync(pages[name], markup.replace('</body>', `<script>${code}</script></body>`));
    }
    const executable = ['C:/Program Files/Google/Chrome/Application/chrome.exe', 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe'].find(existsSync);
    assert.ok(executable, 'Installed Chromium is required');
    const browser = spawn(executable, ['--headless=new', '--no-first-run', '--no-default-browser-check', '--disable-extensions', '--disable-background-networking', '--remote-debugging-port=0', `--user-data-dir=${path.join(work, 'profile')}`, 'about:blank'], {stdio: 'ignore'});
    let socket;
    try {
        const portFile = path.join(work, 'profile', 'DevToolsActivePort');
        for (let i = 0; i < 150 && !existsSync(portFile); i++) await delay(100);
        assert.ok(existsSync(portFile), 'Isolated Chromium started');
        const [port, endpoint] = readFileSync(portFile, 'utf8').trim().split(/\r?\n/);
        socket = new WebSocket(`ws://127.0.0.1:${port}${endpoint}`);
        await new Promise((resolve, reject) => { socket.onopen = resolve; socket.onerror = reject; });
        let id = 0;
        const pending = new Map();
        socket.onmessage = event => {
            const result = JSON.parse(event.data), task = pending.get(result.id);
            if (task) { pending.delete(result.id); result.error ? task.reject(new Error(result.error.message)) : task.resolve(result.result); }
        };
        const cdp = (method, params = {}, sessionId) => new Promise((resolve, reject) => {
            pending.set(++id, {resolve, reject}); socket.send(JSON.stringify({id, method, params, ...(sessionId ? {sessionId} : {})}));
        });
        const {targetId} = await cdp('Target.createTarget', {url: 'about:blank'});
        const {sessionId} = await cdp('Target.attachToTarget', {targetId, flatten: true});
        await cdp('Page.bringToFront', {}, sessionId);
        const evaluate = async expression => {
            const result = await cdp('Runtime.evaluate', {expression, returnByValue: true, awaitPromise: true}, sessionId);
            assert.equal(result.exceptionDetails, undefined, JSON.stringify(result.exceptionDetails));
            return result.result.value;
        };
        const viewport = async width => {
            await cdp('Emulation.setDeviceMetricsOverride', {width, height: 900, deviceScaleFactor: 1, mobile: false}, sessionId);
            // Breakpoint events run during rendering, not when CDP acknowledges the metrics.
            await evaluate('new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)))');
        };
        const load = async (name = 'normal', width = 1280) => {
            await viewport(width);
            await cdp('Page.navigate', {url: pathToFileURL(pages[name]).href}, sessionId);
            for (let i = 0; i < 100; i++) {
                if (await evaluate(`document.readyState === 'complete' && !!document.getElementById('sidebar-toggle')`)) return;
                await delay(50);
            }
            assert.fail('Fixture did not load');
        };
        const press = async (key, code, virtualKey) => {
            const text = key === 'Enter' ? '\r' : (key === ' ' ? ' ' : undefined);
            await cdp('Input.dispatchKeyEvent', {type: 'keyDown', key, code, windowsVirtualKeyCode: virtualKey, ...(text ? {text} : {})}, sessionId);
            await cdp('Input.dispatchKeyEvent', {type: 'keyUp', key, code, windowsVirtualKeyCode: virtualKey}, sessionId);
            await delay(50);
        };
        const state = () => evaluate(`({hidden:document.getElementById('sidebar-content').hidden,expanded:document.getElementById('sidebar-toggle').getAttribute('aria-expanded'),buttonHidden:document.getElementById('sidebar-toggle').hidden,focus:document.activeElement.id})`);

        await t.test('mobile Menu opens by keyboard and Escape closes with focus restored', async () => {
            await load('normal', 390);
            assert.deepEqual(await state(), {hidden: true, expanded: 'false', buttonHidden: false, focus: ''});
            await evaluate(`document.getElementById('sidebar-toggle').focus()`);
            await press('Enter', 'Enter', 13);
            assert.equal((await state()).hidden, false);
            assert.equal((await state()).expanded, 'true');
            await evaluate(`document.querySelector('.nav a').focus()`);
            await press('Escape', 'Escape', 27);
            assert.deepEqual(await state(), {hidden: true, expanded: 'false', buttonHidden: false, focus: 'sidebar-toggle'});
        });
        await t.test('native dropdown supports Enter and Space without JavaScript', async () => {
            await load('native');
            assert.equal((await state()).hidden, false);
            await evaluate(`document.querySelector('[data-nav-group="dokumen"] > summary').focus()`);
            await press('Enter', 'Enter', 13);
            assert.equal(await evaluate(`document.querySelector('[data-nav-group="dokumen"]').open`), true);
            await press(' ', 'Space', 32);
            assert.equal(await evaluate(`document.querySelector('[data-nav-group="dokumen"]').open`), false);
            assert.equal(await evaluate(`document.querySelector('[aria-current="page"]').textContent.trim()`), 'Basis Data');
        });
        await t.test('inactive group preference persists but current result groups reopen', async () => {
            await load();
            await evaluate(`sessionStorage.clear(); document.querySelector('[data-nav-group="dokumen"]').open=true; document.querySelector('[data-nav-group="hasil"]').open=false`);
            await delay(100);
            await load();
            assert.equal(await evaluate(`document.querySelector('[data-nav-group="dokumen"]').open`), true);
            assert.equal(await evaluate(`document.querySelector('[data-nav-group="hasil"]').open`), true);
            assert.equal(await evaluate(`document.querySelector('[data-nav-group="mata-kuliah"]').open`), true);
        });
        await t.test('desktop remains visible after resize from a closed mobile menu', async () => {
            await load('normal', 390);
            assert.equal((await state()).hidden, true);
            await viewport(1280);
            assert.equal((await state()).hidden, false);
            assert.equal(await evaluate(`getComputedStyle(document.getElementById('sidebar-toggle')).display`), 'none');
            await evaluate(`document.querySelector('.nav a').focus()`);
            await viewport(390);
            assert.equal((await state()).hidden, true);
            assert.equal((await state()).focus, 'sidebar-toggle');
        });
        await t.test('mobile link selection closes the menu', async () => {
            await load('normal', 390);
            await evaluate(`document.getElementById('sidebar-toggle').click(); document.addEventListener('click', e => {if(e.target.closest('a'))e.preventDefault();}, true); document.querySelector('.nav a').click()`);
            assert.equal((await state()).hidden, true);
        });
        await t.test('blocked storage does not break menu controls', async () => {
            await load('blocked', 390);
            assert.equal((await state()).hidden, true);
            await evaluate(`document.getElementById('sidebar-toggle').click(); document.querySelector('[data-nav-group="dokumen"]').open=true`);
            await delay(60);
            assert.equal((await state()).hidden, false);
        });
        await t.test('narrow layout does not overflow and long course list stays bounded', async () => {
            await load('normal', 360);
            await evaluate(`document.getElementById('sidebar-toggle').click(); document.querySelector('[data-nav-group="hasil"]').open=true; document.querySelector('[data-nav-group="mata-kuliah"]').open=true; const list=document.querySelector('.nav-course-list'); for(let i=0;i<80;i++){const a=document.createElement('a');a.textContent='Mata kuliah dengan nama yang sangat panjang '+i;a.href='#';list.append(a);}`);
            const layout = await evaluate(`({viewport:document.documentElement.clientWidth,content:document.documentElement.scrollWidth,listHeight:document.querySelector('.nav-course-list').getBoundingClientRect().height,listScroll:document.querySelector('.nav-course-list').scrollHeight,touch:[...document.querySelectorAll('.nav summary,.nav a,#sidebar-toggle')].filter(e=>e.getClientRects().length).every(e=>e.getBoundingClientRect().height>=44)})`);
            assert.ok(layout.content <= layout.viewport, JSON.stringify(layout));
            assert.ok(layout.listHeight <= 260 && layout.listScroll > layout.listHeight, JSON.stringify(layout));
            assert.equal(layout.touch, true);
        });
        if (process.env.SIDEBAR_LIVE_URL) {
            await t.test('live sidebar assets and mobile disclosure — read-only', async () => {
                for (const width of [1280, 390]) {
                    await viewport(width);
                    await cdp('Page.navigate', {url: process.env.SIDEBAR_LIVE_URL}, sessionId);
                    let ready = false;
                    for (let i = 0; i < 100; i++) {
                        ready = await evaluate(`document.readyState==='complete' && !!document.getElementById('sidebar-toggle') && !document.getElementById('sidebar-toggle').hidden`);
                        if (ready) break;
                        await delay(50);
                    }
                    assert.equal(ready, true, 'Live sidebar script initialized');
                    const live = await evaluate(`({styles:[...document.styleSheets].some(s=>s.href?.includes('/css/sidebar.css')),viewport:document.documentElement.clientWidth,content:document.documentElement.scrollWidth,groups:[...document.querySelectorAll('.nav > details > summary')].map(e=>e.textContent.trim()),active:document.querySelector('.nav [aria-current="page"]')?.textContent.trim()})`);
                    assert.equal(live.styles, true);
                    assert.ok(live.content <= live.viewport, JSON.stringify(live));
                    assert.deepEqual(live.groups, ['Dokumen', 'Hasil Kurikulum', 'Proses AI', 'Sistem']);
                    assert.equal(live.active, 'Dokumen & Index');
                    assert.equal((await state()).hidden, width < 861);
                    if (width < 861) {
                        await evaluate(`document.getElementById('sidebar-toggle').click()`);
                        assert.equal((await state()).hidden, false);
                    }
                    const screenshot = await cdp('Page.captureScreenshot', {format: 'png', captureBeyondViewport: true}, sessionId);
                    const image = path.join(process.env.TMPDIR, `sidebar-live-${width}.png`);
                    writeFileSync(image, Buffer.from(screenshot.data, 'base64'));
                    console.log('Live sidebar:', JSON.stringify({...live, width, screenshot: image}));
                }
            });
        }
        await cdp('Target.closeTarget', {targetId});
    } finally {
        socket?.close(); browser.kill(); await delay(500);
        try { rmSync(work, {recursive: true, force: true, maxRetries: 10, retryDelay: 100}); } catch {}
    }
});
