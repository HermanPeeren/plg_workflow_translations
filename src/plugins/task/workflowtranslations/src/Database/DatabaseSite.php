<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Task.workflowtranslations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\WorkflowTranslations\Database;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Workflow\Workflow;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use Yepr\Plugin\Task\WorkflowTranslations\Repair\Site;
use Yepr\Plugin\Task\WorkflowTranslations\Repair\TranslatedCategory;
use Yepr\Plugin\Task\WorkflowTranslations\Repair\Translation;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The site, read from Joomla's tables. The stage a category gives a new article is Joomla's
 * own answer (Workflow::getDefaultStageByCategory()).
 */
final class DatabaseSite implements Site
{
	private const EXTENSION = 'com_content';

	private const ARTICLE = 'com_content.article';

	/**
	 * @var  array<int, object{id: int, title: string, language: string, asset_id: int}|null>
	 */
	private array $categories = [];

	/**
	 * @var  array<int, object{title: string, workflow_id: int}|null>
	 */
	private array $stages = [];

	public function __construct(private readonly DatabaseInterface $db, private readonly Workflow $workflow)
	{
	}

	public function translatedCategories(string $sourceLanguage): array
	{
		$db        = $this->db;
		$extension = self::EXTENSION;
		$all       = '*';
		$query     = $db->createQuery()
			->select($db->quoteName(['id', 'title', 'language', 'params']))
			->from($db->quoteName('#__categories'))
			->where($db->quoteName('extension') . ' = :extension')
			->where($db->quoteName('published') . ' <> -2')
			->where($db->quoteName('language') . ' NOT IN (:source, :all)')
			->order($db->quoteName('id'))
			->bind(':extension', $extension)
			->bind(':source', $sourceLanguage)
			->bind(':all', $all);

		$categories = [];

		foreach ($db->setQuery($query)->loadObjectList() as $row) {
			$categories[] = new TranslatedCategory(
				(int) $row->id,
				(string) $row->title,
				(string) $row->language,
				(new Registry((string) $row->params))->get('workflow_id')
			);
		}

		return $categories;
	}

	public function translations(string $sourceLanguage): array
	{
		$db      = $this->db;
		$article = self::ARTICLE;
		$all     = '*';
		$query   = $db->createQuery()
			->select($db->quoteName(['a.id', 'a.title', 'a.alias', 'a.language', 'a.catid', 'wa.stage_id', 'asset.parent_id']))
			->select($db->quoteName('c.language', 'category_language'))
			->from($db->quoteName('#__content', 'a'))
			->join('INNER', $db->quoteName('#__categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.catid'))
			->join(
				'LEFT',
				$db->quoteName('#__workflow_associations', 'wa'),
				$db->quoteName('wa.item_id') . ' = ' . $db->quoteName('a.id') . ' AND ' . $db->quoteName('wa.extension') . ' = :article'
			)
			->join('LEFT', $db->quoteName('#__assets', 'asset'), $db->quoteName('asset.id') . ' = ' . $db->quoteName('a.asset_id'))
			->where($db->quoteName('a.state') . ' <> -2')
			->where($db->quoteName('a.language') . ' NOT IN (:source, :all)')
			->order($db->quoteName('a.id'))
			->bind(':article', $article)
			->bind(':source', $sourceLanguage)
			->bind(':all', $all);

		$translations = [];

		foreach ($db->setQuery($query)->loadObjectList() as $row) {
			$translations[] = new Translation(
				(int) $row->id,
				(string) $row->title,
				(string) $row->alias,
				(string) $row->language,
				(int) $row->catid,
				(string) $row->category_language,
				$row->stage_id === null ? null : (int) $row->stage_id,
				(int) $row->parent_id
			);
		}

		return $translations;
	}

	public function sourceCategories(string $sourceLanguage): array
	{
		$db      = $this->db;
		$context = 'com_content.item';
		$query   = $db->createQuery()
			->select($db->quoteName(['mine.id', 'source.catid']))
			->from($db->quoteName('#__associations', 'mine'))
			->join(
				'INNER',
				$db->quoteName('#__associations', 'other'),
				$db->quoteName('other.key') . ' = ' . $db->quoteName('mine.key') . ' AND ' . $db->quoteName('other.context') . ' = :context2'
			)
			->join('INNER', $db->quoteName('#__content', 'source'), $db->quoteName('source.id') . ' = ' . $db->quoteName('other.id'))
			->where($db->quoteName('mine.context') . ' = :context')
			->where($db->quoteName('mine.id') . ' <> ' . $db->quoteName('other.id'))
			->where($db->quoteName('source.language') . ' = :source')
			->bind(':context', $context)
			->bind(':context2', $context)
			->bind(':source', $sourceLanguage);

		$map = [];

		foreach ($db->setQuery($query)->loadRowList() as [$article, $category]) {
			$map[(int) $article] ??= (int) $category;
		}

		return $map;
	}

	public function categoryLanguage(int $categoryId): ?string
	{
		return $this->category($categoryId)?->language;
	}

	public function categoryTranslation(int $categoryId, string $language): ?int
	{
		$db      = $this->db;
		$context = 'com_categories.item';
		$query   = $db->createQuery()
			->select($db->quoteName('c.id'))
			->from($db->quoteName('#__associations', 'mine'))
			->join(
				'INNER',
				$db->quoteName('#__associations', 'other'),
				$db->quoteName('other.key') . ' = ' . $db->quoteName('mine.key') . ' AND ' . $db->quoteName('other.context') . ' = :context2'
			)
			->join('INNER', $db->quoteName('#__categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('other.id'))
			->where($db->quoteName('mine.context') . ' = :context')
			->where($db->quoteName('mine.id') . ' = :id')
			->where($db->quoteName('c.language') . ' = :language')
			->where($db->quoteName('c.published') . ' <> -2')
			->bind(':context', $context)
			->bind(':context2', $context)
			->bind(':id', $categoryId, ParameterType::INTEGER)
			->bind(':language', $language);

		$category = $db->setQuery($query, 0, 1)->loadResult();

		return $category === null ? null : (int) $category;
	}

	public function categoryTitle(int $categoryId): string
	{
		return $this->category($categoryId)->title ?? '';
	}

	public function categoryAsset(int $categoryId): int
	{
		return $this->category($categoryId)->asset_id ?? 0;
	}

	public function aliases(int $categoryId): array
	{
		$db    = $this->db;
		$query = $db->createQuery()
			->select($db->quoteName(['alias', 'id']))
			->from($db->quoteName('#__content'))
			->where($db->quoteName('catid') . ' = :catid')
			->bind(':catid', $categoryId, ParameterType::INTEGER);

		$aliases = [];

		foreach ($db->setQuery($query)->loadRowList() as [$alias, $id]) {
			$aliases[(string) $alias] = (int) $id;
		}

		return $aliases;
	}

	public function defaultStageOfCategory(int $categoryId): ?int
	{
		$stage = (int) $this->workflow->getDefaultStageByCategory($categoryId);

		return $stage > 0 ? $stage : null;
	}

	public function defaultStageOfWorkflow(int $workflowId): ?int
	{
		$db        = $this->db;
		$extension = self::ARTICLE;
		$query     = $db->createQuery()
			->select($db->quoteName('s.id'))
			->from($db->quoteName('#__workflow_stages', 's'))
			->join('INNER', $db->quoteName('#__workflows', 'w'), $db->quoteName('w.id') . ' = ' . $db->quoteName('s.workflow_id'))
			->where($db->quoteName('s.workflow_id') . ' = :workflow')
			->where($db->quoteName('s.default') . ' = 1')
			->where($db->quoteName('s.published') . ' = 1')
			->where($db->quoteName('w.published') . ' = 1')
			->where($db->quoteName('w.extension') . ' = :extension')
			->bind(':workflow', $workflowId, ParameterType::INTEGER)
			->bind(':extension', $extension);

		$stage = $db->setQuery($query, 0, 1)->loadResult();

		return $stage === null ? null : (int) $stage;
	}

	public function workflowOfStage(int $stageId): ?int
	{
		return $this->stage($stageId)?->workflow_id;
	}

	public function stageTitle(int $stageId): string
	{
		return Text::_($this->stage($stageId)->title ?? '');
	}

	/**
	 * @return  object{id: int, title: string, language: string, asset_id: int}|null
	 */
	private function category(int $categoryId): ?object
	{
		if (!\array_key_exists($categoryId, $this->categories)) {
			$db    = $this->db;
			$query = $db->createQuery()
				->select($db->quoteName(['id', 'title', 'language', 'asset_id']))
				->from($db->quoteName('#__categories'))
				->where($db->quoteName('id') . ' = :id')
				->bind(':id', $categoryId, ParameterType::INTEGER);

			$row = $db->setQuery($query)->loadObject();

			$this->categories[$categoryId] = $row === null ? null : (object) [
				'id'       => (int) $row->id,
				'title'    => (string) $row->title,
				'language' => (string) $row->language,
				'asset_id' => (int) $row->asset_id,
			];
		}

		return $this->categories[$categoryId];
	}

	/**
	 * @return  object{title: string, workflow_id: int}|null
	 */
	private function stage(int $stageId): ?object
	{
		if (!\array_key_exists($stageId, $this->stages)) {
			$db    = $this->db;
			$query = $db->createQuery()
				->select($db->quoteName(['title', 'workflow_id']))
				->from($db->quoteName('#__workflow_stages'))
				->where($db->quoteName('id') . ' = :id')
				->bind(':id', $stageId, ParameterType::INTEGER);

			$row = $db->setQuery($query)->loadObject();

			$this->stages[$stageId] = $row === null ? null : (object) [
				'title'       => (string) $row->title,
				'workflow_id' => (int) $row->workflow_id,
			];
		}

		return $this->stages[$stageId];
	}
}
