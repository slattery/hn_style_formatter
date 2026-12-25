# HN Style Formatter

## Introduction

This module adds a field formatter, *Plain Text with Linklist*. It shows
formatted text as plain text, puts a number after each link, and lists the link
addresses below the text, as people do in comments on Hacker News:

```text
See [the guide][1] and [the map][2].
[1]: https://example.com/guide
[2]: /map
```

- The addresses are shown as text, not as links.
- Paragraphs and line breaks are kept as line breaks. Other formatting is
  removed. Anchors that are not links are kept, so links to them still work.
- If a field has several values, each value lists its own links. The numbers
  continue from one value to the next.
- The filters of the text format are not applied. The formatter reads the text
  as it was entered, so embedded media, for example, is left out.

## Requirements

- Drupal 11.5 or later, with the core Text module
- PHP 8.3 or later

Sites on Drupal 10 should stay on version 1.1.

## Installation

Install as you would any custom Drupal module. If this repository is listed in
your project's `composer.json`:

```bash
composer require slattery/hn_style_formatter:^3.0
drush pm:install hn_style_formatter
```

### Updating from version 1

The output changes, so check the pages that use the formatter:

- Paragraphs, line breaks and list entries are now on lines of their own. They
  used to run together. Remove any CSS that worked around this.
- Each value of a field lists only its own links. It used to repeat the links
  of the values before it.
- Links with attributes after the address, such as `target`, no longer show
  those attributes in the list. Links that span lines are now included.

## Configuration

On the *Manage display* page, choose *Plain Text with Linklist* as the format
of a field of one of these types. There are no settings.

- *Long text*
- *Long text with summary*

With the core Help module installed, see also
`/admin/help/topic/hn_style_formatter.link_list`.

## Maintainers

- [slattery](https://github.com/slattery)
