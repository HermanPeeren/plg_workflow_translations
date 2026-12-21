<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Task.workflowtranslations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\WorkflowTranslations\Extension;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status as TaskStatus;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Event\SubscriberInterface;
use Joomla\Registry\Registry;
use Yepr\Plugin\Task\WorkflowTranslations\Repair\Repairer;
use Yepr\Plugin\Task\WorkflowTranslations\Repair\Site;
use Yepr\Plugin\Task\WorkflowTranslations\Repair\Writer;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Offers the task type "Workflow - Translations: Repair Translations" to the Task Scheduler.
 *
 * Puts translations that a workflow plugin moved into a category of the source language back
 * in their own language's category, in the workflow of that category (see Planner). The work
 * is in Repairer; this class hands it the task's options and turns the outcome into an exit
 * code. A run stops when its time budget is used and the next run goes on (WILL_RESUME).
 */
final class WorkflowTranslations extends CMSPlugin implements SubscriberInterface
{
	use TaskPluginTrait;

	/**
	 * @var array<string, array<string, string>>
	 */
	protected const TASKS_MAP = [
		'workflowtranslations.repair' => [
			'langConstPrefix' => 'PLG_TASK_WORKFLOWTRANSLATIONS_REPAIR',
			'form'            => 'repair',
			'method'          => 'repair',
		],
	];

	/**
	 * @var boolean
	 */
	protected $autoloadLanguage = true;

	/**
	 * @param   array<string, mixed>  $config  The plugin's row, from PluginHelper::getPlugin().
	 */
	public function __construct(
		array $config,
		private readonly Site $site,
		private readonly Writer $writer
	) {
		parent::__construct($config);
	}

	/**
	 * @return  array<string, string>
	 */
	public static function getSubscribedEvents(): array
	{
		return [
			'onTaskOptionsList'    => 'advertiseRoutines',
			'onExecuteTask'        => 'standardRoutineHandler',
			'onContentPrepareForm' => 'enhanceTaskItemForm',
		];
	}

	/**
	 * The repair routine.
	 *
	 * @return  integer  A TaskStatus exit code.
	 */
	protected function repair(ExecuteTaskEvent $event): int
	{
		if (!ComponentHelper::isEnabled('com_translations')) {
			$this->logTask(Text::_('PLG_TASK_WORKFLOWTRANSLATIONS_LOG_NO_TRANSLATOR_FEEDBACK'), 'warning');

			return TaskStatus::OK;
		}

		// For the log: the titles of core's workflow stages are language keys of com_workflow.
		$this->getApplication()?->getLanguage()->load('com_workflow', JPATH_ADMINISTRATOR);

		$params   = $event->getArgument('params');
		$params   = \is_object($params) ? $params : (object) [];
		$dryRun   = (bool) ($params->dry_run ?? true);
		$budget   = max(1, (int) ($params->time_budget ?? 20));
		$deadline = microtime(true) + $budget;
		$source   = (string) ComponentHelper::getParams('com_translations')->get('source_language', 'en-GB');

		$repairer = new Repairer(
			$this->site,
			$this->writer,
			$source,
			function (string $message, string $priority): void {
				$this->logTask($message, $priority);
			},
			static fn (): bool => microtime(true) >= $deadline
		);

		try {
			$done = $repairer->run($this->translationWorkflow(), $dryRun);
		} catch (\RuntimeException $e) {
			$this->logTask(\sprintf(Text::_('PLG_TASK_WORKFLOWTRANSLATIONS_LOG_FAILED'), $e->getMessage()), 'error');

			return TaskStatus::KNOCKOUT;
		}

		return $done ? TaskStatus::OK : TaskStatus::WILL_RESUME;
	}

	/**
	 * The option "Workflow for Translations" of System - Translations, which applies the same
	 * rule when a category is saved; 0 when it is not set (or the plugin is not enabled).
	 */
	private function translationWorkflow(): int
	{
		$plugin = PluginHelper::getPlugin('system', 'translations');

		if (!\is_object($plugin) || !isset($plugin->params)) {
			return 0;
		}

		return (int) (new Registry((string) $plugin->params))->get('translation_workflow', 0);
	}
}
