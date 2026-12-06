<?php

declare(strict_types=1);

namespace Yepr\Plugin\Workflow\Translations\Tests\Unit\Filter;

use PHPUnit\Framework\TestCase;
use Yepr\Plugin\System\Translations\Filter\SourceLanguageDefault;

final class SourceLanguageDefaultTest extends TestCase
{
    public function testAFirstVisitGetsTheSourceLanguage(): void
    {
        self::assertSame(['language' => 'en-GB'], SourceLanguageDefault::filters(null, false, 'en-GB'));
    }

    public function testOtherFiltersStay(): void
    {
        self::assertSame(
            ['stage' => '3', 'language' => 'en-GB'],
            SourceLanguageDefault::filters(['stage' => '3'], false, 'en-GB')
        );
    }

    public function testAClearedLanguageFilterStaysCleared(): void
    {
        self::assertNull(SourceLanguageDefault::filters(['search' => '', 'language' => ''], false, 'en-GB'));
    }

    public function testAChosenLanguageStays(): void
    {
        self::assertNull(SourceLanguageDefault::filters(['language' => 'nl-NL'], false, 'en-GB'));
    }

    public function testTheFilterFormDecides(): void
    {
        self::assertNull(SourceLanguageDefault::filters(null, true, 'en-GB'));
    }

    public function testNoSourceLanguageNoFilter(): void
    {
        self::assertNull(SourceLanguageDefault::filters(null, false, ''));
    }
}
