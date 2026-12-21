<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Task.workflowtranslations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Workflow\Workflow;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Yepr\Plugin\Task\WorkflowTranslations\Database\DatabaseSite;
use Yepr\Plugin\Task\WorkflowTranslations\Database\DatabaseWriter;
use Yepr\Plugin\Task\WorkflowTranslations\Extension\WorkflowTranslations;

/**
 * The composition root: the only place where the plugin's services are wired.
 */
return new class () implements ServiceProviderInterface {
	public function register(Container $container): void
	{
		$container->set(
			PluginInterface::class,
			$container->lazy(WorkflowTranslations::class, static function (Container $container): WorkflowTranslations {
				$db  = $container->get(DatabaseInterface::class);
				$app = Factory::getApplication();

				$plugin = new WorkflowTranslations(
					(array) PluginHelper::getPlugin('task', 'workflowtranslations'),
					new DatabaseSite($db, new Workflow('com_content.article', $app, $db instanceof DatabaseDriver ? $db : null)),
					new DatabaseWriter($db)
				);
				$plugin->setApplication($app);

				return $plugin;
			})
		);
	}
};
