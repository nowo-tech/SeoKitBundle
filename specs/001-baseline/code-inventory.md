# Code inventory — baseline traceability

**Baseline spec**: [`spec.md`](spec.md)  
**Package**: `nowo-tech/seo-kit-bundle`  
**Last audited**: 2026-12-17 (1.26 runtime settings provider port; 2026-11-16: 1.22 change events, 1.23-1.24 private entity manager and framework-free ports; 2026-10-30 admin UI on the UiKit page contract)

Every production artifact under `src/` is listed below.

## PHP classes (`src/**/*.php`)

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `SeoKitBundle.php` | Bundle entry | FR-SEO-007 |
| `Attribute/Seo.php` | Controller attribute overrides | FR-SEO-002 |
| `Command/SeoAuditCommand.php` | `nowo:seo:audit` | FR-SEO-001 |
| `Controller/SeoKitController.php` | Sitemap / robots endpoints | FR-SEO-005 |
| `Controller/Admin/SeoSiteSettingsController.php` | Optional SEO admin settings | FR-SEO-001 |
| `Controller/Admin/SeoSurfaceController.php` | Optional surface CRUD | FR-SEO-001 |
| `Controller/Admin/SeoKitAdminAccessTrait.php` | Single access gate of the admin and API actions (REQ-UI-002) | FR-SEO-001 |
| `Controller/Api/SeoSurfaceApiController.php` | Pencil JSON API | FR-SEO-001 |
| `DependencyInjection/Configuration.php` | Config tree (`robots.groups`, PageHead, persistence, admin) | FR-SEO-001, FR-SEO-008, FR-SEO-010 |
| `DependencyInjection/SeoKitExtension.php` | DI extension | FR-SEO-001 |
| `DependencyInjection/Compiler/TwigPathsPass.php` | Twig namespace paths | FR-SEO-006 |
| `DependencyInjection/Compiler/CsrfProtectionPass.php` | Fail closed without form CSRF while `web_ui.enabled` (REQ-SEC-005) | FR-SEO-001 |
| `DependencyInjection/Compiler/WebUiSecurityPass.php` | Fail closed without SecurityBundle while `web_ui.enabled` (REQ-UI-002) | FR-SEO-001 |
| `Doctrine/TablePrefixListener.php` | `doctrine.table_name_prefix` / optional `doctrine.table_prefix` (REQ-ORM-002) | FR-SEO-001 |
| `Entity/SeoSiteSettings.php` | Optional Doctrine site settings | FR-SEO-001 |
| `Entity/SeoSiteSettingsTranslation.php` | Site settings i18n | FR-I18N-001 |
| `Entity/SeoSurface.php` | Surface override entity | FR-SEO-001 |
| `Enum/SitemapChangeFreq.php` | `sitemap_changefreq` value set | FR-SEO-005 |
| `Enum/TwitterCard.php` | `defaults.twitter.card` value set | FR-SEO-002 |
| `EventSubscriber/SeoRuntimeClearSubscriber.php` | Request-scoped runtime reset | FR-SEO-002 |
| `EventSubscriber/XRobotsTagSubscriber.php` | Optional `X-Robots-Tag` response header | FR-SEO-002 |
| `Form/AbstractSeoFormType.php` | FormKit admin forms | FR-SEO-001 |
| `Form/SeoSiteSettingsType.php` | Site settings form (social profiles `none` sentinel) | FR-SEO-001, FR-SEO-011 |
| `Form/SeoSurfaceType.php` | Surface form | FR-SEO-001 |
| `Form/SeoSurfaceLocaleFilterType.php` | GET locale switcher of the surfaces list | FR-SEO-001 |
| `Security/SeoKitAccessCheckerInterface.php` | Admin access checker contract (REQ-UI-002) | FR-SEO-001 |
| `Security/ConfigurableSeoKitAccessChecker.php` | Default role checker over `security.access_roles` | FR-SEO-001 |
| `Security/AllowAllSeoKitAccessChecker.php` | Demo-only checker (`security.allow_unauthenticated`) | FR-SEO-001 |
| `Ui/SeoKitPages.php` | UiKit view models of the admin pages (REQ-UI-003) | FR-SEO-001 |
| `Ui/SeoKitAreaNav.php` | Admin area navigation (`seo_kit`) for the UiKit registry | FR-SEO-001 |
| `Model/SeoMetadata.php` | Resolved metadata DTO | FR-SEO-002 |
| `Model/SeoSiteConfig.php` | Persistence snapshot (`NO_SOCIAL_PROFILES`, `socialProfileUrls()`, `hasNoSocialProfiles()`) | FR-SEO-001, FR-SEO-011 |
| `Model/HreflangSet.php` | Hreflang DTO | FR-SEO-004 |
| `Model/PageHead.php` | PageHead DTO | FR-SEO-010 |
| `Model/PageHeadDefaults.php` | PageHead defaults | FR-SEO-010 |
| `Model/PageHeadInput.php` | PageHead input | FR-SEO-010 |
| `Model/StructuredData/AbstractNode.php` | JSON-LD node base | FR-SEO-009 |
| `Model/StructuredData/StructuredDataNode.php` | JSON-LD node contract | FR-SEO-009 |
| `Model/StructuredData/StructuredDataGraph.php` | JSON-LD graph encoder | FR-SEO-009 |
| `Model/StructuredData/OrganizationNode.php` | Organization JSON-LD | FR-SEO-009 |
| `Model/StructuredData/WebSiteNode.php` | WebSite JSON-LD | FR-SEO-009 |
| `Model/StructuredData/WebPageNode.php` | WebPage JSON-LD | FR-SEO-009 |
| `Model/StructuredData/BreadcrumbListNode.php` | BreadcrumbList JSON-LD | FR-SEO-009 |
| `Model/StructuredData/SoftwareApplicationNode.php` | SoftwareApplication JSON-LD | FR-SEO-009 |
| `Model/StructuredData/LocalBusinessNode.php` | LocalBusiness JSON-LD | FR-SEO-009 |
| `Model/StructuredData/PersonNode.php` | Person JSON-LD | FR-SEO-009 |
| `Model/StructuredData/FaqPageNode.php` | FAQPage JSON-LD | FR-SEO-009 |
| `Model/StructuredData/BlogPostingNode.php` | BlogPosting JSON-LD | FR-SEO-009 |
| `Repository/ResetsClosedEntityManagerTrait.php` | Worker-safe EM reset | FR-SEO-001 |
| `Repository/SeoSiteSettingsRepository.php` | Site settings persistence | FR-SEO-001 |
| `Repository/SeoSurfaceRepository.php` | Surface persistence | FR-SEO-001 |
| `Routing/SeoStaticRouteLoader.php` | Static page route loader | FR-SEO-007 |
| `Routing/SeoAdminRouteLoader.php` | Admin route loader | FR-SEO-007 |
| `Service/SeoMetadataResolver.php` | Layer merge + resolution | FR-SEO-002 |
| `Service/SeoPathBuilder.php` | URL / path building | FR-SEO-004 |
| `Service/SeoPathBuilderInterface.php` | Path builder contract | FR-SEO-004 |
| `Service/AbsoluteUrlBuilder.php` | Origin + path normalisation | FR-SEO-004 |
| `Service/SeoRuntime.php` | Runtime overrides | FR-SEO-002 |
| `Service/SeoTemplateRenderer.php` | Template placeholders | FR-SEO-003 |
| `Service/SitemapGenerator.php` | Sitemap XML | FR-SEO-005 |
| `Service/RobotsTxtGenerator.php` | robots.txt (default + extra groups) | FR-SEO-005, FR-SEO-008 |
| `Service/GeoRobotsGroupsProviderInterface.php` | Host extra robots groups (GenerativeSeoKit companion) | FR-SEO-008 |
| `Service/ConfigPageHeadDefaultsProvider.php` | YAML PageHead defaults when `base_url` is set | FR-SEO-010 |
| `Service/SeoDefaultsProviderInterface.php` | Host defaults SPI | FR-SEO-001 |
| `Service/SiteIndexabilityProviderInterface.php` | Indexability SPI | FR-SEO-001 |
| `Service/SitemapUrlProviderInterface.php` | Extra sitemap URLs SPI | FR-SEO-005 |
| `Service/HreflangSetBuilder.php` | Hreflang set builder | FR-SEO-004 |
| `Service/PageHeadContext.php` | Request-scoped PageHead | FR-SEO-010 |
| `Service/PageHeadDefaultsProviderInterface.php` | PageHead defaults SPI | FR-SEO-010 |
| `Service/PageHeadResolver.php` | PageHead pipeline | FR-SEO-010 |
| `Service/PageHeadRuntimeBridge.php` | PageHead → Twig runtime | FR-SEO-010 |
| `Service/PageHeadSiteGraphProviderInterface.php` | PageHead site graph SPI | FR-SEO-010 |
| `Service/PageHeadTitleComposerInterface.php` | PageHead title SPI | FR-SEO-010 |
| `Service/SeoPencilCatalogFactory.php` | Public pencil JSON catalog | FR-SEO-001 |
| `Service/SeoSurfaceKeys.php` | Conventional surface keys | FR-SEO-001 |
| `Service/SeoSurfaceManager.php` | Surface persistence helper | FR-SEO-001 |
| `Brand/SeoKitBrand.php` | Brand provider bridge (spec 220 S6) | FR-SEO-017 |
| `DependencyInjection/Compiler/EntityManagerOptionPass.php` | Validates `doctrine.entity_manager` (1.23) | FR-SEO-015 |
| `DependencyInjection/Compiler/PrivateEntityManagerPass.php` | Rollback middleware on the private manager's connection only | FR-SEO-015 |
| `Doctrine/PrivateEntityManagerConnection.php` | Reports rollbacks / failed commits | FR-SEO-015 |
| `Doctrine/PrivateEntityManagerDriver.php` | Wraps the private connection's driver | FR-SEO-015 |
| `Doctrine/PrivateEntityManagerMiddleware.php` | DBAL middleware of the private manager | FR-SEO-015 |
| `Doctrine/PrivateManagerRepositoryFactory.php` | Repository factory of the private manager | FR-SEO-015, FR-SEO-016 |
| `Doctrine/SeoKitEntityManager.php` | Private entity manager (1.24, rule 6) | FR-SEO-015 |
| `Doctrine/SeoKitManagerRegistry.php` | Registry seen by the SeoKit repositories | FR-SEO-015 |
| `Event/SeoSiteSettingsChangedEvent.php` | Site settings saved (id-only event) | FR-SEO-013 |
| `Event/SeoSurfaceChangedEvent.php` | Surface override saved / cleared (id-only event) | FR-SEO-013 |
| `Model/SeoSurfaceData.php` | Surface override as plain data | FR-SEO-014 |
| `Model/SitemapContext.php` | Framework-free sitemap request view | FR-SEO-014 |
| `Service/SeoChangeNotifier.php` | Dispatches the change events after a write | FR-SEO-013 |
| `Service/SeoSurfaceManagerInterface.php` | Surface manager port (1.22) | FR-SEO-014 |
| `Service/SeoSurfaceStoreInterface.php` | Surface store port, plain data (1.24) | FR-SEO-014 |
| `Service/SeoUrlBuilderInterface.php` | URL builder port without HTTP types (1.24) | FR-SEO-004, FR-SEO-014 |
| `Service/SitemapContextFactory.php` | HTTP edge adapter: Request to SitemapContext | FR-SEO-014 |
| `Service/SitemapEntryProviderInterface.php` | Host sitemap URLs port (1.24) | FR-SEO-005, FR-SEO-014 |
| `Worker/UnitOfWorkFrames.php` | Outermost unit-of-work tracking | FR-SEO-016 |
| `Service/OriginUrlGuard.php` | Admin/API origin guard | FR-SEO-001 |
| `Service/Persistence/DoctrineSeoDefaultsProvider.php` | DB-backed defaults | FR-SEO-001, FR-SEO-011 |
| `Service/Persistence/SeoSiteConfigProvider.php` | Cached site config snapshot | FR-SEO-001 |
| `Service/Persistence/SeoSiteConfigProviderInterface.php` | Site config contract | FR-SEO-001 |
| `Service/StructuredData/SiteStructuredDataFactory.php` | Site JSON-LD factory | FR-SEO-009, FR-SEO-011 |
| `Service/Audit/SeoAuditor.php` | Audit runner | FR-SEO-001 |
| `Service/Audit/SeoAuditRules.php` | Audit rules | FR-SEO-001 |
| `Service/Audit/SeoAuditRow.php` | Audit row DTO | FR-SEO-001 |
| `Service/Audit/SeoAuditSubjectProviderInterface.php` | Audit subjects SPI | FR-SEO-001 |
| `Twig/SeoKitExtension.php` | Twig helpers | FR-SEO-006 |
| `DependencyInjection/Compiler/CommitTrackingPass.php` | Commit tracking on the SeoKit connection only, or transaction-doctrine's ledger (1.25) | FR-SEO-018 |
| `EventSubscriber/SeoKitConflictListener.php` | 409 + CONFLICT_001 / CONFLICT_002 on the bundle's routes (1.25) | FR-SEO-018 |
| `Settings/SeoKitConfigProviderInterface.php` | Runtime settings port (title template) | FR-SEO-019 |
| `Settings/SeoKitConfig.php` | Immutable validated effective runtime settings | FR-SEO-019 |
| `Settings/SeoKitSettings.php` | Declared settings list (matches docs/CONFIGURATION.md) | FR-SEO-019 |
| `Settings/ConfiguredSeoKitConfigProvider.php` | Default provider: bundle configuration only | FR-SEO-019 |
| `Settings/InstanceSettingsSeoKitConfigProvider.php` | Provider over the `seo_kit` Instance Settings section | FR-SEO-019 |
| `Settings/SeoKitRuntimeSettingsSection.php` | `seo_kit` Instance Settings section | FR-SEO-019 |

## Symfony config (`src/Resources/config/`)

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Resources/config/services.yaml` | Service wiring | FR-SEO-001 |
| `Resources/config/routes.yaml` | Bundle routes | FR-SEO-005 |
| `Resources/config/routes_admin.yaml` | Admin routes | FR-SEO-007 |

## Twig views (`src/Resources/views/`)

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Resources/views/seo/head.html.twig` | Default head partial (hex-escaped JSON-LD fallbacks) | FR-SEO-006, FR-SEO-012 |
| `Resources/views/admin/settings.html.twig` | Admin site settings (UiKit form scaffold) | FR-SEO-001 |
| `Resources/views/admin/surfaces_index.html.twig` | Surface list (UiKit list scaffold) | FR-SEO-001 |
| `Resources/views/admin/surfaces_form.html.twig` | Surface form (UiKit form scaffold) | FR-SEO-001 |

## Translations (`src/Resources/translations/`)

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Resources/translations/NowoSeoKitBundle.en.yaml` | i18n | FR-I18N-001 |
| `Resources/translations/NowoSeoKitBundle.es.yaml` | i18n | FR-I18N-001 |
| `Resources/translations/NowoSeoKitBundle.fr.yaml` | i18n | FR-I18N-001 |
| `Resources/translations/NowoSeoKitBundle.de.yaml` | i18n | FR-I18N-001 |
| `Resources/translations/NowoSeoKitBundle.it.yaml` | i18n | FR-I18N-001 |
| `Resources/translations/NowoSeoKitBundle.pt.yaml` | i18n | FR-I18N-001 |
| `Resources/translations/NowoSeoKitBundle.nl.yaml` | i18n | FR-I18N-001 |

## Coverage summary

| Category | Files | Mapped |
| --- | ---: | ---: |
| PHP classes | 114 | 114 |
| Symfony config | 3 | 3 |
| Twig views | 4 | 4 |
| Translations | 7 | 7 |
| **Total production sources** | **128** | **128** |

Audit command (production count): `git ls-files src | wc -l` → **128** (2026-12-17).
