<?php

declare(strict_types=1);

namespace Yepr\Plugin\Workflow\Translations\Tests\Unit\Repair;

use PHPUnit\Framework\TestCase;
use Yepr\Plugin\Task\WorkflowTranslations\Repair\ArticleFix;
use Yepr\Plugin\Task\WorkflowTranslations\Repair\Planner;
use Yepr\Plugin\Task\WorkflowTranslations\Repair\Repairer;
use Yepr\Plugin\Workflow\Translations\Tests\Support\MemorySite;

/**
 * The repair on the case of guide.joomla.org in December 2026: Greek translations that
 * Workflow - Category moved to the English Draft category, because the Greek Public category
 * named no workflow and inherited the Documentation workflow of its English parent.
 */
final class RepairTest extends TestCase
{
    private const EMPTY_WORKFLOW = 2;

    private const NO_WORKFLOW = 2;

    private const DRAFT = 3;

    private const UNDER_REVIEW = 4;

    private const PLACED = 6;

    private MemorySite $site;

    /**
     * @var list<array{string, string}>
     */
    private array $log = [];

    protected function setUp(): void
    {
        $this->site = (new MemorySite())
            ->stage(self::NO_WORKFLOW, self::EMPTY_WORKFLOW, 'NO Workflow', true)
            ->stage(self::DRAFT, 3, 'Draft', true)
            ->stage(self::UNDER_REVIEW, 3, 'Under Review', false)
            ->stage(self::PLACED, 3, 'Placed in Documentation', false)
            ->category(14, 'Documentation', 'en-GB', 1, '3')
            ->category(13, 'In the Pipeline', 'en-GB', 14, 'inherit')
            ->category(619, 'Draft', 'en-GB', 13, 'inherit')
            ->category(620, 'Review', 'en-GB', 13, 'inherit')
            ->category(651, 'Public', 'en-GB', 14, 'use_inherited')
            ->category(661, 'Publiczny', 'pl-PL', 14, 'use_inherited')
            ->category(684, 'Οδηγίες', 'el-GR', 1, '2')
            ->category(686, 'Δημόσιο', 'el-GR', 14, null)
            ->category(2, 'General', 'en-GB', 1, '2')
            ->category(672, 'Γενικά', 'el-GR', 1, null)
            // A Greek translation in the English Draft category, in the Draft stage.
            ->article(100, 'en-GB', 651, self::PLACED)
            ->article(200, 'el-GR', 619, self::DRAFT)
            // A Polish translation where it belongs.
            ->article(101, 'en-GB', 651, self::PLACED)
            ->article(201, 'pl-PL', 661, self::NO_WORKFLOW)
            // A translation of an article in the pipeline: there is no Greek Review.
            ->article(102, 'en-GB', 620, self::UNDER_REVIEW)
            ->article(202, 'el-GR', 619, self::DRAFT)
            // Moved back by hand (SQL): right category and stage, asset still under Draft.
            ->article(103, 'en-GB', 651, self::PLACED)
            ->article(203, 'el-GR', 686, self::NO_WORKFLOW, 1619)
            // A Greek article in its General category.
            ->article(204, 'el-GR', 672, self::NO_WORKFLOW)
            // A Greek article without an English one, in the English Draft category.
            ->article(205, 'el-GR', 619, self::DRAFT);

        $this->site->categoryGroups = [[651, 661, 686], [2, 672], [14, 684]];
        $this->site->articleGroups  = [[100, 200], [101, 201], [102, 202], [103, 203]];
    }

    public function testTranslatedCategoriesThatNameNoWorkflowGetTheWorkflowForTranslations(): void
    {
        $planner = new Planner($this->site, 'en-GB');

        // 684 names workflow 2 and keeps it; 661's "use_inherited" names none.
        self::assertSame([661 => 2, 672 => 2, 686 => 2], $planner->categories(self::EMPTY_WORKFLOW));
        self::assertSame([], $planner->categories(0));
    }

    public function testTheDryRunPlanUsesTheWorkflowsTheCategoriesWillGet(): void
    {
        $planner = new Planner($this->site, 'en-GB');
        $fixes   = $this->byArticle($planner->articles($planner->categories(self::EMPTY_WORKFLOW)));

        self::assertSame([200, 202, 203, 205], array_keys($fixes));

        // To the Greek Public category, in the stage of the Empty workflow it will get.
        self::assertSame(686, $fixes[200]->toCategory);
        self::assertSame(self::NO_WORKFLOW, $fixes[200]->toStage);
        self::assertNull($fixes[200]->problem);

        // No Greek Review: left, and reported; its stage fits the category it stays in.
        self::assertNull($fixes[202]->toCategory);
        self::assertNull($fixes[202]->toStage);
        self::assertStringContainsString('620 "Review", which has no el-GR category', (string) $fixes[202]->problem);

        // Only its asset.
        self::assertNull($fixes[203]->toCategory);
        self::assertNull($fixes[203]->toStage);
        self::assertTrue($fixes[203]->reattachAsset);

        self::assertStringContainsString('no associated en-GB article', (string) $fixes[205]->problem);
        self::assertFalse($fixes[205]->changes());
    }

    public function testWithoutAWorkflowForTranslationsTheStageFollowsTheInheritedWorkflow(): void
    {
        $planner = new Planner($this->site, 'en-GB');
        $fixes   = $this->byArticle($planner->articles());

        // 686 inherits the Documentation workflow: the move is right, the Draft stage fits it.
        self::assertSame(686, $fixes[200]->toCategory);
        self::assertNull($fixes[200]->toStage);

        // 203's stage is not in that workflow, so it gets the workflow's default: Draft.
        self::assertSame(self::DRAFT, $fixes[203]->toStage);
    }

    public function testADryRunChangesNothing(): void
    {
        self::assertTrue($this->repairer()->run(self::EMPTY_WORKFLOW, true));

        self::assertSame([], $this->site->writes);
        self::assertContains(['el-GR: 1 would move from 619 "Draft" to 686 "Δημόσιο".', 'info'], $this->log);
        self::assertContains(['Dry run: nothing was changed.', 'info'], $this->log);
    }

    public function testTheRepairPutsTheTranslationsRightAndASecondRunFindsNothing(): void
    {
        self::assertTrue($this->repairer()->run(self::EMPTY_WORKFLOW, false));

        self::assertSame(
            [
                'category 661 workflow 2',
                'category 672 workflow 2',
                'category 686 workflow 2',
                'article 200 to 686',
                'article 200 stage 2',
                'article 203 asset',
            ],
            $this->site->writes
        );
        self::assertSame(686, $this->site->articles[200]['category']);
        self::assertSame(1686, $this->site->articles[200]['assetParent']);
        self::assertSame(self::NO_WORKFLOW, $this->site->articles[200]['stage']);
        self::assertSame(1686, $this->site->articles[203]['assetParent']);

        // A new Greek translation in 686 now starts in the Empty workflow.
        self::assertSame(self::NO_WORKFLOW, $this->site->defaultStageOfCategory(686));

        $this->site->writes = [];
        $this->log          = [];

        self::assertTrue($this->repairer()->run(self::EMPTY_WORKFLOW, false));
        self::assertSame([], $this->site->writes);

        // Only the two it cannot place are reported again.
        $warnings = array_values(array_filter($this->log, static fn (array $line): bool => $line[1] === 'warning'));

        self::assertCount(2, $warnings);
    }

    public function testARunStopsWhenItsTimeIsUpAndTheNextGoesOn(): void
    {
        $repairer = $this->repairer(static fn (): bool => true);

        // The categories and one article, even when the planning used all the time.
        self::assertFalse($repairer->run(self::EMPTY_WORKFLOW, false));
        self::assertSame(
            ['category 661 workflow 2', 'category 672 workflow 2', 'category 686 workflow 2', 'article 200 to 686', 'article 200 stage 2'],
            $this->site->writes
        );
        self::assertContains(['Time budget used; the next run goes on.', 'info'], $this->log);

        self::assertTrue($repairer->run(self::EMPTY_WORKFLOW, false));
        self::assertSame(
            [
                'category 661 workflow 2',
                'category 672 workflow 2',
                'category 686 workflow 2',
                'article 200 to 686',
                'article 200 stage 2',
                'article 203 asset',
            ],
            $this->site->writes
        );
    }

    public function testATranslationThatCannotBePlacedKeepsItsStageAndAsset(): void
    {
        // In Review, in the stage of the Empty workflow, its asset elsewhere.
        $this->site->article(208, 'el-GR', 620, self::NO_WORKFLOW, 1);
        $this->site->articleGroups[] = [102, 208];

        $planner = new Planner($this->site, 'en-GB');
        $fix     = $this->byArticle($planner->articles())[208];

        self::assertFalse($fix->changes());
        self::assertNotNull($fix->problem);
    }

    public function testTrashedTranslationsAreLeftAlone(): void
    {
        $this->site->article(206, 'el-GR', 619, self::DRAFT, null, -2);

        $planner = new Planner($this->site, 'en-GB');

        self::assertArrayNotHasKey(206, $this->byArticle($planner->articles()));
    }

    public function testAnAliasTakenInTheTargetCategoryIsReported(): void
    {
        $this->site->article(207, 'el-GR', 686, self::NO_WORKFLOW);
        $this->site->articles[207]['alias'] = 'article-200';

        $planner = new Planner($this->site, 'en-GB');
        $fix     = $this->byArticle($planner->articles())[200];

        self::assertNull($fix->toCategory);
        self::assertStringContainsString('alias "article-200" is taken in 686', (string) $fix->problem);
    }

    public function testTwoTranslationsWithOneAliasDoNotBothMoveIntoACategory(): void
    {
        $this->site->article(104, 'en-GB', 651, self::PLACED);
        $this->site->article(209, 'el-GR', 619, self::DRAFT);
        $this->site->articles[209]['alias'] = 'article-200';
        $this->site->articleGroups[]        = [104, 209];

        $planner = new Planner($this->site, 'en-GB');
        $fixes   = $this->byArticle($planner->articles());

        self::assertSame(686, $fixes[200]->toCategory);
        self::assertNull($fixes[209]->toCategory);
        self::assertStringContainsString('alias "article-200" is taken in 686', (string) $fixes[209]->problem);
    }

    /**
     * @param   (\Closure(): bool)|null  $timeUp
     */
    private function repairer(?\Closure $timeUp = null): Repairer
    {
        return new Repairer(
            $this->site,
            $this->site,
            'en-GB',
            function (string $message, string $priority): void {
                $this->log[] = [$message, $priority];
            },
            $timeUp ?? static fn (): bool => false
        );
    }

    /**
     * @param   list<ArticleFix>  $fixes
     *
     * @return  array<int, ArticleFix>
     */
    private function byArticle(array $fixes): array
    {
        $byId = [];

        foreach ($fixes as $fix) {
            $byId[$fix->article->id] = $fix;
        }

        return $byId;
    }
}
