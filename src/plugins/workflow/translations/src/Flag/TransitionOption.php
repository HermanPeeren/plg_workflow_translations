<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Workflow.translations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Workflow\Translations\Flag;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The transition's action "No need for translation", as forms/action.xml stores it.
 */
final class TransitionOption
{
	/**
	 * The option's name in the transition's options.
	 */
	public const NAME = 'translations_no_need';

	/**
	 * 1 (Yes), 0 (No) or null (Unchanged, or not set).
	 *
	 * @param   mixed  $transition  The transition, as the workflow events give it: its options a
	 *                              Registry, JSON or an array
	 */
	public static function of(mixed $transition): ?int
	{
		if (!\is_object($transition) || !isset($transition->options)) {
			return null;
		}

		$options = $transition->options;
		$value   = '';

		// A Registry (as Joomla's Workflow passes it), the stored JSON, or an array.
		if (\is_object($options) && method_exists($options, 'get')) {
			$value = $options->get(self::NAME, '');
		} elseif (\is_string($options)) {
			$decoded = json_decode($options, true);
			$value   = \is_array($decoded) ? ($decoded[self::NAME] ?? '') : '';
		} elseif (\is_array($options)) {
			$value = $options[self::NAME] ?? '';
		}

		return match (\is_scalar($value) ? (string) $value : '') {
			'1'     => 1,
			'0'     => 0,
			default => null,
		};
	}
}
