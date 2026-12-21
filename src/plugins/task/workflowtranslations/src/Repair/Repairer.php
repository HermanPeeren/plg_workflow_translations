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
 * Carries out the Planner's plan, or only reports it (dry run), within a time budget.
 *
 * A run plans from the site as it is, so a run after one that ran out of time goes on where
 * that one stopped: what was done is no longer in the plan. The log gets one line per kind of
 * change and language ("el-GR: 617 moved from 619 "Draft" to 686 "Δημόσιο""), and one line
 * per translation left in a category of another language.
 */
final class Repairer
{
	/**
	 * @param   \Closure(string, string): void  $log     Message and priority ('info', 'warning', 'error')
	 * @param   \Closure(): bool                $timeUp  Whether the time budget is used
	 */
	public function __construct(
		private readonly Site $site,
		private readonly Writer $writer,
		private readonly string $sourceLanguage,
		private readonly \Closure $log,
		private readonly \Closure $timeUp
	) {
	}

	/**
	 * @return  bool  Whether everything is done; false when the time budget ran out first
	 */
	public function run(int $translationWorkflow, bool $dryRun): bool
	{
		$planner    = new Planner($this->site, $this->sourceLanguage);
		$categories = $planner->categories($translationWorkflow);
		$verb       = $dryRun ? 'Would give' : 'Gave';

		foreach ($categories as $categoryId => $workflowId) {
			if (!$dryRun) {
				$this->writer->setCategoryWorkflow($categoryId, $workflowId);
			}

			$this->log(\sprintf(
				'%s category %d "%s" [%s] the workflow %d.',
				$verb,
				$categoryId,
				$this->site->categoryTitle($categoryId),
				(string) $this->site->categoryLanguage($categoryId),
				$workflowId
			));
		}

		$fixes = $planner->articles($dryRun ? $categories : []);
		$done    = true;
		$changed = 0;
		$count = ['move' => [], 'stage' => [], 'asset' => []];

		foreach ($fixes as $fix) {
			$article = $fix->article;

			if ($fix->problem !== null) {
				$this->log(\sprintf(
					'Left article %d "%s" [%s] in %d "%s" [%s]: %s.',
					$article->id,
					$article->title,
					$article->language,
					$article->categoryId,
					$this->site->categoryTitle($article->categoryId),
					$article->categoryLanguage,
					$fix->problem
				), 'warning');
			}

			if (!$fix->changes()) {
				continue;
			}

			if (!$dryRun) {
				// At least one change per run, however long the planning took.
				if ($changed > 0 && ($this->timeUp)()) {
					$done = false;

					break;
				}

				$this->apply($fix);
				$changed++;
			}

			if ($fix->toCategory !== null) {
				$key                 = $article->language . ' ' . $article->categoryId . ' ' . $fix->toCategory;
				$count['move'][$key] = ($count['move'][$key] ?? 0) + 1;
			}

			if ($fix->toStage !== null) {
				$key                  = $article->language . ' ' . $fix->toStage;
				$count['stage'][$key] = ($count['stage'][$key] ?? 0) + 1;
			}

			if ($fix->reattachAsset) {
				$count['asset'][$article->language] = ($count['asset'][$article->language] ?? 0) + 1;
			}
		}

		$this->summarise($count, $dryRun);

		if (!$done) {
			$this->log('Time budget used; the next run goes on.');
		} elseif ($fixes === [] && $categories === []) {
			$this->log('Nothing to repair: every translation is in a category of its own language and in its workflow.');
		} else {
			$this->log($dryRun ? 'Dry run: nothing was changed.' : 'All done.');
		}

		return $done;
	}

	private function apply(ArticleFix $fix): void
	{
		$id = $fix->article->id;

		if ($fix->toCategory !== null) {
			$this->writer->moveArticle($id, $fix->toCategory);
		} elseif ($fix->reattachAsset) {
			$this->writer->reattachAsset($id);
		}

		if ($fix->toStage !== null) {
			$this->writer->setStage($id, $fix->toStage);
		}
	}

	/**
	 * @param   array{move: array<string, int>, stage: array<string, int>, asset: array<string, int>}  $count
	 */
	private function summarise(array $count, bool $dryRun): void
	{
		ksort($count['move']);
		ksort($count['stage']);
		ksort($count['asset']);

		foreach ($count['move'] as $key => $n) {
			[$language, $from, $to] = explode(' ', $key);

			$this->log(\sprintf(
				'%s: %d %s from %d "%s" to %d "%s".',
				$language,
				$n,
				$dryRun ? 'would move' : 'moved',
				(int) $from,
				$this->site->categoryTitle((int) $from),
				(int) $to,
				$this->site->categoryTitle((int) $to)
			));
		}

		foreach ($count['stage'] as $key => $n) {
			[$language, $stage] = explode(' ', $key);

			$this->log(\sprintf(
				'%s: %d %s the stage %d "%s" of workflow %d.',
				$language,
				$n,
				$dryRun ? 'would get' : 'got',
				(int) $stage,
				$this->site->stageTitle((int) $stage),
				(int) $this->site->workflowOfStage((int) $stage)
			));
		}

		foreach ($count['asset'] as $language => $n) {
			$this->log(\sprintf(
				'%s: %d %s their permissions (asset) under their category again.',
				$language,
				$n,
				$dryRun ? 'would get' : 'got'
			));
		}
	}

	private function log(string $message, string $priority = 'info'): void
	{
		($this->log)($message, $priority);
	}
}
