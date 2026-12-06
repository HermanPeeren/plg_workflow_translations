<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Workflow.translations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Workflow\Translations\Extension;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\Model\AfterSaveEvent;
use Joomla\CMS\Event\Model\PrepareFormEvent;
use Joomla\CMS\Event\Workflow\WorkflowTransitionEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Workflow\Workflow;
use Joomla\CMS\Workflow\WorkflowPluginTrait;
use Joomla\CMS\Workflow\WorkflowServiceInterface;
use Joomla\Event\Priority;
use Joomla\Event\SubscriberInterface;
use Yepr\Plugin\Workflow\Translations\Flag\FlagUpdater;
use Yepr\Plugin\Workflow\Translations\Flag\TransitionOption;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Workflow - Translations: article transitions set Translator Feedback's "No need for
 * translation".
 *
 * Glue for sites that combine an article workflow with Translator Feedback (com_translations).
 * Neither knows this plugin, and it does nothing while Translator Feedback is not installed
 * and enabled: no transition action, no flag.
 *
 * - The transition form gets the action "No need for translation" (Unchanged / Yes / No).
 * - After a transition, FlagUpdater sets the flag of the articles; revision copies of
 *   Workflow - Revision always get "no need for translation".
 * - A new article starts in its workflow's default stage without a transition: in the
 *   workflows of the option "New Articles Need No Translation", it gets "no need".
 */
final class Translations extends CMSPlugin implements SubscriberInterface
{
	use WorkflowPluginTrait;

	private const CONTEXT = 'com_content.article';

	/**
	 * @var  boolean
	 */
	protected $autoloadLanguage = true;

	/**
	 * @param   array<string, mixed>   $config   The plugin's configuration
	 * @param   \Closure(): FlagUpdater  $updater  Makes the flag updater, only when a transition needs it
	 */
	public function __construct(array $config, private readonly \Closure $updater)
	{
		parent::__construct($config);
	}

	/**
	 * @return  array<string, string|array{0: string, 1: int}>
	 */
	public static function getSubscribedEvents(): array
	{
		return [
			'onContentPrepareForm'      => 'onContentPrepareForm',
			// After Translator Feedback's content plugin, which stores the form's toggle.
			'onContentAfterSave'        => ['onContentAfterSave', Priority::MIN - 1],
			// After every other workflow plugin: Workflow - Revision (Priority::MIN) makes a
			// revision's copy in this event, and puts the original back in its stage.
			'onWorkflowAfterTransition' => ['onWorkflowAfterTransition', Priority::MIN - 1],
		];
	}

	/**
	 * The transition form of an article workflow gets the action.
	 */
	public function onContentPrepareForm(PrepareFormEvent $event): void
	{
		$form = $event->getForm();

		if ($form->getName() === 'com_workflow.transition') {
			// Core's trait reads the data as an object (the item, or the posted form as an array).
			$data = $event->getData();

			$this->enhanceWorkflowTransitionForm($form, $data instanceof \stdClass ? $data : (object) (array) $data);
		}
	}

	/**
	 * Set the flag of the articles the transition moved.
	 */
	public function onWorkflowAfterTransition(WorkflowTransitionEvent $event): void
	{
		$context    = (string) $event->getArgument('extension');
		$transition = $event->getArgument('transition');

		if (!$this->isSupported($context) || !\is_object($transition)) {
			return;
		}

		$pks = [];

		foreach ((array) $event->getArgument('pks') as $pk) {
			if ((int) $pk > 0) {
				$pks[] = (int) $pk;
			}
		}

		$this->safely(
			static fn (FlagUpdater $updater) => $updater->afterTransition(
				$pks,
				(int) ($transition->to_stage_id ?? 0),
				TransitionOption::of($transition)
			),
			'after transition ' . (int) ($transition->id ?? 0)
		);
	}

	/**
	 * A new article in a workflow whose new articles need no translation.
	 */
	public function onContentAfterSave(AfterSaveEvent $event): void
	{
		$workflows = [];

		foreach ((array) $this->params->get('new_no_need_workflows', []) as $id) {
			if ((int) $id > 0) {
				$workflows[] = (int) $id;
			}
		}

		$table = $event->getItem();

		// The frontend form saves with context "com_content.form": the table knows the item type.
		if (
			$workflows === []
			|| !$event->getIsNew()
			|| !$table instanceof Table
			|| !method_exists($table, 'getTypeAlias')
			|| $table->getTypeAlias() !== self::CONTEXT
			|| !$this->isSupported(self::CONTEXT)
		) {
			return;
		}

		$articleId = (int) $table->{$table->getKeyName()};
		$catColumn = $table->getColumnAlias('catid');
		$language  = (string) ($table->language ?? '');
		$catId     = (int) ($table->{$catColumn} ?? 0);

		$this->safely(
			function (FlagUpdater $updater) use ($articleId, $language, $catId, $workflows): void {
				// The stage core gives a new article (WorkflowBehaviorTrait::workflowAfterSave()).
				$stageId = (int) (new Workflow(self::CONTEXT, $this->getApplication()))->getDefaultStageByCategory($catId);

				$updater->afterCreate($articleId, $language, $stageId > 0 ? $stageId : null, $workflows);
			},
			'for new article ' . $articleId
		);
	}

	/**
	 * Run the flag updater.
	 *
	 * The article has been saved, or the transition made: a failure here (Translator
	 * Feedback's tables missing, a database error) must not end in an error page that shows
	 * the database's message. It is logged, and the user gets a warning.
	 *
	 * @param   callable(FlagUpdater): void  $work   What to do
	 * @param   string                       $where  For the log: after which transition, for which article
	 */
	private function safely(callable $work, string $where): void
	{
		try {
			$work(($this->updater)());
		} catch (\RuntimeException $e) {
			Log::addLogger(['text_file' => 'plg_workflow_translations.php'], Log::ALL, ['plg_workflow_translations']);
			Log::add(\sprintf('No need for translation not set %s: %s', $where, $e->getMessage()), Log::WARNING, 'plg_workflow_translations');

			$this->getApplication()?->enqueueMessage(Text::_('PLG_WORKFLOW_TRANSLATIONS_MESSAGE_FAILED'), 'warning');
		}
	}

	/**
	 * Only articles, only with workflows on, only with Translator Feedback installed and enabled.
	 *
	 * @param   string  $context  The workflow's extension, e.g. com_content.article
	 *
	 * @return  boolean
	 */
	protected function isSupported($context)
	{
		if ($context !== self::CONTEXT || !$this->translationsEnabled()) {
			return false;
		}

		$component = $this->getApplication()?->bootComponent('com_content');

		return $component instanceof WorkflowServiceInterface && $component->isWorkflowActive($context);
	}

	/**
	 * Is Translator Feedback (com_translations) installed and enabled?
	 */
	private function translationsEnabled(): bool
	{
		return ComponentHelper::isEnabled('com_translations');
	}
}
