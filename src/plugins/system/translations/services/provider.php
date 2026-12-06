<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  System.translations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Yepr\Plugin\System\Translations\Extension\Translations;

/**
 * The composition root: the only place where the plugin's services are wired.
 */
return new class () implements ServiceProviderInterface {
	public function register(Container $container): void
	{
		$container->set(
			PluginInterface::class,
			$container->lazy(Translations::class, static function (): Translations {
				$plugin = new Translations((array) PluginHelper::getPlugin('system', 'translations'));
				$plugin->setApplication(Factory::getApplication());

				return $plugin;
			})
		);
	}
};
