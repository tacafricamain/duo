// The quick-start test: a new Laravel app, Duo installed in it, a resource made as the documentation says,
// and that used in a real browser. First run `npm run build` and `npx playwright install chromium`.
//
//   npm run test:quick-start            in a new folder below the temporary files, which is removed afterwards
//   npm run test:quick-start -- --keep  leaves it there, to look around
//
// It uses SQLite, or the database in DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD.
// THE TEST DELETES EVERY TABLE IN IT, so its name must have "test" in it.
// COMPOSER_PHAR is for a computer without the command "composer".

import { execFileSync } from 'node:child_process';
import { randomUUID } from 'node:crypto';
import { cpSync, existsSync, mkdtempSync, readdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const root = join(import.meta.dirname, '..');
const folder = mkdtempSync(join(tmpdir(), 'duo-quick-start-'));
const app = join(folder, 'acme');
const { COMPOSER_PHAR: phar } = process.env;
const settings = ['DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'].map((name) => [name, process.env[name] ?? '']);
const [db, database] = [settings[0][1] || 'sqlite', settings[3][1]];
// They go in .env, where they are in any app. Here they would win from what phpunit.xml says, and the tests would empty the database.
settings.forEach(([name]) => delete process.env[name]);
const password = randomUUID();

function run(command, args, options = {}) {
    console.log(`\n$ ${command} ${args.join(' ').replaceAll(password, '…')}`);
    return execFileSync(command, args, { cwd: app, stdio: 'inherit', ...options });
}

const php = (...args) => run('php', args);
const composer = (args, options) => (phar ? run('php', [phar, ...args], options) : run('composer', args, options));
const change = (file, from, to) => {
    const text = readFileSync(join(app, file), 'utf8').replaceAll('\r\n', '\n');
    if (!text.match(from)) throw new Error(`${file} has no ${from}.`);
    writeFileSync(join(app, file), text.replace(from, to));
};

if (!existsSync(join(root, 'dist'))) throw new Error('First run: npm run build');
if (db !== 'sqlite' && !database.includes('test')) throw new Error('This deletes every table in the database, so its name must have "test" in it.');

try {
    // Duo as it is in this folder, as if it were a release. With an index of its own, so that yours stays as it is.
    const git = (args) => execFileSync('git', args, { cwd: root, stdio: ['ignore', 'inherit', 'ignore'], env: { ...process.env, GIT_INDEX_FILE: join(folder, 'index') } });
    git(['read-tree', 'HEAD']);
    git(['add', '--all']);
    git(['checkout-index', '--all', `--prefix=${join(folder, 'duo').replaceAll('\\', '/')}/`]);
    cpSync(join(root, 'dist'), join(folder, 'duo/dist'), { recursive: true });

    composer(['create-project', 'laravel/laravel', app, '--no-interaction', '--no-progress', '--quiet'], { cwd: folder });

    if (db !== 'sqlite') {
        change('.env', /^DB_CONNECTION=.*(\n# DB_.*)*/m, settings.map((setting) => setting.join('=')).join('\n'));
    }

    // An app of somebody: clients, each with a doctor.
    php('artisan', 'make:model', 'Doctor', '--migration', '--factory', '--quiet');
    php('artisan', 'make:model', 'Client', '--migration', '--factory', '--quiet');
    const migration = (table) => `database/migrations/${readdirSync(join(app, 'database/migrations')).find((file) => file.includes(`create_${table}_table`))}`;
    const columns = (table, lines) => change(migration(table), /\$table->id\(\);/, ['$table->id();', ...lines].join('\n            '));
    columns('doctors', ["$table->string('name');"]);
    columns('clients', ["$table->foreignId('doctor_id')->nullable()->constrained();", "$table->string('name', 80);", "$table->string('email')->nullable()->unique();", "$table->boolean('is_active')->default(true);", '$table->softDeletes();']);
    change('app/Models/Client.php', /use HasFactory;/, 'use HasFactory, \\Illuminate\\Database\\Eloquent\\SoftDeletes;\n\n    protected function casts(): array\n    {\n        return [\'is_active\' => \'boolean\'];\n    }\n\n    public function doctor(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo\n    {\n        return $this->belongsTo(Doctor::class);\n    }');
    change('database/factories/DoctorFactory.php', /\/\/\n/, "'name' => 'Dr '.fake()->unique()->lastName(),\n");
    change('database/factories/ClientFactory.php', /\/\/\n/, "'name' => fake()->name(), 'email' => fake()->unique()->safeEmail(), 'doctor_id' => \\App\\Models\\Doctor::factory(), 'is_active' => true,\n");
    php('artisan', 'migrate:fresh', '--force');

    // What docs/installation.md says. Only the place where Composer finds Duo is another one.
    composer(['config', 'repositories.duo', JSON.stringify({ type: 'path', url: '../duo', options: { symlink: false, versions: { 'duo/duo': '0.0.999' } } })]);
    composer(['require', 'duo/duo:0.0.*', '--no-interaction', '--no-progress']);
    php('artisan', 'duo:install', '--no-interaction');
    php('artisan', 'make:duo-user', '--name=Ada Obi', '--email=ada@example.com', `--password=${password}`);
    php('artisan', 'make:duo-resource', 'Client', '--generate', '--no-interaction');

    // The test that the generator wrote, and the browser.
    php('artisan', 'test');
    php('artisan', 'duo:doctor');
    run(process.execPath, [join(root, 'node_modules/@playwright/test/cli.js'), 'test', '--config', 'tests/QuickStart/playwright.config.ts'], { cwd: root, env: { ...process.env, QUICK_START_APP: app, QUICK_START_PASSWORD: password } });
} finally {
    if (process.argv.includes('--keep')) console.log(`\nThe app is still in ${app}.`);
    else rmSync(folder, { recursive: true, force: true, maxRetries: 5, retryDelay: 500 });
}
