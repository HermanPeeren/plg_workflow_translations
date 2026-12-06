# Security review

The package is checked against the Security section of the Joomla Programmers Manual
(<https://manual.joomla.org/docs/next/security/>), including its chapters on server-side form
validation and Input.

This review is a **release step**: before you tag a version, go through the checklist at
the end. `tests/Unit/SecurityTest.php` tests the rules that can be checked automatically on
every run (they are part of `composer test`, and so of CI).

Last full review: 1.0.0, 2026-12-06.

## What is input here

1. **The transition action** "No need for translation": filled in by a user who may edit
   workflows, and stored in the transition's options.
2. **The transition and the articles it runs on**: chosen by a user, but executed by
   Joomla's workflow, which checks the user's `core.execute.transition` permission. The
   plugin only runs afterwards, on the articles Joomla gives it.
3. **The Articles list request** (System - Translations): `option`, `view`, `task`,
   `layout` and whether a `filter` array was posted. These are only read with `getCmd()`,
   and the posted filter is only checked for presence. The plugin writes one value to the
   user state: Translator Feedback's own source language option.
4. **The plugin option** *Articles List in Source Language*: set by a user who may manage
   plugins, and filtered as an integer.

The package has no entry points of its own: no controller, no AJAX endpoint, no uploads, no
superglobals.

## Fundamentals

| Rule | How it is kept |
|---|---|
| All input is evil | The action field is a list with `filter="cmd"` and `validate="options"`. Its value is read back as `'1'`, `'0'` or anything else, which means "unchanged" (`TransitionOption`). The settings field is filtered as an integer. `SecurityTest` checks that every form field has a filter. |
| Client-side security is no security | No decision is made in the browser. The list filter is a convenience, not an access control: anyone can clear it, by design. |
| No own crypto | There is no cryptography. |
| No security by obscurity | Documented here, in the README and in the code. |
| Reduce the attack surface | Only Joomla events are used; Joomla's workflow decides who may run which transition. |

## Database

Every value goes into a query as a bound parameter. Only literal names go through
`quoteName()`; `SecurityTest::testQueriesBindTheirValues` checks this. The plugin writes
only to `#__translations_queue`: it updates `do_not_translate`, inserts a row for "no need",
and deletes the row of an article that no longer exists and has no translation states.

## Output

The plugins print nothing and enqueue no messages.

## Release checklist

- [ ] New input (fields, request values, events)? Add it to "What is input here" and filter it.
- [ ] New queries? Values bound, names quoted.
- [ ] New writes to another extension's tables? Do them the way that extension does.
- [ ] `composer test`, `composer analyse`, `composer cs`, `composer audit` pass.
- [ ] Update the "Last full review" line.
