// Compiles resources/ into dist/.   npm run build   or   npm run dev   to rebuild on save.

import { readFileSync } from 'node:fs';
import * as esbuild from 'esbuild';

const { version } = JSON.parse(readFileSync('package.json', 'utf8'));

const options = {
    entryPoints: ['resources/css/duo.css', 'resources/ts/duo.ts'],
    entryNames: '[name]',
    outdir: 'dist',
    bundle: true,
    minify: true,
    legalComments: 'none',
    // Safari 17.5, Chrome 123 and Firefox 125: the first with everything the design uses, such as light-dark().
    target: ['safari17.5', 'chrome123', 'firefox125'],
    define: { DUO_VERSION: JSON.stringify(version) },
    logLevel: 'info',
};

if (process.argv.includes('--watch')) {
    await (await esbuild.context(options)).watch();
} else {
    await esbuild.build(options);
}
