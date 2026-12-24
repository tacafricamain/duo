# 4. Built assets exist only on release tags

*December 2026*

**Decision.** `dist/` is ignored on `main`. The release commit adds it, and only the tag points to that commit. CI rebuilds it on every tag and fails if the files differ or are missing.

**Why.** Apps must not need Node, and Composer installs exactly what is on the tag. On `main`, built files would cause a merge conflict in almost every pull request, and nobody can review them.

**What it costs.** Installing `dev-main` gives no assets until you build them. Releasing takes a few more steps, listed in [CONTRIBUTING.md](../../CONTRIBUTING.md#making-a-release).
