# 3. The palette is calculated in PHP

*December 2026*

**Decision.** PHP turns one brand colour into about 30 CSS variables, using OKLCH. We don't use CSS `color-mix()` for this.

**Why.** CSS can't check contrast. Across the 13 colours we tried, `color-mix()` gave 23 pairs that were too hard to read, such as white text on yellow. PHP darkens a colour only as far as it needs to, and gave none. [Measurements](../PROTOTYPE-FINDINGS.md#012-colours-from-one-seed).

**What it costs.** Changing the brand colour takes a request to the server. Single colours can still be overridden in CSS.
