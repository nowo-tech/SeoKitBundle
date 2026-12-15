<?php

declare(strict_types=1);

namespace Nowo\SeoKitBundle\Settings;

use Nowo\InstanceSettingsBundle\Settings\InstanceSettingsInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * {@see SeoKitConfigProviderInterface} over the `seo_kit` Instance Settings section
 * ({@see SeoKitRuntimeSettingsSection}); a field left empty, or holding a value {@see SeoKitConfig} cannot use,
 * means "no override": the bundle configuration applies. Selected with `runtime_settings.source: instance_settings`.
 *
 * Only the runtime keys of {@see SeoKitSettings::runtimeKeys()} are read: an env-only setting is never taken from
 * the database.
 *
 * Reads the store on every call and keeps nothing (Instance Settings memoizes per request and clears its memo when a
 * section is saved), so a saved value applies to the next call, in FPM and in worker mode. A store that cannot be read
 * never breaks a page: the bundle configuration applies and a warning without any value is logged.
 */
final readonly class InstanceSettingsSeoKitConfigProvider implements SeoKitConfigProviderInterface
{
    /**
     * @param InstanceSettingsInterface $settings Instance Settings (the `seo_kit` section)
     * @param LoggerInterface|null $logger warnings without any stored value
     */
    public function __construct(
        private InstanceSettingsInterface $settings,
        private ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Stored values over the bundle configuration.
     */
    public function current(): SeoKitConfig
    {
        try {
            return new SeoKitConfig($this->settings->getString(SeoKitSettings::SECTION . '.' . SeoKitSettings::TITLE_TEMPLATE));
        } catch (Throwable $e) {
            // The exception class only: a store error message is not needed and could quote a value.
            $this->logger?->warning('SEO Kit settings could not be read from the instance settings ({exception_class}); using the bundle configuration.', ['exception_class' => $e::class]);

            return new SeoKitConfig();
        }
    }
}
