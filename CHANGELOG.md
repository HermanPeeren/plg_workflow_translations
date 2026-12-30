# Changelog

## 1.3.0 (2026-12-30)

- System - Translations: translations show no Edit link on the site (option *Hide Edit Link of Translations*, on by default, also after an update). Translations are edited in Translator Feedback. It applies to every article in a language other than the source language and not All, for all users, in the article, category, featured and archive views. Only the link is hidden: permissions do not change. For the Revise button, set *Revise Only in Language* of Workflow - Revision to the source language of Translator Feedback.

## 1.2.0 (2026-12-21)

- System - Translations: the option *Workflow for Translations*. A category in a translation language (not the source language, not All) that names no workflow gets this workflow when it is saved, also when Translator Feedback makes it. Before, such a category could inherit the workflow of a source-language parent, and a plugin like Workflow - Category then moved new translations into that workflow's start category, a draft category of the source language: on guide.joomla.org, 621 Greek translations ended up in the English *Draft* category and gave "not authorised" (403).
- New: the scheduled task *Workflow - Translations: Repair Translations* (plugin `plg_task_workflowtranslations`). It gives categories in translation languages without a workflow the Workflow for Translations, moves translations from a category of another language to the category of their source article in their own language, gives them the default stage of that category's workflow and puts their permissions (asset) under the category. Articles are not saved again: their text, dates and versions stay. Dry run first; it works in portions (time budget) and goes on in the next run. Translations it cannot place are reported and left as they are.
- The workflow lists in the plugins' options show the titles of core's workflows ("Basic Workflow") instead of language keys.

## 1.1.0 (2026-12-06)

- Workflow - Translations: the option *New Articles Need No Translation* (a list of article workflows). A new article starts in its workflow's default stage without a transition, so no transition action could set its flag; in the chosen workflows a new source-language article is now "No need for translation".

## 1.0.1 (2026-12-06)

- Security review: a database error while setting "No need for translation" after a transition no longer ends in Joomla's error page showing the database's message. It is logged (plg_workflow_translations.php) and the user gets a warning; the transition stands.

## 1.0.0 (2026-12-06)

- Workflow - Translations: the transition action "No need for translation" (Unchanged / Yes / No), which sets Translator Feedback's flag of the articles a transition moves; revision copies of Workflow - Revision are always "No need for translation".
- System - Translations: the Articles list opens filtered on Translator Feedback's source language, once per session; clear the filter to see all articles.
