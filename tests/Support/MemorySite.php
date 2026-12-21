<?php

declare(strict_types=1);

namespace Yepr\Plugin\Workflow\Translations\Tests\Support;

use Yepr\Plugin\Task\WorkflowTranslations\Repair\Site;
use Yepr\Plugin\Task\WorkflowTranslations\Repair\TranslatedCategory;
use Yepr\Plugin\Task\WorkflowTranslations\Repair\Translation;
use Yepr\Plugin\Task\WorkflowTranslations\Repair\Writer;

/**
 * A site in memory, for the repair: categories in a tree with workflow settings, articles
 * with their stage, category associations and article associations. Also the Writer, so a
 * repair changes what the next plan reads.
 *
 * A category's default stage follows core: up the tree until a category names a workflow
 * ("inherit" and nothing go up, anything else not a positive ID means the default workflow).
 */
final class MemorySite implements Site, Writer
{
    public const DEFAULT_WORKFLOW = 2;

    /**
     * @var array<int, array{title: string, language: string, parent: int, workflow: mixed, asset: int}>
     */
    public array $categories = [];

    /**
     * @var array<int, array{title: string, alias: string, language: string, category: int, stage: ?int, assetParent: int, state: int}>
     */
    public array $articles = [];

    /**
     * @var array<int, array{workflow: int, title: string, default: bool}>
     */
    public array $stages = [];

    /**
     * @var list<list<int>>  Groups of associated categories
     */
    public array $categoryGroups = [];

    /**
     * @var list<list<int>>  Groups of associated articles
     */
    public array $articleGroups = [];

    /**
     * @var list<string>  What the writer did, in order
     */
    public array $writes = [];

    public function category(int $id, string $title, string $language, int $parent, mixed $workflow): self
    {
        $this->categories[$id] = ['title' => $title, 'language' => $language, 'parent' => $parent, 'workflow' => $workflow, 'asset' => 1000 + $id];

        return $this;
    }

    public function article(int $id, string $language, int $category, ?int $stage, ?int $assetParent = null, int $state = 1): self
    {
        $this->articles[$id] = [
            'title'       => 'Article ' . $id,
            'alias'       => 'article-' . $id,
            'language'    => $language,
            'category'    => $category,
            'stage'       => $stage,
            'assetParent' => $assetParent ?? 1000 + $category,
            'state'       => $state,
        ];

        return $this;
    }

    public function stage(int $id, int $workflow, string $title, bool $default): self
    {
        $this->stages[$id] = ['workflow' => $workflow, 'title' => $title, 'default' => $default];

        return $this;
    }

    public function translatedCategories(string $sourceLanguage): array
    {
        ksort($this->categories);

        $list = [];

        foreach ($this->categories as $id => $category) {
            if (!\in_array($category['language'], [$sourceLanguage, '*'], true)) {
                $list[] = new TranslatedCategory($id, $category['title'], $category['language'], $category['workflow']);
            }
        }

        return $list;
    }

    public function translations(string $sourceLanguage): array
    {
        ksort($this->articles);

        $list = [];

        foreach ($this->articles as $id => $article) {
            if ($article['state'] === -2 || \in_array($article['language'], [$sourceLanguage, '*'], true)) {
                continue;
            }

            $list[] = new Translation(
                $id,
                $article['title'],
                $article['alias'],
                $article['language'],
                $article['category'],
                $this->categories[$article['category']]['language'],
                $article['stage'],
                $article['assetParent']
            );
        }

        return $list;
    }

    public function sourceCategories(string $sourceLanguage): array
    {
        $map = [];

        foreach ($this->articleGroups as $group) {
            foreach ($group as $source) {
                if ($this->articles[$source]['language'] !== $sourceLanguage) {
                    continue;
                }

                foreach ($group as $id) {
                    if ($id !== $source) {
                        $map[$id] = $this->articles[$source]['category'];
                    }
                }
            }
        }

        return $map;
    }

    public function categoryLanguage(int $categoryId): ?string
    {
        return $this->categories[$categoryId]['language'] ?? null;
    }

    public function categoryTranslation(int $categoryId, string $language): ?int
    {
        foreach ($this->groupOf($categoryId, $this->categoryGroups) as $id) {
            if ($this->categories[$id]['language'] === $language) {
                return $id;
            }
        }

        return null;
    }

    public function categoryTitle(int $categoryId): string
    {
        return $this->categories[$categoryId]['title'] ?? '';
    }

    public function categoryAsset(int $categoryId): int
    {
        return $this->categories[$categoryId]['asset'] ?? 0;
    }

    public function aliases(int $categoryId): array
    {
        $aliases = [];

        foreach ($this->articles as $id => $article) {
            if ($article['category'] === $categoryId) {
                $aliases[$article['alias']] = $id;
            }
        }

        return $aliases;
    }

    public function defaultStageOfCategory(int $categoryId): ?int
    {
        $id = $categoryId;

        while (isset($this->categories[$id])) {
            $workflow = $this->categories[$id]['workflow'];

            if (\is_string($workflow) && ctype_digit($workflow) && (int) $workflow > 0) {
                return $this->defaultStageOfWorkflow((int) $workflow);
            }

            if ($workflow !== null && $workflow !== 'inherit') {
                break;
            }

            $id = $this->categories[$id]['parent'];
        }

        return $this->defaultStageOfWorkflow(self::DEFAULT_WORKFLOW);
    }

    public function defaultStageOfWorkflow(int $workflowId): ?int
    {
        foreach ($this->stages as $id => $stage) {
            if ($stage['workflow'] === $workflowId && $stage['default']) {
                return $id;
            }
        }

        return null;
    }

    public function workflowOfStage(int $stageId): ?int
    {
        return $this->stages[$stageId]['workflow'] ?? null;
    }

    public function stageTitle(int $stageId): string
    {
        return $this->stages[$stageId]['title'] ?? '';
    }

    public function setCategoryWorkflow(int $categoryId, int $workflowId): void
    {
        $this->categories[$categoryId]['workflow'] = (string) $workflowId;
        $this->writes[]                            = "category $categoryId workflow $workflowId";
    }

    public function moveArticle(int $articleId, int $categoryId): void
    {
        $article                    = $this->articles[$articleId];
        $article['category']        = $categoryId;
        $article['assetParent']     = $this->categoryAsset($categoryId);
        $this->articles[$articleId] = $article;
        $this->writes[]             = "article $articleId to $categoryId";
    }

    public function reattachAsset(int $articleId): void
    {
        $article                    = $this->articles[$articleId];
        $article['assetParent']     = $this->categoryAsset($article['category']);
        $this->articles[$articleId] = $article;
        $this->writes[]             = "article $articleId asset";
    }

    public function setStage(int $articleId, int $stageId): void
    {
        $article                    = $this->articles[$articleId];
        $article['stage']           = $stageId;
        $this->articles[$articleId] = $article;
        $this->writes[]             = "article $articleId stage $stageId";
    }

    /**
     * @param   list<list<int>>  $groups
     *
     * @return  list<int>
     */
    private function groupOf(int $id, array $groups): array
    {
        foreach ($groups as $group) {
            if (\in_array($id, $group, true)) {
                return $group;
            }
        }

        return [];
    }
}
