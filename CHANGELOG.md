# Changelog

## 1.1.0 (2026-12-06)

- Workflow - Translations: the option *New Articles Need No Translation* (a list of article workflows). A new article starts in its workflow's default stage without a transition, so no transition action could set its flag; in the chosen workflows a new source-language article is now "No need for translation".

## 1.0.1 (2026-12-06)

- Security review: a database error while setting "No need for translation" after a transition no longer ends in Joomla's error page showing the database's message. It is logged (plg_workflow_translations.php) and the user gets a warning; the transition stands.

## 1.0.0 (2026-12-06)

- Workflow - Translations: the transition action "No need for translation" (Unchanged / Yes / No), which sets Translator Feedback's flag of the articles a transition moves; revision copies of Workflow - Revision are always "No need for translation".
- System - Translations: the Articles list opens filtered on Translator Feedback's source language, once per session; clear the filter to see all articles.
