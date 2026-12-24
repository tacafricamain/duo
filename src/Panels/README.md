# Panels

Whole admin panels: address, menu, look, pages, signing in. Resources and tenants follow.

| Folder | Has |
|---|---|
| `Panel.php`, `Panel/` | What an app says about its panel, one trait per subject |
| `Pages/` | Pages, dashboards and clusters |
| `Navigation/` | The menu. The builder makes read-only links, and views only see those |
| `Auth/` | The screens for signing in, registering and the profile |
| `Http/`, `Routing/` | Routes without closures, and the checks before a page |
| `Discovery/` | Finds pages and widgets, and saves the list for a live site |
| `Commands/` | `duo:install`, `duo:doctor` and the `make:` commands |

How to use it: [docs/panels](../../docs/panels/panels.md). Which modules it may use: [tests/Architecture/modules.php](../../tests/Architecture/modules.php).
