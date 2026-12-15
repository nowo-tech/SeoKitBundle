<?php

declare(strict_types=1);

namespace Nowo\SeoKitBundle\Tests\Support;

use Nowo\SeoKitBundle\Settings\SeoKitConfig;
use Nowo\SeoKitBundle\Settings\SeoKitConfigProviderInterface;

/**
 * Host-style provider whose value changes while the container stays alive (REQ-RUNTIME-004 worker tests).
 */
final class MutableSeoKitConfigProvider implements SeoKitConfigProviderInterface
{
    public function __construct(
        public SeoKitConfig $config = new SeoKitConfig(),
    ) {
    }

    public function current(): SeoKitConfig
    {
        return $this->config;
    }
}
