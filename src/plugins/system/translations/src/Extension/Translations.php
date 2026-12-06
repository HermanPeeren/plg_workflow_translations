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
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;
use Yepr\Plugin\System\Translations\Filter\SourceLanguageDefault;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * System - Translations: the Articles list opens filtered on the source language.
 *
 * Part of the package Workflow - Translations, for sites that combine an article workflow with
 * Translator Feedback (com_translations). It uses the list's own Language filter, so the
 * filter shows as active and can be cleared to see the other articles. A workflow plugin is
 * not loaded early enough on the list page, hence a system plugin.
 */
final class Translations extends CMSPlugin implements SubscriberInterface
{
	/**
	 * The user state of the backend Articles list's filters (com_content's ArticlesModel).
	 */
	private const STATE = 'com_content.articles.filter';

	/**
	 * @return  array<string, string>
	 */
	public static function getSubscribedEvents(): array
	{
		return ['onAfterRoute' => 'onAfterRoute'];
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
