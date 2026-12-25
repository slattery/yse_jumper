# YSE Jumper

## Introduction

This module gives each paragraph an ID to link to, and gives paragraph templates
the path of the page the paragraph is on. A theme can use these for a jump menu
or a share button.

The ID is made from the paragraph's jump nav heading, if it has one: *About us*
becomes `about-us`. Otherwise it is `jump_` and the first part of the UUID, such
as `jump_9e961c17`. The UUID stays the same when content is copied to another
site with Entity Share, but may not with other ways of importing.

## Requirements

- Drupal 11.5 or later
- PHP 8.3 or later
- [Paragraphs](https://www.drupal.org/project/paragraphs) 1.23 or later

It also works with Paragraphs Library, and with
[YSE Paragraphs Promoter](https://github.com/slattery/yse_paragraphs_promoter),
but does not need them. Sites on Drupal 10 should stay on version 2.0.

## Installation

Install as you would any custom Drupal module. If this repository is listed in
your project's `composer.json`:

```bash
composer require slattery/yse_jumper:^3.0
drush pm:install yse_jumper
```

When updating from version 2, run the database updates and export your
configuration. The settings page at `/admin/config/development/yse-jumper` is
gone, and an update removes its settings. They had no effect since the tokens
were replaced by template variables.

## Configuration

There are no settings. To let editors choose the ID, add a text field with the
machine name `field_jump_nav_heading` to the paragraph type.

Paragraph templates must print `{{ attributes }}`, which holds:

| Attribute | Value |
|---|---|
| `id` | The ID, unless other code has already set one |
| `data-jump-nav-heading` | The jump nav heading, if there is one |

They can also use these variables:

| Variable | Value |
|---|---|
| `dom_id` | The ID, without `#`. Missing if other code has set the ID. |
| `jump-nav-heading` | The heading, if there is one. Because of the hyphens, write `{{ _context['jump-nav-heading'] }}`. |
| `local_path` | The path of the page |
| `share_path` | The path of the page, with `#` and the ID |
| `share_title` | The title of the page |
| `depth` | 1 for a paragraph directly on the page, 2 for one inside that. A library item or another node in between adds more than 1. |

Good to know:

- If a paragraph is in a library item, or in a node shown inside another node,
  the page is the outermost node.
- There is no page, so no path, title or depth, for paragraphs that are in a
  library item viewed by itself, in a new node that is being previewed, embedded
  in text, or not in a node at all.
- If there is no page and YSE Paragraphs Promoter is installed, `share_path` and
  `share_title` come from the node that promoted the library item.
- Two paragraphs on a page with the same heading get the same ID. Links go to
  the first one.
- Paragraphs of the type `layout_section` are left alone.

With the core Help module installed, see also
`/admin/help/topic/yse_jumper.jump_links`.

## Maintainers

- [slattery](https://github.com/slattery)
