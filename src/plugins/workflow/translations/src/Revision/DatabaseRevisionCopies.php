<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Workflow.translations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Workflow\Translations\Revision;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Revision copies read from Workflow - Revision's table #__workflow_revisions.
 *
 * Workflow - Revision does not know this plugin, and this plugin only reads its table: where
 * the table is not there (Workflow - Revision not installed), there are no copies.
 */
final class DatabaseRevisionCopies implements RevisionCopies
{
	private const TABLE = '#__workflow_revisions';

	private const CONTEXT = 'com_content.article';

	private ?bool $tableExists = null;

	public function __construct(private readonly DatabaseInterface $db)
	{
	}

	public function copyOf(int $originalId): ?int
	{
		$copyId = $this->lookUp('copy_id', 'original_id', $originalId);

		return $copyId > 0 ? $copyId : null;
	}

	public function isCopy(int $id): bool
	{
		return $this->lookUp('original_id', 'copy_id', $id) > 0;
	}

	/**
	 * One column of the revision with this value in the other column, or 0.
	 */
	private function lookUp(string $select, string $by, int $id): int
	{
		if ($id <= 0 || !$this->tableExists()) {
			return 0;
		}

		$db      = $this->db;
		$context = self::CONTEXT;
		$query   = $db->createQuery()
			->select($db->quoteName($select))
			->from($db->quoteName(self::TABLE))
			->where($db->quoteName('context') . ' = :context')
			->where($db->quoteName($by) . ' = :id')
			->bind(':context', $context)
			->bind(':id', $id, ParameterType::INTEGER);

		return (int) $db->setQuery($query)->loadResult();
	}

	private function tableExists(): bool
	{
		if ($this->tableExists === null) {
			$table             = str_replace('#__', $this->db->getPrefix(), self::TABLE);
			$this->tableExists = \in_array($table, $this->db->getTableList(), true);
		}

		return $this->tableExists;
	}
}
