// Compiles resources/ into dist/.   npm run build   or   npm run dev   to rebuild on save.

import { cpSync, mkdirSync, readFileSync, rmSync } from 'node:fs';
import * as esbuild from 'esbuild';

const { version } = JSON.parse(readFileSync('package.json', 'utf8'));

const options = {
    entryPoints: ['resources/css/duo.css', 'resources/ts/duo.ts'],
    entryNames: '[name]',
    // Parts that only some components need, such as the calendar, are loaded when one is on the page.
    splitting: true,
    format: 'esm',
    chunkNames: 'parts/[name]-[hash]',
    assetNames: 'fonts/[name]-[hash]',
    loader: { '.woff2': 'file' },
    outdir: 'dist',
    bundle: true,
    minify: true,
    legalComments: 'none',
    // Safari 17.5, Chrome 125 and Firefox 125: the first with everything Duo relies on, such as light-dark() and popovers.
    target: ['safari17.5', 'chrome125', 'firefox125'],
    define: { DUO_VERSION: JSON.stringify(version) },
    logLevel: 'info',
};

rmSync('dist', { recursive: true, force: true });
mkdirSync('dist/fonts', { recursive: true });
cpSync('resources/fonts/OFL.txt', 'dist/fonts/OFL.txt');
cpSync('resources/css/tailwind.css', 'dist/tailwind.css');

if (process.argv.includes('--watch')) {
    await (await esbuild.context(options)).watch();
} else {
    await esbuild.build(options);
}
