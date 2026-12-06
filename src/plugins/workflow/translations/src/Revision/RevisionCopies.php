<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Workflow.translations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Workflow\Translations\Revision;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Which articles are revision copies (draft copies of a published original), as Workflow -
 * Revision records them.
 */
interface RevisionCopies
{
	/**
	 * The copy of an original that is in revision, or null.
	 */
	public function copyOf(int $originalId): ?int;

	/**
	 * Is this article the copy of an original in revision?
	 */
	public function isCopy(int $id): bool;
}
