<?php

declare(strict_types=1);

namespace Nowo\SeoKitBundle\Settings;

/**
 * Declared settings of the bundle (1.26, REQ-RUNTIME-004 rule 5), the same list as the table in
 * docs/CONFIGURATION.md: every leaf of the `nowo_seo_kit` configuration tree (a test keeps the two in step).
 *
 * - `source: port`: runtime settings served by {@see SeoKitConfigProviderInterface}; they may come from the database
 *   (`env_only` false). `key` is the Instance Settings field name (section {@see self::SECTION}); `config` is the
 *   configuration path whose value applies when no override is stored. `title_template` is a plain
 *   string that is validated before use (see `SeoKitConfig`).
 * - `source: config`: env-only settings (`env_only` true), read from the bundle configuration when the container is
 *   built and never from the database. `why` is the REQ-RUNTIME-004 rule 6 class of the exclusion.
 *
 * `config` is the `nowo_seo_kit` configuration path (`*` is a page, route, slug, locale or other map key; list and map
 * nodes are one setting). The bundle owns no secret and makes no outbound request.
 */
final class SeoKitSettings
{
    /** Instance Settings section name of the runtime settings (key prefix `seo_kit.`). */
    public const SECTION = 'seo_kit';

    public const TITLE_TEMPLATE = 'title_template';

    /** {@see self::SETTINGS} `source` of the settings served by {@see SeoKitConfigProviderInterface}. */
    public const SOURCE_PORT = 'port';

    /** {@see self::SETTINGS} `source` of the env-only settings. */
    public const SOURCE_CONFIG = 'config';

    /** Plain display or business value: DB-capable. */
    public const WHY_DISPLAY = 'display';

    /** Compile-time wiring: whether a service, listener, route, mapping or class exists, or which one. */
    public const WHY_WIRING = 'wiring';

    /** Security control (indexing, robots, canonical host, who may edit). */
    public const WHY_SECURITY = 'security';

    /** Privacy control. */
    public const WHY_PRIVACY = 'privacy';

    /** Resource limit, timeout or throttle. */
    public const WHY_LIMIT = 'limit';

    /** Display value already served by the existing defaults provider port (owner question). */
    public const WHY_PROVIDER = 'provider';

    /** Root key needed before the database. */
    public const WHY_SECRET = 'secret';

    /** UI value kept env-only for now (owner question). */
    public const WHY_UI = 'ui';

    /**
     * Every setting: type, default, secret, env_only, source, configuration path and the class of the setting.
     *
     * @var array<string, array{type: string, default: array<mixed>|bool|float|int|string|null, secret: bool, env_only: bool, source: string, config: string, why: string}>
     */
    public const SETTINGS = [
        // Runtime settings (REQ-RUNTIME-004): from the bundle configuration or, when the host opts in, the database.
        'title_template' => ['type' => 'string', 'default' => '{title}{separator}{site_name}', 'secret' => false, 'env_only' => false, 'source' => self::SOURCE_PORT, 'config' => 'defaults.title_template', 'why' => self::WHY_DISPLAY],

        // Env-only (rule 6): read when the container is built, never from the database.
        'enabled'                                      => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'enabled', 'why' => self::WHY_WIRING],
        'indexable'                                    => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'indexable', 'why' => self::WHY_SECURITY],
        'x_robots_tag.enabled'                         => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'x_robots_tag.enabled', 'why' => self::WHY_SECURITY],
        'default_locale'                               => ['type' => 'string', 'default' => 'en', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'default_locale', 'why' => self::WHY_WIRING],
        'locales'                                      => ['type' => 'list', 'default' => [], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'locales', 'why' => self::WHY_WIRING],
        'base_url'                                     => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'base_url', 'why' => self::WHY_SECURITY],
        'defaults.title'                               => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.title', 'why' => self::WHY_PROVIDER],
        'defaults.description'                         => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.description', 'why' => self::WHY_PROVIDER],
        'defaults.robots'                              => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.robots', 'why' => self::WHY_SECURITY],
        'defaults.canonical'                           => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.canonical', 'why' => self::WHY_PROVIDER],
        'defaults.keywords'                            => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.keywords', 'why' => self::WHY_PROVIDER],
        'defaults.author'                              => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.author', 'why' => self::WHY_PROVIDER],
        'defaults.site_name'                           => ['type' => 'string', 'default' => '', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.site_name', 'why' => self::WHY_PROVIDER],
        'defaults.title_separator'                     => ['type' => 'string', 'default' => ' | ', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.title_separator', 'why' => self::WHY_PROVIDER],
        'defaults.canonical_enabled'                   => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.canonical_enabled', 'why' => self::WHY_WIRING],
        'defaults.hreflang_enabled'                    => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.hreflang_enabled', 'why' => self::WHY_WIRING],
        'defaults.x_default_hreflang'                  => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.x_default_hreflang', 'why' => self::WHY_WIRING],
        'defaults.verification.google'                 => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.verification.google', 'why' => self::WHY_PROVIDER],
        'defaults.verification.bing'                   => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.verification.bing', 'why' => self::WHY_PROVIDER],
        'defaults.open_graph.enabled'                  => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.open_graph.enabled', 'why' => self::WHY_PROVIDER],
        'defaults.open_graph.type'                     => ['type' => 'string', 'default' => 'website', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.open_graph.type', 'why' => self::WHY_PROVIDER],
        'defaults.open_graph.image'                    => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.open_graph.image', 'why' => self::WHY_PROVIDER],
        'defaults.open_graph.image_width'              => ['type' => 'int', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.open_graph.image_width', 'why' => self::WHY_PROVIDER],
        'defaults.open_graph.image_height'             => ['type' => 'int', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.open_graph.image_height', 'why' => self::WHY_PROVIDER],
        'defaults.open_graph.image_alt'                => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.open_graph.image_alt', 'why' => self::WHY_PROVIDER],
        'defaults.open_graph.site_name'                => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.open_graph.site_name', 'why' => self::WHY_PROVIDER],
        'defaults.open_graph.locale_alternates'        => ['type' => 'list', 'default' => [], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.open_graph.locale_alternates', 'why' => self::WHY_PROVIDER],
        'defaults.twitter.enabled'                     => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.twitter.enabled', 'why' => self::WHY_PROVIDER],
        'defaults.twitter.card'                        => ['type' => 'enum', 'default' => 'summary_large_image', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.twitter.card', 'why' => self::WHY_PROVIDER],
        'defaults.twitter.site'                        => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.twitter.site', 'why' => self::WHY_PROVIDER],
        'defaults.twitter.creator'                     => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.twitter.creator', 'why' => self::WHY_PROVIDER],
        'defaults.twitter.image'                       => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.twitter.image', 'why' => self::WHY_PROVIDER],
        'defaults.json_ld.enabled'                     => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.json_ld.enabled', 'why' => self::WHY_PROVIDER],
        'defaults.json_ld.organization'                => ['type' => 'mixed', 'default' => [], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.json_ld.organization', 'why' => self::WHY_PROVIDER],
        'defaults.json_ld.extra'                       => ['type' => 'map', 'default' => [], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'defaults.json_ld.extra', 'why' => self::WHY_PROVIDER],
        'pages.*.title'                                => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.title', 'why' => self::WHY_WIRING],
        'pages.*.description'                          => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.description', 'why' => self::WHY_WIRING],
        'pages.*.robots'                               => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.robots', 'why' => self::WHY_SECURITY],
        'pages.*.canonical'                            => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.canonical', 'why' => self::WHY_WIRING],
        'pages.*.keywords'                             => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.keywords', 'why' => self::WHY_WIRING],
        'pages.*.author'                               => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.author', 'why' => self::WHY_WIRING],
        'pages.*.path'                                 => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.path', 'why' => self::WHY_WIRING],
        'pages.*.controller'                           => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.controller', 'why' => self::WHY_WIRING],
        'pages.*.in_sitemap'                           => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.in_sitemap', 'why' => self::WHY_WIRING],
        'pages.*.sitemap_priority'                     => ['type' => 'float', 'default' => 0.8, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.sitemap_priority', 'why' => self::WHY_WIRING],
        'pages.*.sitemap_changefreq'                   => ['type' => 'enum', 'default' => 'weekly', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.sitemap_changefreq', 'why' => self::WHY_WIRING],
        'pages.*.locales.*.title'                      => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.locales.*.title', 'why' => self::WHY_WIRING],
        'pages.*.locales.*.description'                => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.locales.*.description', 'why' => self::WHY_WIRING],
        'pages.*.locales.*.robots'                     => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.locales.*.robots', 'why' => self::WHY_SECURITY],
        'pages.*.locales.*.canonical'                  => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.locales.*.canonical', 'why' => self::WHY_WIRING],
        'pages.*.locales.*.keywords'                   => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.locales.*.keywords', 'why' => self::WHY_WIRING],
        'pages.*.locales.*.path'                       => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.locales.*.path', 'why' => self::WHY_WIRING],
        'pages.*.locales.*.og_image'                   => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.locales.*.og_image', 'why' => self::WHY_WIRING],
        'pages.*.open_graph.enabled'                   => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.open_graph.enabled', 'why' => self::WHY_WIRING],
        'pages.*.open_graph.type'                      => ['type' => 'string', 'default' => 'website', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.open_graph.type', 'why' => self::WHY_WIRING],
        'pages.*.open_graph.image'                     => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.open_graph.image', 'why' => self::WHY_WIRING],
        'pages.*.open_graph.image_width'               => ['type' => 'int', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.open_graph.image_width', 'why' => self::WHY_WIRING],
        'pages.*.open_graph.image_height'              => ['type' => 'int', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.open_graph.image_height', 'why' => self::WHY_WIRING],
        'pages.*.open_graph.image_alt'                 => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.open_graph.image_alt', 'why' => self::WHY_WIRING],
        'pages.*.open_graph.site_name'                 => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.open_graph.site_name', 'why' => self::WHY_WIRING],
        'pages.*.open_graph.locale_alternates'         => ['type' => 'list', 'default' => [], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.open_graph.locale_alternates', 'why' => self::WHY_WIRING],
        'pages.*.twitter.enabled'                      => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.twitter.enabled', 'why' => self::WHY_WIRING],
        'pages.*.twitter.card'                         => ['type' => 'enum', 'default' => 'summary_large_image', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.twitter.card', 'why' => self::WHY_WIRING],
        'pages.*.twitter.site'                         => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.twitter.site', 'why' => self::WHY_WIRING],
        'pages.*.twitter.creator'                      => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.twitter.creator', 'why' => self::WHY_WIRING],
        'pages.*.twitter.image'                        => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'pages.*.twitter.image', 'why' => self::WHY_WIRING],
        'slug_routes.*.slug_parameter'                 => ['type' => 'string', 'default' => 'slug', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.slug_parameter', 'why' => self::WHY_WIRING],
        'slug_routes.*.title_template'                 => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.title_template', 'why' => self::WHY_WIRING],
        'slug_routes.*.description_template'           => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.description_template', 'why' => self::WHY_WIRING],
        'slug_routes.*.path_pattern'                   => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.path_pattern', 'why' => self::WHY_WIRING],
        'slug_routes.*.in_sitemap'                     => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.in_sitemap', 'why' => self::WHY_WIRING],
        'slug_routes.*.sitemap_priority'               => ['type' => 'float', 'default' => 0.6, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.sitemap_priority', 'why' => self::WHY_WIRING],
        'slug_routes.*.sitemap_changefreq'             => ['type' => 'enum', 'default' => 'weekly', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.sitemap_changefreq', 'why' => self::WHY_WIRING],
        'slug_routes.*.locales.*.path_pattern'         => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.locales.*.path_pattern', 'why' => self::WHY_WIRING],
        'slug_routes.*.locales.*.title_template'       => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.locales.*.title_template', 'why' => self::WHY_WIRING],
        'slug_routes.*.locales.*.description_template' => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.locales.*.description_template', 'why' => self::WHY_WIRING],
        'slug_routes.*.title'                          => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.title', 'why' => self::WHY_WIRING],
        'slug_routes.*.description'                    => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.description', 'why' => self::WHY_WIRING],
        'slug_routes.*.robots'                         => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.robots', 'why' => self::WHY_SECURITY],
        'slug_routes.*.canonical'                      => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.canonical', 'why' => self::WHY_WIRING],
        'slug_routes.*.keywords'                       => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.keywords', 'why' => self::WHY_WIRING],
        'slug_routes.*.author'                         => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.author', 'why' => self::WHY_WIRING],
        'slug_routes.*.open_graph.enabled'             => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.open_graph.enabled', 'why' => self::WHY_WIRING],
        'slug_routes.*.open_graph.type'                => ['type' => 'string', 'default' => 'website', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.open_graph.type', 'why' => self::WHY_WIRING],
        'slug_routes.*.open_graph.image'               => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.open_graph.image', 'why' => self::WHY_WIRING],
        'slug_routes.*.open_graph.image_width'         => ['type' => 'int', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.open_graph.image_width', 'why' => self::WHY_WIRING],
        'slug_routes.*.open_graph.image_height'        => ['type' => 'int', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.open_graph.image_height', 'why' => self::WHY_WIRING],
        'slug_routes.*.open_graph.image_alt'           => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.open_graph.image_alt', 'why' => self::WHY_WIRING],
        'slug_routes.*.open_graph.site_name'           => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.open_graph.site_name', 'why' => self::WHY_WIRING],
        'slug_routes.*.open_graph.locale_alternates'   => ['type' => 'list', 'default' => [], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.open_graph.locale_alternates', 'why' => self::WHY_WIRING],
        'slug_routes.*.twitter.enabled'                => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.twitter.enabled', 'why' => self::WHY_WIRING],
        'slug_routes.*.twitter.card'                   => ['type' => 'enum', 'default' => 'summary_large_image', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.twitter.card', 'why' => self::WHY_WIRING],
        'slug_routes.*.twitter.site'                   => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.twitter.site', 'why' => self::WHY_WIRING],
        'slug_routes.*.twitter.creator'                => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.twitter.creator', 'why' => self::WHY_WIRING],
        'slug_routes.*.twitter.image'                  => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slug_routes.*.twitter.image', 'why' => self::WHY_WIRING],
        'slugs.*.*.title'                              => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slugs.*.*.title', 'why' => self::WHY_WIRING],
        'slugs.*.*.description'                        => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slugs.*.*.description', 'why' => self::WHY_WIRING],
        'slugs.*.*.robots'                             => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slugs.*.*.robots', 'why' => self::WHY_SECURITY],
        'slugs.*.*.canonical'                          => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slugs.*.*.canonical', 'why' => self::WHY_WIRING],
        'slugs.*.*.keywords'                           => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slugs.*.*.keywords', 'why' => self::WHY_WIRING],
        'slugs.*.*.noindex'                            => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slugs.*.*.noindex', 'why' => self::WHY_SECURITY],
        'slugs.*.*.in_sitemap'                         => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slugs.*.*.in_sitemap', 'why' => self::WHY_WIRING],
        'slugs.*.*.og_image'                           => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slugs.*.*.og_image', 'why' => self::WHY_WIRING],
        'slugs.*.*.locales.*.title'                    => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slugs.*.*.locales.*.title', 'why' => self::WHY_WIRING],
        'slugs.*.*.locales.*.description'              => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slugs.*.*.locales.*.description', 'why' => self::WHY_WIRING],
        'slugs.*.*.locales.*.path'                     => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slugs.*.*.locales.*.path', 'why' => self::WHY_WIRING],
        'slugs.*.*.locales.*.slug'                     => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'slugs.*.*.locales.*.slug', 'why' => self::WHY_WIRING],
        'sitemap.enabled'                              => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'sitemap.enabled', 'why' => self::WHY_WIRING],
        'sitemap.path'                                 => ['type' => 'string', 'default' => '/sitemap.xml', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'sitemap.path', 'why' => self::WHY_WIRING],
        'sitemap.include_static_pages'                 => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'sitemap.include_static_pages', 'why' => self::WHY_WIRING],
        'sitemap.include_configured_slugs'             => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'sitemap.include_configured_slugs', 'why' => self::WHY_WIRING],
        'robots.enabled'                               => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'robots.enabled', 'why' => self::WHY_SECURITY],
        'robots.path'                                  => ['type' => 'string', 'default' => '/robots.txt', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'robots.path', 'why' => self::WHY_SECURITY],
        'robots.user_agent'                            => ['type' => 'string', 'default' => '*', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'robots.user_agent', 'why' => self::WHY_SECURITY],
        'robots.allow'                                 => ['type' => 'list', 'default' => ['/'], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'robots.allow', 'why' => self::WHY_SECURITY],
        'robots.disallow'                              => ['type' => 'list', 'default' => [], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'robots.disallow', 'why' => self::WHY_SECURITY],
        'robots.groups.*.user_agent'                   => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'robots.groups.*.user_agent', 'why' => self::WHY_SECURITY],
        'robots.groups.*.allow'                        => ['type' => 'list', 'default' => [], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'robots.groups.*.allow', 'why' => self::WHY_SECURITY],
        'robots.groups.*.disallow'                     => ['type' => 'list', 'default' => [], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'robots.groups.*.disallow', 'why' => self::WHY_SECURITY],
        'robots.sitemap_link'                          => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'robots.sitemap_link', 'why' => self::WHY_SECURITY],
        'templates.head'                               => ['type' => 'string', 'default' => '@NowoSeoKitBundle/seo/head.html.twig', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'templates.head', 'why' => self::WHY_WIRING],
        'templates.head_includes_title'                => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'templates.head_includes_title', 'why' => self::WHY_WIRING],
        'page_head.open_graph_regions'                 => ['type' => 'map', 'default' => [], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'page_head.open_graph_regions', 'why' => self::WHY_WIRING],
        'brand.mode'                                   => ['type' => 'enum', 'default' => 'auto', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'brand.mode', 'why' => self::WHY_WIRING],
        'brand.images'                                 => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'brand.images', 'why' => self::WHY_WIRING],
        'persistence.enabled'                          => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'persistence.enabled', 'why' => self::WHY_WIRING],
        'persistence.fallback_robots'                  => ['type' => 'string', 'default' => 'index, follow', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'persistence.fallback_robots', 'why' => self::WHY_SECURITY],
        'persistence.fallback_contact_email'           => ['type' => 'string', 'default' => '', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'persistence.fallback_contact_email', 'why' => self::WHY_PROVIDER],
        'persistence.fallback_site_name'               => ['type' => 'string', 'default' => '', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'persistence.fallback_site_name', 'why' => self::WHY_PROVIDER],
        'persistence.register_audit_command'           => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'persistence.register_audit_command', 'why' => self::WHY_WIRING],
        'doctrine.entity_manager'                      => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'doctrine.entity_manager', 'why' => self::WHY_WIRING],
        'doctrine.private_entity_manager'              => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'doctrine.private_entity_manager', 'why' => self::WHY_WIRING],
        'doctrine.table_name_prefix'                   => ['type' => 'string', 'default' => 'nowo_seo_', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'doctrine.table_name_prefix', 'why' => self::WHY_WIRING],
        'doctrine.table_prefix'                        => ['type' => 'string', 'default' => '', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'doctrine.table_prefix', 'why' => self::WHY_WIRING],
        'conflict_response.status'                     => ['type' => 'int', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'conflict_response.status', 'why' => self::WHY_SECURITY],
        'conflict_response.retry_after'                => ['type' => 'int', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'conflict_response.retry_after', 'why' => self::WHY_LIMIT],
        'conflict_response.commit_tracking'            => ['type' => 'enum', 'default' => 'bundle', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'conflict_response.commit_tracking', 'why' => self::WHY_WIRING],
        'web_ui.enabled'                               => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.enabled', 'why' => self::WHY_WIRING],
        'web_ui.settings'                              => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.settings', 'why' => self::WHY_WIRING],
        'web_ui.surfaces'                              => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.surfaces', 'why' => self::WHY_WIRING],
        'web_ui.path_prefix'                           => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.path_prefix', 'why' => self::WHY_WIRING],
        'web_ui.layout_template'                       => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.layout_template', 'why' => self::WHY_WIRING],
        'web_ui.templates.settings'                    => ['type' => 'string', 'default' => '@NowoSeoKitBundle/admin/settings.html.twig', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.templates.settings', 'why' => self::WHY_WIRING],
        'web_ui.templates.surfaces_index'              => ['type' => 'string', 'default' => '@NowoSeoKitBundle/admin/surfaces_index.html.twig', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.templates.surfaces_index', 'why' => self::WHY_WIRING],
        'web_ui.templates.surfaces_form'               => ['type' => 'string', 'default' => '@NowoSeoKitBundle/admin/surfaces_form.html.twig', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.templates.surfaces_form', 'why' => self::WHY_WIRING],
        'web_ui.form_themes'                           => ['type' => 'list', 'default' => ['@NowoUiKit/form/nowo_ui_layout.html.twig'], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.form_themes', 'why' => self::WHY_WIRING],
        'web_ui.api_enabled'                           => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.api_enabled', 'why' => self::WHY_SECURITY],
        'web_ui.api_csrf_protection'                   => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.api_csrf_protection', 'why' => self::WHY_SECURITY],
        'security.access_roles'                        => ['type' => 'list', 'default' => ['ROLE_ADMIN'], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'security.access_roles', 'why' => self::WHY_SECURITY],
        'security.access_checker'                      => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'security.access_checker', 'why' => self::WHY_SECURITY],
        'security.allow_unauthenticated'               => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'security.allow_unauthenticated', 'why' => self::WHY_SECURITY],
        'admin.enabled'                                => ['type' => 'bool', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'admin.enabled', 'why' => self::WHY_WIRING],
        'admin.settings'                               => ['type' => 'bool', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'admin.settings', 'why' => self::WHY_WIRING],
        'admin.surfaces'                               => ['type' => 'bool', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'admin.surfaces', 'why' => self::WHY_WIRING],
        'admin.role'                                   => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'admin.role', 'why' => self::WHY_SECURITY],
        'admin.settings_template'                      => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'admin.settings_template', 'why' => self::WHY_WIRING],
        'admin.surfaces_index_template'                => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'admin.surfaces_index_template', 'why' => self::WHY_WIRING],
        'admin.surfaces_form_template'                 => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'admin.surfaces_form_template', 'why' => self::WHY_WIRING],
        'admin.api_enabled'                            => ['type' => 'bool', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'admin.api_enabled', 'why' => self::WHY_SECURITY],
        'admin.api_csrf_protection'                    => ['type' => 'bool', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'admin.api_csrf_protection', 'why' => self::WHY_SECURITY],
        'runtime_settings.source'                      => ['type' => 'enum', 'default' => 'config', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'runtime_settings.source', 'why' => self::WHY_WIRING],
    ];

    /**
     * Every declared setting.
     *
     * @return array<string, array{type: string, default: array<mixed>|bool|float|int|string|null, secret: bool, env_only: bool, source: string, config: string, why: string}>
     */
    public static function settings(): array
    {
        return self::SETTINGS;
    }

    /**
     * Keys (Instance Settings field names) of the settings the port serves.
     *
     * @return list<string>
     */
    public static function runtimeKeys(): array
    {
        $keys = [];
        foreach (self::SETTINGS as $key => $setting) {
            if ($setting['source'] === self::SOURCE_PORT) {
                $keys[] = $key;
            }
        }

        return $keys;
    }
}
