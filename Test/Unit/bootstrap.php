<?php
/*
 * Copyright © 2026 Studio Raz. All rights reserved.
 * See LICENCE file for license details.
 */

declare(strict_types=1);

/**
 * Unit-test bootstrap. Run from a Magento project root that has this module checked out
 * (e.g. module/studioraz/magento2-base) so that the project's vendor autoloader is available:
 *
 *   vendor/bin/phpunit -c module/studioraz/magento2-base/Test/Unit/phpunit.xml.dist
 */

$candidates = [
    getenv('MAGENTO_ROOT') ? getenv('MAGENTO_ROOT') . '/vendor/autoload.php' : null,
    __DIR__ . '/../../../../../vendor/autoload.php',// module/studioraz/<module> inside a project root
    __DIR__ . '/../../vendor/autoload.php',// module installed standalone
];

$loader = null;
foreach (array_filter($candidates) as $candidate) {
    if (is_file($candidate)) {
        $loader = require $candidate;
        break;
    }
}

if ($loader === null) {
    throw new RuntimeException('Composer autoloader not found. Set MAGENTO_ROOT to the Magento project root.');
}

// Prepended: vendor/ may hold another SR_Base release, the tests must load this checkout.
$loader->addPsr4('SR\\Base\\', dirname(__DIR__, 2) . '/', true);
