<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Workflow.translations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Workflow\Translations\Field;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A list of the article workflows: "Documentation Contributions Workflow (2)".
 *
 * Unpublished workflows are listed too, so the plugin can be set up before a workflow is
 * published. Trashed ones are not.
 */
final class WorkflowsField extends ListField
{
	/**
	 * @var  string
	 */
	protected $type = 'Workflows';

	/**
	 * @return  array<int, object>
	 */
	protected function getOptions()
	{
		$options = [];

		// The titles of core's workflows are language keys of com_workflow.
		Factory::getApplication()->getLanguage()->load('com_workflow', JPATH_ADMINISTRATOR);

		try {
			$db        = $this->getDatabase();
			$extension = 'com_content.article';
			$query     = $db->createQuery()
				->select($db->quoteName(['id', 'title', 'published']))
				->from($db->quoteName('#__workflows'))
				->where($db->quoteName('published') . ' >= 0')
				->where($db->quoteName('extension') . ' = :extension')
				->order($db->quoteName(['ordering', 'title']))
				->bind(':extension', $extension);

			$rows = $db->setQuery($query)->loadObjectList();
		} catch (\Exception) {
			$rows = [];
		}

		foreach ($rows as $row) {
			$text = \sprintf('%s (%d)', Text::_((string) $row->title), (int) $row->id);

			if ((int) $row->published === 0) {
				$text .= ' [' . Text::_('JUNPUBLISHED') . ']';
			}

			$options[] = HTMLHelper::_('select.option', (string) (int) $row->id, $text);
		}

		return array_merge(parent::getOptions(), $options);
	}
}
