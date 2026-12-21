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
 * What the repair changes. Nothing here sends content events or touches an article's text,
 * dates or versions: Translator Feedback must not take a repair for an edit.
 */
interface Writer
{
	/**
	 * Name a workflow in the category's params.
	 *
	 * @throws  \RuntimeException
	 */
	public function setCategoryWorkflow(int $categoryId, int $workflowId): void;

	/**
	 * Put the article in another category, its asset under that category's asset.
	 *
	 * @throws  \RuntimeException
	 */
	public function moveArticle(int $articleId, int $categoryId): void;

	/**
	 * Put the article's asset under its category's asset.
	 *
	 * @throws  \RuntimeException
	 */
	public function reattachAsset(int $articleId): void;

	/**
	 * Put the article in a workflow stage.
	 *
	 * @throws  \RuntimeException
	 */
	public function setStage(int $articleId, int $stageId): void;
}
