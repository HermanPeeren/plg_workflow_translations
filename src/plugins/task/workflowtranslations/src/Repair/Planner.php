<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Task.workflowtranslations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\WorkflowTranslations\Repair;

use Yepr\Plugin\System\Translations\Category\TranslationWorkflow;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Decides what the repair changes. Reads the site, changes nothing.
 *
 * 1. A category in a translation language that names no workflow gets the workflow for
 *    translations (the rule System - Translations applies when a category is saved).
 * 2. A translation in a category of another language (not All) moves to the category its
 *    source article is in, in its own language: the translation of that category, or the
 *    category itself when it is for All languages. Without one it stays as it is, stage and
 *    asset included, and is reported.
 *    A plugin like Workflow - Category moves a new article to the start category of its
 *    workflow, a category of the source language; that is how translations end up there.
 * 3. A translation whose stage is not in the workflow of its category gets that workflow's
 *    default stage, the stage Joomla gives a new article there.
 * 4. Its asset goes under its category's asset, so it has its category's permissions.
 *
 * Running it again after the repair gives an empty plan.
 */
final class Planner
{
	/**
	 * @var  array<int, ?int>  Category ID => its default stage, as planned
	 */
	private array $defaultStages = [];

	/**
	 * @var  array<int, int>|null  Article ID => category of its source article
	 */
	private ?array $sourceCategories = null;

	/**
	 * @var  array<int, array<string, int>>  Category ID => alias => article ID, with the planned moves
	 */
	private array $aliases = [];

	/**
	 * @var  array<string, ?int>  "category language" => the category in that language
	 */
	private array $targets = [];

	public function __construct(
		private readonly Site $site,
		private readonly string $sourceLanguage
	) {
	}

	/**
	 * Step 1: the categories that get a workflow.
	 *
	 * @return  array<int, int>  Category ID => workflow ID
	 */
	public function categories(int $translationWorkflow): array
	{
		$plan = [];

		foreach ($this->site->translatedCategories($this->sourceLanguage) as $category) {
			$workflow = TranslationWorkflow::for($category->language, $this->sourceLanguage, $category->workflow, $translationWorkflow);

			if ($workflow !== null) {
				$plan[$category->id] = $workflow;
			}
		}

		return $plan;
	}

	/**
	 * Steps 2-4: the translations to change, and those left in a category of another language.
	 *
	 * @param   array<int, int>  $categoryWorkflows  The categories that will get a workflow (step 1),
	 *                                               for a dry run, where they still have their old one
	 *
	 * @return  list<ArticleFix>
	 */
	public function articles(array $categoryWorkflows = []): array
	{
		$this->defaultStages = [];
		$this->aliases       = [];
		$fixes               = [];

		foreach ($this->site->translations($this->sourceLanguage) as $article) {
			$fix = $this->article($article, $categoryWorkflows);

			if ($fix->changes() || $fix->problem !== null) {
				$fixes[] = $fix;
			}
		}

		return $fixes;
	}

	/**
	 * @param   array<int, int>  $categoryWorkflows
	 */
	private function article(Translation $article, array $categoryWorkflows): ArticleFix
	{
		$category = $article->categoryId;
		$move     = null;
		$problem  = null;

		if (!\in_array($article->categoryLanguage, [$article->language, '*'], true)) {
			[$move, $problem] = $this->ownCategory($article);

			// Left where it is, for someone to decide: its stage and asset too.
			if ($move === null) {
				return new ArticleFix($article, null, null, false, $problem);
			}

			$category = $move;
		}

		$toStage  = null;
		$expected = $this->defaultStage($category, $categoryWorkflows);

		if ($expected !== null && $article->stageId !== $expected) {
			$current = $article->stageId === null ? null : $this->site->workflowOfStage($article->stageId);

			if ($current === null || $current !== $this->site->workflowOfStage($expected)) {
				$toStage = $expected;
			}
		}

		$reattach = $move === null
			&& $article->assetParentId > 0
			&& $article->assetParentId !== $this->site->categoryAsset($category);

		return new ArticleFix($article, $move, $toStage, $reattach, $problem);
	}

	/**
	 * The category of the translation's source article in the translation's language.
	 *
	 * @return  array{0: ?int, 1: ?string}  The category, or null and why not
	 */
	private function ownCategory(Translation $article): array
	{
		$this->sourceCategories ??= $this->site->sourceCategories($this->sourceLanguage);
		$source                   = $this->sourceCategories[$article->id] ?? null;

		if ($source === null) {
			return [null, \sprintf('has no associated %s article', $this->sourceLanguage)];
		}

		$key = $source . ' ' . $article->language;

		if (!\array_key_exists($key, $this->targets)) {
			$this->targets[$key] = $this->site->categoryLanguage($source) === '*'
				? $source
				: $this->site->categoryTranslation($source, $article->language);
		}

		$target = $this->targets[$key];

		if ($target === null) {
			return [null, \sprintf(
				'its %s article is in %d "%s", which has no %s category',
				$this->sourceLanguage,
				$source,
				$this->site->categoryTitle($source),
				$article->language
			)];
		}

		$this->aliases[$target] ??= $this->site->aliases($target);
		$holder                   = $this->aliases[$target][$article->alias] ?? $article->id;

		if ($holder !== $article->id) {
			return [null, \sprintf(
				'its alias "%s" is taken in %d "%s"',
				$article->alias,
				$target,
				$this->site->categoryTitle($target)
			)];
		}

		$this->aliases[$target][$article->alias] = $article->id;

		return [$target, null];
	}

	/**
	 * @param   array<int, int>  $categoryWorkflows
	 */
	private function defaultStage(int $categoryId, array $categoryWorkflows): ?int
	{
		if (!\array_key_exists($categoryId, $this->defaultStages)) {
			$this->defaultStages[$categoryId] = isset($categoryWorkflows[$categoryId])
				? $this->site->defaultStageOfWorkflow($categoryWorkflows[$categoryId])
				: $this->site->defaultStageOfCategory($categoryId);
		}

		return $this->defaultStages[$categoryId];
	}
}
