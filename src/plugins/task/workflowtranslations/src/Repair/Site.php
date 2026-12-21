<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Task.workflowtranslations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\WorkflowTranslations\Repair;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * What the repair reads of the site: articles, categories, associations and workflows.
 */
interface Site
{
	/**
	 * The article categories in a language other than the source language and All, not trashed.
	 *
	 * @return  list<TranslatedCategory>
	 */
	public function translatedCategories(string $sourceLanguage): array;

	/**
	 * The articles in a language other than the source language and All, not trashed, by ID.
	 *
	 * @return  list<Translation>
	 */
	public function translations(string $sourceLanguage): array;

	/**
	 * For each article with an associated article in the source language: that one's category.
	 *
	 * @return  array<int, int>  Article ID => category ID of its source article
	 */
	public function sourceCategories(string $sourceLanguage): array;

	/**
	 * The language of a category, or null when there is none with this ID.
	 */
	public function categoryLanguage(int $categoryId): ?string;

	/**
	 * The category associated with this one in the language, or null.
	 */
	public function categoryTranslation(int $categoryId, string $language): ?int;

	/**
	 * For the log.
	 */
	public function categoryTitle(int $categoryId): string;

	/**
	 * The asset of a category; 0 when it has none.
	 */
	public function categoryAsset(int $categoryId): int;

	/**
	 * The aliases of the articles in the category (trashed ones included: they hold theirs).
	 *
	 * @return  array<string, int>  Alias => article ID
	 */
	public function aliases(int $categoryId): array;

	/**
	 * The stage a new article in the category gets, as Joomla gives it.
	 */
	public function defaultStageOfCategory(int $categoryId): ?int;

	/**
	 * The default stage of a workflow, or null when it has none (or is not published).
	 */
	public function defaultStageOfWorkflow(int $workflowId): ?int;

	/**
	 * The workflow a stage belongs to, or null.
	 */
	public function workflowOfStage(int $stageId): ?int;

	/**
	 * For the log.
	 */
	public function stageTitle(int $stageId): string;
}
