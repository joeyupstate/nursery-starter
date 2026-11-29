# Nursery Starter

A reusable Drupal 11 platform for palm nurseries, wholesale plant growers and
specialty tree nurseries. Each client gets an independent Drupal installation,
database, domain, branding and content, built from this shared foundation.

The first demonstration site is **NC Palms**, a fictional grower of
cold-hardy palms.

- **[Developer guide](docs/DEVELOPER-GUIDE.md)**: commands, admin paths, workflows, troubleshooting
- **[Roadmap](ROADMAP.md)**: project status, planned work and decisions log

## Stack

| Layer | Choice |
|---|---|
| CMS | Drupal 11 (`drupal/recommended-project`), traditional rendering |
| Local dev | DDEV (PHP 8.3, MariaDB 10.6, matching Pantheon) |
| Hosting | Pantheon sandbox for prototypes; production host chosen per client |
| Page building | Layout Builder |
| Forms / quotes | Webform |
| Front end | Custom theme, Single Directory Components, Sass, plain JavaScript |
| Admin theme | Claro |
| Provisioning | Drupal Recipes + configuration management |

## Requirements

- Docker Desktop
- DDEV 1.25 or later

You don't need PHP, Composer or Node on the host. Run everything through `ddev`.

## Local installation

```bash
git clone git@github-personal:joeyupstate/nursery-starter.git
cd nursery-starter
ddev start
ddev composer install
ddev drush site:install --existing-config -y
ddev drush user:password admin "choose-a-password"
ddev launch
```

The site is at https://nursery-starter.ddev.site.

## Day-to-day development

```bash
ddev drush cr                # clear caches
ddev drush cex -y            # export config after admin UI changes, then commit config/sync
ddev drush cim -y            # import config after pulling changes
ddev drush uli               # one-time admin login link
ddev composer require drupal/<module>
```

### Configuration workflow

1. Make changes in the admin UI.
2. Run `ddev drush cex -y`.
3. Review the diff in `config/sync/` and commit it.

## Repository layout

```
.ddev/                     DDEV project configuration (project-local only)
config/sync/               Exported Drupal configuration
recipes/                   Drupal Recipes (nursery_* recipes, planned)
web/modules/custom/        Custom modules (nursery_settings, planned)
web/themes/custom/         nursery_base (shared base theme) + nc_palms (client theme)
docs/                      Developer guide; deployment and provisioning guides (planned)
pantheon.yml               Pantheon platform settings
```

## Settings and secrets

`web/sites/default/settings.php` is committed and **never contains
credentials**. It includes the following files:

- `settings.pantheon.php` on Pantheon, which reads platform-injected
  environment variables
- `settings.ddev.php` locally, which DDEV generates (git-ignored)
- `settings.local.php`, if present, for machine-specific overrides
  (git-ignored)

Never commit database dumps, `.env` files or `settings.local.php`.
