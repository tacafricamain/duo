// Run by CI on release tags, after a fresh build:   npm run check:release -- v1.2.3
// Fails unless the tag matches package.json and dist/ is committed exactly as it builds.

import { execFileSync } from 'node:child_process';
import { readdirSync, readFileSync } from 'node:fs';

const git = (...args) => execFileSync('git', args, { encoding: 'utf8' });
const { version } = JSON.parse(readFileSync('package.json', 'utf8'));
const problems = [];

if (process.argv[2] !== `v${version}`) {
    problems.push(`The tag is ${process.argv[2]}, but package.json says ${version}.`);
}

const committed = git('ls-files', 'dist').split('\n').filter(Boolean).sort();
const built = readdirSync('dist', { recursive: true, withFileTypes: true })
    .filter((entry) => entry.isFile())
    .map((entry) => `${entry.parentPath}/${entry.name}`.replaceAll('\\', '/'))
    .sort();

if (committed.join() !== built.join()) {
    problems.push(`dist/ should hold ${built.join(', ')}, but the tag has ${committed.join(', ') || 'nothing'}.`);
}

if (git('diff', '--name-only', '--', 'dist')) {
    problems.push('dist/ is not what resources/ builds to. Run npm run build and commit it.');
}

console.log(problems.join('\n') || `v${version} is complete.`);
process.exitCode = problems.length ? 1 : 0;
