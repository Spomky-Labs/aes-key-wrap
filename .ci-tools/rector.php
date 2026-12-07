<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\PHPUnit\CodeQuality\Rector\Class_\PreferPHPUnitThisCallRector;
use Rector\PHPUnit\CodeQuality\Rector\ClassMethod\ReplaceTestAnnotationWithPrefixedFunctionRector;
use Rector\PHPUnit\Set\PHPUnitSetList;
use Rector\Set\ValueObject\SetList;
use Rector\ValueObject\PhpVersion;

$builder = RectorConfig::configure();
if (file_exists('/tools/.composer/vendor-bin/phpunit/vendor/autoload.php')) {
    $builder->withAutoloadPaths(['/tools/.composer/vendor-bin/phpunit/vendor/autoload.php']);
}
$builder->withSets([
    SetList::DEAD_CODE,
    PHPUnitSetList::PHPUNIT_CODE_QUALITY,
    PHPUnitSetList::ANNOTATIONS_TO_ATTRIBUTES,
]);
$builder->withPhpSets(php80: true);
$builder->withComposerBased(phpunit: true);
$builder->withPhpVersion(PhpVersion::PHP_80);
$builder->withPaths([
    __DIR__ . '/../src',
    __DIR__ . '/../tests',
    __DIR__ . '/../castor.php',
    __DIR__ . '/ecs.php',
    __DIR__ . '/rector.php',
]);
// PHPUnit 9, the only one PHP 8.0 and 8.1 have, finds the tests through their @test annotation: they keep it next to
// the #[Test] attribute. ReplaceTestAnnotationWithPrefixedFunctionRector would replace it with a "test" prefix, which
// PhpUnitTestAnnotationFixer of ECS turns back into the annotation.
$builder->withSkip([PreferPHPUnitThisCallRector::class, ReplaceTestAnnotationWithPrefixedFunctionRector::class]);
$builder->withParallel();
$builder->withImportNames();

return $builder;
