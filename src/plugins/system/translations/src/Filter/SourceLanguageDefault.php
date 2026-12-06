<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  System.translations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\System\Translations\Filter;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The Articles list's filters with the source language as the default Language filter.
 *
 * Joomla keeps a list's filters in the session (user state "com_content.articles.filter"). A
 * language is only put there when the user has not chosen one in this session: once the
 * Language filter was set or cleared (the Clear button sends every filter empty), the key is
 * there and the user's choice stands.
 */
final class SourceLanguageDefault
{
	/**
	 * The filters to store, or null to leave them as they are.
	 *
	 * @param   mixed   $stored          The filters in the user state (null, or an array)
	 * @param   bool    $requestFilters  Does the request carry filters of its own (the filter form)?
	 * @param   string  $sourceLanguage  The source language, e.g. en-GB
	 *
	 * @return  array<mixed>|null
	 */
	public static function filters(mixed $stored, bool $requestFilters, string $sourceLanguage): ?array
	{
		if ($requestFilters || $sourceLanguage === '') {
			return null;
		}

		$filters = \is_array($stored) ? $stored : [];

		if (\array_key_exists('language', $filters)) {
			return null;
		}

		$filters['language'] = $sourceLanguage;

		return $filters;
	}
}
