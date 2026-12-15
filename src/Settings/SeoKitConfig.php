<?php

declare(strict_types=1);

namespace Nowo\SeoKitBundle\Settings;

use function in_array;
use function is_string;
use function mb_strlen;
use function preg_match;
use function preg_match_all;
use function str_contains;
use function trim;

/**
 * Effective runtime settings of the bundle (1.26, REQ-RUNTIME-004). Immutable; validates every value it gets, so a
 * provider is never trusted.
 *
 * - `titleTemplate`: an override of `defaults.title_template`. Null means "no override" and is what a value that does
 *   not pass {@see self::validTitleTemplate()} becomes. The template is plain text with the placeholders
 *   {@see self::PLACEHOLDERS}: it is trimmed, at most {@see self::MAX_LENGTH} characters, holds no control character
 *   and must contain `{title}` (a template without it would give every page the same title). Any other `{token}` is
 *   refused, so a stored template can never pull a route parameter or a runtime variable into the title. Markup in it
 *   is data: the title is printed escaped (`<title>`, `og:title`, `twitter:title`).
 */
final readonly class SeoKitConfig
{
    /** Placeholders a title template may use. */
    public const PLACEHOLDERS = ['title', 'site_name', 'separator'];

    public const MAX_LENGTH = 200;

    /** Document title template replacing `defaults.title_template`; null = no override. */
    public ?string $titleTemplate;

    /**
     * @param mixed $titleTemplate `title_template`
     */
    public function __construct(mixed $titleTemplate = null)
    {
        $this->titleTemplate = is_string($titleTemplate) ? self::validTitleTemplate($titleTemplate) : null;
    }

    /**
     * The trimmed template, or null when it is empty, too long, holds a control character, lacks `{title}` or uses a
     * placeholder outside {@see self::PLACEHOLDERS}.
     */
    public static function validTitleTemplate(string $template): ?string
    {
        $template = trim($template);
        if ($template === '' || mb_strlen($template) > self::MAX_LENGTH || preg_match('/[\x00-\x1F\x7F]/', $template) === 1) {
            return null;
        }
        if (!str_contains($template, '{title}')) {
            return null;
        }
        preg_match_all('/\{([^{}]*)\}/', $template, $tokens);
        foreach ($tokens[1] as $token) {
            if (!in_array($token, self::PLACEHOLDERS, true)) {
                return null;
            }
        }

        return $template;
    }
}
