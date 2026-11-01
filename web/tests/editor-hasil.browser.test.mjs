import {test} from 'node:test';
import assert from 'node:assert/strict';
import {spawn} from 'node:child_process';
import {existsSync, readFileSync, mkdtempSync, rmSync} from 'node:fs';
import path from 'node:path';
import {setTimeout as delay} from 'node:timers/promises';

// Real Chromium DOM, isolated profile, no npm dependencies and no application requests.
test('editor hasil — browser DOM', {timeout:60000}, async t => {
    const executable = process.env.CHROME_PATH || [
        'C:/Program Files/Google/Chrome/Application/chrome.exe',
        'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
        path.join(process.env.LOCALAPPDATA || '', 'Google/Chrome/Application/chrome.exe'),
    ].find(existsSync);
    assert.ok(executable, 'Set CHROME_PATH to an installed Chromium browser');
    assert.ok(process.env.TMPDIR, 'TMPDIR is required for an isolated scratch profile');
    const profile = mkdtempSync(path.join(process.env.TMPDIR, 'editor-hasil-test-'));
    const browser = spawn(executable, ['--headless=new','--no-first-run','--no-default-browser-check','--disable-extensions','--disable-background-networking','--remote-debugging-port=0',`--user-data-dir=${profile}`,'about:blank'], {stdio:'ignore'});
    let socket;
    try {
        const portFile = path.join(profile, 'DevToolsActivePort');
        for (let i=0; i<150 && !existsSync(portFile); i++) await delay(100);
        assert.ok(existsSync(portFile), 'Chromium debug endpoint started');
        const [port, endpoint] = readFileSync(portFile,'utf8').trim().split(/\r?\n/);
        socket = new WebSocket(`ws://127.0.0.1:${port}${endpoint}`);
        await new Promise((resolve,reject) => { socket.onopen=resolve; socket.onerror=reject; });
        let id=0;
        const pending = new Map();
        socket.onmessage = event => {
            const result = JSON.parse(event.data), task = pending.get(result.id);
            if (task) { pending.delete(result.id); result.error ? task.reject(new Error(result.error.message)) : task.resolve(result.result); }
        };
        const cdp = (method, params={}, sessionId) => new Promise((resolve,reject) => {
            pending.set(++id,{resolve,reject}); socket.send(JSON.stringify({id,method,params, ...(sessionId ? {sessionId} : {})}));
        });
        const {targetId} = await cdp('Target.createTarget',{url:'about:blank'});
        const {sessionId} = await cdp('Target.attachToTarget',{targetId,flatten:true});
        const source = readFileSync(new URL('../public/js/editor-hasil.js',import.meta.url),'utf8');
        const modelUrl = new URL('../public/js/editor-hasil-model.js',import.meta.url);
        const model = existsSync(modelUrl) ? readFileSync(modelUrl,'utf8') : '';
        const tests = readFileSync(new URL('./editor-hasil.browser.js',import.meta.url),'utf8');
        const result = await cdp('Runtime.evaluate',{expression:tests+`\nrunEditorHasilTests(${JSON.stringify(source)},${JSON.stringify(model)})`,returnByValue:true},sessionId);
        assert.equal(result.exceptionDetails, undefined, JSON.stringify(result.exceptionDetails));
        const report=result.result.value;
        assert.ok(report.total > 0, 'Browser assertions executed');
        for (const entry of report.results) await t.test(entry.name, () => assert.ok(entry.passed,entry.error));
        if (process.env.EDITOR_LIVE_URL) {
            await t.test('live Blade bootstrap — read-only', async () => {
                await cdp('Page.navigate',{url:process.env.EDITOR_LIVE_URL},sessionId);
                let state;
                for (let i=0; i<100; i++) {
                    state=await cdp('Runtime.evaluate',{expression:`(() => {
                        const fields=document.getElementById('form-fields');
                        return {ready:document.readyState==='complete' && !!fields && !fields.hidden,
                            css:[...document.styleSheets].some(sheet=>sheet.href?.includes('/css/editor-hasil.css')),
                            schema:!!globalThis.EditorHasilModel,
                            mode:document.getElementById('mode-editor')?.textContent,
                            details:fields?.querySelectorAll('details').length || 0,
                            jsonHidden:document.getElementById('raw-editor')?.hidden};
                    })()`,returnByValue:true},sessionId);
                    if(state.result.value.ready) break;
                    await delay(100);
                }
                const page=state.result.value;
                assert.ok(page.ready,JSON.stringify(page)); assert.ok(page.css,'Editor stylesheet loaded');
                assert.ok(page.schema,'Schema loaded before UI'); assert.ok(page.details>0,'Form panels rendered');
                assert.ok(page.jsonHidden,'Form mode is the default'); assert.equal(page.mode,'Editor JSON lanjutan');
                console.log('Live read-only editor:',JSON.stringify(page));
                for (const width of [390,1280]) {
                    await cdp('Emulation.setDeviceMetricsOverride',{width,height:900,deviceScaleFactor:1,mobile:false},sessionId);
                    const layout=await cdp('Runtime.evaluate',{expression:`({viewport:document.documentElement.clientWidth,content:document.documentElement.scrollWidth,hidden:getComputedStyle(document.getElementById('raw-editor')).display})`,returnByValue:true},sessionId);
                    assert.ok(layout.result.value.content<=layout.result.value.viewport,`No horizontal overflow at ${width}px: ${JSON.stringify(layout.result.value)}`);
                    assert.equal(layout.result.value.hidden,'none','Hidden JSON mode stays hidden with stylesheet loaded');
                }
            });
        }
        await cdp('Target.closeTarget',{targetId});
    } finally {
        socket?.close(); browser.kill();
        await delay(500);
        try { rmSync(profile,{recursive:true,force:true,maxRetries:10,retryDelay:100}); } catch { /* Browser cleanup may still hold profile locks. */ }
    }
});
