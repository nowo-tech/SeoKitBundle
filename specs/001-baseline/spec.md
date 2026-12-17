# Feature Specification: SeoKitBundle baseline

**Feature Branch**: `001-baseline`  
**Created**: 2026-07-16  
**Status**: Active  
**Input**: Baseline specification for multilingual SEO kit (meta, hreflang, sitemap, robots, JSON-LD).

**Related docs**: [`docs/SPEC-DRIVEN-DEVELOPMENT.md`](../../docs/SPEC-DRIVEN-DEVELOPMENT.md), [`docs/CONFIGURATION.md`](../../docs/CONFIGURATION.md), [`docs/USAGE.md`](../../docs/USAGE.md)  
**Code inventory**: [`code-inventory.md`](code-inventory.md)

---

## Summary

**Package**: `nowo-tech/seo-kit-bundle`  
**Configuration root**: `nowo_seo_kit`

Symfony bundle providing hierarchical SEO configuration (defaults → slug_routes → pages → slugs → attribute → runtime), Twig head rendering, hreflang alternates, sitemap.xml and robots.txt endpoints compatible with FrankenPHP, php-fpm, and Nginx.

---

## User Scenarios & Testing

### User Story 1 — Render SEO head tags (Priority: P1)

As an integrator, I add `{{ nowo_seo_head() }}` to my base layout and get title, meta, Open Graph, Twitter, canonical, hreflang, and JSON-LD for the current request.

**Independent Test**: Configure `pages.app_home` and request `/` → head contains title and canonical.

**Acceptance Scenarios**:

1. **Given** `enabled: true` and page config, **When** resolver runs, **Then** merged metadata uses layer order with later layers winning.
2. **Given** `enabled: false` or no request, **When** resolver runs, **Then** empty/disabled metadata is returned.

---

### User Story 2 — Multilingual paths and hreflang (Priority: P1)

As an integrator, I define locale-specific paths under `pages` and translated slugs under `slugs` so hreflang and sitemap URLs match public URLs.

**Acceptance Scenarios**:

1. **Given** `pages.home.locales.es.path`, **When** building alternates, **Then** Spanish alternate uses `/es` path.
2. **Given** `slugs.blog.post.locales.es.slug`, **When** building slug path, **Then** translated slug replaces `{slug}` in pattern.

---

### User Story 3 — Sitemap and robots (Priority: P1)

As an integrator, I expose `/sitemap.xml` and `/robots.txt` via Symfony routes (no web-server special files required).

**Acceptance Scenarios**:

1. **Given** configured static pages and slugs, **When** sitemap is requested, **Then** XML lists absolute URLs per locale.
2. **Given** robots config, **When** robots.txt is requested, **Then** output includes Allow/Disallow and optional Sitemap line.
3. **Given** `robots.groups` or a `GeoRobotsGroupsProviderInterface` and `indexable: true`, **When** robots.txt is requested, **Then** extra User-agent blocks appear after the default group.
4. **Given** the site is not indexable, **When** robots.txt is requested, **Then** extra groups are omitted and `/` is disallowed.
5. **Given** [`nowo-tech/generative-seo-kit-bundle`](https://packagist.org/packages/nowo-tech/generative-seo-kit-bundle) is installed, **When** robots.txt is requested, **Then** that package’s crawler catalog is appended via `GeoRobotsGroupsProviderInterface` (this kit does not ship `/llms.txt`).

---

### User Story 4 — Runtime and attribute overrides (Priority: P2)

As a developer, I override SEO per request via `SeoRuntime` or `#[Seo]` on controllers.

**Acceptance Scenarios**:

1. **Given** runtime `set(['title' => 'X'])`, **When** head renders, **Then** runtime layer wins.
2. **Given** `#[Seo(noindex: true)]`, **When** resolver runs, **Then** robots is `noindex,nofollow`.

---

### User Story 5 — Typed JSON-LD nodes (Priority: P2)

As an integrator, I compose CSP-safe JSON-LD graphs with typed nodes (`OrganizationNode`, `LocalBusinessNode`, `PersonNode`, `FaqPageNode`, `BlogPostingNode`, …) instead of raw arrays.

**Acceptance Scenarios**:

1. **Given** a `LocalBusinessNode` with a real schema.org `@type`, **When** encoded via `StructuredDataGraph`, **Then** output is valid JSON-LD for that type.
2. **Given** hosts must not invent medical types, **When** documenting nodes, **Then** examples use real schema.org types only.

---

## Functional Requirements

| ID | Requirement |
| --- | --- |
| FR-SEO-001 | Configuration tree under `nowo_seo_kit` with defaults, pages, slug_routes, slugs, sitemap, robots, templates |
| FR-SEO-002 | `SeoMetadataResolver` merges layers in documented order |
| FR-SEO-003 | `SeoTemplateRenderer` replaces `{placeholder}` tokens |
| FR-SEO-004 | `SeoPathBuilder` builds absolute URLs, page paths, slug paths |
| FR-SEO-005 | `SitemapGenerator` and `RobotsTxtGenerator` produce standards-compliant output |
| FR-SEO-006 | Twig functions `nowo_seo_head()`, `nowo_seo_metadata()`, `nowo_seo_enabled()` |
| FR-SEO-007 | Routes for sitemap and robots; optional static route loader type `nowo_seo_kit` |
| FR-SEO-008 | Extra robots.txt User-agent groups via `nowo_seo_kit.robots.groups` and tagged `GeoRobotsGroupsProviderInterface`; omitted when the site is not indexable. Companion `nowo-tech/generative-seo-kit-bundle` implements the tag (GEO; not geolocation). |
| FR-SEO-009 | Typed JSON-LD nodes under `Model/StructuredData` (including `LocalBusinessNode`, `PersonNode`, `FaqPageNode`, `BlogPostingNode`) and `SiteStructuredDataFactory` |
| FR-SEO-010 | Optional PageHead pipeline (`PageHeadResolver`, SPI, `PageHeadContext`) for CMS hosts; `ConfigPageHeadDefaultsProvider` maps YAML `defaults` when `base_url` is set |
| FR-SEO-011 | Site settings social profiles accept the `none` sentinel (`SeoSiteConfig::NO_SOCIAL_PROFILES`, `hasNoSocialProfiles()`); `sameAs` uses `SeoSiteConfig::socialProfileUrls()` (http/https only), so the sentinel never reaches JSON-LD |
| FR-SEO-012 | The default `seo/head.html.twig` JSON-LD fallbacks (`jsonLd.document` / `jsonLd.graph`) encode with `JSON_HEX_TAG`, `JSON_HEX_AMP`, `JSON_HEX_APOS`, `JSON_HEX_QUOT` (same flags as `StructuredDataGraph::toJson()`); editor text cannot close the `<script>` block |
| FR-SEO-013 | Change events (1.22): `SeoChangeNotifier` dispatches id-only `SeoSiteSettingsChangedEvent` / `SeoSurfaceChangedEvent` after the flush (admin, JSON API, `SeoSurfaceManagerInterface::saveOrClear()`); no dispatcher, no-op |
| FR-SEO-014 | Framework-free ports (1.24, REQ-ARCH-001 rules 1 and 3): `SeoSurfaceManagerInterface`, `SeoSurfaceStoreInterface` with the plain `SeoSurfaceData`, `SeoUrlBuilderInterface` (replaces `SeoPathBuilderInterface`), `SitemapEntryProviderInterface` with the framework-free `SitemapContext` (replaces `SitemapUrlProviderInterface`); `SitemapContextFactory` is the only HTTP edge adapter |
| FR-SEO-015 | Private entity manager (1.24, REQ-ARCH-001 rule 6): without `doctrine.entity_manager`, `SeoKitEntityManager` + `SeoKitManagerRegistry` + `PrivateManagerRepositoryFactory` keep the SeoKit entities off the application's manager; `PrivateEntityManagerMiddleware` / `Driver` / `Connection` (attached by `PrivateEntityManagerPass` to that connection only) report rollbacks so a stale identity map is dropped; `EntityManagerOptionPass` fails the build when a configured manager does not exist or does not map the entities (1.23) |
| FR-SEO-016 | Worker boundaries (REQ-RUNTIME-002): `UnitOfWorkFrames` lets the boundary listener act only at the outermost request, Messenger message or console command |
| FR-SEO-017 | Brand bridge (spec 220 S6, 1.21): `SeoKitBrand` reads a `nowo-tech/brand-contracts` provider for the head tags when installed |
| FR-SEO-018 | Concurrency (1.25, REQ-RUNTIME-003): lock conflicts on the bundle's routes answer 409 (configurable 503) with `CONFLICT_001` + `Retry-After` or `CONFLICT_002` (`SeoKitConflictListener`, commit ledger scoped by `CommitTrackingPass`); the surface (key, locale) insert race is written to the stored row (`SeoSurfaceRepository::upsert()`); a duplicate settings translation is a domain 409 `SEO_KIT_DUPLICATE_KEY`; see docs/CONCURRENCY.md |
| FR-SEO-019 | Runtime settings (1.26, REQ-RUNTIME-004): `SeoKitConfigProviderInterface` serves the document title template; default `ConfiguredSeoKitConfigProvider` (bundle configuration), opt-in `runtime_settings.source: instance_settings` (`InstanceSettingsSeoKitConfigProvider`, section `seo_kit`); `SeoKitConfig` validates every value; asked on every resolution, never at container build; see docs/CONFIGURATION.md |
| FR-I18N-001 | Translation files with key parity across en, es, fr, de, it, pt, nl |

---

## Out of scope (baseline)

- Search Console / analytics integration
- Dynamic slug discovery from database (only configured slugs appear in sitemap)
- `/llms.txt`, citation index, and default AI crawler catalog (companion `nowo-tech/generative-seo-kit-bundle`)

---

## Success Criteria

- **SC-001**: **120/120** production files under `src/` mapped in [`code-inventory.md`](code-inventory.md) (audited 2026-11-16; `git ls-files src | wc -l`).
- **SC-002**: Configuration keys match `DependencyInjection/Configuration.php` and [`docs/CONFIGURATION.md`](../../docs/CONFIGURATION.md).
- **SC-003**: PHPUnit passes with the project coverage floor; PHPStan (including the FrankenPHP rulesets) and PHP-CS-Fixer report no errors.
- **SC-004**: Translation key parity across the 7 locales (FR-I18N-001).
- **SC-005**: The Symfony 8 demo boots (`make -C demo/symfony8 up`, demo healthcheck in `release-check-demos`).

---

## Validation

```bash
composer test              # PHPUnit
composer cs-check          # PHP-CS-Fixer (dry run)
composer phpstan           # PHPStan
make release-check         # full pre-release gate (Docker)
git ls-files src | wc -l   # must equal the inventory total (SC-001)
```
