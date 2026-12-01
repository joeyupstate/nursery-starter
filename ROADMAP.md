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

## Phase 2: Theme foundation ✅

- [x] `nursery_base` theme generated from core starterkit
- [x] Design tokens (CSS custom properties): color, type, spacing, radius, shadows
- [x] Sass pipeline (`ddev npm run build` / `watch`), compiled CSS committed
- [x] `nc_palms` client sub-theme (tokens, fonts, logo only)
- [x] NC Palms branding: forest/clay/sand/bark palette (WCAG AA checked), Fraunces + Inter self-hosted
- [x] SDC site header (utility bar, branding, nav, CTA slot, accessible mobile toggle) and site footer
- [x] Full-width Layout Builder pages vs contained default pages
- [x] Placeholder logo, preview pages and main menu, `/style-test` page
- [x] Feedback round 1: header rebuilt (menu bar below logo; Free Quote + Call Us Now on the right)
- [ ] Further design feedback rounds

## Phase 3: Components (SDC)

- [x] Header and navigation (rebuilt per feedback), footer (basic)
- [x] Hero banner: SDC + "Hero" block type + full-width Layout Builder section, responsive WebP
- [ ] Image + text, call to action
- [x] Plant card + card slider (Palms We Grow on Home)
- [x] Google reviews band: Review content type (town, USDA zone), view, rotating big-quote review band SDCs; six mock reviews on Home
- [ ] Image gallery, contact form wrapper
- [ ] Building blocks: button, badge, section heading
- [ ] Style-guide page

## Phase 4: Plant catalog

- [x] Plant content type and taxonomies (category, container size); zone/sun/availability as lists; display order
- [x] Six NC Palms demo palms (needs photos)
- [x] Our Palms page (`/plants`): one row per palm with a size picker that swaps to a photo of that size (Plant photo media type)
- [x] Plant photos for every palm and size (3, 7 and 15 gallon)
- [x] Generic plant listings: `featured_plants` and `plant_showcase` views + **Plant list** block (style, category, heading); benefit icons are per-theme files
- [ ] Catalog View: keyword search and exposed filters
- [ ] Plant page display
- [x] Webform quote request (`quote_request`), shown as a card on the home page
- [ ] Quote request: fill in the plant from the plant page; point the notification at the business email in nursery_settings

## Phase 5: Demo site pages

- [x] About (family story, values), Installation (numbered steps, what's included), Gallery (Photo gallery block: Gallery photo media, filter tabs, lightbox, before/after), Contact (generic: details and hours from Business details, contact form, map)
- [ ] Home polish, Wholesale
- [ ] Real gallery photos and before/after pairs; real About story, hours, guarantee and delivery terms
- [x] Growing Guide (/growing-guide): **Plant care guide** block (pick a palm, see its care from the plant's care fields; links like #care-windmill-palm) above general tips: what grows where in NC, which size to buy, planting, watering and feeding, pruning, winter protection
- [ ] Link the "Proven Cold Hardy" benefit blurb ("See our guide page") to /growing-guide
- [x] `nursery_settings` module: phone, email, call/quote labels, quote link + header blocks (pulled forward)
- [x] `nursery_settings`: address, hours, social links + footer and contact page usage; Map block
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
| 2026-11-29 | Client theme per client (`nc_palms`) on shared `nursery_base` | Branding changes are isolated to tokens + fonts + logo |
| 2026-11-29 | Tokens as CSS custom properties; Sass only for authoring | Clients can be rebranded without recompiling the base theme |
| 2026-11-29 | Self-hosted fonts (Fraunces, Inter) | Performance and privacy (no Google Fonts requests) |
| 2026-11-29 | Business details in a small custom config module | Phone/quote link editable by the client; blocks read from it, so templates stay client-neutral |
| 2026-11-29 | Components = SDC + block type + template bridge | Editors fill fields in Layout Builder; markup lives once in the SDC; block template maps fields to props |
| 2026-11-29 | Build on core recipes (page type, editor role, responsive images) | Drupal 11.4 standard install is minimal; recipes are the core-supported way to add features |
