# Shortcake to Planet 4 blocks migration

Migration `M072MigrateShortcakeBlocks` replaces GPEA Shortcake (Shortcode UI) blocks with Planet 4 and core blocks.

| Shortcake | Becomes | Builder |
|---|---|---|
| `shortcake_accordion_list` | Accordion block | `ShortcakeBlockMarkup::accordion()` |
| `shortcake_text_and_image` | "Side image with text and CTA" pattern (Media & Text) | `ShortcakePatterns::side_image_with_text_and_cta()` |
| `shortcake_mixed_content_row` | Cover (or Group) + Planet 4 Columns | `ShortcakePatterns::mixed_content_row()` |
| `shortcake_article_row` | Posts List, Carousel layout | `ShortcakePatterns::article_row()` |
| `shortcake_articles_list` | Posts List, List layout | `ShortcakePatterns::articles_list()` |
| `shortcake_big_carousel_manual_selection` | Posts List, Carousel layout, Manual override | `ShortcakePatterns::big_carousel_manual_selection()` |
| `shortcake_milestones` | Group + 2 Columns | `ShortcakePatterns::milestones()` |

Code: `src/Migrations/Utils/`

- `ShortcakeMappings.php`: the list of shortcakes to migrate and their field mappings.
- `ShortcakeMigration.php`: finds the posts, replaces the shortcodes, saves the posts.
- `ShortcakePatterns.php`: builds the blocks made of several blocks.
- `ShortcakeBlockMarkup.php`: saved markup of single blocks with a static `save`.

---

### General limitations

- **Unmapped fields are dropped.** Fields not listed in the mappings below are not migrated. Each section lists them.
- **Missing images.** Images are looked up by attachment ID. If an attachment no longer exists, the block is created without the image.
- **Unmigrated shortcakes still break the editor.** On pages with shortcakes that are not migrated yet, the old shortcake controllers can print PHP warnings in REST responses. The editor then shows "The response is not a valid JSON response" when saving. This is not caused by the migration, and stops once those shortcakes are migrated or fixed.

---

## Accordion: `shortcake_accordion_list` → `planet4-blocks/accordion`

| Shortcake field | Accordion attribute | Notes |
|---|---|---|
| `title` | `title` | |
| `paragraph` | `description` | Line breaks become `<br />` |
| `title_accordion_N` | `tabs[].headline` | N = 1 to 20 |
| `paragraph_accordion_N` | `tabs[].text` | Line breaks become `<br />` |

Notes:

- A tab is created when its headline or its text has a value. Empty tabs are skipped and the remaining tabs keep their order.
- **Not migrated:** `href` and `align`. Accordion tabs are created without a button.

---

## Text and image: `shortcake_text_and_image` → "Side image with text and CTA" pattern

Creates `planet4-block-templates/side-image-with-text-and-cta`, containing a Media & Text block with the image, and in its text side:

| Shortcake field | Block | Notes |
|---|---|---|
| `images` | Media & Text image | Only the **first** image ID is used. Alt text comes from the image's media library alt text |
| `title` | Heading (H2) | |
| `paragraph` | Paragraph | Line breaks become `<br />` |
| `link_label` + `link_url` | Buttons › Button | Created only when **both** have a value |

Notes:

- **Image position.** The image is always on the left, stacked on mobile (Media & Text defaults).
- **Not migrated:** `layout`, `one_column`, `align` (the old layout choices) and `target` (the link opens in the same tab).
- **Gallery images dropped.** Shortcodes with several images (a gallery) lose all images but the first one.

---

## Mixed content row: `shortcake_mixed_content_row` → Cover + Planet 4 Columns

Structure:

```
Cover (background image, full width)        ← or a Group when there is no image
└─ Planet 4 Columns (title, description, up to 4 columns)
└─ Planet 4 Columns (more columns, if any)
```

| Shortcake field | Block / attribute | Notes |
|---|---|---|
| `image` | Cover background image | Full width, grey-900 overlay at 50%, content width 1296px |
| `title` | Columns `columns_title` | First Columns block only |
| `subtitle` + `paragraph` | Columns `columns_description` | Joined with a line break. First Columns block only |
| `*_N` column fields | Columns `columns[]` | N = 1 to 20, see the table below |

Column types (`{field}_{type}_{N}`):

| Type | Column title | Column description | Image | Link |
|---|---|---|---|---|
| `post` | Post title | Post date | Post featured image | Post link |

Notes:

- **Columns block style.** The Planet 4 Columns block shows at most 4 columns, so columns are split evenly between several Columns blocks, e.g. 6 columns -> 3 + 3, 5 -> 3 + 2. A Columns block uses the "Images" style when all its columns have an image, otherwise "No image".
- **No background image.** Without a background image, the blocks are wrapped in a Group, or left as one Columns block.
- **No columns.** Without columns, the title and description become a Heading and a Paragraph.
- **Unpublished items.** `post` columns pointing to an unpublished or deleted post are skipped.
- **Numbers lose their animation.** `animatenumber` columns show a static number.
- **Not migrated:** `bg_img_mobile` (the mobile background image), `layout` and `align`.

---

## Articles row: `shortcake_article_row` → Posts List, Carousel layout

| Shortcake field | Posts List | Notes |
|---|---|---|
| `title` | Heading | "Related Posts" when empty |
| `tag_ids` | Query filter by tags | Comma separated tag IDs |
| | Posts per page: **8** | Latest posts first |

Notes:

- **Posts only.** Posts List lists posts only (not pages). On this site none of the tags used were also on pages, so nothing was lost.
- **"See all posts" link.** The link goes to the news page (Settings › Reading › Posts page). It is hidden if no posts page is set.
- **Not migrated:** `layout`.

---

## Articles list: `shortcake_articles_list` → Posts List, List layout

| Shortcake field | Posts List | Notes |
|---|---|---|
| `title` | Heading | "Related Posts" when empty |
| `subtitle` | Description paragraph | |
| `tag_ids` | Query filter by tags | Comma separated tag IDs |
| `article_post_type` | Query filter by post type (`p4-page-type`) | Comma separated term IDs |
| `layout` | Posts per page | `simple_list` → **6**, other layouts → **4** |

Notes:

- **No "Load more" button.** Posts List has no "Load more" button. Readers use the "See all posts" link instead.
- **Posts only.** Pages are not listed.
- **Not migrated:** `data-sheets-value` (pasted spreadsheet data, not a real field).

---

## Big carousel manual selection: `shortcake_big_carousel_manual_selection` → Posts List, Carousel layout

| Shortcake field | Posts List | Notes |
|---|---|---|
| `title` | Heading | "Related Posts" when empty |
| `subtitle` + `paragraph` | Description paragraph | Joined with a line break |
| `carousel_item_ids` | Query "Manual override" (`postIn`) | Same order as selected, at most 8 |
| | Posts per page | Number of selected posts |

Notes:

- **⚠ Pages are dropped.** Posts List only lists posts. Selected **pages are removed** from the selection, and about 23 of the ~38 pages using this shortcake had at least one page selected. For example, a carousel of 8 items with 5 pages shows only 3 posts.
- **⚠ All-pages selections show nothing.** When **only pages** were selected , the selection is kept as it is, so the block shows "No posts found" instead of unrelated latest posts. These blocks need a manual fix, e.g. replacing them with an Actions List or Covers block.
- **Drafts are skipped.** Draft or private posts in the selection are not shown (only published posts are listed).

---

## Milestones: `shortcake_milestones` → Group + 2 Columns

Structure:

```
Group
└─ Columns
   ├─ Column: Heading (title) + Paragraph (paragraph)
   └─ Column: Group
        ├─ Group: Paragraph "**date** ✓" + Paragraph (milestone text)   ← milestone 1
        ├─ Group: …                                                      ← milestone 2
        └─ …
```

| Shortcake field | Block | Notes |
|---|---|---|
| `title` | Heading (H2), first column | |
| `paragraph` | Paragraph, first column | |
| `date_milestone_N` | Paragraph, in bold | N = 1 to 35 |
| `achieved_milestone_N` | `<span class="milestone-achieved">✓</span>` after the date | Only when the milestone was ticked as achieved |
| `paragraph_milestone_N` | Paragraph | |

Notes:

- **Empty milestones are skipped.** Like the old template, a milestone without a paragraph is not migrated, even if it has a date.
- **Styling the tick.** Use the `milestone-achieved` class, e.g. `.milestone-achieved { color: …; }`.
- **No timeline design.** The old timeline design (line, dots, greyed out pending milestones) is not reproduced. Pending milestones look the same as achieved ones, without the tick.
- **No milestones.** If there are no milestones, only the first column is created.

---
