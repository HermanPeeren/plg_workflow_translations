# Workflow - Translations

A small Joomla package for sites that **combine an article workflow with Translator
Feedback** (`com_translations`), and optionally with
[Workflow - Revision](https://github.com/HermanPeeren/plg_workflow_revision). It ties them
together. None of them needs it, and none of them knows about the others:

- Joomla's workflows (with Workflow - Category and Workflow - Revision, or without) run without
  Translator Feedback;
- Translator Feedback runs without workflows;
- this package only works on a site that has both. It does nothing while Translator Feedback
  is not installed and enabled.

If your site uses only one of them, you don't need this package.

## What it does

**Workflow - Translations** (`plg_workflow_translations`)

- Every transition of an article workflow gets the action **No need for translation**:
  *Unchanged* (default), *Yes* or *No*.
- After the transition, the plugin sets Translator Feedback's "No need for translation" for
  each article the transition moved (`#__translations_queue.do_not_translate`). It updates
  the article's queue row, or inserts one for *Yes*. An article without a row may already be
  translated, so *No* inserts no row. Translator Feedback's own toggle in the article form
  works the same way.
- A **new article** starts in its workflow's default stage (Draft) without a transition, so
  no transition action can set its flag. The plugin option **New Articles Need No
  Translation** lists the workflows whose new articles get *Yes*. This also overrides
  Translator Feedback's toggle in the same save. New articles in other workflows keep what
  the form says.
- Only articles in Translator Feedback's **source language** get a flag, because only those
  are translated.
- A **revision copy** made by Workflow - Revision is always "No need for translation". It is
  a draft of an article that already has its own translations. The original keeps its own
  value: the flag belongs to the article ID, and copying back on approval does not change
  it. When the approved copy is deleted, its queue row is deleted too.
- Existing translations stay as they are when an article is switched to *Yes*. Only new
  translations are no longer made.

**System - Translations** (`plg_system_translations`)

- The administrator's Articles list opens **filtered on the source language**. It uses the
  list's own Language filter, so the filter shows as active. Clear it to see all articles.
  It stays cleared for the rest of the session. The plugin option *Articles List in Source
  Language* turns this off.
- It only works on a multilingual site (System - Language Filter enabled), because only
  there can the Language filter be seen and cleared.

A workflow plugin is loaded too late on the list page to set a filter, so the filter needs a
system plugin. That is why this is a package of two plugins.

## How it is used on guide.joomla.org

English documentation goes through the *Documentation Contributions* workflow. Translations
should exist only from *Ready to be Scheduled* on:

| Transition into | No need for translation |
|---|---|
| Draft, Under Review, Rejected, Revision Draft | Yes |
| Review → Ready to be Scheduled | No |
| every other transition | Unchanged |

New articles start in Draft without a transition. In the plugin's options, *New Articles
Need No Translation* is set to the Documentation Contributions Workflow. General articles
(Empty Workflow) stay translatable.

## Requirements

Joomla 6, PHP 8.3, Translator Feedback (`com_translations`) installed and enabled. Workflow -
Revision is optional.

## Install

Download `pkg_workflow_translations-<version>.zip` from the
[releases](https://github.com/HermanPeeren/plg_workflow_translations/releases) and install
it with *System → Install → Extensions*. Both plugins are enabled on install. Then:

1. open your article workflow's transitions and set *No need for translation* where it
   should change;
2. in *Workflow - Translations*, choose the workflows whose new articles need no
   translation.

## Development

See [docs/development.md](docs/development.md).

## License

GNU General Public License version 3 or later; see [LICENSE](LICENSE).
