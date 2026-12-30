# Security review

The package was checked point by point against the Security section of the Joomla
Programmers Manual (<https://manual.joomla.org/docs/next/security/>): Fundamentals, Common
Vulnerabilities, Input Handling (and the Input chapter), Secure DB Queries, CSRF Protection,
and Forms & Validations (and the chapter on server-side validation).

This review is a **release step**: before you tag a version, go through the checklist at
the end. `tests/Unit/SecurityTest.php` tests the rules that can be checked automatically on
every run (they are part of `composer test`, and so of CI).

Last full review: 1.3.0, 2026-12-30. No findings in the package. `SecurityTest` did not check
the fields of the repair task's form (`forms/repair.xml`), which are filtered; now it does.

1.0.0 was released with this file written along with the code, not as a separate review.
The first full review was done for 1.0.1 and found one issue; see "Findings".

## What is input here

| Input | From whom | Where it goes |
|---|---|---|
| The transition action "No need for translation" | A user who may edit workflows (com_workflow's own form, its own token and permission checks) | Stored by Joomla in the transition's options; read back by `TransitionOption` |
| The transition and the articles it runs on | Any user who runs a transition, in the list or the edit form | Joomla checks the token (`AdminController::runTransition`, the edit form) and `core.execute.transition` (`Workflow::getValidTransition`), and requires every article to be in the transition's workflow and stage, before any plugin runs. The plugin only gets `pks` and the transition from that event. |
| The Articles list request | Any backend user who opens the list | System - Translations reads `option`, `view`, `task` and `layout` with `getCmd()`, and only checks whether a `filter` array is there. It stores one value in the user's own session: the source language from Translator Feedback's settings. |
| The plugin option *Articles List in Source Language* | A user who may manage plugins | Radio button, `filter="integer"` |
| The plugin option *New Articles Need No Translation* | A user who may manage plugins | Workflow IDs, `filter="intarray"`, and only IDs > 0 are used. The list is read from `#__workflows` with a bound query; its titles go through `HTMLHelper::_('select.option')`, which escapes them in the form. |
| The plugin option *Workflow for Translations* (System - Translations) | A user who may manage plugins | A workflow ID, `filter="integer"`; only an ID > 0 is used. The list is the same `Workflows` field as above. |
| An article shown on the site | Any visitor | `onContentPrepare`: the plugin reads the article's language and params, and can only set `access-edit` to false in the params of that page view. It never grants anything. **It is not access control:** a user who may edit the article can still open its form by URL. |
| The plugin option *Hide Edit Link of Translations* | A user who may manage plugins | Radio button, `filter="integer"` |
| A category being saved | Any user who may create or edit categories (core's form, token and permissions) | `onContentBeforeSave` of `com_categories.category`: the plugin reads the bound table's extension, language and `params`, and only sets `workflow_id` when the category names none. A user who may save the category may choose a workflow there anyway. |
| The task's options *Dry Run* and *Time Budget* | A user who may manage scheduled tasks | Radio and number, both `filter="integer"`; the budget is used as at least 1 second. |
| Running the task | The scheduler: *Run Test* or the lazy scheduler in the browser, web cron, or the CLI | Core's scheduler checks who may run a task (`core.testrun` for Run Test, the web cron key). The task reads nothing from the request: only its options, Translator Feedback's `source_language` and the option of System - Translations. |
| A new article being saved | Any user who may create articles (core's form, token and permissions) | `onContentAfterSave`: the plugin reads the saved table's ID, language and category, and works out the stage with core's `Workflow::getDefaultStageByCategory()`. Nothing is read from the request. |
| Data of the other extensions | Translator Feedback's settings (`source_language`), `#__translations_queue`, `#__workflow_revisions`, `#__content`, `#__workflow_associations` | Read with bound queries; values cast to int or string |

The package has no entry points of its own: no controller, no AJAX endpoint, no form posted
to the package, no uploads, no superglobals, no output. The task's log goes to Joomla's log
(`joomla_scheduler.php`) through `logTask()`.

## Fundamentals

| Rule | Finding |
|---|---|
| All user input is evil | Every value from a request goes through Joomla's own filters (`getCmd()`, the form filters). Article IDs are cast to int and must be > 0. The transition option is only taken to be 1 for the exact value `'1'` and 0 for `'0'`; anything else means "unchanged". |
| Client-side security is no security | Nothing is decided in the browser. The list filter is a convenience, not access control: anyone can clear it, by design, and the user may see the articles anyway. |
| Don't do your own crypto | There is no cryptography. |
| No security by obscurity | This file, the README and docs/development.md describe what the package does and does not do. |
| Reduce the attack surface | Only Joomla events; core's workflow does the transition, its permission and its token. No own tables. |

## Common vulnerabilities

| Risk | Finding |
|---|---|
| XSS | The package outputs nothing: no layouts, no HTML. The task's log lines contain article and category titles; they go to Joomla's log file as text, not into a page. Its one message is a language string (`Text::_()`), with no data in it. `SecurityTest::testMessagesAreLanguageStrings` checks this. The form labels and options are language strings. |
| SQL injection | See below. |
| File uploads | None. The only file written is Joomla's own log file, through `Log`. |
| CSRF | No own forms. The state changes (the transition) go through core's controllers, which check the token. System - Translations changes the session on a GET, without a token: it only sets the default Language filter of the user's own list, and only when the user has not chosen one. A forged request could at most set a filter on someone's list that they can clear. That is accepted. |

## Input handling

`$app->getInput()` with explicit filters (`getCmd()`, `get(..., 'array')` only to test for
presence); no `$_GET` / `$_POST` / `$_SERVER` (`SecurityTest` checks this).

## Database queries

- Every value is a bound parameter (`bind()`, `ParameterType::INTEGER` for IDs). Table and
  column names are constants through `quoteName()`. `SecurityTest::testQueriesBindTheirValues`
  checks this.
- `insertObject()` / `updateObject()` are used with values the code built itself (ints and
  constants).
- Writes are limited to `#__translations_queue`, the way Translator Feedback itself writes it:
  - update `do_not_translate`;
  - insert a row only to record "no need";
  - delete the row of an article that no longer exists and has no translation states.

  Core only runs a transition on articles that have a workflow association in the transition's
  workflow. So a user cannot point the delete at arbitrary IDs, and at worst it would remove
  an orphaned row.
- The repair task writes core's tables, only for articles and categories it read itself:
  `#__categories.params` (only `workflow_id`, through `Registry`), `#__content.catid`,
  `#__workflow_associations.stage_id` (update, or insert when an article has none) and
  `#__assets` through core's `Asset::moveByReference()`. It skips trashed articles and
  categories, never deletes anything, and moves an article only to a category associated
  with its source article's category (or that category itself when it is for All). It
  moves no article into a category where another article has its alias.

## Forms and validation

`forms/action.xml`: the field is a list with `filter="cmd"` and `validate="options"`, so only
`''`, `'1'` or `'0'` is stored. The plugins' settings and the task's options
(`forms/repair.xml`) are `filter="integer"` or `filter="intarray"`. `SecurityTest`
checks that every field is filtered.

## Access control

- **Who can change "No need for translation".** Any user who may run a transition that has
  the action set, and any user who creates an article in a workflow chosen in *New Articles
  Need No Translation*. That user gets "no need", which Translator Feedback's toggle would
  also let them set. The action is set by whoever may edit the workflow, so the site's workflow
  permissions decide. Translator Feedback's own toggle in the article form has no stricter
  check (whoever may edit the article may switch it). So the package gives no user more than
  they already had.
- **System - Translations** only sets a default filter. It changes no permission and shows
  nothing that the list would not show without it. On a category save it only fills in a
  workflow the saving user could have chosen in the same form.
- **The repair task** runs with the rights of the scheduler, not of a user: it changes
  articles' category, stage and asset place without a check per article. Only someone who
  may manage scheduled tasks can add or run it, and it only moves translations to the
  category their source article implies. Moving the asset under the new category gives the
  article that category's permissions, which is what saving it there in the editor does.

## Error handling

Errors are handled so they disclose nothing, and the transition is not lost.

The repair task catches a failed write (`RuntimeException`, which includes the database's
own exceptions), logs it with its message in the task's log (visible to administrators
only) and ends the run as failed; the changes before it stand, and the next run starts from
the site as it is.

## Findings

| # | Version | Finding | Fixed in |
|---|---|---|---|
| 1 | 1.0.0 | A database error while setting the flag came after the transition had been made. It was not caught, so Joomla showed its error page with the database's message (table and database names) to the user, and the request ended there. Now the error is caught: it is written to `plg_workflow_translations.php` in the log folder, and the user gets a warning that says the transition was made but the flag was not set. A Cypress spec makes the queue's writes fail (a MySQL trigger) and checks this. | 1.0.1 |

## Release checklist

- [ ] New input (fields, request values, events)? Add it to "What is input here" and filter it.
- [ ] New queries? Values bound, names quoted.
- [ ] New writes to another extension's tables? Do them the way that extension does.
- [ ] New output or messages? Escaped, or language strings only.
- [ ] Failures after a transition still caught and logged?
- [ ] `composer test`, `composer analyse`, `composer cs`, `composer audit` pass; Cypress passes.
- [ ] Update the "Last full review" line.
