<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Workflow.translations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Workflow\Translations\Article;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Articles in Joomla's tables: #__content and its workflow association.
 */
final class DatabaseArticles implements Articles
{
	private const CONTEXT = 'com_content.article';

	public function __construct(private readonly DatabaseInterface $db)
	{
	}

	public function find(int $id): ?Article
	{
		$db      = $this->db;
		$context = self::CONTEXT;
		$query   = $db->createQuery()
			->select($db->quoteName(['c.id', 'c.language', 'a.stage_id']))
			->from($db->quoteName('#__content', 'c'))
			->join(
				'LEFT',
				$db->quoteName('#__workflow_associations', 'a'),
				$db->quoteName('a.item_id') . ' = ' . $db->quoteName('c.id') . ' AND ' . $db->quoteName('a.extension') . ' = :context'
			)
			->where($db->quoteName('c.id') . ' = :id')
			->bind(':context', $context)
			->bind(':id', $id, ParameterType::INTEGER);

		$row = $db->setQuery($query)->loadAssoc();

		if (!\is_array($row)) {
			return null;
		}

		return new Article(
			(int) $row['id'],
			(string) $row['language'],
			$row['stage_id'] === null ? null : (int) $row['stage_id']
		);
	}

	public function workflowOfStage(int $stageId): ?int
	{
		$db    = $this->db;
		$query = $db->createQuery()
			->select($db->quoteName('workflow_id'))
			->from($db->quoteName('#__workflow_stages'))
			->where($db->quoteName('id') . ' = :id')
			->bind(':id', $stageId, ParameterType::INTEGER);

		$workflowId = (int) $db->setQuery($query)->loadResult();

		return $workflowId > 0 ? $workflowId : null;
	}
}
