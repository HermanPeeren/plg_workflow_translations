<?php

declare(strict_types=1);

namespace Yepr\Plugin\Workflow\Translations\Tests\Unit\Flag;

use PHPUnit\Framework\TestCase;
use Yepr\Plugin\Workflow\Translations\Flag\FlagUpdater;
use Yepr\Plugin\Workflow\Translations\Tests\Support\MemoryArticles;
use Yepr\Plugin\Workflow\Translations\Tests\Support\MemoryFlagStore;
use Yepr\Plugin\Workflow\Translations\Tests\Support\MemoryRevisionCopies;

/**
 * The guide's Documentation Contributions workflow, in stage IDs.
 */
final class FlagUpdaterTest extends TestCase
{
    private const DRAFT = 1;

    private const REVIEW = 2;

    private const READY = 3;

    private const PLACED = 4;

    private const REVISION_DRAFT = 5;

    private MemoryArticles $articles;

    private MemoryRevisionCopies $copies;

    private MemoryFlagStore $flags;

    private FlagUpdater $updater;

    protected function setUp(): void
    {
        $this->articles = new MemoryArticles();
        $this->copies   = new MemoryRevisionCopies();
        $this->flags    = new MemoryFlagStore();
        $this->updater  = new FlagUpdater($this->articles, $this->copies, $this->flags, 'en-GB');
    }

    public function testYesMarksAnArticleWithoutARow(): void
    {
        $this->articles->add(10, 'en-GB', self::DRAFT);

        $this->updater->afterTransition([10], self::DRAFT, 1);

        self::assertSame([10 => 1], $this->flags->flags);
    }

    public function testNoClearsTheFlag(): void
    {
        $this->articles->add(10, 'en-GB', self::READY);
        $this->flags->flags[10] = 1;

        $this->updater->afterTransition([10], self::READY, 0);

        self::assertSame([10 => 0], $this->flags->flags);
    }

    public function testNoMakesNoRow(): void
    {
        $this->articles->add(10, 'en-GB', self::READY);

        $this->updater->afterTransition([10], self::READY, 0);

        self::assertSame([], $this->flags->flags);
    }

    public function testUnchangedLeavesTheFlag(): void
    {
        $this->articles->add(10, 'en-GB', self::PLACED);
        $this->flags->flags[10] = 0;

        $this->updater->afterTransition([10], self::PLACED, null);

        self::assertSame([10 => 0], $this->flags->flags);
    }

    public function testEveryArticleOfTheTransition(): void
    {
        $this->articles->add(10, 'en-GB', self::REVIEW)->add(11, 'en-GB', self::REVIEW);

        $this->updater->afterTransition([10, 11], self::REVIEW, 1);

        self::assertSame([10 => 1, 11 => 1], $this->flags->flags);
    }

    public function testOnlyTheSourceLanguage(): void
    {
        $this->articles->add(10, 'nl-NL', self::DRAFT)->add(11, '*', self::DRAFT);

        $this->updater->afterTransition([10, 11], self::DRAFT, 1);

        self::assertSame([], $this->flags->flags);
    }

    /**
     * A transition another plugin stopped, or one that left the article elsewhere.
     */
    public function testNotWhenTheArticleIsNotInTheTargetStage(): void
    {
        $this->articles->add(10, 'en-GB', self::REVIEW);

        $this->updater->afterTransition([10], self::READY, 0);
        $this->updater->afterTransition([10], self::DRAFT, 1);

        self::assertSame([], $this->flags->flags);
    }

    /**
     * "Start revision": Workflow - Revision has put the original back in Placed in
     * Documentation and made a copy in Revision Draft.
     */
    public function testStartingARevisionMarksTheCopyAndNotTheOriginal(): void
    {
        $this->articles->add(10, 'en-GB', self::PLACED)->add(20, 'en-GB', self::REVISION_DRAFT);
        $this->copies->add(10, 20);
        $this->flags->flags[10] = 0;

        $this->updater->afterTransition([10], self::REVISION_DRAFT, 1);

        self::assertSame([10 => 0, 20 => 1], $this->flags->flags);
    }

    public function testTheCopyIsMarkedAlsoWhenTheStartTransitionHasNoAction(): void
    {
        $this->articles->add(10, 'en-GB', self::PLACED)->add(20, 'en-GB', self::REVISION_DRAFT);
        $this->copies->add(10, 20);

        $this->updater->afterTransition([10], self::REVISION_DRAFT, null);

        self::assertSame([20 => 1], $this->flags->flags);
    }

    public function testACopyStaysMarkedWhateverTheTransitionSays(): void
    {
        $this->articles->add(10, 'en-GB', self::PLACED)->add(20, 'en-GB', self::REVIEW);
        $this->copies->add(10, 20);
        $this->flags->flags[20] = 1;

        $this->updater->afterTransition([20], self::REVIEW, 0);

        self::assertSame([20 => 1], $this->flags->flags);
    }

    /**
     * Approval: Workflow - Revision copied the copy back over the original and deleted the
     * copy. The original keeps its own flag; the copy's row goes.
     */
    public function testAnApprovedCopyLosesItsRowAndTheOriginalKeepsItsFlag(): void
    {
        $this->articles->add(10, 'en-GB', self::PLACED);
        $this->flags->flags = [10 => 0, 20 => 1];

        $this->updater->afterTransition([20], self::PLACED, 0);

        self::assertSame([10 => 0], $this->flags->flags);
    }

    public function testADeletedArticleWithTranslationStatesKeepsItsRow(): void
    {
        $this->flags->flags      = [20 => 1];
        $this->flags->withStates = [20];

        $this->updater->afterTransition([20], self::PLACED, null);

        self::assertSame([20 => 1], $this->flags->flags);
    }

    private const DOCUMENTATION = 7;

    private const EMPTY_WORKFLOW = 8;

    private const NO_WORKFLOW = 99;

    private function withWorkflows(): void
    {
        $this->articles->stageWorkflows = [self::DRAFT => self::DOCUMENTATION, self::NO_WORKFLOW => self::EMPTY_WORKFLOW];
    }

    public function testANewArticleInAChosenWorkflowNeedsNoTranslation(): void
    {
        $this->withWorkflows();

        $this->updater->afterCreate(30, 'en-GB', self::DRAFT, [self::DOCUMENTATION]);

        self::assertSame([30 => 1], $this->flags->flags);
    }

    /**
     * Translator Feedback's toggle in the form stored 0 first; the workflow decides.
     */
    public function testANewArticleInAChosenWorkflowOverridesTheToggle(): void
    {
        $this->withWorkflows();
        $this->flags->flags[30] = 0;

        $this->updater->afterCreate(30, 'en-GB', self::DRAFT, [self::DOCUMENTATION]);

        self::assertSame([30 => 1], $this->flags->flags);
    }

    public function testANewArticleInAnotherWorkflowIsLeftAlone(): void
    {
        $this->withWorkflows();

        $this->updater->afterCreate(30, 'en-GB', self::NO_WORKFLOW, [self::DOCUMENTATION]);

        self::assertSame([], $this->flags->flags);
    }

    public function testANewArticleInAnotherLanguageIsLeftAlone(): void
    {
        $this->withWorkflows();

        $this->updater->afterCreate(30, 'nl-NL', self::DRAFT, [self::DOCUMENTATION]);

        self::assertSame([], $this->flags->flags);
    }

    public function testNoStageOrNoWorkflowsChosenDoesNothing(): void
    {
        $this->withWorkflows();

        $this->updater->afterCreate(30, 'en-GB', null, [self::DOCUMENTATION]);
        $this->updater->afterCreate(31, 'en-GB', self::DRAFT, []);

        self::assertSame([], $this->flags->flags);
    }
}
