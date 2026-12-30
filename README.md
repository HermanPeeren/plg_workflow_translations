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

- A category of articles in a **translation language** (not the source language, not All)
  that names no workflow of its own gets the **Workflow for Translations** when it is saved,
  also when Translator Feedback makes it. Otherwise it may inherit the workflow of a
  source-language parent, and a plugin like Workflow - Category moves every new translation
  in it to that workflow's start category: a draft category in the source language, where
  visitors are not authorised to read it. A category that names a workflow keeps it. The
  option is *None* by default.

- On the site, **translations show no Edit link**, also not to Super Users: translators edit
  them in Translator Feedback. Articles in the source language and for All languages keep
  their link. The option *Hide Edit Link of Translations* turns this off. Only the link is
  hidden: who may edit an article does not change. Workflow - Revision has its own option for
  its Revise button: set *Revise Only in Language* to the source language of Translator
  Feedback.

A workflow plugin is loaded too late on the list page to set a filter, so the filter needs a
system plugin.

**Task - Workflow - Translations** (`plg_task_workflowtranslations`)

The scheduled task **Workflow - Translations: Repair Translations** repairs what happened
before the Workflow for Translations was set:

1. a category in a translation language that names no workflow gets the Workflow for
   Translations (when it is set);
2. a translation in a category of another language moves to the category of its source
   article, in its own language: the associated category in that language, or the source
   category itself when that is for All languages;
3. a translation whose stage is not in its category's workflow gets that workflow's default
   stage;
4. a translation's permissions (its asset) go under its category.

Articles are not saved again, so Translator Feedback does not take a repair for an edit, and
their text, dates and versions stay as they are. A translation without a category to go to
(no associated source article, no category in its language, or its alias taken there) is
reported in the log and left as it is. The task runs as a **dry run** until you switch that
off. It works in portions: when its **time budget** (20 seconds) is used, it stops and the
scheduler runs it again on the next tick, until the log says "All done". Run it again
afterwards: "Nothing to repair" means everything is in place.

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

Translations need no workflow of their own: *Workflow for Translations* is the Empty
Workflow. Workflow - Category moves new articles in the Documentation Contributions
Workflow to its start category *Draft*. Before 1.2.0, the Greek *Public* category inherited
that workflow from its English parent *Documentation*, so all Greek translations went to
the English Draft category. Repair Translations put them back.

## Requirements

Joomla 6, PHP 8.3, Translator Feedback (`com_translations`) installed and enabled. Workflow -
Revision is optional.

## Install

Download `pkg_workflow_translations-<version>.zip` from the
[releases](https://github.com/HermanPeeren/plg_workflow_translations/releases) and install
it with *System → Install → Extensions*. The plugins are enabled on install (an update to
1.2.0 enables the new task plugin). Then:

1. open your article workflow's transitions and set *No need for translation* where it
   should change;
2. in *Workflow - Translations*, choose the workflows whose new articles need no
   translation;
3. in *System - Translations*, choose the *Workflow for Translations* (usually a workflow
   without stages to go through);
4. add a scheduled task *Workflow - Translations: Repair Translations*, run it as a dry run,
   read the log, then switch off *Dry Run* and run it until the log says "All done".

## Development

See [docs/development.md](docs/development.md).

## License

GNU General Public License version 3 or later; see [LICENSE](LICENSE).
