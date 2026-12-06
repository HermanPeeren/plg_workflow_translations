<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Workflow.translations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Workflow\Translations\Flag;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Translator Feedback's "No need for translation" of articles.
 */
interface FlagStore
{
	/**
	 * Set the flag of an article: 1 = no need for translation, 0 = it may be translated.
	 */
	public function set(int $articleId, int $flag): void;

	/**
	 * Forget a deleted article: its queue row goes, unless translations are recorded on it.
	 */
	public function forgetDeleted(int $articleId): void;
}
