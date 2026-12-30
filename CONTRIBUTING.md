# Contributing

Duo is at an early stage, so please open an issue before you build something large. [ROADMAP.md](ROADMAP.md) shows what comes next.

## Set up

You need PHP 8.3 or newer (with `intl` and `pdo_sqlite`), Composer, and Node 22 or newer.

```bash
composer install
npm install
npm run build
composer serve
```

The demo app is then at http://127.0.0.1:8000. It is a gallery of every component, plus four example screens and two panels, at `/admin` and `/staff`. Sign in as `ada@example.com` with the password in [the seeder](workbench/database/seeders/DatabaseSeeder.php). Add `?theme=dark`, `?dir=rtl` or `?color=%23146c2e` to any page. `npm run dev` rebuilds the CSS and JavaScript when you save; run `composer build` to copy them into the demo app.

## Checks

| Command | Checks |
|---|---|
| `composer check` | Code style, types and PHP tests |
| `composer format` | Fixes the code style |
| `npm run types` | TypeScript |
| `npm run test:browser` | Browser tests. First run `npx playwright install chromium`, `npm run build` and `composer build` |
| `npm run test:quick-start` | The whole way from a new Laravel app to a resource in a browser. It makes the app in a temporary folder. First run `npm run build` |
| `composer bench -- --check` | Whether tables are as fast as they should be, next to the same table in Filament. First run `composer install --working-dir=prototypes/benchmark` |
| `composer bench:million -- --check` | The same for a million records. Needs 500 MB of memory |
| `npm run test:screenshots` | Whether the gallery still looks the same. Add `-- --update-snapshots` before your change, and leave it out after |

CI runs all of them, so you can leave the browser tests to it. On a pull request it compares screenshots with those of `main`: if that check fails, the report shows the difference, which may be what you intended. It also runs the PHP tests on MySQL, MariaDB and PostgreSQL. To do that yourself, set `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD`. **The tests delete every table in that database**, so they refuse to run unless its name contains "test".

## Rules

- **Modules depend one way only.** [tests/Architecture/modules.php](tests/Architecture/modules.php) lists what each may use, and a test enforces it. [Why](docs/decisions/0001-modules.md).
- **A bug fix comes with a test** that fails without it.
- **A new component or setting** needs an entry in the gallery and in [docs](docs/README.md). Tests check both, and run every example in the docs.
- **New screens work with a keyboard and at phone width**, with no axe violations.
- **Write your own code.** Filament is a reference for what Duo should do, not a source to copy from.
- **Record decisions that are expensive to change** in [docs/decisions](docs/decisions/README.md).

By contributing, you agree that your work is released under the [MIT licence](LICENSE).

## Making a release

`dist/` isn't on `main`. It is committed only on the release tag, because apps install that tag directly. For version 0.1.0:

```bash
git switch --detach main
npm version 0.1.0 --no-git-tag-version
npm ci
npm run build
git add --force dist package.json package-lock.json
git commit -m "Release v0.1.0"
npm run check:release -- v0.1.0
git tag v0.1.0
git switch main
git push origin v0.1.0
```

CI repeats the last check on the tag. If it fails, fix it and release the next version: Composer may already have cached the tag.
