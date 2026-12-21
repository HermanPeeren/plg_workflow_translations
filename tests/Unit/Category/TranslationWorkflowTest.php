<?php

declare(strict_types=1);

namespace Yepr\Plugin\Workflow\Translations\Tests\Unit\Category;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yepr\Plugin\System\Translations\Category\TranslationWorkflow;

/**
 * Which workflow a category of translated articles gets when it is saved.
 */
final class TranslationWorkflowTest extends TestCase
{
    /**
     * @return  iterable<string, array{string, mixed, ?int}>
     */
    public static function cases(): iterable
    {
        yield 'a new Greek category, no setting' => ['el-GR', null, 2];
        yield 'empty' => ['el-GR', '', 2];
        yield 'inherit' => ['el-GR', 'inherit', 2];
        yield 'use_inherited' => ['el-GR', 'use_inherited', 2];
        yield 'use_default' => ['el-GR', 'use_default', 2];
        yield 'a workflow chosen' => ['el-GR', '3', null];
        yield 'a workflow chosen, as a number' => ['el-GR', 3, null];
        yield 'zero names none' => ['el-GR', '0', 2];
        yield 'the source language' => ['en-GB', null, null];
        yield 'all languages' => ['*', null, null];
        yield 'no language' => ['', null, null];
    }

    #[DataProvider('cases')]
    public function testTheWorkflow(string $language, mixed $current, ?int $expected): void
    {
        self::assertSame($expected, TranslationWorkflow::for($language, 'en-GB', $current, 2));
    }

    public function testNoWorkflowForTranslationsLeavesEveryCategory(): void
    {
        self::assertNull(TranslationWorkflow::for('el-GR', 'en-GB', null, 0));
    }
}
