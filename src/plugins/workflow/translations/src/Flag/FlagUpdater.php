<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Workflow.translations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Workflow\Translations\Flag;

use Yepr\Plugin\Workflow\Translations\Article\Articles;
use Yepr\Plugin\Workflow\Translations\Revision\RevisionCopies;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * What a transition does to "No need for translation".
 *
 * Run after every other workflow plugin, Workflow - Revision included, so the articles are
 * as the transition left them:
 *
 * - an article in the source language that is now in the transition's target stage gets the
 *   transition's option (Yes / No; Unchanged leaves it);
 * - a revision copy is always "no need for translation", whatever the option: it is a draft
 *   of an article that has its own translations;
 * - an original whose revision this transition started gets nothing: Workflow - Revision put
 *   it back in its own stage, so it is not in the target stage. Its copy, which is, gets
 *   "no need for translation". When the copy is approved, it is copied back over the
 *   original, which keeps its own flag (the flag belongs to the article ID, and the copy
 *   back does not touch it);
 * - an article that is gone after the transition (an approved revision copy, deleted by
 *   Workflow - Revision) loses its queue row, unless translations are recorded on it.
 *
 * A new article starts in its workflow's default stage without a transition: in the workflows
 * chosen for it, afterCreate() makes it "no need for translation".
 *
 * Translations are only made of articles in the source language, so only those get a flag.
 */
final class FlagUpdater
{
	public function __construct(
		private readonly Articles $articles,
		private readonly RevisionCopies $copies,
		private readonly FlagStore $flags,
		private readonly string $sourceLanguage
	) {
	}

	/**
	 * A new article: "no need for translation" when it starts in one of these workflows.
	 *
	 * @param   int        $articleId   The new article
	 * @param   string     $language    Its language
	 * @param   int|null   $stageId     The stage it starts in (its workflow's default stage)
	 * @param   list<int>  $workflows   The workflows whose new articles need no translation
	 */
	public function afterCreate(int $articleId, string $language, ?int $stageId, array $workflows): void
	{
		if ($articleId <= 0 || $stageId === null || $language !== $this->sourceLanguage || $workflows === []) {
			return;
		}

		if (\in_array($this->articles->workflowOfStage($stageId), $workflows, true)) {
			$this->flags->set($articleId, 1);
		}
	}

	/**
	 * @param   list<int>  $pks        The articles of the transition
	 * @param   int        $toStageId  The transition's target stage
	 * @param   int|null   $option     The transition's "No need for translation": 1, 0 or null
	 */
	public function afterTransition(array $pks, int $toStageId, ?int $option): void
	{
		foreach ($pks as $pk) {
			$article = $this->articles->find($pk);

			if ($article === null) {
				$this->flags->forgetDeleted($pk);

				continue;
			}

			$copyId = $this->copies->copyOf($pk);

			if ($copyId !== null) {
				$copy = $this->articles->find($copyId);

				if ($copy !== null && $copy->language === $this->sourceLanguage) {
					$this->flags->set($copyId, 1);
				}
			}

			if ($article->language !== $this->sourceLanguage || $article->stageId !== $toStageId) {
				continue;
			}

			$flag = $this->copies->isCopy($pk) ? 1 : $option;

			if ($flag !== null) {
				$this->flags->set($pk, $flag);
			}
		}
	}
}
