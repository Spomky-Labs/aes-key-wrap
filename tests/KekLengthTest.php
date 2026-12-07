<?php

declare(strict_types=1);

namespace AESKW\Tests;

use AESKW\A128KW;
use AESKW\A192KW;
use AESKW\A256KW;
use AESKW\AESKW;
use AESKW\Wrapper;
use const E_USER_DEPRECATED;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use function sprintf;
use Throwable;

/**
 * Each class takes a key-encryption key of the size of its AES variant: 16, 24 or 32 bytes. OpenSSL pads a shorter
 * one with zero bytes and truncates a longer one, so any other length is deprecated after a successful operation.
 *
 * @internal
 */
final class KekLengthTest extends TestCase
{
    private const KEY = '00112233445566778899AABBCCDDEEFF0001020304050607';

    /**
     * @return iterable<string, array{class-string<Wrapper>, int, int}>
     */
    public static function wrongLengths(): iterable
    {
        $classes = [
            A128KW::class => 16,
            A192KW::class => 24,
            A256KW::class => 32,
        ];
        foreach ($classes as $class => $expected) {
            $lengths = array_unique([0, 1, $expected - 1, $expected + 1, 16, 24, 32, 64]);
            foreach ($lengths as $length) {
                if ($length === $expected) {
                    continue;
                }
                yield sprintf('%s with %d bytes', $class, $length) => [$class, $length, $expected];
            }
        }
    }

    /**
     * @return iterable<string, array{class-string<Wrapper>, int}>
     */
    public static function exactLengths(): iterable
    {
        yield 'A128KW' => [A128KW::class, 16];
        yield 'A192KW' => [A192KW::class, 24];
        yield 'A256KW' => [A256KW::class, 32];
    }

    /**
     * @return iterable<string, array{bool, string}>
     */
    public static function modes(): iterable
    {
        yield 'RFC 3394, 16 bytes' => [false, '00112233445566778899AABBCCDDEEFF'];
        yield 'RFC 3394, 24 bytes' => [false, self::KEY];
        yield 'RFC 5649, 7 bytes' => [true, '466F7250617369'];
        yield 'RFC 5649, 20 bytes' => [true, 'C37B7E6492584340BED12207808941155068F738'];
    }

    /**
     * @test
     *
     * @dataProvider wrongLengths
     *
     * @param class-string<Wrapper> $class
     */
    #[Test]
    #[DataProvider('wrongLengths')]
    public function wrappingWithAKekOfAnotherLengthIsDeprecated(string $class, int $length, int $expected): void
    {
        $kek = self::kek($length);
        $key = hex2bin(self::KEY);
        $effectiveKek = substr(str_pad($kek, $expected, "\0"), 0, $expected);

        $deprecations = self::deprecations(static fn (): string => $class::wrap($kek, $key), $wrapped);

        static::assertSame([self::message($length, $class, $expected)], $deprecations);
        static::assertSame($class::wrap($effectiveKek, $key), $wrapped);
    }

    /**
     * @test
     *
     * @dataProvider wrongLengths
     *
     * @param class-string<Wrapper> $class
     */
    #[Test]
    #[DataProvider('wrongLengths')]
    public function unwrappingWithAKekOfAnotherLengthIsDeprecated(string $class, int $length, int $expected): void
    {
        $kek = self::kek($length);
        $key = hex2bin(self::KEY);
        $effectiveKek = substr(str_pad($kek, $expected, "\0"), 0, $expected);
        $wrapped = $class::wrap($effectiveKek, $key);

        $deprecations = self::deprecations(static fn (): string => $class::unwrap($kek, $wrapped), $unwrapped);

        static::assertSame([self::message($length, $class, $expected)], $deprecations);
        static::assertSame($key, $unwrapped);
    }

    /**
     * @test
     *
     * @dataProvider modes
     */
    #[Test]
    #[DataProvider('modes')]
    public function bothModesAreCovered(bool $paddingEnabled, string $key): void
    {
        $key = hex2bin($key);
        $kek = self::kek(10);
        $effectiveKek = str_pad($kek, 16, "\0");

        $deprecations = self::deprecations(
            static fn (): string => A128KW::wrap($kek, $key, $paddingEnabled),
            $wrapped
        );
        static::assertSame([self::message(10, A128KW::class, 16)], $deprecations);
        static::assertSame(A128KW::wrap($effectiveKek, $key, $paddingEnabled), $wrapped);

        $deprecations = self::deprecations(
            static fn (): string => A128KW::unwrap($kek, $wrapped, $paddingEnabled),
            $unwrapped
        );
        static::assertSame([self::message(10, A128KW::class, 16)], $deprecations);
        static::assertSame($key, $unwrapped);
    }

    /**
     * @test
     *
     * @dataProvider wrongLengths
     *
     * @param class-string<Wrapper> $class
     */
    #[Test]
    #[DataProvider('wrongLengths')]
    public function aFailedUnwrapIsNotReportedAsDeprecated(string $class, int $length, int $expected): void
    {
        $wrapped = $class::wrap(self::kek($expected, 'other'), hex2bin(self::KEY));

        $deprecations = self::deprecations(static fn (): string => $class::unwrap(self::kek($length), $wrapped), $result);

        static::assertSame([], $deprecations);
        static::assertInstanceOf(InvalidArgumentException::class, $result);
        static::assertSame('Integrity check failed!', $result->getMessage());
    }

    /**
     * @test
     *
     * @dataProvider exactLengths
     *
     * @param class-string<Wrapper> $class
     */
    #[Test]
    #[DataProvider('exactLengths')]
    public function aKekOfTheExactLengthIsNotDeprecated(string $class, int $length): void
    {
        $kek = self::kek($length);
        foreach (self::modes() as [$paddingEnabled, $key]) {
            $key = hex2bin($key);

            $deprecations = self::deprecations(
                static fn (): string => $class::unwrap($kek, $class::wrap($kek, $key, $paddingEnabled), $paddingEnabled),
                $unwrapped
            );

            static::assertSame([], $deprecations);
            static::assertSame($key, $unwrapped);
        }
    }

    /**
     * A class of the application may use the trait with a cipher name of its own.
     *
     * @test
     */
    #[Test]
    public function aCipherTheLibraryDoesNotKnowIsLeftAlone(): void
    {
        $class = (new class() implements Wrapper {
            use AESKW;

            protected static function getMethod(): string
            {
                return 'AES-256-ECB';
            }
        })::class;
        $kek = self::kek(32);
        $key = hex2bin(self::KEY);

        $deprecations = self::deprecations(
            static fn (): string => $class::unwrap($kek, $class::wrap($kek, $key)),
            $unwrapped
        );

        static::assertSame([], $deprecations);
        static::assertSame($key, $unwrapped);
        static::assertSame(A256KW::wrap($kek, $key), $class::wrap($kek, $key));
    }

    private static function kek(int $length, string $seed = 'kek'): string
    {
        return substr(str_repeat(hash('sha512', $seed, true), 2), 0, $length);
    }

    private static function message(int $length, string $class, int $expected): string
    {
        return sprintf(
            'Since spomky-labs/aes-key-wrap 7.1: Using a key-encryption key of %d bytes with "%s" is deprecated and will not be possible in 8.0.0: the key-encryption key must have exactly %d bytes.',
            $length,
            $class,
            $expected
        );
    }

    /**
     * Runs the operation with an error handler of its own, so that the result does not depend on the PHPUnit version
     * or on its configuration, and returns the deprecations it triggered. The result of the operation, or what it
     * threw, is written into $result.
     *
     * @param callable(): string $operation
     *
     * @return list<string>
     */
    private static function deprecations(callable $operation, mixed &$result): array
    {
        $deprecations = [];
        set_error_handler(static function (int $level, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, E_USER_DEPRECATED);
        try {
            $result = $operation();
        } catch (Throwable $throwable) {
            $result = $throwable;
        } finally {
            restore_error_handler();
        }

        return $deprecations;
    }
}
