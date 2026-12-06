<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Workflow.translations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Yepr\Plugin\Workflow\Translations\Article\DatabaseArticles;
use Yepr\Plugin\Workflow\Translations\Extension\Translations;
use Yepr\Plugin\Workflow\Translations\Flag\DatabaseFlagStore;
use Yepr\Plugin\Workflow\Translations\Flag\FlagUpdater;
use Yepr\Plugin\Workflow\Translations\Revision\DatabaseRevisionCopies;

/**
 * The composition root: the only place where the plugin's services are wired.
 *
 * The flag updater is made only when a transition needs it; the source language is
 * Translator Feedback's own option.
 */
return new class () implements ServiceProviderInterface {
	public function register(Container $container): void
	{
		$container->set(
			PluginInterface::class,
			$container->lazy(Translations::class, static function (Container $container): Translations {
				$updater = static function () use ($container): FlagUpdater {
					$db = $container->get(DatabaseInterface::class);

					return new FlagUpdater(
						new DatabaseArticles($db),
						new DatabaseRevisionCopies($db),
						new DatabaseFlagStore($db),
						(string) ComponentHelper::getParams('com_translations')->get('source_language', 'en-GB')
					);
				};

				$plugin = new Translations((array) PluginHelper::getPlugin('workflow', 'translations'), $updater);
				$plugin->setApplication(Factory::getApplication());

				return $plugin;
			})
		);
	}
};
