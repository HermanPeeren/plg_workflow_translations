<?php

/**
 * Add the release just built to the update servers.
 *
 *   php tools/add-update.php build/pkg_workflow_translations-1.0.0.zip
 *
 * The release workflow runs this after the build and commits updates-package.xml to main,
 * which Joomla reads through raw.githubusercontent.com (the <updateservers> URL in
 * src/pkg_workflow_translations.xml). The download URL is the zip attached to the GitHub
 * release of the tag v<version>; its SHA-512 lets Joomla check the download. Every release
 * stays in the file, newest first: Joomla picks the newest one that fits the site's Joomla
 * version.
 */

declare(strict_types=1);

$root    = \dirname(__DIR__);
$package = $argv[1] ?? '';

if ($package === '' || !is_file($package)) {
    fwrite(STDERR, "Usage: php tools/add-update.php <package zip>\n");
    exit(1);
}

$manifestFiles = glob($root . '/src/*.xml') ?: [];
$manifest      = \count($manifestFiles) === 1 ? simplexml_load_file($manifestFiles[0]) : false;

if ($manifest === false) {
    fwrite(STDERR, "Cannot read the manifest.\n");
    exit(1);
}

$name       = trim((string) $manifest->name);
$version    = trim((string) $manifest->version);
$repository = 'https://github.com/HermanPeeren/plg_workflow_translations';
$download   = $repository . '/releases/download/v' . $version . '/' . basename($package);
$hash       = (string) hash_file('sha512', $package);

/**
 * Open an update file; a missing one starts empty.
 */
$open = static function (string $file): DOMDocument {
    $document = new DOMDocument('1.0', 'UTF-8');

    $document->preserveWhiteSpace = false;
    $document->formatOutput       = true;

    if (!is_file($file)) {
        $document->appendChild($document->createElement('updates'));

        return $document;
    }

    if (!$document->load($file, LIBXML_NONET) || $document->documentElement === null) {
        fwrite(STDERR, "Cannot read " . basename($file) . ".\n");
        exit(1);
    }

    return $document;
};

/**
 * Add an entry for this version, newest first, replacing one of the same version and type.
 *
 * @param  array<string, string>  $entry  name, description, element, type, folder ('' for none)
 */
$add = static function (DOMDocument $document, array $entry) use ($version, $repository, $name, $download, $hash): void {
    $updates = $document->documentElement;

    if ($updates === null) {
        return;
    }

    $xpath = new DOMXPath($document);

    foreach ($xpath->query('/updates/update[version="' . $version . '" and type="' . $entry['type'] . '"]') ?: [] as $existing) {
        if ($existing instanceof DOMNode && $existing->parentNode !== null) {
            $existing->parentNode->removeChild($existing);
        }
    }

    $fields = $entry + [
        'client'  => 'site',
        'version' => $version,
        'infourl' => $repository . '/releases/tag/v' . $version,
    ];

    if ($fields['folder'] === '') {
        unset($fields['folder']);
    }

    $update = $document->createElement('update');

    foreach ($fields as $tag => $value) {
        $node = $document->createElement($tag);
        $node->appendChild($document->createTextNode($value));
        $update->appendChild($node);
    }

    $infourl = $update->getElementsByTagName('infourl')->item(0);

    if ($infourl instanceof DOMElement) {
        $infourl->setAttribute('title', $name);
    }

    $downloads = $document->createElement('downloads');
    $url       = $document->createElement('downloadurl');
    $url->setAttribute('type', 'full');
    $url->setAttribute('format', 'zip');
    $url->appendChild($document->createTextNode($download));
    $downloads->appendChild($url);
    $update->appendChild($downloads);

    $sha512 = $document->createElement('sha512');
    $sha512->appendChild($document->createTextNode($hash));
    $update->appendChild($sha512);

    $tags = $document->createElement('tags');
    $tags->appendChild($document->createElement('tag', 'stable'));
    $update->appendChild($tags);

    $platform = $document->createElement('targetplatform');
    $platform->setAttribute('name', 'joomla');
    $platform->setAttribute('version', '6\.[1-9]');
    $update->appendChild($platform);

    $update->appendChild($document->createElement('php_minimum', '8.3'));

    $first = null;

    foreach ($updates->childNodes as $child) {
        if ($child instanceof DOMElement && $child->tagName === 'update') {
            $first = $child;
            break;
        }
    }

    $updates->insertBefore($update, $first);
};

/**
 * Write an update file, indented like the rest (once more through the parser).
 */
$save = static function (DOMDocument $document, string $file) use ($version): void {
    $pretty = new DOMDocument('1.0', 'UTF-8');

    $pretty->preserveWhiteSpace = false;
    $pretty->formatOutput       = true;

    $pretty->loadXML(preg_replace('/>\s+</', '><', (string) $document->saveXML()) ?? '', LIBXML_NONET);

    if ($pretty->save($file) === false) {
        fwrite(STDERR, "Cannot write " . basename($file) . ".\n");
        exit(1);
    }

    echo basename($file) . ": {$version}\n";
};

// The package, every release.
$packageFile = $root . '/updates-package.xml';
$document    = $open($packageFile);

$add($document, [
    'name'        => $name,
    'description' => 'Workflow - Translations (package) ' . $version,
    'element'     => $name,
    'type'        => 'package',
    'folder'      => '',
]);
$save($document, $packageFile);
