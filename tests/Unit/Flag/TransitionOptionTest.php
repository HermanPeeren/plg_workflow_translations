<?php

declare(strict_types=1);

namespace Yepr\Plugin\Workflow\Translations\Tests\Unit\Flag;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yepr\Plugin\Workflow\Translations\Flag\TransitionOption;

final class TransitionOptionTest extends TestCase
{
    /**
     * @return iterable<string, array{mixed, int|null}>
     */
    public static function transitions(): iterable
    {
        yield 'yes, JSON'        => [(object) ['options' => '{"translations_no_need":"1"}'], 1];
        yield 'no, JSON'         => [(object) ['options' => '{"translations_no_need":"0","publishing":"1"}'], 0];
        yield 'unchanged, JSON'  => [(object) ['options' => '{"translations_no_need":""}'], null];
        yield 'not set'          => [(object) ['options' => '{"publishing":"1"}'], null];
        yield 'array'            => [(object) ['options' => ['translations_no_need' => 1]], 1];
        yield 'registry-like'    => [(object) ['options' => new class () {
            public function get(string $name, mixed $default = null): mixed
            {
                return $name === 'translations_no_need' ? '0' : $default;
            }
        }], 0];
        yield 'other value'      => [(object) ['options' => '{"translations_no_need":"2"}'], null];
        yield 'broken JSON'      => [(object) ['options' => '{'], null];
        yield 'no options'       => [(object) [], null];
        yield 'not a transition' => [false, null];
    }

    #[DataProvider('transitions')]
    public function testTheOption(mixed $transition, ?int $expected): void
    {
        self::assertSame($expected, TransitionOption::of($transition));
    }
}
