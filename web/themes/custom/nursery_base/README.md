# Nursery Base

Shared base theme for Nursery Starter client sites. Generated from Drupal
core's starterkit, then extended with:

- **Design tokens**: `scss/tokens.scss`, CSS custom properties with neutral
  defaults. Client themes override these; components never hardcode brand
  values.
- **Single Directory Components**: `components/` (site-header, site-footer;
  more in phase 3).
- **Layout**: `scss/layout.scss`. Layout Builder pages render full-width
  sections; other pages render in a container.
- **Hooks**: `src/Hook/NurseryBaseHooks.php`.

Don't set this theme as the default. Create a client sub-theme instead (see
`../nc_palms`). Build CSS from the project root with `ddev npm run build`.

See `docs/DEVELOPER-GUIDE.md` (section 8, Theming) for details.
