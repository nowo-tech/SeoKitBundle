<?php

declare(strict_types=1);

namespace Nowo\SeoKitBundle\Tests\Unit\Settings;

use Nowo\InstanceSettingsBundle\NowoInstanceSettingsBundle;
use Nowo\InstanceSettingsBundle\Section\SettingField;
use Nowo\SeoKitBundle\DependencyInjection\Configuration;
use Nowo\SeoKitBundle\DependencyInjection\SeoKitExtension;
use Nowo\SeoKitBundle\Model\SeoMetadata;
use Nowo\SeoKitBundle\Service\SeoDefaultsProviderInterface;
use Nowo\SeoKitBundle\Service\SeoMetadataResolver;
use Nowo\SeoKitBundle\Service\SeoPathBuilder;
use Nowo\SeoKitBundle\Service\SeoRuntime;
use Nowo\SeoKitBundle\Service\SeoTemplateRenderer;
use Nowo\SeoKitBundle\Settings\ConfiguredSeoKitConfigProvider;
use Nowo\SeoKitBundle\Settings\InstanceSettingsSeoKitConfigProvider;
use Nowo\SeoKitBundle\Settings\SeoKitConfig;
use Nowo\SeoKitBundle\Settings\SeoKitConfigProviderInterface;
use Nowo\SeoKitBundle\Settings\SeoKitRuntimeSettingsSection;
use Nowo\SeoKitBundle\Settings\SeoKitSettings;
use Nowo\SeoKitBundle\Tests\Support\MutableSeoKitConfigProvider;
use Nowo\SeoKitBundle\Tests\Support\RecordingInstanceSettings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use RuntimeException;
use Stringable;
use Symfony\Component\Config\Definition\ArrayNode;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\NodeInterface;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\Config\Definition\PrototypedArrayNode;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Validation;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

use function array_filter;
use function array_keys;
use function array_map;
use function array_pop;
use function array_values;
use function dirname;
use function iterator_to_array;
use function json_encode;
use function sort;
use function str_repeat;
use function substr_count;

use const JSON_THROW_ON_ERROR;

/**
 * REQ-RUNTIME-004 (1.26): the settings port, its value object, the declared settings, the Instance Settings provider and
 * section, and the consumer (the document title template).
 */
#[CoversClass(SeoKitConfig::class)]
#[CoversClass(ConfiguredSeoKitConfigProvider::class)]
#[CoversClass(InstanceSettingsSeoKitConfigProvider::class)]
#[CoversClass(SeoKitRuntimeSettingsSection::class)]
#[CoversClass(SeoKitSettings::class)]
#[CoversClass(SeoKitExtension::class)]
#[CoversClass(SeoMetadataResolver::class)]
final class RuntimeSettingsTest extends TestCase
{
    public function testNoOverrideByDefault(): void
    {
        self::assertNull((new SeoKitConfig())->titleTemplate);
        self::assertNull((new ConfiguredSeoKitConfigProvider())->current()->titleTemplate);
    }

    public function testEveryValueIsValidated(): void
    {
        self::assertSame('{title} - {site_name}', (new SeoKitConfig('  {title} - {site_name}  '))->titleTemplate);
        self::assertSame('{title}{separator}{site_name}', (new SeoKitConfig('{title}{separator}{site_name}'))->titleTemplate);
        foreach ([
            '', '   ', 'No placeholder', '{site_name} only', '{title} {slug}', '{title} {_csrf_token}', '{title} {}', "{title}\x01x",
            "{ti\ttle}", '{title}' . str_repeat('x', SeoKitConfig::MAX_LENGTH),
        ] as $refused) {
            self::assertNull((new SeoKitConfig($refused))->titleTemplate, $refused);
        }
        foreach ([60, 6.5, true, [], null] as $notAString) {
            self::assertNull((new SeoKitConfig($notAString))->titleTemplate);
        }
        // Markup is data (it is printed escaped), so it is not refused.
        self::assertSame('{title} <b>', (new SeoKitConfig('{title} <b>'))->titleTemplate);
    }

    public function testInstanceSettingsProviderReadsTheStoreOnEveryCall(): void
    {
        $settings = new RecordingInstanceSettings();
        $provider = new InstanceSettingsSeoKitConfigProvider($settings);

        self::assertNull($provider->current()->titleTemplate, 'an empty field means no override');

        $settings->values = ['seo_kit.title_template' => '{title} · {site_name}'];
        self::assertSame('{title} · {site_name}', $provider->current()->titleTemplate);

        $settings->values = ['seo_kit.title_template' => '{title} {api_key}'];
        self::assertNull($provider->current()->titleTemplate);
    }

    public function testOnlyRuntimeKeysAreRead(): void
    {
        $settings = new RecordingInstanceSettings(['seo_kit.indexable' => false, 'seo_kit.robots.disallow' => '/']);
        (new InstanceSettingsSeoKitConfigProvider($settings))->current();

        self::assertSame(array_map(static fn (string $key): string => 'seo_kit.' . $key, SeoKitSettings::runtimeKeys()), $settings->keys);
        self::assertSame([], $settings->secretKeys);
    }

    public function testAStoreThatCannotBeReadFallsBackAndLogsTheClassOnly(): void
    {
        $logger = new class extends AbstractLogger {
            /** @var list<array{mixed, string|Stringable, array<mixed>}> */
            public array $records = [];

            public function log($level, string|Stringable $message, array $context = []): void
            {
                $this->records[] = [$level, $message, $context];
            }
        };
        $settings = new RecordingInstanceSettings([], new RuntimeException('detail that must not leak'));

        self::assertNull((new InstanceSettingsSeoKitConfigProvider($settings, $logger))->current()->titleTemplate);
        self::assertSame(['exception_class' => RuntimeException::class], $logger->records[0][2]);
        self::assertStringNotContainsString('must not leak', json_encode($logger->records, JSON_THROW_ON_ERROR));

        // No logger: still falls back.
        self::assertNull((new InstanceSettingsSeoKitConfigProvider($settings))->current()->titleTemplate);
    }

    public function testDeclaredSettingsAndRuntimeKeys(): void
    {
        self::assertSame(SeoKitSettings::SETTINGS, SeoKitSettings::settings());
        self::assertSame(['title_template'], SeoKitSettings::runtimeKeys());
        self::assertSame([], $this->keysWhere('secret', true));
        self::assertSame(['title_template'], $this->keysWhere('env_only', false));

        // Rule 6: indexing, robots, the canonical host, access and wiring stay env-only.
        $envOnly = $this->keysWhere('env_only', true);
        foreach (['indexable', 'base_url', 'x_robots_tag.enabled', 'robots.disallow', 'defaults.robots', 'security.access_roles', 'security.allow_unauthenticated', 'persistence.enabled', 'runtime_settings.source'] as $key) {
            self::assertContains($key, $envOnly);
        }
    }

    public function testDeclaredSettingsAreEveryConfigurationKey(): void
    {
        $tree     = (new Configuration())->getConfigTreeBuilder()->buildTree();
        $leaves   = $this->leaves($tree);
        $declared = array_map(static fn (array $setting): string => $setting['config'], array_values(SeoKitSettings::SETTINGS));

        sort($leaves);
        sort($declared);
        self::assertSame($leaves, $declared, 'docs/CONFIGURATION.md and SeoKitSettings::SETTINGS list every configuration key');
    }

    public function testSectionDeclaresTheRuntimeFieldsOnly(): void
    {
        $section = new SeoKitRuntimeSettingsSection();
        self::assertSame('seo_kit', $section->getName());
        self::assertSame('NowoSeoKitBundle', $section->getTranslationDomain());
        self::assertSame('settings.seo_kit.label', $section->getLabel());
        self::assertSame('settings.seo_kit.intro', $section->getIntro());
        self::assertSame('tabler:seo', $section->getIcon());

        $fields = iterator_to_array($section->getFields(), false);
        self::assertSame(SeoKitSettings::runtimeKeys(), array_map(static fn (SettingField $field): string => $field->name, $fields));

        // The constraints refuse what SeoKitConfig refuses.
        $validator = Validation::createValidator();
        $field     = $fields[0];
        self::assertCount(0, $validator->validate('{title} | {site_name}', [...$field->constraints]));
        self::assertCount(0, $validator->validate(null, [...$field->constraints]));
        self::assertCount(1, $validator->validate('{title} {slug}', [...$field->constraints]));
        self::assertCount(1, $validator->validate(str_repeat('a', SeoKitConfig::MAX_LENGTH + 1), array_values(array_filter([...$field->constraints], static fn (mixed $c): bool => !$c instanceof Callback))));
    }

    public function testExtensionDefaultsToTheConfiguredProvider(): void
    {
        $container = $this->loaded([]);

        self::assertSame(ConfiguredSeoKitConfigProvider::class, (string) $container->getAlias(SeoKitConfigProviderInterface::class));
        self::assertTrue($container->getAlias(SeoKitConfigProviderInterface::class)->isPublic());
        self::assertFalse($container->hasDefinition(SeoKitRuntimeSettingsSection::class));
        self::assertFalse($container->hasDefinition(InstanceSettingsSeoKitConfigProvider::class));

        $argument = $container->getDefinition(SeoMetadataResolver::class)->getArgument('$settings');
        self::assertInstanceOf(Reference::class, $argument);
        self::assertSame(SeoKitConfigProviderInterface::class, (string) $argument);
    }

    public function testExtensionRegistersTheInstanceSettingsProviderAndSectionOnOptIn(): void
    {
        $container = $this->loaded(['runtime_settings' => ['source' => 'instance_settings']]);

        self::assertSame(InstanceSettingsSeoKitConfigProvider::class, (string) $container->getAlias(SeoKitConfigProviderInterface::class));
        self::assertTrue($container->getDefinition(SeoKitRuntimeSettingsSection::class)->hasTag(NowoInstanceSettingsBundle::SECTION_TAG));
        self::assertTrue($container->hasDefinition(ConfiguredSeoKitConfigProvider::class));
    }

    public function testOptInWithoutInstanceSettingsFailsTheBuild(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('nowo-tech/instance-settings-bundle is not installed');
        (new SeoKitExtension('App\\Missing\\InstanceSettingsInterface'))
            ->load([['runtime_settings' => ['source' => 'instance_settings']]], new ContainerBuilder());
    }

    public function testUnknownSourceIsRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        (new Processor())->processConfiguration(new Configuration(), [['runtime_settings' => ['source' => 'database']]]);
    }

    public function testTheResolverAsksThePortOnEveryResolutionWithoutARebuild(): void
    {
        $provider = new MutableSeoKitConfigProvider();
        $request  = Request::create('https://example.com/');
        $request->attributes->set('_route', 'app_home');
        $request->setLocale('en');
        $stack = new RequestStack();
        $stack->push($request);
        $resolver = $this->resolver($stack, $provider);

        self::assertSame('Home | Site', $resolver->resolve()->title);

        $provider->config = new SeoKitConfig('{title} — {site_name}');
        self::assertSame('Home — Site', $resolver->resolve()->title);

        // An invalid stored value is no override: the configuration applies again.
        $provider->config = new SeoKitConfig('{title} {slug}');
        self::assertSame('Home | Site', $resolver->resolve()->title);
    }

    public function testADefaultsProviderStillWinsOverAStoredTemplate(): void
    {
        $request = Request::create('https://example.com/');
        $request->attributes->set('_route', 'app_home');
        $request->setLocale('en');
        $stack = new RequestStack();
        $stack->push($request);
        $host = new class implements SeoDefaultsProviderInterface {
            public function getDefaults(): array
            {
                return ['title_template' => '{title} / host'];
            }
        };

        $resolver = $this->resolver($stack, new MutableSeoKitConfigProvider(new SeoKitConfig('{title} — {site_name}')), [$host]);

        self::assertSame('Home / host', $resolver->resolve()->title);
    }

    public function testAStoredTemplateWithMarkupIsPrintedEscapedInEveryTitleTag(): void
    {
        $request = Request::create('https://example.com/');
        $request->attributes->set('_route', 'app_home');
        $request->setLocale('en');
        $stack = new RequestStack();
        $stack->push($request);
        $resolver = $this->resolver($stack, new MutableSeoKitConfigProvider(new SeoKitConfig('{title}</title><script>alert(1)</script>"><img src=x onerror=alert(2)>')));

        $html = $this->render($resolver->resolve());

        self::assertStringNotContainsString('<script>alert(1)', $html);
        self::assertStringNotContainsString('<img src=x', $html);
        self::assertStringContainsString('Home&lt;/title&gt;&lt;script&gt;alert(1)&lt;/script&gt;&quot;&gt;&lt;img src=x onerror=alert(2)&gt;', $html);
        self::assertGreaterThanOrEqual(3, substr_count($html, '&lt;script&gt;'), '<title>, og:title and twitter:title');
    }

    /**
     * @return list<string>
     */
    private function keysWhere(string $flag, bool $value): array
    {
        return array_keys(array_filter(SeoKitSettings::settings(), static fn (array $setting): bool => $setting[$flag] === $value));
    }

    /**
     * @return list<string>
     */
    private function leaves(NodeInterface $root): array
    {
        $leaves = [];
        $stack  = [[$root, '']];
        while ($stack !== []) {
            [$node, $path] = array_pop($stack);
            if ($node instanceof PrototypedArrayNode && $node->getPrototype() instanceof ArrayNode) {
                $stack[] = [$node->getPrototype(), $path . '.*'];
            } elseif ($node instanceof ArrayNode && !$node instanceof PrototypedArrayNode) {
                foreach ($node->getChildren() as $name => $child) {
                    $stack[] = [$child, $path === '' ? $name : $path . '.' . $name];
                }
            } else {
                $leaves[] = $path;
            }
        }

        return $leaves;
    }

    /**
     * @param iterable<SeoDefaultsProviderInterface> $providers
     */
    private function resolver(RequestStack $stack, SeoKitConfigProviderInterface $settings, iterable $providers = []): SeoMetadataResolver
    {
        $config = $this->config();

        return new SeoMetadataResolver(
            $config,
            $stack,
            new SeoRuntime(),
            new SeoTemplateRenderer(),
            new SeoPathBuilder($config),
            $this->createMock(UrlGeneratorInterface::class),
            $providers,
            null,
            $settings,
        );
    }

    private function render(SeoMetadata $meta): string
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 3) . '/src/Resources/views'));

        return $twig->render('seo/head.html.twig', ['seo_include_title' => true, 'seo' => $meta]);
    }

    /**
     * @return array<string, mixed>
     */
    private function config(): array
    {
        return [
            'enabled'        => true,
            'default_locale' => 'en',
            'locales'        => ['en'],
            'base_url'       => 'https://example.com',
            'defaults'       => [
                'site_name'          => 'Site',
                'title_separator'    => ' | ',
                'title_template'     => '{title}{separator}{site_name}',
                'canonical_enabled'  => true,
                'hreflang_enabled'   => false,
                'x_default_hreflang' => false,
                'open_graph'         => ['enabled' => true, 'type' => 'website', 'image' => null, 'image_width' => null, 'image_height' => null, 'site_name' => null],
                'twitter'            => ['enabled' => true, 'card' => 'summary_large_image', 'site' => null, 'creator' => null, 'image' => null],
                'json_ld'            => ['enabled' => false, 'organization' => [], 'extra' => []],
            ],
            'pages' => [
                'app_home' => ['title' => 'Home', 'path' => '/'],
            ],
            'slug_routes' => [],
            'slugs'       => [],
        ];
    }

    /**
     * @param array<string, mixed> $config
     */
    private function loaded(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder();
        (new SeoKitExtension())->load([$config], $container);

        return $container;
    }
}
