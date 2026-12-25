<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\ValueObject\PhpVersion;

$package = __DIR__;

return RectorConfig::configure()
    ->withPaths([
        $package . '/src',
        $package . '/tests',
        $package . '/examples',
        $package . '/bin/iblock-mvc',
    ])
    ->withSkip([
        // The legacy sample stays legacy on purpose.
        $package . '/examples/events/before',
        $package . '/examples/events/local/classes/Generated',
        // Stand-ins mirror the Bitrix signatures, including empty methods.
        $package . '/examples/events/support/bitrix.php',
    ])
    ->withPhpSets(php81: true)
    ->withPhpVersion(PhpVersion::PHP_81)
    ->withBootstrapFiles([$package . '/vendor/autoload.php'])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
        typeDeclarationDocblocks: true,
        phpunitCodeQuality: true,
        phpunitNarrowAsserts: true,
    );
