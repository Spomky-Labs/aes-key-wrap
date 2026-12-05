<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Set\ValueObject\SetList;
use Rector\ValueObject\PhpVersion;

$builder = RectorConfig::configure();
// PHPUnit is not a dependency of the project: it comes with the phpqa image. Loading its autoloader at bootstrap lets
// Rector see PHPUnit\Framework\TestCase, which the test classes extend.
if (file_exists('/tools/.composer/vendor-bin/phpunit/vendor/autoload.php')) {
    $builder->withBootstrapFiles(['/tools/.composer/vendor-bin/phpunit/vendor/autoload.php']);
}
$builder->withSets([SetList::DEAD_CODE]);
$builder->withPhpSets(php80: true);
$builder->withPhpVersion(PhpVersion::PHP_80);
$builder->withPaths([
    __DIR__ . '/../src',
    __DIR__ . '/../tests',
    __DIR__ . '/../castor.php',
    __DIR__ . '/ecs.php',
    __DIR__ . '/rector.php',
]);
$builder->withParallel();
$builder->withImportNames(importDocBlockNames: false, importShortClasses: false);

return $builder;
