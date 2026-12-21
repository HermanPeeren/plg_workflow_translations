<?php

/**
 * For the Cypress specs: a category's language and workflow setting, found by its title, as
 * JSON. "workflow" is the category's `workflow_id` param, or null when it has none.
 *
 *   php tests/cypress/tools/category.php "<title>" [<site>]
 */

declare(strict_types=1);

$site   = $argv[2] ?? __DIR__ . '/../../../joomla';
$config = $site . '/configuration.php';

if (!is_file($config)) {
    fwrite(STDERR, "No Joomla site at {$site}.\n");
    exit(1);
}

\define('_JEXEC', 1);
require $config;

$c     = new JConfig();
$db    = new mysqli($c->host, $c->user, $c->password, $c->db);
$p     = $c->dbprefix;
$title = (string) ($argv[1] ?? '');

$statement = $db->prepare("SELECT id, language, params FROM {$p}categories WHERE extension = 'com_content' AND title = ?");
$statement->bind_param('s', $title);
$statement->execute();
$row = $statement->get_result()->fetch_assoc();

$params = \is_array($row) ? json_decode((string) $row['params'], true) : null;

echo json_encode([
    'exists'   => \is_array($row),
    'id'       => \is_array($row) ? (int) $row['id'] : null,
    'language' => $row['language'] ?? null,
    'workflow' => \is_array($params) ? ($params['workflow_id'] ?? null) : null,
]) . "\n";
