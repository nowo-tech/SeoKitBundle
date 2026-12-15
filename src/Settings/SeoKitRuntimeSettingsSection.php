<?php

declare(strict_types=1);

namespace Nowo\SeoKitBundle\Settings;

use Nowo\InstanceSettingsBundle\Section\AbstractSettingsSection;
use Nowo\InstanceSettingsBundle\Section\SettingField;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

use function is_string;

/**
 * The `seo_kit` Instance Settings section (1.26, REQ-RUNTIME-004): the runtime settings of {@see SeoKitSettings} that
 * may come from the database. Registered only with `runtime_settings.source: instance_settings`. A field left empty
 * keeps the bundle configuration ({@see InstanceSettingsSeoKitConfigProvider}). The constraints match the validation
 * of {@see SeoKitConfig}.
 */
final class SeoKitRuntimeSettingsSection extends AbstractSettingsSection
{
    /**
     * `seo_kit`.
     */
    public function getName(): string
    {
        return SeoKitSettings::SECTION;
    }

    /**
     * Title key.
     */
    public function getLabel(): string
    {
        return 'settings.seo_kit.label';
    }

    /**
     * `NowoSeoKitBundle`.
     */
    public function getTranslationDomain(): string
    {
        return 'NowoSeoKitBundle';
    }

    /**
     * Intro key.
     */
    public function getIntro(): string
    {
        return 'settings.seo_kit.intro';
    }

    /**
     * UiKit icon.
     */
    public function getIcon(): string
    {
        return 'tabler:seo';
    }

    /**
     * Fields in form order.
     *
     * @return iterable<SettingField>
     */
    public function getFields(): iterable
    {
        yield SettingField::string(SeoKitSettings::TITLE_TEMPLATE, null, 'settings.seo_kit.title_template', 'settings.seo_kit.title_template_help', constraints: [
            new Length(max: SeoKitConfig::MAX_LENGTH),
            new Callback(static function (mixed $value, ExecutionContextInterface $context): void {
                if (is_string($value) && $value !== '' && SeoKitConfig::validTitleTemplate($value) === null) {
                    $context->buildViolation('settings.seo_kit.title_template_invalid')->setTranslationDomain('NowoSeoKitBundle')->addViolation();
                }
            }),
        ]);
    }
}
