# Roadmap

Goal: a starter platform that produces a standard nursery client site in
10–20 hours.

## Phase 0: Environment and Drupal install ✅

- [x] Independent DDEV project `nursery-starter` in `~/Projects/nursery-starter`
- [x] Drupal 11 via `drupal/recommended-project`, Drush 13
- [x] Pantheon integration (`pantheon-systems/drupal-integrations`, `pantheon.yml`)
- [x] Credential-free `settings.php`; secrets and environment files git-ignored
- [x] Claro admin theme; config exported to `config/sync`
- [x] Git repo pushed to GitHub (personal account)

## Phase 1: Base configuration ✅

- [x] Contrib modules: pathauto, metatag (+ Open Graph), simple_sitemap, webform, layout_builder_restrictions
- [x] Media and Media Library (image, document, remote video); every image style outputs WebP
- [x] Responsive images (core `standard_responsive_images` recipe)
- [x] Basic page content type (core recipe), Layout Builder with per-page overrides
- [x] Content editor role (core recipe) + media and Layout Builder permissions
- [x] Verified a fresh `site:install --existing-config` reproduces config exactly
- [x] Developer guide: `docs/DEVELOPER-GUIDE.md`
- [ ] Layout Builder restrictions configured (after components exist, phase 3)

## Phase 2: Theme foundation

- [ ] `nursery_base` theme generated from core starterkit
- [ ] Design tokens (CSS custom properties): color, type, spacing, radius, shadows
- [ ] Sass pipeline (`ddev npm run build` / `watch`), with compiled CSS committed
- [ ] `nursery_client` sub-theme pattern (tokens + logo only)
- [ ] NC Palms branding: earthy, cold-hardy palms

## Phase 3: Components (SDC)

- [ ] Header and navigation, footer
- [ ] Hero banner, image + text, call to action
- [ ] Plant card, image gallery, contact form wrapper
- [ ] Building blocks: button, badge, section heading
- [ ] Style-guide page

## Phase 4: Plant catalog

- [ ] Plant content type and taxonomies (category, container size, USDA zone, sun)
- [ ] Catalog View: keyword search and exposed filters
- [ ] Plant page display
- [ ] Webform quote request, with the plant filled in from the plant page

## Phase 5: Demo site pages

- [ ] Home, About, Wholesale, Gallery, Contact
- [ ] `nursery_settings` module: phone, address, hours, socials (no hardcoding)
- [ ] NC Palms demo content

## Phase 6: Recipes and reusability

- [ ] Move the setup into `recipes/nursery_*`
- [ ] Prove it by installing a clean site from recipes only
- [ ] Evaluate splitting the theme and recipes into separate Composer packages

## Phase 7: QA

- [ ] Responsive testing
- [ ] Accessibility (WCAG 2.2 AA, axe/Lighthouse)
- [ ] Performance and SEO (Lighthouse, caching, image sizes)

## Phase 8: Deployment

- [ ] Pantheon site setup (personal account), dev/test/live workflow
- [ ] Deployment documentation

## Phase 9: Client provisioning

- [ ] Step-by-step guide for creating a new client site
- [ ] Time-boxed checklist (10–20 hour target)

## Decisions log

| Date | Decision | Why |
|---|---|---|
| 2026-11-29 | Project at `~/Projects`, not Desktop | Desktop is iCloud-synced; vendor/node_modules would thrash sync |
| 2026-11-29 | Pantheon hosting | Owner preference; MariaDB 10.6 / PHP 8.3 matched locally |
| 2026-11-29 | `drupal/recommended-project` + Pantheon integrations | Pantheon's upstream isn't on Packagist; this layout deploys the same way |
| 2026-11-29 | Layout Builder for pages | Core, flexible; will restrict available blocks to keep clients on-brand |
| 2026-11-29 | Webform for quote requests | Stores submissions, emails the nursery, fills in the plant from the URL |
| 2026-11-29 | Claro admin theme | Core, zero extra dependencies |
| 2026-11-29 | Pantheon **sandbox** for prototypes/demos; production host chosen per client | Sandboxes are free; live plans (~$40–50/mo/site) or a shared VPS decided when a client signs |
| 2026-11-29 | Core Navigation instead of admin_toolbar | Navigation is core's stable admin menu in 11.x; one less dependency |
| 2026-11-29 | Build on core recipes (page type, editor role, responsive images) | Drupal 11.4 standard install is minimal; recipes are the core-supported way to add features |
