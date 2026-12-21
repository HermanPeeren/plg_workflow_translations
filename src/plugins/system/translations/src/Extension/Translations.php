<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  System.translations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\System\Translations\Extension;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\Model\BeforeSaveEvent;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Table\Category;
use Joomla\Event\SubscriberInterface;
use Joomla\Registry\Registry;
use Yepr\Plugin\System\Translations\Category\TranslationWorkflow;
use Yepr\Plugin\System\Translations\Filter\SourceLanguageDefault;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * System - Translations: the Articles list opens filtered on the source language, and a
 * category of translated articles gets the workflow for translations.
 *
 * Part of the package Workflow - Translations, for sites that combine an article workflow with
 * Translator Feedback (com_translations).
 *
 * - The Articles list uses its own Language filter, so the filter shows as active and can be
 *   cleared to see the other articles. A workflow plugin is not loaded early enough on the list
 *   page, hence a system plugin.
 * - A category saved in a translation language that names no workflow of its own gets the
 *   option "Workflow for Translations" (see TranslationWorkflow). Translator Feedback makes
 *   such categories in its translate task, where workflow plugins may not be loaded yet when
 *   the category is saved: a system plugin always is.
 */
final class Translations extends CMSPlugin implements SubscriberInterface
{
	/**
	 * The user state of the backend Articles list's filters (com_content's ArticlesModel).
	 */
	private const STATE = 'com_content.articles.filter';

	/**
	 * The context of a category saved through com_categories' model.
	 */
	private const CATEGORY_CONTEXT = 'com_categories.category';

	/**
	 * @return  array<string, string>
	 */
	public static function getSubscribedEvents(): array
	{
		return [
			'onAfterRoute'        => 'onAfterRoute',
			'onContentBeforeSave' => 'onContentBeforeSave',
		];
	}

	/**
	 * A category of articles in a translation language that names no workflow gets the
	 * workflow for translations, before it is stored.
	 */
	public function onContentBeforeSave(BeforeSaveEvent $event): void
	{
		$workflow = (int) $this->params->get('translation_workflow', 0);
		$table    = $event->getItem();

		if (
			$workflow <= 0
			|| $event->getContext() !== self::CATEGORY_CONTEXT
			|| !$table instanceof Category
			|| (string) $table->extension !== 'com_content'
			|| !ComponentHelper::isEnabled('com_translations')
		) {
			return;
		}

		$params = new Registry($table->params ?? '');
		$source = (string) ComponentHelper::getParams('com_translations')->get('source_language', 'en-GB');
		$new    = TranslationWorkflow::for((string) $table->language, $source, $params->get('workflow_id'), $workflow);

		if ($new !== null) {
			$params->set('workflow_id', (string) $new);
			$table->params = $params->toString();
		}
	}

	/**
	 * Before the Articles list reads its filters: the source language, unless the user chose.
	 */
	public function onAfterRoute(): void
	{
		$app = $this->getApplication();

		if (!$app instanceof CMSApplication || !$this->isArticlesList($app) || !$this->params->get('articles_source_language', 1)) {
			return;
		}

		// Without multilingual, the list shows no Language filter to clear.
		if (!ComponentHelper::isEnabled('com_translations') || !Multilanguage::isEnabled()) {
			return;
		}

		$input   = $app->getInput();
		$source  = (string) ComponentHelper::getParams('com_translations')->get('source_language', 'en-GB');
		$filters = SourceLanguageDefault::filters(
			$app->getUserState(self::STATE),
			$input->get('filter', null, 'array') !== null,
			$source
		);

		if ($filters !== null) {
			$app->setUserState(self::STATE, $filters);
		}
	}

	/**
	 * The backend Articles list itself: not the modal for choosing an article, which keeps
	 * its filters under another name.
	 */
	private function isArticlesList(CMSApplication $app): bool
	{
		if (!$app->isClient('administrator')) {
			return false;
		}

		$input = $app->getInput();

		return $input->getCmd('option') === 'com_content'
			&& \in_array($input->getCmd('view', 'articles'), ['articles', ''], true)
			&& $input->getCmd('task', '') === ''
			&& $input->getCmd('layout', '') === '';
	}
}
