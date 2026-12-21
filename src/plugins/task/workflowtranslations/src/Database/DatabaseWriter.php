<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Task.workflowtranslations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\WorkflowTranslations\Database;

use Joomla\CMS\Table\Asset;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use Yepr\Plugin\Task\WorkflowTranslations\Repair\Writer;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The changes, straight in Joomla's tables.
 *
 * Not through the article model or table: those send events (Translator Feedback would take a
 * moved translation for an edited one, Workflow - Category would undo the move) and stamp the
 * article as modified. The asset is moved with core's nested set (Asset::moveByReference()),
 * so the permission tree stays sound.
 */
final class DatabaseWriter implements Writer
{
	private const ARTICLE = 'com_content.article';

	public function __construct(private readonly DatabaseInterface $db)
	{
	}

	public function setCategoryWorkflow(int $categoryId, int $workflowId): void
	{
		$db    = $this->db;
		$query = $db->createQuery()
			->select($db->quoteName('params'))
			->from($db->quoteName('#__categories'))
			->where($db->quoteName('id') . ' = :id')
			->bind(':id', $categoryId, ParameterType::INTEGER);

		$params = new Registry((string) $db->setQuery($query)->loadResult());
		$params->set('workflow_id', (string) $workflowId);
		$json = $params->toString();

		$query = $db->createQuery()
			->update($db->quoteName('#__categories'))
			->set($db->quoteName('params') . ' = :params')
			->where($db->quoteName('id') . ' = :id')
			->bind(':params', $json)
			->bind(':id', $categoryId, ParameterType::INTEGER);

		$db->setQuery($query)->execute();
	}

	public function moveArticle(int $articleId, int $categoryId): void
	{
		$db    = $this->db;
		$query = $db->createQuery()
			->update($db->quoteName('#__content'))
			->set($db->quoteName('catid') . ' = :catid')
			->where($db->quoteName('id') . ' = :id')
			->bind(':catid', $categoryId, ParameterType::INTEGER)
			->bind(':id', $articleId, ParameterType::INTEGER);

		$db->setQuery($query)->execute();

		$this->reattachAsset($articleId);
	}

	public function reattachAsset(int $articleId): void
	{
		$db    = $this->db;
		$query = $db->createQuery()
			->select($db->quoteName(['a.asset_id', 'c.asset_id'], ['article_asset', 'category_asset']))
			->from($db->quoteName('#__content', 'a'))
			->join('INNER', $db->quoteName('#__categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.catid'))
			->where($db->quoteName('a.id') . ' = :id')
			->bind(':id', $articleId, ParameterType::INTEGER);

		$row = $db->setQuery($query)->loadObject();

		if ($row === null || (int) $row->article_asset <= 0 || (int) $row->category_asset <= 0) {
			return;
		}

		$asset = new Asset($db);

		if (!$asset->load((int) $row->article_asset)) {
			throw new \RuntimeException(\sprintf('The asset %d of article %d is missing.', (int) $row->article_asset, $articleId));
		}

		if ((int) $asset->parent_id === (int) $row->category_asset) {
			return;
		}

		// moveByReference() reports failure by its result and by exceptions, depending on the cause.
		try {
			$moved = $asset->moveByReference((int) $row->category_asset, 'last-child', (int) $row->article_asset);
		} catch (\Exception $e) {
			throw new \RuntimeException(\sprintf('The asset of article %d could not be moved: %s', $articleId, $e->getMessage()), 0, $e);
		}

		if (!$moved) {
			throw new \RuntimeException(\sprintf('The asset of article %d could not be moved.', $articleId));
		}
	}

	public function setStage(int $articleId, int $stageId): void
	{
		$db        = $this->db;
		$extension = self::ARTICLE;
		$query     = $db->createQuery()
			->select('COUNT(*)')
			->from($db->quoteName('#__workflow_associations'))
			->where($db->quoteName('item_id') . ' = :id')
			->where($db->quoteName('extension') . ' = :extension')
			->bind(':id', $articleId, ParameterType::INTEGER)
			->bind(':extension', $extension);

		$query = (int) $db->setQuery($query)->loadResult() > 0
			? $db->createQuery()
				->update($db->quoteName('#__workflow_associations'))
				->set($db->quoteName('stage_id') . ' = :stage')
				->where($db->quoteName('item_id') . ' = :id')
				->where($db->quoteName('extension') . ' = :extension')
			: $db->createQuery()
				->insert($db->quoteName('#__workflow_associations'))
				->columns($db->quoteName(['item_id', 'stage_id', 'extension']))
				->values(':id, :stage, :extension');

		$query
			->bind(':stage', $stageId, ParameterType::INTEGER)
			->bind(':id', $articleId, ParameterType::INTEGER)
			->bind(':extension', $extension);

		$db->setQuery($query)->execute();
	}
}
