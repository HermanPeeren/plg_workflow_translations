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
 * What the repair does to one translation, or why it leaves (part of) it.
 */
final readonly class ArticleFix
{
	/**
	 * @param   Translation  $article         The translation as it is
	 * @param   int|null     $toCategory      The category it moves to; null when it stays
	 * @param   int|null     $toStage         The stage it gets; null when it keeps its own
	 * @param   bool         $reattachAsset   Whether its asset goes under its category's (also when it stays)
	 * @param   string|null  $problem         Why it is left in a category of another language
	 */
	public function __construct(
		public Translation $article,
		public ?int $toCategory,
		public ?int $toStage,
		public bool $reattachAsset,
		public ?string $problem
	) {
	}

	/**
	 * Whether there is anything to change.
	 */
	public function changes(): bool
	{
		return $this->toCategory !== null || $this->toStage !== null || $this->reattachAsset;
	}
}
