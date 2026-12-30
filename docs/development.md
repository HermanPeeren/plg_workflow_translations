# Developing Workflow - Translations

## Layout

`src/` is the root of the installable package, laid out as it will be on a site:

```
src/
  pkg_workflow_translations.xml         the package manifest: the three plugins, as folders
  script.php                            install script (a service provider): Joomla 6 / PHP 8.3 checks;
                                        enables the plugins on a new install, the task plugin on an update
  language/en-GB/                       pkg_workflow_translations.sys.ini
  plugins/workflow/translations/
    translations.xml                    the plugin's manifest
    services/provider.php               the composition root: the plugin, and the flag updater (lazily)
    forms/action.xml                    the transition action "No need for translation"
    language/en-GB/                     plg_workflow_translations(.sys).ini
    src/
      Extension/Translations.php        the events: transition form, new article, after transition
      Field/WorkflowsField.php          list of the article workflows (type="Workflows")
      Flag/FlagUpdater.php              what a transition does to the flag (plain PHP)
      Flag/TransitionOption.php         the action's value in the transition's options
      Flag/FlagStore.php                interface; DatabaseFlagStore: #__translations_queue
      Article/Articles.php              interface; DatabaseArticles: language and stage
      Revision/RevisionCopies.php       interface; DatabaseRevisionCopies: #__workflow_revisions
  plugins/system/translations/
    translations.xml, services/provider.php, language/en-GB/
    src/
      Extension/Translations.php        onAfterRoute: the Articles list's Language filter;
                                        onContentBeforeSave: a translated category's workflow;
                                        onContentPrepare: no Edit link at a translation
      Article/EditLink.php              which articles show no Edit link (plain PHP)
      Filter/SourceLanguageDefault.php  when to set the filter (plain PHP)
      Category/TranslationWorkflow.php  which workflow a category gets (plain PHP)
  plugins/task/workflowtranslations/
    workflowtranslations.xml, services/provider.php, language/en-GB/
    forms/repair.xml                    the task's options: Dry Run, Time Budget
    src/
      Extension/WorkflowTranslations.php  the task routine workflowtranslations.repair
      Repair/Planner.php                what to change (plain PHP; reads, changes nothing)
      Repair/Repairer.php               does it, or logs it (dry run), within the time budget
      Repair/Site.php                   interface; Database/DatabaseSite: categories, articles,
                                        associations, workflows
      Repair/Writer.php                 interface; Database/DatabaseWriter: the changes
tests/
  Unit/                                 PHPUnit, no Joomla, no database (fakes in tests/Support)
  cypress/                              specs against the development site
build/build.php                         zips src/ into build/pkg_workflow_translations-<version>.zip
tools/                                  install-local.php, setup-test-site.php, add-update.php, phpstan-bootstrap.php
updates-package.xml                     the update server (Joomla reads it from main)
```

The namespaces are `Yepr\Plugin\Workflow\Translations`, `Yepr\Plugin\System\Translations` and
`Yepr\Plugin\Task\WorkflowTranslations`. The task plugin uses the system plugin's
`TranslationWorkflow`: the package installs them together.

## How it fits with the other extensions

Neither Translator Feedback nor the workflow plugins know this package. It only reads and
writes their tables:

- `#__translations_queue` (Translator Feedback): `do_not_translate` per `content_type` +
  `content_id`. Written as Translator Feedback's own content plugin writes it
  (`storeFlag()`): update the row, or insert a row only for "no need". The source language
  is Translator Feedback's option `source_language`.
- `#__workflow_revisions` (Workflow - Revision), read only. If the table is not there, there
  are no revision copies.

**Revision copies need no event from Workflow - Revision.** Workflow - Revision makes the
copy in `onWorkflowAfterTransition` at `Priority::MIN`. This plugin listens at
`Priority::MIN - 1`, so it runs afterwards and sees things as the transition left them:

- *Start revision* runs on the original. Workflow - Revision puts the original back in its
  stage, so the original is not in the transition's target stage and keeps its own flag. The
  copy, found through `#__workflow_revisions`, gets "no need".
- A transition on a copy sets "no need" on it, whatever the action says.
- *Approve* runs on the copy. Workflow - Revision copies the copy back over the original
  through the article model. That save carries no Translator Feedback toggle, so the
  original's flag stands. The flag is keyed by the article ID, so the original keeps its own
  value. Workflow - Revision then deletes the copy with `Table::delete()`, which sends no
  content events. So this plugin deletes the copy's queue row, unless translation states are
  recorded on it.

**New articles** get a workflow association from com_content's
`WorkflowBehaviorTrait::workflowAfterSave()`. That puts them straight into the default stage
of their category's workflow: no transition, and no event of its own. Workflow plugins are
loaded for the save (`workflowBeforeSave()`), so the plugin uses `onContentAfterSave`
(`isNew`) at `Priority::MIN - 1`, after Translator Feedback's content plugin has stored the
form's toggle. The association does not exist yet at that point, so the plugin works out the
stage as core does, with `Workflow::getDefaultStageByCategory()`. If the article is saved
with a transition, the transition runs afterwards and its action applies on top.

In general, an article gets the transition's value only if it is in the transition's target
stage after the transition. That leaves out the original when a revision starts, and any
article another plugin kept back.

**Workflow for Translations.** Core gives a new article the default stage of its category's
workflow, and looks for that workflow up the category tree: a category that names no
workflow (`workflow_id` missing or `inherit`) takes its parent's. Any other value that is not
an ID, such as `use_default` or Translator Feedback's `use_inherited`, means the default
workflow. On the guide, the Greek *Public* that Translator Feedback made had the English
*Documentation* as its parent and no `workflow_id`, so it had the Documentation workflow. Workflow - Category then moved each new Greek article to that
workflow's start category, in `onContentBeforeSave`, before core assigned the stage.
System - Translations sets `workflow_id` in `onContentBeforeSave` of the category
(`com_categories.category`, the bound table) when the category names no workflow. It does
not change an article: when an article is saved its stage comes later than any event a
plugin can use, so the category is the place to fix it.

**The repair writes the tables directly** (`DatabaseWriter`): `catid`, the workflow
association, and the asset moved with core's `Asset::moveByReference()`, as `Table::store()`
does when an article changes category. Saving the articles through the model would send
content events: Translator Feedback would see an edited translation, Workflow - Category
would move it back to its start category, and the modified date and version would change. A
run plans from the site as it is, so the next run starts where the last one stopped. Each
asset move rewrites part of the nested set: on a copy of the guide (8,500 assets) about
0.5 s per article locally, 40 articles per 20-second run.

**Order with Translator Feedback's toggle.** When an article is saved with a transition,
com_content saves first (Translator Feedback stores the toggle from the form), then runs
the transition. So the transition's action wins over the toggle in the same save.

## The development site

`/joomla` holds Joomla 6.2.2, installed and git-ignored:

- URL: http://localhost/plg_workflow_translations/joomla (WAMP's Apache);
- database `jlatest-workflow-translations` (user `root`, no password), table prefix `jwt_`;
- the local admin account is the one in `cypress.env.json`;
- installed: Translator Feedback 4.0.4 (`pkg_translations`, built from
  `gsoc26_translator_feedback`), Workflow - Category 1.0.1 (installed, not enabled: it is
  not needed here), Workflow - Revision 1.3.1 (package), and this package.

To set it up again from scratch (check the latest stable release first with
`gh release view --repo joomla/joomla-cms --json tagName --jq .tagName`):

```bash
curl -sSL -o joomla.tar.gz https://github.com/joomla/joomla-cms/releases/download/6.2.2/Joomla_6.2.2-Stable-Full_Package.tar.gz
mkdir -p joomla && tar -xzf joomla.tar.gz -C joomla && rm joomla.tar.gz
mysql -uroot -e 'CREATE DATABASE `jlatest-workflow-translations`'
php joomla/installation/joomla.php install -n --site-name="Workflow Translations dev" --admin-user=Admin --admin-username=<user> --admin-password=<password> --admin-email=admin@example.invalid --db-type=mysqli --db-host=localhost --db-user=root --db-pass= --db-name=jlatest-workflow-translations --db-prefix=jwt_
rm -rf joomla/installation
mysql -uroot jlatest-workflow-translations -e "UPDATE jwt_guidedtours SET autostart = 0"
php joomla/cli/joomla.php extension:install --path=<pkg_translations zip>
php joomla/cli/joomla.php extension:install --path=<plg_workflow_category zip>
php joomla/cli/joomla.php extension:install --path=<pkg_workflow_revision zip>
composer install-local
php tools/setup-test-site.php
```

`tools/setup-test-site.php` does the following (and is safe to run again):

- makes the site multilingual (Language Filter, and a content language nl-NL);
- sets Translator Feedback's source language to en-GB and enables its content plugin;
- creates the workflow "Documentation Contributions [test]" with the guide's stages and
  transitions, with *No need for translation* set as on the guide;
- creates the categories, sets up Workflow - Revision, and enables this package;
- starts three test articles afresh;
- prints the IDs as JSON. The Cypress specs run it first.

## Commands

| Command | What it does |
|---|---|
| `composer test` | PHPUnit, including `PackageTest` and `SecurityTest` |
| `composer analyse` | PHPStan, level 8 with deprecation rules, against the Joomla in `/joomla` |
| `composer cs` | phpcs: PSR-12, with Joomla's tabs in `src/` |
| `composer cs-fix` | php-cs-fixer on tests, build and tools |
| `composer audit` | known vulnerabilities in the dependencies |
| `composer build` | the package zip in `build/` |
| `composer install-local` | build, then install into `/joomla` through Joomla's CLI |
| `npx cypress run` | the Cypress specs; copy `cypress.env.json.dist` to `cypress.env.json` first |

CI runs test, analyse, cs, audit and build on every push. Cypress needs the development
site, so you run it by hand: 7 specs, about half a minute. One spec makes writes to
Translator Feedback's queue table fail with a MySQL trigger
(`tests/cypress/tools/queue-table.php`) and removes the trigger afterwards.

## Releasing

1. Bump `<version>` in the four manifests (the package and its three plugins; `PackageTest`
   checks that they match) and add the version to `CHANGELOG.md`.
2. Go through the checklist in [security-review.md](security-review.md) and set its "Last
   full review" line to the new version.
3. Run the Cypress specs on the development site.
4. Commit, and push a tag `v<version>`.

The release workflow checks the tag and the review, runs the checks, builds and checks the
package, attaches it to a GitHub release, and adds it to `updates-package.xml` on main.

## Known limits

- **Only articles.** Joomla's workflows are only used for articles, and the flag's content
  type is `com_content.article`.
- **Only the source language.** On a site where drafts are in other languages too, they get
  no flag: Translator Feedback only translates source-language articles.
- **Existing translations stay** when an article is switched to "no need". This was decided
  for the guide. The one-off cleanup task `plg_task_guidecategories` handled the existing
  translations of pipeline articles.
- **The list filter is per session.** Every new login opens the Articles list in the source
  language again. Only the backend Articles list itself is filtered, not the modal for
  choosing an article.
- **Batch copy** of articles (core's batch dialog) gives the copies a stage without a save
  event, so a copy gets no flag from *New Articles Need No Translation*.
- **A transition stopped by another plugin** sends no `onWorkflowAfterTransition`, so nothing
  changes.
- **Translations of articles still in the pipeline** are not repaired. Their source article
  is in a category that has no translation (on the guide: *Review*), so the task reports them
  and leaves them. Whether they should exist at all is a matter for *New Articles Need No
  Translation* and the transitions; the repair does not delete or unpublish anything.
- **An article open in the editor** while the repair moves it gets its old category back
  when it is saved, because the form still has it. Run the repair when nobody is editing
  translations, or run it again afterwards.
- **The repair's log is in English.** Its lines are built from titles and numbers; only the
  options and the fixed messages are language strings.
