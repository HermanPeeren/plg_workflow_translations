<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Workflow.translations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Workflow\Translations\Flag;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The flag in Translator Feedback's table: #__translations_queue.do_not_translate.
 *
 * As Translator Feedback itself does (its content plugin's storeFlag()): an existing row is
 * updated, and a row is only inserted to record "no need for translation". An article without
 * a row may be translated, so "No" needs no row; and a row makes Translator Feedback treat the
 * article as one of its sources.
 */
final class DatabaseFlagStore implements FlagStore
{
	private const QUEUE = '#__translations_queue';

	private const STATES = '#__translations_queue_states';

	private const CONTENT_TYPE = 'com_content.article';

	public function __construct(private readonly DatabaseInterface $db)
	{
	}

	public function set(int $articleId, int $flag): void
	{
		$flag = $flag === 1 ? 1 : 0;
		$row  = $this->row($articleId);

		if ($row !== null) {
			if ($row['flag'] !== $flag) {
				$update = (object) ['id' => $row['id'], 'do_not_translate' => $flag];
				$this->db->updateObject(self::QUEUE, $update, 'id');
			}

			return;
		}

		if ($flag === 1) {
			$insert = (object) [
				'content_type'     => self::CONTENT_TYPE,
				'content_id'       => $articleId,
				'do_not_translate' => 1,
			];
			$this->db->insertObject(self::QUEUE, $insert);
		}
	}

	public function forgetDeleted(int $articleId): void
	{
		$row = $this->row($articleId);

		if ($row === null) {
			return;
		}

		$db      = $this->db;
		$queueId = $row['id'];
		$query   = $db->createQuery()
			->select('COUNT(*)')
			->from($db->quoteName(self::STATES))
			->where($db->quoteName('queue_id') . ' = :queueId')
			->bind(':queueId', $queueId, ParameterType::INTEGER);

		if ((int) $db->setQuery($query)->loadResult() > 0) {
			return;
		}

		$query = $db->createQuery()
			->delete($db->quoteName(self::QUEUE))
			->where($db->quoteName('id') . ' = :queueId')
			->bind(':queueId', $queueId, ParameterType::INTEGER);

		$db->setQuery($query)->execute();
	}

	/**
	 * The article's queue row, or null.
	 *
	 * @return  array{id: int, flag: int}|null
	 */
	private function row(int $articleId): ?array
	{
		$db          = $this->db;
		$contentType = self::CONTENT_TYPE;
		$query       = $db->createQuery()
			->select($db->quoteName(['id', 'do_not_translate']))
			->from($db->quoteName(self::QUEUE))
			->where($db->quoteName('content_type') . ' = :contentType')
			->where($db->quoteName('content_id') . ' = :contentId')
			->bind(':contentType', $contentType)
			->bind(':contentId', $articleId, ParameterType::INTEGER);

		$row = $db->setQuery($query)->loadAssoc();

		return \is_array($row) ? ['id' => (int) $row['id'], 'flag' => (int) $row['do_not_translate']] : null;
	}
}
