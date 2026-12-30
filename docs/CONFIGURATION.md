# Configuration

Configuration root: `nowo_seo_kit` (alias `nowo_seo_kit`).

## Table of contents

- [Resolution order](#resolution-order)
- [Top-level keys](#top-level-keys)
- [Host extension points](#host-extension-points)
- [defaults](#defaults)
- [pages](#pages)
- [slug_routes](#slug_routes)
- [slugs](#slugs)
- [sitemap](#sitemap)
- [robots](#robots)
- [templates](#templates)
- [page_head](#page_head)
- [brand](#brand)
- [persistence](#persistence)
- [doctrine](#doctrine)
- [conflict_response](#conflict_response)
- [web_ui](#web_ui)
  - [Host layout and CSS stack](#host-layout-and-css-stack)
- [security](#security)
  - [Host access_control](#host-access_control)
- [Runtime settings (REQ-RUNTIME-004)](#runtime-settings-req-runtime-004)
  - [Served by the port (may come from the database)](#served-by-the-port-may-come-from-the-database)
  - [Every setting](#every-setting)
- [admin (deprecated)](#admin-deprecated)
- [Web servers](#web-servers)

## Resolution order

Later layers override earlier ones:

1. `defaults` — global site name, title template, Open Graph / Twitter / JSON-LD defaults
2. `slug_routes.<route>` — templates and path patterns for slug-based routes
3. `pages.<route>` — static route SEO (with optional `locales` overrides)
4. `slugs.<route>.<slug>` — per-slug overrides (including translated slugs and paths)
5. `#[Seo]` attribute on controller class or action
6. `SeoRuntime` — request-scoped overrides from PHP

## Top-level keys

| Key | Default | Description |
| --- | --- | --- |
| `enabled` | `true` | Master switch |
| `x_robots_tag.enabled` | `false` | Send the page's resolved robots value as an `X-Robots-Tag` response header on every main response (HTML, JSON, files); a response that already has the header keeps it. |
| `indexable` | `true` | When false (or a `SiteIndexabilityProviderInterface` returns false), robots disallow `/` and sitemap is empty/404. Page meta robots is forced to `noindex,nofollow` (overriding any `robots` set by defaults, pages, slugs or providers) unless it already contains `noindex`. |
| `default_locale` | `en` | Fallback locale |
| `locales` | `en, es, fr, de, it, pt, nl` | Locales for hreflang and sitemap |
| `brand` | `auto` | Read the site name (and, opt-in, the logo) from a `nowo-tech/brand-contracts` brand provider (see [brand](#brand)). |
| `base_url` | `null` | Absolute origin when Request host unavailable (CLI, tests). Also switches on `AbsoluteUrlBuilder` and the PageHead pipeline (see [page_head](#page_head)); set it whenever `persistence` / `web_ui` are enabled (see [persistence](#persistence)). With `brand.images`, a `base_url` that has a path drops the brand image (fail closed, audit IW-I6); without `base_url` the brand og:image follows the request host like the canonical URL, so configure `framework.trusted_hosts` (IW-I5). |

## Host extension points

| Tag / interface | Purpose |
| --- | --- |
| `nowo_seo_kit.defaults_provider` (`SeoDefaultsProviderInterface`) | Merge DB-driven site defaults (name, verification, OG image, organization JSON-LD) |
| `nowo_seo_kit.indexability_provider` (`SiteIndexabilityProviderInterface`) | Site-wide indexability master switch |
| `nowo_seo_kit.sitemap_url_provider` (`SitemapEntryProviderInterface` since 1.24.0; deprecated `SitemapUrlProviderInterface`) | CMS / blog absolute URLs (optional `xhtml:link` alternates) |
| `nowo_seo_kit.audit_subject_provider` (`SeoAuditSubjectProviderInterface`) | Subjects for `nowo:seo:audit` |
| `nowo_seo_kit.geo_robots_groups_provider` (`GeoRobotsGroupsProviderInterface`) | Extra robots.txt User-agent groups (omitted when not indexable). [`GenerativeSeoKitBundle`](https://github.com/nowo-tech/GenerativeSeoKitBundle) implements this tag. |

Runtime overrides may set `title_final`, `alternates`, and `json_ld.json` (pre-encoded safe JSON-LD).

`templates.head_includes_title` (default `true`): set `false` when the host layout owns the `<title>` block.

## defaults

| Key | Default | Description |
| --- | --- | --- |
| `site_name` | `''` | Appended via `title_template` |
| `title_separator` | ` \| ` | Between title and site name |
| `title_template` | `{title}{separator}{site_name}` | Final title format |
| `canonical_enabled` | `true` | Emit canonical link |
| `hreflang_enabled` | `true` | Emit alternate links |
| `x_default_hreflang` | `true` | Add `x-default` hreflang |
| `verification.google` | `null` | Google Search Console meta content |
| `verification.bing` | `null` | Bing Webmaster `msvalidate.01` content |

Nested `open_graph` (includes `image`, `image_width`, `image_height`, `image_alt`, `locale_alternates`), `twitter`, and `json_ld` blocks have sensible defaults (see `Configuration.php`).

## pages

Keyed by Symfony **route name**. Supports:

- `title`, `description`, `robots`, `canonical`, `keywords`, `author`
- `path` — public path for default locale (sitemap / hreflang)
- `controller` — optional controller for static route loader
- `in_sitemap`, `sitemap_priority`, `sitemap_changefreq` (pages / slugs whose `robots` contains `noindex`, or slugs with `noindex: true`, are never listed in the sitemap)
- `locales.<locale>` — per-locale title, description, path, etc.

Example:

```yaml
nowo_seo_kit:
    pages:
        app_home:
            title: Home
            description: Welcome
            path: /
            locales:
                es:
                    title: Inicio
                    path: /es
```

## slug_routes

General rules for routes with a slug parameter:

| Key | Default | Description |
| --- | --- | --- |
| `slug_parameter` | `slug` | Request attribute name |
| `title_template` | — | e.g. `{title} — Blog` |
| `description_template` | — | Description with placeholders |
| `path_pattern` | — | e.g. `/blog/{slug}` or `/{locale}/blog/{slug}` |
| `locales.<locale>.path_pattern` | — | Locale-specific pattern |

## slugs

Specific slug values under a route. **Keys keep hyphens** (e.g. `my-post`); they are not normalized to underscores.

When the request slug is a translated value (`locales.<locale>.slug`), the resolver maps it back to the canonical key for metadata, hreflang, and sitemap path building.

```yaml
slugs:
    app_blog_show:
        my-post:
            title: Custom title
            noindex: false
            in_sitemap: true
            locales:
                es:
                    title: Título
                    slug: mi-articulo
                    path: /es/blog/mi-articulo
```

## sitemap

| Key | Default |
| --- | --- |
| `enabled` | `true` |
| `path` | `/sitemap.xml` |
| `include_static_pages` | `true` |
| `include_configured_slugs` | `true` |

## robots

| Key | Default | Description |
| --- | --- | --- |
| `enabled` | `true` | |
| `path` | `/robots.txt` | |
| `user_agent` | `*` | Default group |
| `allow` | `['/']` | Default group |
| `disallow` | `[]` | Default group |
| `sitemap_link` | `true` | |
| `groups` | `[]` | Extra `{user_agent, allow, disallow}` blocks after the default group when indexable. Prefer [`nowo-tech/generative-seo-kit-bundle`](https://packagist.org/packages/nowo-tech/generative-seo-kit-bundle) (`GeoRobotsGroupsProviderInterface`) for AI crawlers; do not duplicate the same User-agent in YAML. |

## templates

| Key | Default |
| --- | --- |
| `head` | `@NowoSeoKitBundle/seo/head.html.twig` |
| `head_includes_title` | `true` |

Set `templates.head` to another logical Twig path to swap the head partial without a full-file vendor override. Full-file overrides under `templates/bundles/NowoSeoKitBundle/` (REQ-TWIG-001): [USAGE.md — Overriding templates](USAGE.md#overriding-templates-req-twig-001).

## page_head

Layered PageHead resolution for CMS hosts (`PageHeadResolver`, `PageHeadContext`, `ConfigPageHeadDefaultsProvider`).
**These services — and therefore every `page_head.*` key — are only registered when `base_url` is set**; without it the keys are accepted but have no effect.

| Key | Default | Description |
| --- | --- | --- |
| `open_graph_regions` | `{es: ES, ca: ES, en: GB, pt: PT, fr: FR, it: IT}` | Map locale → region used to build `og:locale` (`<locale>_<REGION>`). Locales missing from the map fall back to the upper-cased locale (`de` → `de_DE`). Setting the key replaces the whole map. |

```yaml
nowo_seo_kit:
    base_url: 'https://example.com'
    page_head:
        open_graph_regions:
            en: US
            es: MX
            de: AT
```

## brand

Spec 220 S6: read the site name (and, opt-in, the logo) from a `nowo-tech/brand-contracts`
`Nowo\Brand\Contract\BrandProviderInterface` service when the application has one. The consumer is registered only
with `mode: auto` and the package installed; without a provider service it reads nothing and every output stays the
configuration. A provider that throws is logged as a warning and the configuration applies.

| Key | Default | Description |
| --- | --- | --- |
| `mode` | `auto` | `auto`: use the brand provider when one exists. `off`: ignore it. `brand: auto` / `brand: off` is accepted as a shorthand. |
| `images` | `false` | Also use the brand logo as the fallback `og:image` / `twitter:image` (slot `logo_light`, then `mark`, with its width and height) and as the JSON-LD Organization `logo` (`mark`, then `logo_light`). PNG, JPEG and WebP only, never SVG or ICO. |

What the brand fills, always only where nothing is configured:

| Output | From the brand | Configuration that wins |
| --- | --- | --- |
| `defaults.site_name` (title suffix, `{site_name}` placeholder, `og:site_name`) | `name` | `defaults.site_name`, a `SeoDefaultsProviderInterface` `site_name` |
| `og:site_name` | `name` (through `site_name`) | `defaults.open_graph.site_name` and the per-layer `open_graph.site_name` |
| JSON-LD Organization `name` | `name` | `defaults.json_ld.organization.name` (no Organization is added when none is configured) |
| `og:image`, `og:image:width` / `:height`, `twitter:image` (`images: true`) | `logo_light` → `mark` | `og_image` / `open_graph.image` of any layer, `open_graph.image_width` / `_height`, `twitter.image` |
| JSON-LD Organization `logo` (`images: true`) | `mark` → `logo_light` | `defaults.json_ld.organization.logo` |
| PageHead `siteName`, default `title`, `ogImage` (`base_url` set) | `name`, `logo_light` → `mark` | the same `defaults` keys |

Image URLs: an `https://` asset URL is kept; a root-relative one is prefixed with `base_url` (else the request's
scheme and host). The result must be a plain absolute http(s) URL without quotes, angle brackets or spaces, and the
origin must have no path, query or credentials; otherwise no brand image is used.

```yaml
nowo_seo_kit:
    base_url: 'https://example.com'
    brand:
        images: true   # opt-in: brand logo as fallback og:image and Organization logo
```

## persistence

Opt-in Doctrine site settings (requires `doctrine/orm` + `doctrine/doctrine-bundle`).

| Key | Default | Description |
| --- | --- | --- |
| `enabled` | `false` | Register entities, repositories, `SeoSiteConfigProvider`, `DoctrineSeoDefaultsProvider` |
| `fallback_robots` | `index, follow` | Used when DB row missing |
| `fallback_site_name` | `''` | Used when DB row missing |
| `fallback_contact_email` | `''` | Used when DB row missing |
| `register_audit_command` | `true` | Register `nowo:seo:audit` |

Tables: `nowo_seo_site_settings`, `nowo_seo_site_settings_translation`, `nowo_seo_surface`.

**Set `base_url` together with persistence (and admin).** Without it:

- the PageHead pipeline (`PageHeadResolver` / `PageHeadContext` / `AbsoluteUrlBuilder`) that CMS hosts use to render persisted surface overrides (canonical, hreflang, Open Graph URLs) is not registered;
- `OriginUrlGuard` has no origin, so admin/API canonical overrides are only accepted as site-relative paths (`/path`) — absolute URLs, even on your own host, are rejected.

## doctrine

| Key | Default | Description |
| --- | --- | --- |
| `table_name_prefix` | `nowo_seo_` | Replaces the `nowo_seo_` part of every SeoKit table and named unique constraint (REQ-ORM-002). One or more letters, digits and underscores. `seo_` gives `seo_site_settings`, `seo_site_settings_translation`, `seo_surface`, `uniq_seo_surface_key_locale`; the Doctrine-generated `IDX_*` / `FK_*` names follow the new table names. |
| `entity_manager` | `null` | Since 1.23.0. Entity manager that maps the SeoKit entities (e.g. a dedicated manager in a DDD host). The entities are mapped there only (also removed from a manager with `auto_mapping`), and the repositories resolve it through `ManagerRegistry::getManagerForClass()`, so their writes and the reset after a failed flush stay on that manager; host managers are never touched. The host's default manager stays the default (and the autowired `EntityManagerInterface`) even when `default_entity_manager` is not set. The host must declare the manager under `doctrine.orm.entity_managers` (with its own connection): the build fails when it does not, a mistyped name included, instead of creating that manager on the default connection. `null` maps the entities on the default manager; since 1.24.0 the bundle then writes through its private manager (see `private_entity_manager`). |
| `private_entity_manager` | `true` | Since 1.24.0 (REQ-ARCH-001 rule 6), used when `entity_manager` is `null`. The repositories (admin, JSON API, `SeoSurfaceStoreInterface`, `SeoSurfaceManagerInterface`, site settings) write through a **private** entity manager created on the connection, configuration (mapping, metadata cache, proxies) and event manager of the manager that maps the SeoKit entities, so a SeoKit flush never commits an application change and a failed one closes only the private manager (it is created again on the next call); no application manager is ever flushed, cleared, closed or reset. The SQL filters enabled on that manager are mirrored with their parameters on every call; a filter whose parameters changed is re-created, and a filter the source disabled is disabled. The private manager is dropped at every unit-of-work boundary (main request start and `kernel.terminate`, Messenger message received / handled / failed, outermost console command start and terminate, `kernel.reset`). With doctrine/dbal 4 a middleware on that connection reports rolled-back transactions and savepoints: the private manager is then replaced before its next use, so a save repeated after a rollback is written again; a private manager that still has scheduled inserts, updates or deletes is kept until they are flushed or the next boundary. With DBAL 3 there is no rollback detection: after rolling back a transaction that included a SeoKit write, reload before saving the same values again. `false` (**deprecated**, removed in 2.0) restores the pre-1.24 behaviour: the writes flush, and a failed one resets, the default manager. Ignored when `entity_manager` is set. |
| `table_prefix` | `''` | Prepended to every SeoKit table and named unique constraint **after** `table_name_prefix` is applied (REQ-ORM-002). Letters, digits and underscores only. Empty keeps the names. |

Both match `/^[a-z][a-z0-9_]*\z/` (`table_prefix` may be empty) and together may not exceed 26 characters, so every generated name stays within 63 characters; both are checked when the container is built, and `%env()%` is **not supported** for either option (the table names are part of the schema, and every published table-name parameter must come from a validated literal): the container build fails. Both are applied by a `loadClassMetadata` listener that only touches `Nowo\SeoKitBundle\Entity\*` and is registered only when persistence is enabled and an option differs from its default.

```yaml
nowo_seo_kit:
    persistence:
        enabled: true
    doctrine:
        table_name_prefix: seo_   # seo_site_settings, seo_site_settings_translation, seo_surface
        # table_prefix: 'app_'    # then app_seo_site_settings, app_seo_site_settings_translation, app_seo_surface
```

Changing either option renames the tables: run the rename statements from [UPGRADING](UPGRADING.md#to-1220) (or
generate a migration and turn the drop/create into renames) before deploying.

## conflict_response

Since 1.25 (REQ-RUNTIME-003 rule 6). Answer of a lock conflict (deadlock, lock wait timeout, serialization failure) on
the bundle's routes, with persistence enabled. See [CONCURRENCY.md](CONCURRENCY.md).

| Key | Default | Description |
| --- | --- | --- |
| `status` | `null` | `409` (`CONFLICT_001` / `CONFLICT_002` in `X-Conflict-Code`) or `503`. `null` follows nowo-tech/transaction-doctrine's `conflict_response` when its bundle is registered, else 409. |
| `retry_after` | `null` | `Retry-After` seconds of a `CONFLICT_001` answer (`CONFLICT_002` never has one). `null` follows transaction-doctrine, else 1. |
| `commit_tracking` | `bundle` | `bundle`: transaction-doctrine's commit-tracking middleware on the connection of the manager that holds the SeoKit entities only (the host's other connections are never wrapped), or transaction-doctrine's own ledger when its `commit_detection` is on; it tells `CONFLICT_002` (part of the request committed) from `CONFLICT_001`. `off`: no middleware. |

Typed JSON-LD helpers live under `Nowo\SeoKitBundle\Model\StructuredData\` (see [USAGE.md](USAGE.md) / factory `SiteStructuredDataFactory`).

## web_ui

Admin UI (site settings, surfaces list + edit) and the JSON pencil API, on the **UiKit page contract** (REQ-UI-001 /
REQ-UI-003). Requires `persistence.enabled: true` (and, in practice, `base_url` — see [persistence](#persistence)),
`nowo-tech/ui-kit-bundle` and `nowo-tech/form-kit-bundle` (both required by the package; register their bundles), and
Symfony Security unless `security.allow_unauthenticated` is true. Import the routes with `type: nowo_seo_kit_admin`;
only that loader honours the toggles below (the legacy `@NowoSeoKitBundle/Resources/config/routes_admin.yaml` file is
deprecated and ignores them).

| Key | Default | Description |
| --- | --- | --- |
| `enabled` | `false` | Register the admin pages and the API (routes, controllers, forms, access checker) |
| `settings` | `true` | Register the site settings page |
| `surfaces` | `true` | Register the surfaces list + edit pages |
| `path_prefix` | `null` | URL prefix of the admin pages: `<prefix>/settings`, `<prefix>/surfaces`, `<prefix>/surfaces/{locale}/edit/{surfaceKey}`. `null` keeps the 1.x paths `/settings/seo` and `/admin/seo/surfaces…` (the 2.0 default will be `/admin/seo`). Must start with `/`, URL path segments only, no `.` / `..` segment. Do not also import the deprecated `routes_admin.yaml`: it re-registers the 1.x paths under the same route names. The API stays under `/_nowo/seo/surfaces`. |
| `layout_template` | `null` | Layout the page scaffolds extend. `null` = the UiKit admin layout (`nowo_ui_kit.layouts.admin`). Set it to **your project layout** (or a one-file bridge) when it renders the UiKit canonical blocks; see [Host layout and CSS stack](#host-layout-and-css-stack). |
| `templates.settings` | `@NowoSeoKitBundle/admin/settings.html.twig` | Per-page override (extend the bundle page, override a data block — [TEMPLATES.md](TEMPLATES.md#per-page-overrides)) |
| `templates.surfaces_index` | `@NowoSeoKitBundle/admin/surfaces_index.html.twig` | idem |
| `templates.surfaces_form` | `@NowoSeoKitBundle/admin/surfaces_form.html.twig` | idem |
| `form_themes` | `['@NowoUiKit/form/nowo_ui_layout.html.twig']` | Form themes applied to the admin forms (the UiKit form layout reads the theme slots, so it follows `nowo_ui_kit.css_framework`) |
| `api_enabled` | `true` | `GET/POST /_nowo/seo/surfaces/{key}/{locale}`. `POST` only accepts a JSON object with `Content-Type: application/json` (415 otherwise). Locales that are not enabled and keys longer than 180 characters answer 404. |
| `api_csrf_protection` | `true` | `POST` also requires an `X-CSRF-Token` header (token id `nowo_seo_kit_surface_api`, returned as `csrf_token` by `GET`); missing/invalid token or no CSRF manager → 403. Set `false` only behind a Bearer / API-token firewall without session cookies (a production setup, so it is not tied to `kernel.debug`; `POST` still requires `Content-Type: application/json`, which a cross-site form cannot send without a CORS preflight). Literal boolean only. |

The container refuses to compile with `web_ui.enabled` when form CSRF is off or missing (`CsrfProtectionPass`) and,
unless `security.allow_unauthenticated` is true, without SecurityBundle (`WebUiSecurityPass`).

### Host layout and CSS stack

The pages extend the UiKit scaffolds (`@NowoUiKit/page/form.html.twig`, `@NowoUiKit/page/list.html.twig`); chrome,
CSS framework, icons, row-action display and design tokens come from **UiKit**, configured once for every Nowo bundle:

```yaml
# config/packages/nowo_ui_kit.yaml — once per application
nowo_ui_kit:
    css_framework: bootstrap5     # bootstrap (= bootstrap5) | bootstrap4 | tailwind | foundation | tabler | custom | none
    icon_set: bootstrap-icons
    row_actions_display: icon     # icon | text | icon_text
    layouts:
        admin: 'admin/layout.html.twig'   # your layout or a one-file bridge (default @NowoUiKit/layout/admin.html.twig)
```

| Host stack | `nowo_ui_kit.css_framework` | Notes |
| --- | --- | --- |
| Bootstrap 5 (or Tabler) | `bootstrap5` / `tabler` | Theme slots add Bootstrap classes (`btn btn-primary`, `table`, `form-control`); load Bootstrap in your layout |
| Tailwind | `tailwind` | Theme slots add Tailwind utilities; include the UiKit templates in your Tailwind `content` globs |
| Foundation | `foundation` | Foundation classes through the slots |
| Own styles | `custom` | Only the semantic `nowo-ui-*` classes; style them (or remap the `--nowo-ui-*` tokens) in your CSS |

Use `nowo_seo_kit.web_ui.layout_template` only when the SEO pages need a different layout than the rest of your
admin. A layout must render the UiKit canonical blocks (`nowo_ui_document_title`, `nowo_ui_head`, `nowo_ui_styles`,
`nowo_ui_page_header`, `nowo_ui_flashes`, `nowo_ui_content`, `nowo_ui_modals`, `nowo_ui_scripts`); a project layout
with other block names takes a one-file bridge:

```twig
{# templates/admin/seo_bridge.html.twig #}
{% extends 'base.html.twig' %}

{% block title %}{% block nowo_ui_document_title %}{% endblock %}{% endblock %}

{% block stylesheets %}
    {{ parent() }}
    <link rel="stylesheet" href="{{ asset('css/nowo-ui.css', 'nowo_ui_kit') }}">
    {% block nowo_ui_head %}{% endblock %}
    {% block nowo_ui_styles %}{% endblock %}
{% endblock %}

{% block body %}
    {% block nowo_ui_page_header %}{% endblock %}
    {% block nowo_ui_flashes %}{{ include(nowo_ui_partial('flashes')) }}{% endblock %}
    {% block nowo_ui_content %}{% endblock %}
    {% block nowo_ui_modals %}{% endblock %}
{% endblock %}

{% block javascripts %}
    {{ parent() }}
    {% block nowo_ui_scripts %}{{ include(nowo_ui_partial('scripts')) }}{% endblock %}
{% endblock %}
```

The bundle ships no CSS and no JavaScript of its own: the stylesheet and the runtimes (`nowo-ui-tabs.js` for the
locale tabs, …) come from the UiKit asset package `nowo_ui_kit` (`assets:install`). The pages have no modals and no
delete action (an empty override form clears the stored row), so no confirm dialog is involved.

## security

Access to the admin pages and the JSON API (REQ-UI-002). Every action goes through
`Nowo\SeoKitBundle\Security\SeoKitAccessCheckerInterface`; a refusal is an `AccessDeniedException` (anonymous users
reach the firewall entry point, authenticated users get 403).

| Key | Default | Description |
| --- | --- | --- |
| `access_roles` | `['ROLE_ADMIN']` | The user needs **at least one** of these roles (default checker `ConfigurableSeoKitAccessChecker`). `PUBLIC_ACCESS` / `IS_AUTHENTICATED_ANONYMOUSLY` / blank entries and `%env()%` placeholders are rejected. `IS_AUTHENTICATED*` / `ROLE_USER` are accepted but open the admin to **every logged-in user** ([SECURITY.md](SECURITY.md#roles-that-open-the-admin-to-every-account)). An empty list is refused while `web_ui.enabled` unless `access_checker` is set (the default checker would deny everybody: fail closed). |
| `access_checker` | `null` | Service id implementing `SeoKitAccessCheckerInterface` (teams, voters, …). The interface is aliased to it. |
| `allow_unauthenticated` | `false` | **DEV / DEMO only.** The admin UI and the API become public (`AllowAllSeoKitAccessChecker`) and SecurityBundle is not required. The container refuses to compile with `true` unless `kernel.debug` is true, and always in the `prod` environment (`WebUiSecurityPass`). Literal boolean only: an `%env()%` placeholder is refused (as for `web_ui.enabled` and `web_ui.api_csrf_protection`). |

```yaml
nowo_seo_kit:
    persistence:
        enabled: true
    web_ui:
        enabled: true
        path_prefix: /admin/seo
    security:
        access_roles: [ROLE_ADMIN, ROLE_SEO]
        # access_checker: App\Security\SeoAccessChecker
        allow_unauthenticated: false
```

### Host access_control

Keep the firewall in front of the admin paths too (defense in depth):

```yaml
# config/packages/security.yaml (host application)
security:
    access_control:
        - { path: ^/admin/seo, roles: ROLE_ADMIN }       # web_ui.path_prefix (1.x paths: ^/settings/seo and ^/admin/seo/surfaces)
        - { path: ^/_nowo/seo/, roles: ROLE_ADMIN }      # JSON pencil API
```

## Runtime settings (REQ-RUNTIME-004)

Since 1.26 the document title template is served by one port,
`Nowo\SeoKitBundle\Settings\SeoKitConfigProviderInterface::current(): SeoKitConfig`. `SeoMetadataResolver` asks it on
every resolution, never when the container is built, so a value saved in the database applies to the next request
without a cache clear or a worker restart (FrankenPHP worker mode, no kernel reset). `SeoKitConfig` validates every
value: a provider is never trusted. The same list is exposed in code as `SeoKitSettings::SETTINGS` / `settings()`, and
`SeoKitSettings::runtimeKeys()` lists the keys the port serves; a test keeps the table below in step with the
configuration tree (every key is listed).

`runtime_settings.source` (env-only, default `config`) selects the default provider: `config` overrides nothing (the
1.25 behaviour), `instance_settings` serves the `seo_kit` section of `nowo-tech/instance-settings-bundle` (`^1.25`).
The build fails when `instance_settings` is chosen and that bundle is absent. A host can also alias the port to its own
provider.

**Classification (REQ-RUNTIME-004 rule 6).** Only a plain display value is DB-capable. Everything that controls
indexing, robots, the canonical host or access is env-only, as is compile-time wiring. The other display values of the
`defaults` layer (site name, separator, Open Graph, Twitter, JSON-LD, verification) are already served by the existing
`SeoDefaultsProviderInterface` layer (the Doctrine site settings, a host provider, the brand), so they are not
duplicated in this port (class *provider*, owner question).

### Served by the port (may come from the database)

| Key | Type and range | Default | Secret | Env-only | An invalid value |
| --- | --- | --- | --- | --- | --- |
| `title_template` (configuration `defaults.title_template`) | string, at most 200 characters, `{title}` required, placeholders `{title}`, `{site_name}`, `{separator}` only | the configuration (`{title}{separator}{site_name}`) | no | no | no override |

The stored template replaces `defaults.title_template`; a `SeoDefaultsProviderInterface` that sets `title_template`
(for example the Doctrine site settings with `persistence.enabled`) still wins over it. Markup in a template is data:
the title is printed escaped in `<title>`, `og:title` and `twitter:title`.

### Every setting

`Class`: *display* (DB-capable), *wiring*, *security*, *limit* or *provider* (a display value the defaults provider
layer already serves). `Env-only` = read when the container is built, never from the database. The bundle owns no
secret and makes no outbound request.

| Key | Type | Default | Secret | Env-only | Class and why |
| --- | --- | --- | --- | --- | --- |
| `enabled` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `indexable` | bool | `true` | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `x_robots_tag.enabled` | bool | `false` | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `default_locale` | string | `en` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `locales` | list | `[]` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `base_url` | string | - | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `defaults.title` | string | - | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.description` | string | - | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.robots` | string | - | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `defaults.canonical` | string | - | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.keywords` | string | - | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.author` | string | - | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.site_name` | string | `""` | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.title_separator` | string | ` \| ` | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.title_template` | string | `{title}{separator}{site_name}` | no | **no** | display / business value (DB-capable) |
| `defaults.canonical_enabled` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `defaults.hreflang_enabled` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `defaults.x_default_hreflang` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `defaults.verification.google` | string | - | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.verification.bing` | string | - | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.open_graph.enabled` | bool | `true` | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.open_graph.type` | string | `website` | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.open_graph.image` | string | - | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.open_graph.image_width` | int | - | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.open_graph.image_height` | int | - | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.open_graph.image_alt` | string | - | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.open_graph.site_name` | string | - | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.open_graph.locale_alternates` | list | `[]` | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.twitter.enabled` | bool | `true` | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.twitter.card` | enum | `summary_large_image` | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.twitter.site` | string | - | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.twitter.creator` | string | - | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.twitter.image` | string | - | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.json_ld.enabled` | bool | `true` | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.json_ld.organization` | mixed | `[]` | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `defaults.json_ld.extra` | map | `[]` | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `pages.*.title` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.description` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.robots` | string | - | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `pages.*.canonical` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.keywords` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.author` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.path` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.controller` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.in_sitemap` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.sitemap_priority` | float | `0.8` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.sitemap_changefreq` | enum | `weekly` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.locales.*.title` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.locales.*.description` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.locales.*.robots` | string | - | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `pages.*.locales.*.canonical` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.locales.*.keywords` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.locales.*.path` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.locales.*.og_image` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.open_graph.enabled` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.open_graph.type` | string | `website` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.open_graph.image` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.open_graph.image_width` | int | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.open_graph.image_height` | int | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.open_graph.image_alt` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.open_graph.site_name` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.open_graph.locale_alternates` | list | `[]` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.twitter.enabled` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.twitter.card` | enum | `summary_large_image` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.twitter.site` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.twitter.creator` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `pages.*.twitter.image` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.slug_parameter` | string | `slug` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.title_template` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.description_template` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.path_pattern` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.in_sitemap` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.sitemap_priority` | float | `0.6` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.sitemap_changefreq` | enum | `weekly` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.locales.*.path_pattern` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.locales.*.title_template` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.locales.*.description_template` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.title` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.description` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.robots` | string | - | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `slug_routes.*.canonical` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.keywords` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.author` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.open_graph.enabled` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.open_graph.type` | string | `website` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.open_graph.image` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.open_graph.image_width` | int | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.open_graph.image_height` | int | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.open_graph.image_alt` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.open_graph.site_name` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.open_graph.locale_alternates` | list | `[]` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.twitter.enabled` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.twitter.card` | enum | `summary_large_image` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.twitter.site` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.twitter.creator` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slug_routes.*.twitter.image` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slugs.*.*.title` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slugs.*.*.description` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slugs.*.*.robots` | string | - | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `slugs.*.*.canonical` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slugs.*.*.keywords` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slugs.*.*.noindex` | bool | `false` | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `slugs.*.*.in_sitemap` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slugs.*.*.og_image` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slugs.*.*.locales.*.title` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slugs.*.*.locales.*.description` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slugs.*.*.locales.*.path` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `slugs.*.*.locales.*.slug` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `sitemap.enabled` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `sitemap.path` | string | `/sitemap.xml` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `sitemap.include_static_pages` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `sitemap.include_configured_slugs` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `robots.enabled` | bool | `true` | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `robots.path` | string | `/robots.txt` | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `robots.user_agent` | string | `*` | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `robots.allow` | list | `["/"]` | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `robots.disallow` | list | `[]` | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `robots.groups.*.user_agent` | string | - | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `robots.groups.*.allow` | list | `[]` | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `robots.groups.*.disallow` | list | `[]` | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `robots.sitemap_link` | bool | `true` | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `templates.head` | string | `@NowoSeoKitBundle/seo/head.html.twig` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `templates.head_includes_title` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `page_head.open_graph_regions` | map | `{"es": "ES", "ca": "ES", "en": "GB", "pt": "PT", "fr": "FR", "it": "IT"}` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `brand.mode` | enum | `auto` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `brand.images` | bool | `false` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `persistence.enabled` | bool | `false` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `persistence.fallback_robots` | string | `index, follow` | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `persistence.fallback_contact_email` | string | `""` | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `persistence.fallback_site_name` | string | `""` | no | yes | display value already served by the existing defaults provider port (persistence, brand); not duplicated here (owner question) |
| `persistence.register_audit_command` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `doctrine.entity_manager` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `doctrine.private_entity_manager` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `doctrine.table_name_prefix` | string | `nowo_seo_` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `doctrine.table_prefix` | string | `""` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `conflict_response.status` | int | - | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `conflict_response.retry_after` | int | - | no | yes | resource limit / timeout / throttle |
| `conflict_response.commit_tracking` | enum | `bundle` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `web_ui.enabled` | bool | `false` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `web_ui.settings` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `web_ui.surfaces` | bool | `true` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `web_ui.path_prefix` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `web_ui.layout_template` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `web_ui.templates.settings` | string | `@NowoSeoKitBundle/admin/settings.html.twig` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `web_ui.templates.surfaces_index` | string | `@NowoSeoKitBundle/admin/surfaces_index.html.twig` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `web_ui.templates.surfaces_form` | string | `@NowoSeoKitBundle/admin/surfaces_form.html.twig` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `web_ui.form_themes` | list | `["@NowoUiKit/form/nowo_ui_layout.html.twig"]` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `web_ui.api_enabled` | bool | `true` | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `web_ui.api_csrf_protection` | bool | `true` | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `security.access_roles` | list | `["ROLE_ADMIN"]` | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `security.access_checker` | string | - | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `security.allow_unauthenticated` | bool | `false` | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `admin.enabled` | bool | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `admin.settings` | bool | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `admin.surfaces` | bool | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `admin.role` | string | - | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `admin.settings_template` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `admin.surfaces_index_template` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `admin.surfaces_form_template` | string | - | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |
| `admin.api_enabled` | bool | - | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `admin.api_csrf_protection` | bool | - | no | yes | security control (indexing, robots, canonical host, who may edit) |
| `runtime_settings.source` | enum | `config` | no | yes | compile-time wiring: whether a service, listener, route, mapping or class exists, or which one |

## admin (deprecated)

The 1.x `admin` keys still work (each one maps onto its replacement) and trigger a deprecation. A legacy key and its
replacement set to **different** values is a configuration error; `admin.role` must be a literal role (no
`%env()%` placeholder). They are removed in 2.0 — see [UPGRADING.md](UPGRADING.md#to-1220).

| Deprecated key | Replacement |
| --- | --- |
| `admin.enabled` | `web_ui.enabled` |
| `admin.settings` | `web_ui.settings` |
| `admin.surfaces` | `web_ui.surfaces` |
| `admin.role` (scalar) | `security.access_roles` (list; `PUBLIC_ACCESS` is refused) |
| `admin.settings_template` | `web_ui.templates.settings` |
| `admin.surfaces_index_template` | `web_ui.templates.surfaces_index` |
| `admin.surfaces_form_template` | `web_ui.templates.surfaces_form` |
| `admin.api_enabled` | `web_ui.api_enabled` |
| `admin.api_csrf_protection` | `web_ui.api_csrf_protection` |

## Web servers

SEO routes are served by Symfony. See [SERVERS.md](SERVERS.md) for FrankenPHP, Nginx + php-fpm, and caching notes.
