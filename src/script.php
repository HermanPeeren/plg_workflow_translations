<?php

/**
 * @package     Yepr.Plugin
 * @subpackage  Workflow.translations
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

/**
 * Install script of the package Workflow - Translations.
 *
 * Refuses a site it cannot run on. On a new install both plugins are enabled: they do
 * nothing while Translator Feedback is not installed and enabled, and Workflow - Translations
 * only acts on transitions that are given its action.
 */
return new class () implements ServiceProviderInterface {
	public function register(Container $container): void
	{
		$container->set(
			InstallerScriptInterface::class,
			static fn (): InstallerScriptInterface => new class () implements InstallerScriptInterface {
				private const MINIMUM_JOOMLA = '6.0.0';

				private const MINIMUM_PHP = '8.3';

				private ?CMSApplicationInterface $app = null;

				public function setApplication(CMSApplicationInterface $app): void
				{
					$this->app = $app;
				}

				public function install(InstallerAdapter $adapter): bool
				{
					return true;
				}

				public function update(InstallerAdapter $adapter): bool
				{
					return true;
				}

				public function uninstall(InstallerAdapter $adapter): bool
				{
					return true;
				}

				public function preflight(string $type, InstallerAdapter $adapter): bool
				{
					if ($type === 'uninstall') {
						return true;
					}

					if (version_compare(PHP_VERSION, self::MINIMUM_PHP, '<')) {
						$this->app?->enqueueMessage(
							\sprintf('Workflow - Translations needs PHP %s or later.', self::MINIMUM_PHP),
							'error'
						);

						return false;
					}

					if (version_compare(JVERSION, self::MINIMUM_JOOMLA, '<')) {
						$this->app?->enqueueMessage(
							\sprintf('Workflow - Translations needs Joomla %s or later.', self::MINIMUM_JOOMLA),
							'error'
						);

						return false;
					}

					return true;
				}

				public function postflight(string $type, InstallerAdapter $adapter): bool
				{
					if ($type !== 'install' && $type !== 'discover_install') {
						return true;
					}

					$this->enable('workflow');
					$this->enable('system');

					$this->app?->enqueueMessage(
						'Workflow - Translations and System - Translations are installed and enabled. Give the transitions of '
						. 'your article workflow the action "No need for translation" where it should change.',
						'notice'
					);

					return true;
				}

				private function enable(string $group): void
				{
					$db      = Factory::getContainer()->get(DatabaseInterface::class);
					$type    = 'plugin';
					$element = 'translations';
					$one     = 1;
					$query   = $db->createQuery()
						->update($db->quoteName('#__extensions'))
						->set($db->quoteName('enabled') . ' = :enabled')
						->where($db->quoteName('type') . ' = :type')
						->where($db->quoteName('folder') . ' = :folder')
						->where($db->quoteName('element') . ' = :element')
						->bind(':enabled', $one, ParameterType::INTEGER)
						->bind(':type', $type)
						->bind(':folder', $group)
						->bind(':element', $element);

					$db->setQuery($query)->execute();
				}
			}
		);
	}
};
