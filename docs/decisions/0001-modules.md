# 1. Modules depend one way only

*December 2026*

**Decision.** Duo is one package made of modules in `src/`. Each may only use the modules that [tests/Architecture/modules.php](../../tests/Architecture/modules.php) allows. A module can only allow modules listed above it, so there can be no circles.

**Why.** Forms, tables and actions have to work in any Livewire component without a panel. That stays true only if nothing below `Panels` knows about panels. It also keeps it possible to split the package later.

**Exceptions.** Forms, Infolists, Tables and Widgets don't use each other, except:

- **Tables use Forms.** A filter is a field, and so is an editable column. Tables would otherwise need their own copy of both.
- **Widgets use Tables and Forms.** Dashboards show tables and have filters.

**What it costs.** Sometimes the obvious import isn't allowed. Then move the shared part down to `Support` or `Schemas`, or let the lower module offer an interface that the higher one implements. Changing the list is the last resort, and the pull request should say why.
