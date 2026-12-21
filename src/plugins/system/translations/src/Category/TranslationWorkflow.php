<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  System.translations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\System\Translations\Category;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Which workflow a category of translated articles gets.
 *
 * A category that names no workflow of its own takes one from its parents. Translator
 * Feedback puts a translated category under the translation of its source's parent, or, when
 * there is none, under the source's parent itself: then a category of, say, Greek articles
 * inherits the workflow of the English documentation, and every new translation starts in that
 * workflow's first stage. A workflow plugin such as Workflow - Category then moves it to the
 * workflow's start category: an English draft category, where visitors cannot see it.
 *
 * So a category in a translation language that names no workflow gets the workflow chosen for
 * translations. A category that names a workflow keeps it: that is a choice someone made.
 * Plain PHP: no Joomla, no database.
 */
final class TranslationWorkflow
{
	/**
	 * The workflow the category should name, or null when it stays as it is.
	 *
	 * @param   string  $language             The category's language
	 * @param   string  $sourceLanguage       Translator Feedback's source language
	 * @param   mixed   $current              The category's `workflow_id` param: a workflow ID,
	 *                                        "inherit", "use_inherited", "use_default" or nothing
	 * @param   int     $translationWorkflow  The workflow for translations; 0 for none
	 */
	public static function for(string $language, string $sourceLanguage, mixed $current, int $translationWorkflow): ?int
	{
		if ($translationWorkflow <= 0 || \in_array($language, ['', '*', $sourceLanguage], true)) {
			return null;
		}

		if (self::namesWorkflow($current)) {
			return null;
		}

		return $translationWorkflow;
	}

	/**
	 * Whether the param names a workflow (a positive ID) rather than leaving it to the parents
	 * or to the default.
	 */
	public static function namesWorkflow(mixed $current): bool
	{
		if (\is_int($current)) {
			return $current > 0;
		}

		return \is_string($current) && ctype_digit($current) && (int) $current > 0;
	}
}
