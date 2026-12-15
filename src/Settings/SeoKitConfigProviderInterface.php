<?php

declare(strict_types=1);

namespace Nowo\SeoKitBundle\Settings;

use Nowo\SeoKitBundle\Service\SeoDefaultsProviderInterface;
use Nowo\SeoKitBundle\Service\SeoMetadataResolver;

/**
 * Source of the runtime settings of the bundle (1.26, REQ-RUNTIME-004): the document title template. The full list,
 * env-only settings included, is {@see SeoKitSettings::SETTINGS}.
 *
 * {@see SeoMetadataResolver} asks the port on every resolution, never once when the container is built, so a value
 * changed in the database applies to the next request without a cache clear or a worker restart. The returned
 * {@see SeoKitConfig} validates every value itself: an implementation is never trusted.
 *
 * Default implementations: {@see ConfiguredSeoKitConfigProvider} (no override: `defaults.title_template`, the 1.25
 * behaviour) and, when the host sets `runtime_settings.source: instance_settings`,
 * {@see InstanceSettingsSeoKitConfigProvider} (the `seo_kit` Instance Settings section). A host serves the settings
 * from its own store by aliasing this interface to its service. An implementation must be worker-safe: do not memoize
 * across requests, or reset the memo with `kernel.reset`.
 *
 * The existing {@see SeoDefaultsProviderInterface} layer (Doctrine site settings, host
 * providers) stays above this port: a defaults provider that sets `title_template` wins over a stored value.
 */
interface SeoKitConfigProviderInterface
{
    /**
     * Effective settings for a resolution happening now.
     */
    public function current(): SeoKitConfig;
}
