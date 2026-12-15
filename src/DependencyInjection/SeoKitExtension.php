<?php

declare(strict_types=1);

namespace Nowo\SeoKitBundle\DependencyInjection;

use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use InvalidArgumentException;
use Nowo\Brand\Contract\BrandProviderInterface;
use Nowo\InstanceSettingsBundle\NowoInstanceSettingsBundle;
use Nowo\InstanceSettingsBundle\Settings\InstanceSettingsInterface;
use Nowo\SeoKitBundle\Brand\SeoKitBrand;
use Nowo\SeoKitBundle\Command\SeoAuditCommand;
use Nowo\SeoKitBundle\Controller\Admin\SeoSiteSettingsController;
use Nowo\SeoKitBundle\Controller\Admin\SeoSurfaceController;
use Nowo\SeoKitBundle\Controller\Api\SeoSurfaceApiController;
use Nowo\SeoKitBundle\DependencyInjection\Compiler\CommitTrackingPass;
use Nowo\SeoKitBundle\DependencyInjection\Compiler\EntityManagerOptionPass;
use Nowo\SeoKitBundle\DependencyInjection\Compiler\PrivateEntityManagerPass;
use Nowo\SeoKitBundle\Doctrine\PrivateEntityManagerMiddleware;
use Nowo\SeoKitBundle\Doctrine\SeoKitEntityManager;
use Nowo\SeoKitBundle\Doctrine\SeoKitManagerRegistry;
use Nowo\SeoKitBundle\Doctrine\TablePrefixListener;
use Nowo\SeoKitBundle\Entity\SeoSiteSettings;
use Nowo\SeoKitBundle\Entity\SeoSiteSettingsTranslation;
use Nowo\SeoKitBundle\Entity\SeoSurface;
use Nowo\SeoKitBundle\EventSubscriber\SeoKitConflictListener;
use Nowo\SeoKitBundle\EventSubscriber\SeoRuntimeClearSubscriber;
use Nowo\SeoKitBundle\Form\SeoSiteSettingsType;
use Nowo\SeoKitBundle\Form\SeoSurfaceLocaleFilterType;
use Nowo\SeoKitBundle\Form\SeoSurfaceType;
use Nowo\SeoKitBundle\Repository\SeoSiteSettingsRepository;
use Nowo\SeoKitBundle\Repository\SeoSurfaceRepository;
use Nowo\SeoKitBundle\Routing\SeoAdminRouteLoader;
use Nowo\SeoKitBundle\Security\AllowAllSeoKitAccessChecker;
use Nowo\SeoKitBundle\Security\ConfigurableSeoKitAccessChecker;
use Nowo\SeoKitBundle\Security\SeoKitAccessCheckerInterface;
use Nowo\SeoKitBundle\Service\AbsoluteUrlBuilder;
use Nowo\SeoKitBundle\Service\Audit\SeoAuditSubjectProviderInterface;
use Nowo\SeoKitBundle\Service\ConfigPageHeadDefaultsProvider;
use Nowo\SeoKitBundle\Service\GeoRobotsGroupsProviderInterface;
use Nowo\SeoKitBundle\Service\HreflangSetBuilder;
use Nowo\SeoKitBundle\Service\OriginUrlGuard;
use Nowo\SeoKitBundle\Service\PageHeadContext;
use Nowo\SeoKitBundle\Service\PageHeadDefaultsProviderInterface;
use Nowo\SeoKitBundle\Service\PageHeadResolver;
use Nowo\SeoKitBundle\Service\PageHeadRuntimeBridge;
use Nowo\SeoKitBundle\Service\PageHeadSiteGraphProviderInterface;
use Nowo\SeoKitBundle\Service\PageHeadTitleComposerInterface;
use Nowo\SeoKitBundle\Service\Persistence\DoctrineSeoDefaultsProvider;
use Nowo\SeoKitBundle\Service\Persistence\SeoSiteConfigProvider;
use Nowo\SeoKitBundle\Service\Persistence\SeoSiteConfigProviderInterface;
use Nowo\SeoKitBundle\Service\SeoChangeNotifier;
use Nowo\SeoKitBundle\Service\SeoDefaultsProviderInterface;
use Nowo\SeoKitBundle\Service\SeoPencilCatalogFactory;
use Nowo\SeoKitBundle\Service\SeoSurfaceManager;
use Nowo\SeoKitBundle\Service\SeoSurfaceManagerInterface;
use Nowo\SeoKitBundle\Service\SeoSurfaceStoreInterface;
use Nowo\SeoKitBundle\Service\SiteIndexabilityProviderInterface;
use Nowo\SeoKitBundle\Service\SitemapEntryProviderInterface;
use Nowo\SeoKitBundle\Service\SitemapUrlProviderInterface;
use Nowo\SeoKitBundle\Settings\ConfiguredSeoKitConfigProvider;
use Nowo\SeoKitBundle\Settings\InstanceSettingsSeoKitConfigProvider;
use Nowo\SeoKitBundle\Settings\SeoKitConfigProviderInterface;
use Nowo\SeoKitBundle\Settings\SeoKitRuntimeSettingsSection;
use Nowo\SeoKitBundle\Ui\SeoKitAreaNav;
use Nowo\SeoKitBundle\Ui\SeoKitPages;
use Nowo\TransactionDoctrine\Symfony\Conflict\ConflictResponsePolicy;
use Nowo\TransactionDoctrine\WriteUnit\CommitLedger;
use Nowo\TransactionDoctrine\WriteUnit\Dbal\CommitTrackingMiddleware;
use Nowo\UiKitBundle\Navigation\AreaNavProviderInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\KernelEvents;

use function array_key_exists;
use function array_keys;
use function array_unique;
use function array_values;
use function implode;
use function in_array;
use function interface_exists;
use function is_array;
use function is_bool;
use function is_string;
use function preg_match;
use function sprintf;
use function trim;

/**
 * Loads and exposes nowo_seo_kit configuration.
 */
final class SeoKitExtension extends Extension implements PrependExtensionInterface
{
    /**
     * @param string $instanceSettingsInterface InstanceSettings interface to probe (tests pass another one)
     */
    public function __construct(
        private readonly string $instanceSettingsInterface = InstanceSettingsInterface::class,
    ) {
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        $config             = $this->processConfiguration(new Configuration(), $configs);
        [$webUi, $security] = self::resolveWebUi($config, self::explicitWebUiKeys($configs));
        $config['web_ui']   = $webUi;
        $config['security'] = $security;

        $container->setParameter(Configuration::ALIAS . '.config', $config);
        $container->setParameter(Configuration::ALIAS . '.enabled', $config['enabled']);
        $container->setParameter(Configuration::ALIAS . '.x_robots_tag.enabled', $config['x_robots_tag']['enabled']);
        $container->setParameter(Configuration::ALIAS . '.templates', $config['templates']);
        $container->setParameter(Configuration::ALIAS . '.locales', $config['locales']);
        $container->setParameter(Configuration::ALIAS . '.persistence', $config['persistence']);
        $container->setParameter(Configuration::ALIAS . '.web_ui', $webUi);
        $container->setParameter(Configuration::ALIAS . '.security', $security);

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');
        $this->registerBrand($container, $config['brand']);
        /** @var array{source: string} $runtimeSettings */
        $runtimeSettings = $config['runtime_settings'];
        $this->registerConfigProvider($container, $runtimeSettings['source']);

        $container->registerForAutoconfiguration(SeoDefaultsProviderInterface::class)
            ->addTag('nowo_seo_kit.defaults_provider');
        $container->registerForAutoconfiguration(SiteIndexabilityProviderInterface::class)
            ->addTag('nowo_seo_kit.indexability_provider');
        $container->registerForAutoconfiguration(GeoRobotsGroupsProviderInterface::class)
            ->addTag('nowo_seo_kit.geo_robots_groups_provider');
        $container->registerForAutoconfiguration(SeoAuditSubjectProviderInterface::class)
            ->addTag('nowo_seo_kit.audit_subject_provider');
        $container->registerForAutoconfiguration(PageHeadDefaultsProviderInterface::class)
            ->addTag('nowo_seo_kit.page_head_defaults_provider');
        $container->registerForAutoconfiguration(PageHeadSiteGraphProviderInterface::class)
            ->addTag('nowo_seo_kit.page_head_site_graph_provider');
        $container->registerForAutoconfiguration(PageHeadTitleComposerInterface::class)
            ->addTag('nowo_seo_kit.page_head_title_composer');
        // #[AutoconfigureTag] on a bundle interface is only read when the host loads that interface as a resource:
        // register the sitemap ports explicitly so an autoconfigured host provider is always tagged.
        $container->registerForAutoconfiguration(SitemapEntryProviderInterface::class)
            ->addTag('nowo_seo_kit.sitemap_url_provider');
        $container->registerForAutoconfiguration(SitemapUrlProviderInterface::class)
            ->addTag('nowo_seo_kit.sitemap_url_provider');

        $baseUrl = $config['base_url'] ?? null;
        $origin  = is_string($baseUrl) && $baseUrl !== '' ? rtrim($baseUrl, '/') : null;
        $guard   = new Definition(OriginUrlGuard::class);
        $guard->setAutowired(true);
        $guard->setAutoconfigured(true);
        $guard->setArgument('$origin', $origin);
        $container->setDefinition(OriginUrlGuard::class, $guard);

        if (is_string($baseUrl) && $baseUrl !== '') {
            $absolute = new Definition(AbsoluteUrlBuilder::class);
            $absolute->setAutowired(true);
            $absolute->setAutoconfigured(true);
            $absolute->setArgument('$baseUrl', $baseUrl);
            $container->setDefinition(AbsoluteUrlBuilder::class, $absolute);
            $this->registerPageHead($container, $config);
        }

        $adminLoader = new Definition(SeoAdminRouteLoader::class);
        $adminLoader->setAutowired(true);
        $adminLoader->setAutoconfigured(true);
        $adminLoader->setArgument('$adminEnabled', $webUi['enabled']);
        $adminLoader->setArgument('$settingsEnabled', $webUi['settings']);
        $adminLoader->setArgument('$surfacesEnabled', $webUi['surfaces']);
        $adminLoader->setArgument('$apiEnabled', $webUi['api_enabled']);
        $adminLoader->setArgument('$pathPrefix', $webUi['path_prefix']);
        $adminLoader->addTag('routing.loader');
        $container->setDefinition(SeoAdminRouteLoader::class, $adminLoader);

        $container->setParameter(EntityManagerOptionPass::PARAMETER, ($config['persistence']['enabled'] ?? false) === true ? ($config['doctrine']['entity_manager'] ?? null) : null);
        if (($config['persistence']['enabled'] ?? false) === true) {
            $this->registerPersistence($container, $config['persistence']);
            if (($config['doctrine']['entity_manager'] ?? null) === null && ($config['doctrine']['private_entity_manager'] ?? true) === true) {
                $this->registerPrivateEntityManager($container);
            }
            $this->registerTablePrefix(
                $container,
                (string) ($config['doctrine']['table_prefix'] ?? ''),
                (string) ($config['doctrine']['table_name_prefix'] ?? TablePrefixListener::DEFAULT_TABLE_NAME_PREFIX),
            );
            // Since 1.22: id-only change events after admin / API / manager writes.
            $notifier = new Definition(SeoChangeNotifier::class);
            $notifier->setArgument('$eventDispatcher', new Reference('event_dispatcher', ContainerInterface::NULL_ON_INVALID_REFERENCE));
            $notifier->setArgument('$tokenStorage', new Reference('security.token_storage', ContainerInterface::NULL_ON_INVALID_REFERENCE));
            $container->setDefinition(SeoChangeNotifier::class, $notifier);

            $manager = new Definition(SeoSurfaceManager::class);
            $manager->setAutowired(true);
            $manager->setAutoconfigured(true);
            $container->setDefinition(SeoSurfaceManager::class, $manager);
            $container->setAlias(SeoSurfaceManagerInterface::class, SeoSurfaceManager::class);
            // Since 1.24.0: entity-free twin of SeoSurfaceManagerInterface (REQ-ARCH-001 rules 1 and 3).
            $container->setAlias(SeoSurfaceStoreInterface::class, SeoSurfaceManager::class);
            // Since 1.25 (REQ-RUNTIME-003 rule 6): 409 + CONFLICT_001 / CONFLICT_002 on the bundle's routes.
            $this->registerConflictAnswer($container, $config['conflict_response']);
        }

        if (($config['persistence']['register_audit_command'] ?? true) === true) {
            $this->registerAudit($container, $config);
        }

        if ($webUi['enabled']) {
            if (($config['persistence']['enabled'] ?? false) !== true) {
                throw new InvalidArgumentException('nowo_seo_kit.web_ui.enabled requires nowo_seo_kit.persistence.enabled.');
            }
            $this->registerAdmin($container, $config, $webUi, $security);
        }
    }

    public function prepend(ContainerBuilder $container): void
    {
        $this->prependFormKitDefaults($container);

        if (!$container->hasExtension('doctrine')) {
            return;
        }

        $enabled       = false;
        $entityManager = null;
        foreach ($container->getExtensionConfig($this->getAlias()) as $raw) {
            if (($raw['persistence']['enabled'] ?? false) === true) {
                $enabled = true;
            }
            if (is_string($raw['doctrine']['entity_manager'] ?? null) && $raw['doctrine']['entity_manager'] !== '') {
                $entityManager = $raw['doctrine']['entity_manager'];
            }
        }

        if (!$enabled) {
            return;
        }

        $mappings = [
            'NowoSeoKitBundle' => [
                'type'      => 'attribute',
                'dir'       => __DIR__ . '/../Entity',
                'prefix'    => 'Nowo\\SeoKitBundle\\Entity',
                'alias'     => 'NowoSeoKit',
                'is_bundle' => false,
            ],
        ];
        if ($entityManager === null) {
            $container->prependExtensionConfig('doctrine', ['orm' => ['mappings' => $mappings]]);

            return;
        }

        // Audit LD-SEO-L2: the prepend below declares entity_managers.<name> itself, so an undeclared (mistyped) name
        // would silently become a new manager on the default connection. The host must declare it.
        if (!$this->hostDeclaresEntityManager($container, $entityManager)) {
            throw new InvalidConfigurationException(sprintf('nowo_seo_kit.doctrine.entity_manager is "%s", but the host Doctrine configuration does not declare that entity manager (declared: "%s"). Add it under doctrine.orm.entity_managers (with its own connection) or fix the name.', $entityManager, implode('", "', $this->hostEntityManagerNames($container))));
        }

        // 1.23.0: doctrine.entity_manager maps the entities on that manager only (rule 6: the bundle's own manager;
        // EntityManagerOptionPass removes them from the others). The host's default manager stays the default.
        $container->prependExtensionConfig('doctrine', ['orm' => [
            'default_entity_manager' => $this->hostDefaultEntityManager($container),
            'entity_managers'        => [$entityManager => ['mappings' => $mappings]],
        ]]);
    }

    /**
     * Whether the host's own `doctrine` configuration (read before the bundle prepends its manager) declares the
     * entity manager under `orm.entity_managers`.
     */
    private function hostDeclaresEntityManager(ContainerBuilder $container, string $name): bool
    {
        return in_array($name, $this->hostEntityManagerNames($container), true);
    }

    /**
     * @return list<string> the entity manager names the host declares under `doctrine.orm.entity_managers` (or `default` for the shorthand)
     */
    private function hostEntityManagerNames(ContainerBuilder $container): array
    {
        $names = [];
        foreach ($container->getExtensionConfig('doctrine') as $config) {
            if (!is_array($config['orm'] ?? null)) {
                continue;
            }
            // The shorthand (no entity_managers key) configures the "default" manager.
            $managers = is_array($config['orm']['entity_managers'] ?? null) ? $config['orm']['entity_managers'] : ['default' => []];
            foreach (array_keys($managers) as $name) {
                $names[] = (string) $name;
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * The host's default entity manager, resolved from the host's own `doctrine` configuration before the bundle
     * prepends its manager. Without it, a host that leaves `default_entity_manager` unset (Flex shorthand included)
     * would get the bundle's manager as its default, because DoctrineBundle takes the first configured manager
     * (audit LD-SEO-M1).
     */
    private function hostDefaultEntityManager(ContainerBuilder $container): string
    {
        $default = null;
        $first   = null;
        foreach ($container->getExtensionConfig('doctrine') as $config) {
            $orm = is_array($config['orm'] ?? null) ? $config['orm'] : null;
            if ($orm === null) {
                continue;
            }
            if (is_string($orm['default_entity_manager'] ?? null) && $orm['default_entity_manager'] !== '') {
                $default = $orm['default_entity_manager'];
            }
            if (!is_array($orm['entity_managers'] ?? null)) {
                $first ??= 'default';

                continue;
            }
            foreach (array_keys($orm['entity_managers']) as $name) {
                $first ??= (string) $name;

                break;
            }
        }

        return $default ?? $first ?? 'default';
    }

    private function prependFormKitDefaults(ContainerBuilder $container): void
    {
        if (!$container->hasExtension('nowo_form_kit')) {
            return;
        }

        $hostHasProfile = false;
        foreach ($container->getExtensionConfig('nowo_form_kit') as $cfg) {
            $profiles = $cfg['profiles'] ?? null;
            if (is_array($profiles) && array_key_exists('seo_kit', $profiles)) {
                $hostHasProfile = true;
                break;
            }
        }

        if ($hostHasProfile) {
            return;
        }

        $container->prependExtensionConfig('nowo_form_kit', [
            'profiles' => [
                'seo_kit' => [
                    'alias'              => 'seo_kit',
                    'translation_domain' => 'NowoSeoKitBundle',
                    // Auto help / placeholder keys only when the catalogue has them (no raw keys in the pages).
                    'convention_requires_translation' => true,
                    // REQ-UI-003: no framework classes in the bundle forms; the UiKit form theme of
                    // web_ui.form_themes applies the theme slots (input, check, form_row, ...).
                    'defaults' => [
                        'attr'     => [],
                        'row_attr' => [],
                    ],
                ],
            ],
        ]);
    }

    /**
     * 1.26 (REQ-RUNTIME-004): the settings port. {@see ConfiguredSeoKitConfigProvider} overrides nothing; with
     * `runtime_settings.source: instance_settings` the Instance Settings provider and its `seo_kit` section are
     * registered instead. The alias is set here, so a host alias in its own services wins.
     */
    private function registerConfigProvider(ContainerBuilder $container, string $source): void
    {
        $container->setDefinition(ConfiguredSeoKitConfigProvider::class, new Definition(ConfiguredSeoKitConfigProvider::class));
        $default = ConfiguredSeoKitConfigProvider::class;
        if ($source === 'instance_settings') {
            if (!interface_exists($this->instanceSettingsInterface)) {
                throw new InvalidConfigurationException('nowo_seo_kit.runtime_settings.source is "instance_settings", but nowo-tech/instance-settings-bundle is not installed. Install and enable it, or use source "config".');
            }
            $container->setDefinition(InstanceSettingsSeoKitConfigProvider::class, new Definition(InstanceSettingsSeoKitConfigProvider::class, [
                new Reference(InstanceSettingsInterface::class),
                new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE),
            ]));
            $container->setDefinition(SeoKitRuntimeSettingsSection::class, (new Definition(SeoKitRuntimeSettingsSection::class))->addTag(NowoInstanceSettingsBundle::SECTION_TAG));
            $default = InstanceSettingsSeoKitConfigProvider::class;
        }
        $container->setAlias(SeoKitConfigProviderInterface::class, $default)->setPublic(true);
    }

    /**
     * @param array<string, mixed> $persistence
     */
    private function registerPersistence(ContainerBuilder $container, array $persistence): void
    {
        if (!class_exists(AttributeDriver::class)) {
            return; // @codeCoverageIgnore
        }

        $repo = new Definition(SeoSiteSettingsRepository::class);
        $repo->setAutowired(true);
        $repo->setAutoconfigured(true);
        $repo->setArgument('$environmentRobots', $persistence['fallback_robots'] ?? 'index, follow');
        $repo->setArgument('$environmentContactEmail', $persistence['fallback_contact_email'] ?? '');
        $repo->setArgument('$environmentSiteName', $persistence['fallback_site_name'] ?? '');
        $container->setDefinition(SeoSiteSettingsRepository::class, $repo);

        $surfaceRepo = new Definition(SeoSurfaceRepository::class);
        $surfaceRepo->setAutowired(true);
        $surfaceRepo->setAutoconfigured(true);
        $container->setDefinition(SeoSurfaceRepository::class, $surfaceRepo);

        $provider = new Definition(SeoSiteConfigProvider::class);
        $provider->setAutowired(true);
        $provider->setAutoconfigured(true);
        $provider->setArgument('$cache', new Reference('cache.app', ContainerInterface::NULL_ON_INVALID_REFERENCE));
        $provider->setArgument('$fallbackRobots', $persistence['fallback_robots'] ?? 'index, follow');
        $provider->setArgument('$fallbackContactEmail', $persistence['fallback_contact_email'] ?? '');
        $provider->setArgument('$fallbackSiteName', $persistence['fallback_site_name'] ?? '');
        $container->setDefinition(SeoSiteConfigProvider::class, $provider);
        $container->setAlias(SeoSiteConfigProviderInterface::class, SeoSiteConfigProvider::class);

        $defaults = new Definition(DoctrineSeoDefaultsProvider::class);
        $defaults->setAutowired(true);
        $defaults->setAutoconfigured(true);
        $defaults->addTag('nowo_seo_kit.defaults_provider');
        $defaults->addTag('nowo_seo_kit.indexability_provider');
        $container->setDefinition(DoctrineSeoDefaultsProvider::class, $defaults);

        $container->setParameter(Configuration::ALIAS . '.persistence.entities', [
            SeoSiteSettings::class,
            SeoSiteSettingsTranslation::class,
            SeoSurface::class,
        ]);
    }

    /**
     * 1.25 (REQ-RUNTIME-003 rule 6): 409 (or 503) + CONFLICT_001 / CONFLICT_002 instead of a 500 for lock conflicts on
     * the bundle's routes ({@see SeoKitConflictListener}). Unset options follow transaction-doctrine's policy service
     * when its bundle is registered.
     *
     * Commit tracking (`conflict_response.commit_tracking`): `bundle` (default) registers transaction-doctrine's
     * commit-tracking middleware with a bundle-owned ledger; {@see CommitTrackingPass} scopes it to the connection of the
     * SeoKit entities, or drops it and reuses transaction-doctrine's own ledger when that bundle's `commit_detection` is
     * on. `off` registers neither.
     *
     * @param array{status: int|null, retry_after: int|null, commit_tracking: string} $conflictResponse
     */
    private function registerConflictAnswer(ContainerBuilder $container, array $conflictResponse): void
    {
        $tracking = $conflictResponse['commit_tracking'] !== 'off';
        if ($tracking) {
            $container->setDefinition(CommitTrackingPass::LEDGER, new Definition(CommitLedger::class));
            $container->setDefinition(CommitTrackingPass::MIDDLEWARE, (new Definition(CommitTrackingMiddleware::class, [new Reference(CommitTrackingPass::LEDGER)]))
                ->addTag('doctrine.middleware'));
        }

        $policy = $conflictResponse['status'] === null && $conflictResponse['retry_after'] === null
            ? new Reference(ConflictResponsePolicy::class, ContainerInterface::NULL_ON_INVALID_REFERENCE)
            : new Definition(ConflictResponsePolicy::class, [
                $conflictResponse['status'] ?? ConflictResponsePolicy::STATUS_CONFLICT,
                $conflictResponse['retry_after'] ?? ConflictResponsePolicy::DEFAULT_RETRY_AFTER,
            ]);

        $container->setDefinition(SeoKitConflictListener::class, (new Definition(SeoKitConflictListener::class, [
            $policy,
            $tracking ? new Reference(CommitTrackingPass::LEDGER) : null,
            new Reference('request_stack', ContainerInterface::NULL_ON_INVALID_REFERENCE),
        ]))
            ->addTag('kernel.event_listener', ['event' => KernelEvents::REQUEST, 'method' => 'onRequest', 'priority' => SeoKitConflictListener::REQUEST_PRIORITY])
            ->addTag('kernel.event_listener', ['event' => KernelEvents::EXCEPTION, 'method' => 'onException', 'priority' => SeoKitConflictListener::PRIORITY]));
    }

    /**
     * 1.24.0 (REQ-ARCH-001 rule 6): with `doctrine.entity_manager` null the repositories write through the bundle's
     * private entity manager ({@see SeoKitEntityManager}), so a SeoKit write never flushes, and a failed one never
     * resets, an application manager. The manager is dropped at every unit-of-work boundary through
     * SeoRuntimeClearSubscriber (same nested-command guard) and at `kernel.reset`; the rollback middleware is attached
     * to its connection by {@see PrivateEntityManagerPass} (doctrine/dbal 4 only).
     */
    private function registerPrivateEntityManager(ContainerBuilder $container): void
    {
        $container->register(SeoKitEntityManager::class, SeoKitEntityManager::class)
            ->setArguments([new Reference('doctrine')])
            ->addTag('kernel.reset', ['method' => 'reset']);
        $container->register(SeoKitManagerRegistry::class, SeoKitManagerRegistry::class)
            ->setArguments([new Reference('doctrine'), new Reference(SeoKitEntityManager::class)]);
        foreach ([SeoSurfaceRepository::class, SeoSiteSettingsRepository::class] as $repository) {
            $container->getDefinition($repository)->setArgument('$registry', new Reference(SeoKitManagerRegistry::class));
        }
        if (PrivateEntityManagerPass::supportsRollbackMiddleware()) {
            $container->register(PrivateEntityManagerMiddleware::class, PrivateEntityManagerMiddleware::class)
                ->setArguments([new Reference(SeoKitEntityManager::class)])
                ->addTag('doctrine.middleware');
        }

        $subscriber  = $container->getDefinition(SeoRuntimeClearSubscriber::class);
        $resettables = $subscriber->getArgument('$resettables');
        if ($resettables instanceof IteratorArgument) {
            $values   = $resettables->getValues();
            $values[] = new Reference(SeoKitEntityManager::class, ContainerInterface::IGNORE_ON_UNINITIALIZED_REFERENCE);
            $resettables->setValues($values);
        }
    }

    /**
     * REQ-ORM-002: the listener only exists when a name differs from the mapped one.
     */
    private function registerTablePrefix(ContainerBuilder $container, string $prefix, string $tableNamePrefix): void
    {
        $container->setParameter(Configuration::ALIAS . '.doctrine.table_prefix', $prefix);
        $container->setParameter(Configuration::ALIAS . '.doctrine.table_name_prefix', $tableNamePrefix);
        // Table names are part of the schema: %env()% is not supported, so every published name is validated.
        if ($container->resolveEnvPlaceholders($prefix) !== $prefix || $container->resolveEnvPlaceholders($tableNamePrefix) !== $tableNamePrefix) {
            throw new InvalidConfigurationException('doctrine.table_prefix and doctrine.table_name_prefix do not support %env()%: the table names are part of the schema; set literal values.');
        }
        try {
            TablePrefixListener::validate($prefix, $tableNamePrefix);
        } catch (InvalidArgumentException $exception) {
            throw new InvalidConfigurationException($exception->getMessage(), 0, $exception);
        }
        if ($prefix === '' && $tableNamePrefix === TablePrefixListener::DEFAULT_TABLE_NAME_PREFIX) {
            return;
        }

        $listener = new Definition(TablePrefixListener::class);
        $listener->setArgument('$tablePrefix', $prefix);
        $listener->setArgument('$tableNamePrefix', $tableNamePrefix);
        $listener->addTag('doctrine.event_listener', ['event' => 'loadClassMetadata']);
        $container->setDefinition(TablePrefixListener::class, $listener);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function registerPageHead(ContainerBuilder $container, array $config): void
    {
        $pageHead = $config['page_head'] ?? [];
        $regions  = $pageHead['open_graph_regions'] ?? [];
        $container->setParameter(Configuration::ALIAS . '.page_head.open_graph_regions', $regions);

        $hreflang = new Definition(HreflangSetBuilder::class);
        $hreflang->setAutowired(true);
        $hreflang->setAutoconfigured(true);
        $hreflang->setArgument('$urls', new Reference(AbsoluteUrlBuilder::class));
        $hreflang->setArgument('$siteLocales', $config['locales'] ?? ['en']);
        $hreflang->setArgument('$defaultLocale', $config['default_locale'] ?? 'en');
        $container->setDefinition(HreflangSetBuilder::class, $hreflang);

        $yamlDefaults = new Definition(ConfigPageHeadDefaultsProvider::class);
        $yamlDefaults->setAutowired(true);
        $yamlDefaults->setAutoconfigured(true);
        $yamlDefaults->setArgument('$config', $config);
        $yamlDefaults->setArgument('$brand', new Reference(SeoKitBrand::class, ContainerInterface::NULL_ON_INVALID_REFERENCE));
        $yamlDefaults->setArgument('$urls', new Reference(AbsoluteUrlBuilder::class));
        $container->setDefinition(ConfigPageHeadDefaultsProvider::class, $yamlDefaults);
        $container->setAlias(PageHeadDefaultsProviderInterface::class, ConfigPageHeadDefaultsProvider::class);

        $resolver = new Definition(PageHeadResolver::class);
        $resolver->setAutowired(true);
        $resolver->setAutoconfigured(true);
        $resolver->setArgument('$urls', new Reference(AbsoluteUrlBuilder::class));
        $resolver->setArgument('$hreflangSetBuilder', new Reference(HreflangSetBuilder::class));
        $resolver->setArgument('$defaultsProvider', new Reference(PageHeadDefaultsProviderInterface::class));
        $resolver->setArgument('$siteGraphProvider', new Reference(PageHeadSiteGraphProviderInterface::class, ContainerInterface::NULL_ON_INVALID_REFERENCE));
        $resolver->setArgument('$titleComposer', new Reference(PageHeadTitleComposerInterface::class, ContainerInterface::NULL_ON_INVALID_REFERENCE));
        $resolver->setArgument('$openGraphRegions', $regions);
        $container->setDefinition(PageHeadResolver::class, $resolver);

        $context = new Definition(PageHeadContext::class);
        $context->setAutowired(true);
        $context->setAutoconfigured(true);
        $context->addTag('kernel.reset', ['method' => 'reset']);
        $container->setDefinition(PageHeadContext::class, $context);

        $bridge = new Definition(PageHeadRuntimeBridge::class);
        $bridge->setAutowired(true);
        $bridge->setAutoconfigured(true);
        $container->setDefinition(PageHeadRuntimeBridge::class, $bridge);

        $pencil = new Definition(SeoPencilCatalogFactory::class);
        $pencil->setAutowired(true);
        $pencil->setAutoconfigured(true);
        $container->setDefinition(SeoPencilCatalogFactory::class, $pencil);
    }

    /**
     * Spec 220 S6: the brand consumer, only with `brand.mode: auto` and brand-contracts installed. The provider is an
     * optional reference: without a BrandProviderInterface service the consumer reads no brand and every output stays
     * the configuration.
     *
     * @param array{mode: string, images: bool} $brand
     */
    private function registerBrand(ContainerBuilder $container, array $brand): void
    {
        if ($brand['mode'] !== Configuration::BRAND_AUTO || !interface_exists(BrandProviderInterface::class)) {
            return;
        }

        $container->register(SeoKitBrand::class, SeoKitBrand::class)
            ->setArguments([
                '$provider' => new Reference(BrandProviderInterface::class, ContainerInterface::NULL_ON_INVALID_REFERENCE),
                '$images'   => $brand['images'],
                '$logger'   => new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE),
            ]);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function registerAudit(ContainerBuilder $container, array $config): void
    {
        // SeoAuditRules + SeoAuditor are defined in Resources/config/services.yaml with
        // !tagged_iterator for subject providers. Do not setDefinition() them here — that
        // wiped the tagged iterator and left nowo:seo:audit with zero hosts (1.8.0 bug).

        $command = new Definition(SeoAuditCommand::class);
        $command->setAutowired(true);
        $command->setAutoconfigured(true);
        $command->setArgument('$locales', $config['locales'] ?? ['en']);
        $container->setDefinition(SeoAuditCommand::class, $command);
    }

    /**
     * Resolves `web_ui` / `security`, mapping the deprecated 1.x `admin` keys (a legacy key that is set replaces the
     * default; set together with its replacement to another value it is an error), and
     * enforces the fail-closed access contract (REQ-UI-002): an empty role list needs a custom checker or
     * `allow_unauthenticated`.
     *
     * @param array<string, mixed> $config processed configuration
     * @param list<string> $explicit new keys set explicitly by the host ({@see self::explicitWebUiKeys()})
     *
     * @return array{0: array{enabled: bool, settings: bool, surfaces: bool, path_prefix: string|null, layout_template: string|null, templates: array<string, string>, form_themes: list<string>, api_enabled: bool, api_csrf_protection: bool}, 1: array{access_roles: list<string>, access_checker: string|null, allow_unauthenticated: bool}}
     */
    public static function resolveWebUi(array $config, array $explicit = []): array
    {
        /** @var array{enabled: bool, settings: bool, surfaces: bool, path_prefix: string|null, layout_template: string|null, templates: array<string, string>, form_themes: list<string>, api_enabled: bool, api_csrf_protection: bool} $webUi */
        $webUi = $config['web_ui'];
        /** @var array{access_roles: list<string>, access_checker: string|null, allow_unauthenticated: bool} $security */
        $security = $config['security'];
        /** @var array<string, bool|string|null> $legacy */
        $legacy = $config['admin'] ?? [];

        foreach (['enabled', 'settings', 'surfaces', 'api_enabled', 'api_csrf_protection'] as $key) {
            if (is_bool($legacy[$key] ?? null)) {
                self::assertNoLegacyConflict('admin.' . $key, 'web_ui.' . $key, $legacy[$key], $webUi[$key], $explicit);
                $webUi[$key] = $legacy[$key];
            }
        }
        // Security switches must be literal booleans: an %env()% placeholder is a (truthy) string at this point.
        /** @var array<string, mixed> $switches */
        $switches = ['web_ui.enabled' => $config['web_ui']['enabled'] ?? null, 'web_ui.api_csrf_protection' => $config['web_ui']['api_csrf_protection'] ?? null, 'security.allow_unauthenticated' => $config['security']['allow_unauthenticated'] ?? null];
        foreach ($switches as $key => $value) {
            if (!is_bool($value)) {
                throw new InvalidArgumentException(sprintf('nowo_seo_kit.%s must be a literal boolean (no %%env()%% placeholder).', $key));
            }
        }
        foreach (['settings_template' => 'settings', 'surfaces_index_template' => 'surfaces_index', 'surfaces_form_template' => 'surfaces_form'] as $key => $page) {
            if (is_string($legacy[$key] ?? null) && $legacy[$key] !== '') {
                self::assertNoLegacyConflict('admin.' . $key, 'web_ui.templates.' . $page, $legacy[$key], $webUi['templates'][$page] ?? null, $explicit);
                $webUi['templates'][$page] = $legacy[$key];
            }
        }
        if (is_string($legacy['role'] ?? null)) {
            $role = trim($legacy['role']);
            if (self::isEnvPlaceholder($role)) {
                throw new InvalidArgumentException('nowo_seo_kit.admin.role must be a literal role name (no %env()% placeholder: the value would only be known at runtime, past the PUBLIC_ACCESS check); set nowo_seo_kit.security.access_roles.');
            }
            if ($role === '' || in_array($role, Configuration::PUBLIC_ATTRIBUTES, true)) {
                throw new InvalidArgumentException(sprintf('nowo_seo_kit.admin.role "%s" would open the admin UI to everybody; set nowo_seo_kit.security.access_roles (or allow_unauthenticated for a demo).', $legacy['role']));
            }
            self::assertNoLegacyConflict('admin.role', 'security.access_roles', [$role], $security['access_roles'], $explicit);
            $security['access_roles'] = [$role];
        }
        foreach ($security['access_roles'] as $role) {
            if (self::isEnvPlaceholder($role)) {
                throw new InvalidArgumentException('nowo_seo_kit.security.access_roles entries must be literal role names (no %env()% placeholder).');
            }
        }

        $checker = $security['access_checker'];
        if ($webUi['enabled'] && $security['access_roles'] === [] && ($checker === null || $checker === '') && !$security['allow_unauthenticated']) {
            throw new InvalidArgumentException('nowo_seo_kit.security.access_roles is empty: set at least one role, a custom security.access_checker, or security.allow_unauthenticated (demo only).');
        }

        return [$webUi, $security];
    }

    /**
     * A deprecated `admin.*` key and its replacement both set explicitly with different values is a configuration
     * error (a leftover legacy line must never weaken the migrated value silently).
     *
     * @param list<string> $explicit paths of the new keys set explicitly by the host (`web_ui.enabled`, …)
     */
    private static function assertNoLegacyConflict(string $legacyKey, string $newKey, mixed $legacyValue, mixed $newValue, array $explicit): void
    {
        if (in_array($newKey, $explicit, true) && $legacyValue !== $newValue) {
            throw new InvalidArgumentException(sprintf('nowo_seo_kit.%s and its replacement nowo_seo_kit.%s are both set with different values; remove the deprecated admin.* key.', $legacyKey, $newKey));
        }
    }

    /**
     * Symfony env placeholder (`%env(X)%` seen at build time): `env_<16 hex>_<name>_<hash>`.
     */
    private static function isEnvPlaceholder(string $value): bool
    {
        return preg_match('/env_[0-9a-f]{16}_/', $value) === 1;
    }

    /**
     * Paths of the `web_ui.*` / `security.access_roles` keys the host sets explicitly in any configuration file.
     *
     * @param array<int, mixed> $configs raw configurations
     *
     * @return list<string>
     */
    public static function explicitWebUiKeys(array $configs): array
    {
        $paths = [];
        foreach ($configs as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            foreach (is_array($raw['web_ui'] ?? null) ? $raw['web_ui'] : [] as $key => $value) {
                if ($key === 'templates' && is_array($value)) {
                    foreach (array_keys($value) as $page) {
                        $paths[] = 'web_ui.templates.' . $page;
                    }

                    continue;
                }
                $paths[] = 'web_ui.' . $key;
            }
            if (is_array($raw['security'] ?? null) && array_key_exists('access_roles', $raw['security'])) {
                $paths[] = 'security.access_roles';
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * @param array<string, mixed> $config
     * @param array{enabled: bool, settings: bool, surfaces: bool, path_prefix: string|null, layout_template: string|null, templates: array<string, string>, form_themes: list<string>, api_enabled: bool, api_csrf_protection: bool} $webUi
     * @param array{access_roles: list<string>, access_checker: string|null, allow_unauthenticated: bool} $security
     */
    private function registerAdmin(ContainerBuilder $container, array $config, array $webUi, array $security): void
    {
        $locales       = $config['locales'] ?? ['en'];
        $defaultLocale = $config['default_locale'] ?? 'en';

        $this->registerAccessChecker($container, $security);

        $areaNav = new Definition(SeoKitAreaNav::class);
        $areaNav->setArgument('$urlGenerator', new Reference('router'));
        $areaNav->setArgument('$settings', $webUi['settings']);
        $areaNav->setArgument('$surfaces', $webUi['surfaces']);
        $areaNav->setArgument('$accessChecker', new Reference(SeoKitAccessCheckerInterface::class));
        $areaNav->addTag(AreaNavProviderInterface::TAG);
        $container->setDefinition(SeoKitAreaNav::class, $areaNav);

        $pages = new Definition(SeoKitPages::class);
        $pages->setArgument('$layoutTemplate', $webUi['layout_template']);
        $pages->setArgument('$templates', $webUi['templates']);
        $pages->setArgument('$formThemes', $webUi['form_themes']);
        $pages->setArgument('$areaNav', new Reference(SeoKitAreaNav::class));
        $container->setDefinition(SeoKitPages::class, $pages);

        $settingsForm = new Definition(SeoSiteSettingsType::class);
        $settingsForm->setAutowired(true);
        $settingsForm->setAutoconfigured(true);
        $settingsForm->addTag('form.type');
        $container->setDefinition(SeoSiteSettingsType::class, $settingsForm);

        $surfaceForm = new Definition(SeoSurfaceType::class);
        $surfaceForm->setAutowired(true);
        $surfaceForm->setAutoconfigured(true);
        $surfaceForm->setArgument('$originUrlGuard', new Reference(OriginUrlGuard::class));
        $surfaceForm->addTag('form.type');
        $container->setDefinition(SeoSurfaceType::class, $surfaceForm);

        $filterForm = new Definition(SeoSurfaceLocaleFilterType::class);
        $filterForm->addTag('form.type');
        $container->setDefinition(SeoSurfaceLocaleFilterType::class, $filterForm);

        if ($webUi['settings']) {
            $settings = new Definition(SeoSiteSettingsController::class);
            $settings->setAutowired(true);
            $this->tagAsBundleController($settings);
            $settings->setArgument('$pages', new Reference(SeoKitPages::class));
            $settings->setArgument('$locales', $locales);
            $settings->setArgument('$defaultLocale', $defaultLocale);
            $container->setDefinition(SeoSiteSettingsController::class, $settings);
        }

        if ($webUi['surfaces']) {
            $surfaces = new Definition(SeoSurfaceController::class);
            $surfaces->setAutowired(true);
            $this->tagAsBundleController($surfaces);
            $surfaces->setArgument('$pages', new Reference(SeoKitPages::class));
            $surfaces->setArgument('$locales', $locales);
            $surfaces->setArgument('$defaultLocale', $defaultLocale);
            $container->setDefinition(SeoSurfaceController::class, $surfaces);
        }

        if ($webUi['api_enabled']) {
            $api = new Definition(SeoSurfaceApiController::class);
            $api->setAutowired(true);
            $this->tagAsBundleController($api);
            $api->setArgument('$csrfTokenManager', new Reference('security.csrf.token_manager', ContainerInterface::NULL_ON_INVALID_REFERENCE));
            $api->setArgument('$csrfProtection', $webUi['api_csrf_protection']);
            $api->setArgument('$locales', $locales);
            $container->setDefinition(SeoSurfaceApiController::class, $api);
        }
    }

    /**
     * Admin / API controllers are not autoconfigured: on Symfony >= 7.3 autoconfiguration tags a class carrying
     * #[Route] with `routing.controller`, and the host's default `routing.controllers` import would then load the
     * routes without the opt-in `nowo_seo_kit_admin` loader (bypassing `web_ui.path_prefix`, duplicating names). The
     * tags autoconfiguration would add for an AbstractController are set explicitly instead.
     */
    private function tagAsBundleController(Definition $definition): void
    {
        $definition->setAutoconfigured(false);
        $definition->addTag('controller.service_arguments');
        $definition->addTag('container.service_subscriber');
    }

    /**
     * REQ-UI-002: `allow_unauthenticated` → allow-all (demo only); `access_checker` → alias to the host service;
     * otherwise the role checker over `access_roles`.
     *
     * @param array{access_roles: list<string>, access_checker: string|null, allow_unauthenticated: bool} $security
     */
    private function registerAccessChecker(ContainerBuilder $container, array $security): void
    {
        if ($security['allow_unauthenticated']) {
            $container->setDefinition(AllowAllSeoKitAccessChecker::class, new Definition(AllowAllSeoKitAccessChecker::class));
            $container->setAlias(SeoKitAccessCheckerInterface::class, AllowAllSeoKitAccessChecker::class);

            return;
        }

        $checker = $security['access_checker'];
        if (is_string($checker) && $checker !== '') {
            $container->setAlias(SeoKitAccessCheckerInterface::class, $checker);

            return;
        }

        $default = new Definition(ConfigurableSeoKitAccessChecker::class);
        $default->setArgument('$authorizationChecker', new Reference('security.authorization_checker'));
        $default->setArgument('$accessRoles', $security['access_roles']);
        $container->setDefinition(ConfigurableSeoKitAccessChecker::class, $default);
        $container->setAlias(SeoKitAccessCheckerInterface::class, ConfigurableSeoKitAccessChecker::class);
    }

    public function getAlias(): string
    {
        return Configuration::ALIAS;
    }
}
