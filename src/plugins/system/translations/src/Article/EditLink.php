<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  System.translations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\System\Translations\Article;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Which articles show no Edit link on the site.
 *
 * A translation is corrected by its translators in Translator Feedback, not in the article
 * form. An article in the source language, or for all languages, is no translation: its link
 * is left to Joomla (and to Workflow - Revision, which replaces it by a Revise button).
 * Plain PHP: no Joomla, no database.
 */
final class EditLink
{
	/**
	 * Is the Edit link of an article in this language taken away?
	 *
	 * @param   string  $language        The article's language; '*' or '' for all languages
	 * @param   string  $sourceLanguage  Translator Feedback's source language
	 */
	public static function isHidden(string $language, string $sourceLanguage): bool
	{
		if ($sourceLanguage === '' || $language === '' || $language === '*') {
			return false;
		}

		return strcasecmp($language, $sourceLanguage) !== 0;
	}
}
