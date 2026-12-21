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
 * An article in a translation language, as the repair needs it.
 */
final readonly class Translation
{
	/**
	 * @param   int       $id                The article
	 * @param   string    $title             For the log
	 * @param   string    $alias             Unique within its category
	 * @param   string    $language          The article's language
	 * @param   int       $categoryId        Its category
	 * @param   string    $categoryLanguage  The category's language
	 * @param   int|null  $stageId           Its workflow stage; null when it has none
	 * @param   int       $assetParentId     The parent of its asset; 0 when it has no asset
	 */
	public function __construct(
		public int $id,
		public string $title,
		public string $alias,
		public string $language,
		public int $categoryId,
		public string $categoryLanguage,
		public ?int $stageId,
		public int $assetParentId
	) {
	}
}
