<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Workflow.translations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Workflow\Translations\Article;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Where articles are read.
 */
interface Articles
{
	/**
	 * The article, or null when there is none with this ID (any more).
	 */
	public function find(int $id): ?Article;

	/**
	 * The workflow a stage belongs to, or null.
	 */
	public function workflowOfStage(int $stageId): ?int;
}
