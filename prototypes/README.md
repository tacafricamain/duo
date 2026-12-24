# Prototypes

Throwaway code that tests the four riskiest ideas in the [roadmap](../ROADMAP.md) before anything is built on them. None of it ships. Results: [docs/PROTOTYPE-FINDINGS.md](../docs/PROTOTYPE-FINDINGS.md).

Needs PHP 8.3 or newer with `pdo_sqlite`. From the project folder:

```bash
composer install
composer test
php -S localhost:8123 prototypes/server.php
```

Then open:

| Address | Shows |
|---|---|
| `http://localhost:8123` | The table as Duo draws it |
| `http://localhost:8123/by-hand` | The same table with a hand-written view |

Add `?as=staff` or `?as=viewer` to see fewer permissions, `?seed=188038` for another brand colour, or `?theme=dark`.

To run the comparison with Filament (about half a minute):

```bash
composer install --working-dir=prototypes/benchmark
composer bench
```

`php prototypes/compare-colors.php` compares the three ways of making a palette. Delete `prototypes/storage` to start over.
