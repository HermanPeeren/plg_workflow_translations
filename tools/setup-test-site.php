<?php

/**
 * Set up the development site for the Cypress specs and for trying the package by hand.
 *
 *   php tools/setup-test-site.php            # ./joomla
 *   php tools/setup-test-site.php ../site
 *
 * Safe to run again: it creates what is missing, and starts the test articles afresh
 * (articles with "[test]" in the title, their revisions and their queue rows).
 *
 * - workflows switched on for articles; the site multilingual (System - Language Filter, and
 *   a content language nl-NL beside en-GB, with a stub of the Dutch site language);
 * - Translator Feedback with en-GB as its source language, and its content plugin enabled;
 * - a workflow "Documentation Contributions [test]" with the stages of the guide (Draft,
 *   Under Review, Ready to be Scheduled, Placed in Documentation, Rejected, Revision Draft,
 *   Revision Review) and transitions with the action "No need for translation" as on the
 *   guide: Yes into Draft, Under Review, Rejected and Revision Draft, No on Review → Ready
 *   to be Scheduled;
 * - categories "Documentation [test]" (that workflow) with "In the Pipeline [test]" and its
 *   Revision Draft and Revision Review under it;
 * - Workflow - Revision enabled with those categories, only in that workflow;
 * - the plugins of this package enabled; new articles in that workflow need no translation;
 *   the Workflow for Translations is the Basic Workflow;
 * - test articles: a draft, a placed article (published, "No" recorded), a Dutch article, and
 *   an English one and one for all languages outside the Documentation workflow;
 * - what went wrong on the guide, for the repair task: English categories "Public en-GB [test]"
 *   and "Draft en-GB [test]" (under the pipeline), a Dutch "Publiek [test]" associated with the
 *   English Public, under Documentation and without a workflow of its own, and a Dutch
 *   translation of an English article that sits in the English Draft, in the Draft stage;
 * - no categories "... saved [test]" and no scheduled tasks "... [test]" (the specs make them).
 *
 * Prints the IDs as JSON for the specs. Only for a development site: it writes to the
 * database directly.
 */

declare(strict_types=1);

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Asset;
use Joomla\CMS\Table\Category;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

$site = realpath($argv[1] ?? \dirname(__DIR__) . '/joomla');

if ($site === false || !is_file($site . '/configuration.php')) {
    fwrite(STDERR, "No Joomla site there.\n");
    exit(1);
}

\define('_JEXEC', 1);
\define('JPATH_BASE', $site);

require_once JPATH_BASE . '/includes/defines.php';
require_once JPATH_BASE . '/includes/framework.php';

$container = Factory::getContainer();
$container->alias('session', 'session.cli')
    ->alias('JSession', 'session.cli')
    ->alias(\Joomla\CMS\Session\Session::class, 'session.cli')
    ->alias(\Joomla\Session\Session::class, 'session.cli')
    ->alias(\Joomla\Session\SessionInterface::class, 'session.cli');

Factory::$application = $container->get(\Joomla\Console\Application::class);

/** @var DatabaseInterface $db */
$db  = $container->get(DatabaseInterface::class);
$now = Factory::getDate()->toSql();
$p   = $db->getPrefix();

/**
 * The ID of the row with this value in this column, or 0.
 *
 * @param array<string, int> $where
 */
$find = static function (string $table, string $value, array $where = [], string $column = 'title') use ($db): int {
    $query = $db->createQuery()
        ->select($db->quoteName('id'))
        ->from($db->quoteName($table))
        ->where($db->quoteName($column) . ' = :value')
        ->bind(':value', $value);

    foreach ($where as $name => $id) {
        $query->where($db->quoteName($name) . ' = ' . (int) $id);
    }

    return (int) $db->setQuery($query)->loadResult();
};

/**
 * @param array<string, mixed> $row
 */
$insert = static function (string $table, array $row, ?string $key = 'id') use ($db): int {
    $object = (object) $row;
    $db->insertObject($table, $object, $key);

    return $key === null ? 0 : (int) ($object->{$key} ?? 0);
};

/**
 * @param array<string, mixed> $row
 */
$update = static function (string $table, array $row, string $key) use ($db): void {
    $object = (object) $row;
    $db->updateObject($table, $object, $key);
};

$execute = static function (string $sql) use ($db): void {
    $db->setQuery($sql)->execute();
};

/**
 * Merge parameters into an extension's params.
 *
 * @param array<string, mixed> $values
 */
$extension = static function (string $type, string $folder, string $element, int $enabled, array $values = []) use ($db): void {
    $query = $db->createQuery()
        ->select($db->quoteName(['extension_id', 'params']))
        ->from($db->quoteName('#__extensions'))
        ->where($db->quoteName('type') . ' = :type')
        ->where($db->quoteName('folder') . ' = :folder')
        ->where($db->quoteName('element') . ' = :element')
        ->bind(':type', $type)
        ->bind(':folder', $folder)
        ->bind(':element', $element);
    $row = $db->setQuery($query)->loadAssoc();

    if (!\is_array($row)) {
        throw new RuntimeException("Not installed: {$type} {$folder} {$element}");
    }

    $params = new Registry((string) $row['params']);

    foreach ($values as $name => $value) {
        $params->set($name, $value);
    }

    $object = (object) ['extension_id' => (int) $row['extension_id'], 'enabled' => $enabled, 'params' => $params->toString()];
    $db->updateObject('#__extensions', $object, 'extension_id');
};

// A transition's asset, under com_content; returns its ID.
$asset = static function (string $name, string $title) use ($db): int {
    $table = new Asset($db);

    if ($table->loadByName($name)) {
        return (int) $table->id;
    }

    $parent = new Asset($db);
    $parent->loadByName('com_content');
    $table->setLocation((int) $parent->id, 'last-child');
    $table->bind(['name' => $name, 'title' => $title, 'rules' => '{}']);

    if (!$table->check() || !$table->store()) {
        throw new RuntimeException('Asset ' . $name);
    }

    return (int) $table->id;
};

// Workflows on for articles, and versions (Workflow - Revision moves them).
$extension('component', '', 'com_content', 1, ['workflow_enabled' => 1, 'save_history' => 1]);

// Multilingual: the language filter, and a second content language.
$extension('plugin', 'system', 'languagefilter', 1);

if ((int) $db->setQuery("SELECT COUNT(*) FROM {$p}languages WHERE lang_code = 'nl-NL'")->loadResult() === 0) {
    $language = (object) [
        'asset_id' => 0, 'lang_code' => 'nl-NL', 'title' => 'Nederlands (nl-NL)', 'title_native' => 'Nederlands (nl-NL)',
        'sef' => 'nl', 'image' => 'nl_nl', 'description' => '', 'metakey' => '', 'metadesc' => '', 'sitename' => '',
        'published' => 1, 'access' => 1, 'ordering' => 2,
    ];
    $db->insertObject('#__languages', $language);
}

// Dutch as a site language, or the language filter shows no Dutch article. A stub (Joomla falls
// back to English texts), not a language pack: nothing is downloaded.
if ((int) $db->setQuery("SELECT COUNT(*) FROM {$p}extensions WHERE type = 'language' AND element = 'nl-NL' AND client_id = 0")->loadResult() === 0) {
    $insert('#__extensions', [
        'package_id' => 0, 'name' => 'Dutch (nl-NL)', 'type' => 'language', 'element' => 'nl-NL', 'folder' => '',
        'client_id' => 0, 'enabled' => 1, 'access' => 1, 'protected' => 0, 'locked' => 0,
        'manifest_cache' => '{}', 'params' => '{}', 'custom_data' => '', 'state' => 0,
    ], 'extension_id');
}

$dutch = JPATH_BASE . '/language/nl-NL';

if (!is_file($dutch . '/langmetadata.xml')) {
    if (!is_dir($dutch)) {
        mkdir($dutch);
    }

    file_put_contents($dutch . '/langmetadata.xml', <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <metafile client="site">
            <name>Dutch (nl-NL)</name>
            <tag>nl-NL</tag>
            <metadata>
                <name>Dutch (nl-NL)</name>
                <nativeName>Nederlands (nl-NL)</nativeName>
                <tag>nl-NL</tag>
                <rtl>0</rtl>
                <locale>nl_NL.utf8, nl_NL.UTF-8, nl_NL, nl, dutch</locale>
                <firstDay>1</firstDay>
                <weekEnd>0,6</weekEnd>
                <calendar>gregorian</calendar>
            </metadata>
        </metafile>
        XML);
}

// Translator Feedback: en-GB is the source language; its content plugin keeps the queue.
$extension('component', '', 'com_translations', 1, ['source_language' => 'en-GB']);
$extension('plugin', 'content', 'translations', 1);

// The workflow and its stages.
$workflowTitle = 'Documentation Contributions [test]';
$workflowId    = $find('#__workflows', $workflowTitle) ?: $insert('#__workflows', [
    'asset_id' => 0, 'published' => 1, 'title' => $workflowTitle, 'description' => '',
    'extension' => 'com_content.article', 'default' => 0, 'ordering' => 2,
    'created' => $now, 'created_by' => 0, 'modified' => $now, 'modified_by' => 0,
]);

$stages = [];

foreach (
    [
        'Draft'                   => 1,
        'Under Review'            => 0,
        'Ready to be Scheduled'   => 0,
        'Placed in Documentation' => 0,
        'Rejected'                => 0,
        'Revision Draft'          => 0,
        'Revision Review'         => 0,
    ] as $title => $default
) {
    $stages[$title] = $find('#__workflow_stages', $title, ['workflow_id' => $workflowId]) ?: $insert('#__workflow_stages', [
        'asset_id' => 0, 'ordering' => \count($stages) + 1, 'workflow_id' => $workflowId, 'published' => 1,
        'title' => $title, 'description' => '', 'default' => $default,
    ]);
}

// The transitions, with the action of this package as on the guide.
$S           = $stages;
$transitions = [
    'Submit for review [test]'  => [$S['Draft'], $S['Under Review'], ['translations_no_need' => '1']],
    'Ready to schedule [test]'  => [$S['Under Review'], $S['Ready to be Scheduled'], ['translations_no_need' => '0']],
    'Back to draft [test]'      => [$S['Under Review'], $S['Draft'], ['translations_no_need' => '1']],
    'Reject [test]'             => [-1, $S['Rejected'], ['translations_no_need' => '1', 'publishing' => '0']],
    'Place [test]'              => [
        $S['Ready to be Scheduled'],
        $S['Placed in Documentation'],
        ['translations_no_need' => '', 'publishing' => '1'],
    ],
    'Start revision [test]'     => [
        $S['Placed in Documentation'],
        $S['Revision Draft'],
        ['translations_no_need' => '1', 'revision_category' => 'draft'],
    ],
    'Submit revision [test]'    => [$S['Revision Draft'], $S['Revision Review'], ['translations_no_need' => '', 'revision_category' => 'review']],
    'Revision to draft [test]'  => [$S['Revision Review'], $S['Revision Draft'], ['translations_no_need' => '1', 'revision_category' => 'draft']],
    'Approve revision [test]'   => [
        $S['Revision Review'],
        $S['Placed in Documentation'],
        ['translations_no_need' => '', 'revision_category' => 'approved', 'publishing' => '1'],
    ],
];

$transitionIds = [];

foreach ($transitions as $title => [$from, $to, $options]) {
    $id = $find('#__workflow_transitions', $title, ['workflow_id' => $workflowId]) ?: $insert('#__workflow_transitions', [
        'asset_id' => 0, 'ordering' => 10 + \count($transitionIds), 'workflow_id' => $workflowId, 'published' => 1,
        'title' => $title, 'description' => '', 'from_stage_id' => $from, 'to_stage_id' => $to, 'options' => '{}',
    ]);

    $update('#__workflow_transitions', [
        'id'       => $id,
        'options'  => json_encode($options),
        'asset_id' => $asset('com_content.transition.' . $id, $title),
    ], 'id');

    $transitionIds[$title] = $id;
}

// The categories.
$category = static function (string $title, int $parentId, array $params, string $language = '*') use ($db, $find, $update): int {
    $id = $find('#__categories', $title, ['parent_id' => $parentId]);

    if ($id !== 0) {
        // Back to how it was made: the repair task changes the workflow.
        $update('#__categories', ['id' => $id, 'params' => json_encode($params)], 'id');

        return $id;
    }

    $table = new Category($db);
    $table->setLocation($parentId, 'last-child');
    $table->bind([
        'title'       => $title,
        'alias'       => strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $title), '-')),
        'extension'   => 'com_content',
        'published'   => 1,
        'access'      => 1,
        'language'    => $language,
        'description' => '',
        'params'      => json_encode($params),
        'metadata'    => '{}',
    ]);

    if (!$table->check() || !$table->store()) {
        throw new RuntimeException('Category ' . $title);
    }

    $table->rebuildPath($table->id);

    return (int) $table->id;
};

$documentation = $category('Documentation [test]', 1, ['workflow_id' => (string) $workflowId]);
$pipeline      = $category('In the Pipeline [test]', $documentation, ['workflow_id' => 'inherit']);
$categories    = [
    'Documentation'   => $documentation,
    'Pipeline'        => $pipeline,
    'Public'          => $category('Public [test]', $documentation, ['workflow_id' => 'inherit']),
    'Revision Draft'  => $category('Revision Draft [test]', $pipeline, ['workflow_id' => 'inherit']),
    'Revision Review' => $category('Revision Review [test]', $pipeline, ['workflow_id' => 'inherit']),
    'Public en-GB'    => $category('Public en-GB [test]', $documentation, ['workflow_id' => 'inherit'], 'en-GB'),
    'Draft en-GB'     => $category('Draft en-GB [test]', $pipeline, ['workflow_id' => 'inherit'], 'en-GB'),
    // As Translator Feedback made the Greek Public on the guide: no workflow of its own.
    'Publiek'         => $category('Publiek [test]', $documentation, [], 'nl-NL'),
];

// The categories the specs save, and the tasks they make.
foreach ($db->setQuery("SELECT id FROM {$p}categories WHERE title LIKE '% saved [test]'")->loadColumn() as $id) {
    $table = new Category($db);

    if (!$table->load((int) $id) || !$table->delete((int) $id)) {
        throw new RuntimeException('Delete category ' . $id);
    }
}

$execute("DELETE FROM {$p}scheduler_tasks WHERE title LIKE '%[test]%'");

// The Dutch Public is the translation of the English Public.
$execute("DELETE FROM {$p}associations WHERE `key` IN ('test-category', 'test-article')");
$insert('#__associations', ['id' => $categories['Public en-GB'], 'context' => 'com_categories.item', 'key' => 'test-category'], null);
$insert('#__associations', ['id' => $categories['Publiek'], 'context' => 'com_categories.item', 'key' => 'test-category'], null);

// Workflow - Revision, only in this workflow.
$extension('plugin', 'workflow', 'revision', 1, [
    'workflows_included'          => [(string) $workflowId],
    'workflows_excluded'          => [],
    'revision_draft_category_id'  => (string) $categories['Revision Draft'],
    'revision_review_category_id' => (string) $categories['Revision Review'],
    'revise_groups'               => [],
    'revise_others_groups'        => [],
    'revise_language'             => '',
    'lock_original'               => '1',
    'on_conflict'                 => 'confirm',
    'copy_restricted_images'      => '0',
    'replace_edit_link'           => '1',
]);
$extension('plugin', 'content', 'revision', 1);

// This package.
$extension('plugin', 'workflow', 'translations', 1, ['new_no_need_workflows' => [(string) $workflowId]]);
$extension('plugin', 'system', 'translations', 1, ['articles_source_language' => 1, 'translation_workflow' => 1, 'hide_translation_edit_link' => 1]);
$extension('plugin', 'task', 'workflowtranslations', 1);

// Start the test articles afresh.
$old = array_map('intval', $db->setQuery("SELECT id FROM {$p}content WHERE title LIKE '%[test]%'")->loadColumn());

foreach ($old as $id) {
    $execute("DELETE FROM {$p}workflow_associations WHERE extension = 'com_content.article' AND item_id = {$id}");
    $execute("DELETE FROM {$p}history WHERE item_id = 'com_content.article.{$id}'");
    $execute("DELETE FROM {$p}assets WHERE name = 'com_content.article.{$id}'");
    $execute("DELETE FROM {$p}translations_queue WHERE content_type = 'com_content.article' AND content_id = {$id}");
    $execute("DELETE FROM {$p}content WHERE id = {$id}");
}

$execute("DELETE FROM {$p}workflow_revisions");

$article = static function (string $title, int $catid, int $stage, string $language, int $state) use ($insert, $now): int {
    $alias = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $title), '-'));
    $id    = $insert('#__content', [
        'asset_id' => 0, 'title' => $title, 'alias' => $alias, 'introtext' => '<p>' . $title . '</p>', 'fulltext' => '',
        'state' => $state, 'catid' => $catid, 'created' => $now, 'created_by' => 0, 'created_by_alias' => '',
        'modified' => $now, 'modified_by' => 0, 'checked_out' => null, 'checked_out_time' => null,
        'publish_up' => $now, 'publish_down' => null, 'images' => '{}', 'urls' => '{}',
        'attribs' => '{}', 'version' => 1, 'ordering' => 0, 'metakey' => '', 'metadesc' => '', 'access' => 1,
        'hits' => 0, 'metadata' => '{"robots":"","author":"","rights":""}', 'featured' => 0, 'language' => $language, 'note' => '',
    ]);

    $insert('#__workflow_associations', ['item_id' => $id, 'stage_id' => $stage, 'extension' => 'com_content.article'], null);

    return $id;
};

$basicStage = (int) $db->setQuery("SELECT id FROM {$p}workflow_stages WHERE workflow_id = 1 ORDER BY id")->loadResult();
$articles   = [
    'draft'  => $article('Draft article [test]', $categories['Pipeline'], $stages['Draft'], 'en-GB', 0),
    'placed' => $article('Placed article [test]', $categories['Public'], $stages['Placed in Documentation'], 'en-GB', 1),
    'dutch'  => $article('Nederlands artikel [test]', 2, $basicStage, 'nl-NL', 1),
    // Outside the workflow of Workflow - Revision: core's Edit link.
    'general' => $article('General article [test]', 2, $basicStage, 'en-GB', 1),
    'all'     => $article('All languages article [test]', 2, $basicStage, '*', 1),
    // A translation that Workflow - Category moved to the English Draft.
    'source'      => $article('Source article [test]', $categories['Public en-GB'], $stages['Placed in Documentation'], 'en-GB', 1),
    'translation' => $article('Vertaald artikel [test]', $categories['Draft en-GB'], $stages['Draft'], 'nl-NL', 1),
];

$insert('#__associations', ['id' => $articles['source'], 'context' => 'com_content.item', 'key' => 'test-article'], null);
$insert('#__associations', ['id' => $articles['translation'], 'context' => 'com_content.item', 'key' => 'test-article'], null);

// The placed article may be translated, and says so.
$insert('#__translations_queue', [
    'content_type' => 'com_content.article', 'content_id' => $articles['placed'], 'do_not_translate' => 0,
]);

echo json_encode([
    'workflow'    => $workflowId,
    'basicStage'  => $basicStage,
    'stages'      => $stages,
    'categories'  => $categories,
    'transitions' => $transitionIds,
    'articles'    => $articles,
], JSON_PRETTY_PRINT) . "\n";
