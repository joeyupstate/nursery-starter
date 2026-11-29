# NC Palms (client theme)

Sub-theme of `nursery_base` for the fictional NC Palms demo site.

A client theme should contain **only** brand-specific assets:

| File | Purpose |
|---|---|
| `scss/brand.scss` | Fonts (`@font-face`) and design token overrides. Most restyling happens here. |
| `fonts/` | Self-hosted WOFF2 files and their licenses |
| `logo.svg` | Site logo (currently a placeholder) |

Markup, components and layout belong in `nursery_base`, so every client
benefits from improvements.

Build CSS from the project root: `ddev npm run build` (or `ddev npm run watch`).

## Fonts

- Fraunces (headings), variable weight, Latin subset. SIL OFL 1.1.
- Inter (body), variable weight, normal and italic, Latin subset. SIL OFL 1.1.

Source: Fontsource packages `@fontsource-variable/fraunces` and
`@fontsource-variable/inter`.
