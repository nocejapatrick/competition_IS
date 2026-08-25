#!/usr/bin/env node
// Minimal chromium-cli-alike REPL driver, built because chromium-cli isn't
// installed on this machine. Reads newline-delimited commands from stdin,
// drives one persistent Playwright page, prints one line of result per
// command. Screenshots land in ./screenshots/ next to this file (latest
// also written to screenshots/screenshot.png).

import { chromium } from 'playwright';
import { createInterface } from 'node:readline';
import { mkdirSync, copyFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const SKILL_DIR = dirname(fileURLToPath(import.meta.url));
const SHOTS_DIR = join(SKILL_DIR, 'screenshots');
mkdirSync(SHOTS_DIR, { recursive: true });

const consoleErrors = [];

const browser = await chromium.launch({ headless: true });
const context = await browser.newContext({ ignoreHTTPSErrors: true });
const page = await context.newPage();

page.on('console', (msg) => {
    if (msg.type() === 'error') consoleErrors.push(msg.text());
});
page.on('pageerror', (err) => consoleErrors.push(String(err)));

function log(line) {
    process.stdout.write(line + '\n');
}

async function handle(line) {
    const trimmed = line.trim();
    if (!trimmed || trimmed.startsWith('#')) return true;

    const sp = trimmed.indexOf(' ');
    const cmd = sp === -1 ? trimmed : trimmed.slice(0, sp);
    const rest = sp === -1 ? '' : trimmed.slice(sp + 1).trim();

    try {
        switch (cmd) {
            case 'nav': {
                await page.goto(rest, { waitUntil: 'domcontentloaded' });
                log(`ok: navigated to ${rest}`);
                break;
            }
            case 'wait-for': {
                const target = rest.startsWith('text=') ? rest : rest;
                await page.locator(target).first().waitFor({ state: 'visible', timeout: 15000 });
                log(`ok: visible: ${rest}`);
                break;
            }
            case 'click': {
                await page.locator(rest).first().click();
                log(`ok: clicked ${rest}`);
                break;
            }
            case 'fill': {
                const [selector, ...valueParts] = rest.split(' ');
                await page.locator(selector).first().fill(valueParts.join(' '));
                log(`ok: filled ${selector}`);
                break;
            }
            case 'press': {
                await page.keyboard.press(rest);
                log(`ok: pressed ${rest}`);
                break;
            }
            case 'set-cookie': {
                const [name, value] = rest.split(' ');
                const url = new URL(page.url());
                await context.addCookies([{ name, value, domain: url.hostname, path: '/' }]);
                log(`ok: cookie set ${name}`);
                break;
            }
            case 'screenshot': {
                const name = rest || `shot-${Date.now()}`;
                const path = join(SHOTS_DIR, `${name}.png`);
                await page.screenshot({ path, fullPage: true });
                copyFileSync(path, join(SHOTS_DIR, 'screenshot.png'));
                log(`ok: screenshot -> ${path}`);
                break;
            }
            case 'console': {
                if (rest === '--errors') {
                    if (consoleErrors.length === 0) {
                        log('ok: no console errors captured');
                    } else {
                        log(`errors (${consoleErrors.length}):`);
                        consoleErrors.forEach((e) => log('  ' + e));
                    }
                } else {
                    log('ok: unknown console subcommand, use --errors');
                }
                break;
            }
            case 'eval': {
                const result = await page.evaluate(rest);
                log('ok: ' + JSON.stringify(result));
                break;
            }
            case 'url': {
                log('ok: ' + page.url());
                break;
            }
            case 'quit':
            case 'exit': {
                return false;
            }
            default: {
                log(`error: unknown command "${cmd}"`);
            }
        }
    } catch (err) {
        log(`error: ${err.message.split('\n')[0]}`);
    }

    return true;
}

const rl = createInterface({ input: process.stdin, terminal: false });

for await (const line of rl) {
    const keepGoing = await handle(line);
    if (!keepGoing) break;
}

await browser.close();
