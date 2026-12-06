<?php

declare(strict_types=1);

namespace Yepr\Plugin\Workflow\Translations\Tests\Support;

use Yepr\Plugin\Workflow\Translations\Flag\FlagStore;

/**
 * The queue rows as a map, with the same rule as the database: a row is only made for 1.
 */
final class MemoryFlagStore implements FlagStore
{
    /**
     * @var array<int, int>  article ID => do_not_translate
     */
    public array $flags = [];

    /**
     * @var list<int>  articles with translation states, whose row must stay
     */
    public array $withStates = [];

    public function set(int $articleId, int $flag): void
    {
        if (isset($this->flags[$articleId]) || $flag === 1) {
            $this->flags[$articleId] = $flag;
        }
    }

    public function forgetDeleted(int $articleId): void
    {
        if (!\in_array($articleId, $this->withStates, true)) {
            unset($this->flags[$articleId]);
        }
    }
}
