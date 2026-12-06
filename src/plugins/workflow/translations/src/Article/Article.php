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
 * What the plugin needs to know of an article: its language and the stage it is in now.
 */
final class Article
{
	/**
	 * @param   int       $id        The article ID
	 * @param   string    $language  Its language code (en-GB, *)
	 * @param   int|null  $stageId   Its workflow stage, null when it has none
	 */
	public function __construct(
		public readonly int $id,
		public readonly string $language,
		public readonly ?int $stageId
	) {
	}
}
