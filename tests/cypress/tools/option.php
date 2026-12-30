<?php

/**
 * For the Cypress specs: set an option of System - Translations.
 *
 *   php tests/cypress/tools/option.php <name> <value>
 */

declare(strict_types=1);

$config = __DIR__ . '/../../../joomla/configuration.php';

if (!is_file($config) || !isset($argv[2])) {
    fwrite(STDERR, "Usage: option.php <name> <value>, with a site in joomla/.\n");
    exit(1);
}

\define('_JEXEC', 1);
require $config;

$c     = new JConfig();
$db    = new mysqli($c->host, $c->user, $c->password, $c->db);
$where = "WHERE type = 'plugin' AND folder = 'system' AND element = 'translations'";
$row   = $db->query("SELECT params FROM {$c->dbprefix}extensions {$where}")->fetch_assoc();

$params           = (array) json_decode((string) ($row['params'] ?? ''), true);
$params[$argv[1]] = $argv[2];
$json             = json_encode($params);
$statement        = $db->prepare("UPDATE {$c->dbprefix}extensions SET params = ? {$where}");
$statement->bind_param('s', $json);
$statement->execute();

echo $json . "\n";
