<?php

/**
 * For the Cypress specs: an article's language, stage, category, modified date, version,
 * "No need for translation" and revision copy, as JSON.
 *
 *   php tests/cypress/tools/state.php <article id> [<site>]
 *
 * "exists" is false for an article that is gone; "flag" is null when the article has no
 * queue row; "copy" is the ID of its revision copy, or null.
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

$c  = new JConfig();
$db = new mysqli($c->host, $c->user, $c->password, $c->db);
$p  = $c->dbprefix;
$id = (int) ($argv[1] ?? 0);

$one = static function (string $sql, int $id) use ($db): ?array {
    $statement = $db->prepare($sql);
    $statement->bind_param('i', $id);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();

    return \is_array($row) ? $row : null;
};

$article = $one(
    "SELECT c.language, c.state, c.catid, c.modified, c.version, a.stage_id FROM {$p}content c
       LEFT JOIN {$p}workflow_associations a ON a.item_id = c.id AND a.extension = 'com_content.article'
      WHERE c.id = ?",
    $id
);
$queue    = $one("SELECT do_not_translate FROM {$p}translations_queue WHERE content_type = 'com_content.article' AND content_id = ?", $id);
$revision = $one("SELECT copy_id FROM {$p}workflow_revisions WHERE context = 'com_content.article' AND original_id = ?", $id);

echo json_encode([
    'id'       => $id,
    'exists'   => $article !== null,
    'language' => $article['language'] ?? null,
    'state'    => isset($article['state']) ? (int) $article['state'] : null,
    'stage'    => isset($article['stage_id']) ? (int) $article['stage_id'] : null,
    'category' => isset($article['catid']) ? (int) $article['catid'] : null,
    'modified' => $article['modified'] ?? null,
    'version'  => isset($article['version']) ? (int) $article['version'] : null,
    'flag'     => $queue === null ? null : (int) $queue['do_not_translate'],
    'copy'     => $revision === null ? null : (int) $revision['copy_id'],
]) . "\n";
