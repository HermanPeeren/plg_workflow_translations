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
 * A category of articles in a translation language, with its workflow setting.
 */
final readonly class TranslatedCategory
{
	/**
	 * @param   int     $id        The category
	 * @param   string  $title     For the log
	 * @param   string  $language  Its language
	 * @param   mixed   $workflow  Its `workflow_id` param: an ID, "inherit", "use_default", ... or null
	 */
	public function __construct(
		public int $id,
		public string $title,
		public string $language,
		public mixed $workflow
	) {
	}
}
