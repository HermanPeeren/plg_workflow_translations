<?php

declare(strict_types=1);

namespace Yepr\Plugin\Workflow\Translations\Tests\Support;

use Yepr\Plugin\Workflow\Translations\Article\Article;
use Yepr\Plugin\Workflow\Translations\Article\Articles;

final class MemoryArticles implements Articles
{
    /**
     * @var array<int, Article>
     */
    private array $articles = [];

    public function add(int $id, string $language, ?int $stageId): self
    {
        $this->articles[$id] = new Article($id, $language, $stageId);

        return $this;
    }

    /**
     * @var array<int, int>  stage ID => workflow ID
     */
    public array $stageWorkflows = [];

    public function find(int $id): ?Article
    {
        return $this->articles[$id] ?? null;
    }

    public function workflowOfStage(int $stageId): ?int
    {
        return $this->stageWorkflows[$stageId] ?? null;
    }
}
