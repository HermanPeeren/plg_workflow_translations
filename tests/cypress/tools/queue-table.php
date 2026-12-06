<?php

/**
 * For the Cypress specs: make writes to Translator Feedback's queue table fail, or work
 * again, to see what a transition does when the flag cannot be written. Reading the table
 * keeps working, so the rest of the site does.
 *
 *   php tests/cypress/tools/queue-table.php block|unblock [<site>]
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
$table = $c->dbprefix . 'translations_queue';

foreach (['insert', 'update'] as $event) {
    $db->query("DROP TRIGGER IF EXISTS `{$table}_block_{$event}`");

    if (($argv[1] ?? '') === 'block') {
        $db->query(
            "CREATE TRIGGER `{$table}_block_{$event}` BEFORE " . strtoupper($event) . " ON `{$table}` FOR EACH ROW "
            . "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Blocked for the test'"
        );
    }
}

echo json_encode(['blocked' => ($argv[1] ?? '') === 'block']) . "\n";
