<?php

declare(strict_types=1);

namespace Yepr\Plugin\Workflow\Translations\Tests\Unit\Article;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yepr\Plugin\System\Translations\Article\EditLink;

/**
 * Which articles show no Edit link on the site.
 */
final class EditLinkTest extends TestCase
{
    /**
     * @return  iterable<string, array{string, string, bool}>
     */
    public static function cases(): iterable
    {
        yield 'a translation' => ['nl-NL', 'en-GB', true];
        yield 'another English is a translation too' => ['en-US', 'en-GB', true];
        yield 'the source language' => ['en-GB', 'en-GB', false];
        yield 'the source language, other case' => ['en-gb', 'en-GB', false];
        yield 'all languages' => ['*', 'en-GB', false];
        yield 'no language' => ['', 'en-GB', false];
        yield 'no source language known' => ['nl-NL', '', false];
    }

    #[DataProvider('cases')]
    public function testIsHidden(string $language, string $source, bool $expected): void
    {
        self::assertSame($expected, EditLink::isHidden($language, $source));
    }
}
