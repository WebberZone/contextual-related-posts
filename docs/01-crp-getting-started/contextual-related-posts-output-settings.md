---
slug: contextual-related-posts-output-settings
title: "Contextual Related Posts Settings: Output"
products: [contextual-related-posts]
sections: ["01-crp-getting-started"]
tags: [contextual-related-posts, settings]
status: publish
order: 0
toc: true
featured_image: "https://webberzone.com/wp-content/uploads/2019/04/Contextual-Related-Posts-Output-Settings.webp"
---

[toc]

The **Output** tab in [Contextual Related Posts](https://webberzone.com/plugins/contextual-related-posts/) allows you to configure the display of the related posts.

## Output settings

### Heading of posts

Displayed before the list of posts as a master heading.

### Show when no posts are found

Choose what to display when no related posts are found. Options are:

- **Blank output**: Show nothing. This is the default.
- **Display custom text**: Show the text from **Custom text** below.
- **Show recent posts of the same post type**: Show the most recent published posts of the same post type as the current post. In Pro this option is labeled **Show fallback posts** and offers more sources. See [Fallback posts in Contextual Related Posts](https://webberzone.com/support/knowledgebase/fallback-posts-in-contextual-related-posts/).

### Custom text

Enter the custom text that will be displayed if “Display custom text” is selected above.

### Show post excerpt

If the post does not have an excerpt, the plugin will automatically create one containing the number of words specified in the next option.

> [!NOTE]
> ⓘ This setting cannot be changed as the Thumbnail style is set to Rounded Thumbnails or Rounded Thumbnails with Grid. You can change the style in the Styles tab.

### Length of excerpt (in words)

Set the number of words for the generated excerpt if the post does not have one.

### Show date

Displays the date of the post. Uses the same date format set in General Options.

> [!NOTE]
> ⓘ This setting cannot be changed as the Thumbnail style is set to Rounded Thumbnails or Rounded Thumbnails with Grid. You can change the style in the Styles tab.

### Show author

Displays the author of the post.

> [!NOTE]
> ⓘ This setting cannot be changed as the Thumbnail style is set to Rounded Thumbnails or Rounded Thumbnails with Grid. You can change the style in the Styles tab.

### Show primary category/term

Displays the primary category/term. This is usually set via your SEO plugin and will default to the first category/term returned by WordPress.

### Limit post title length (in characters)

Any title longer than the number of characters set above will be cut and appended with an ellipsis (…).

### Open links in a new window

Opens related post links in a new window.

### Add nofollow to links

Adds a `rel="nofollow"` attribute to related post links.

### Add tracking parameters to URLs *(Pro only)*

Adds tracking parameters to the URLs so you can track when they are clicked in Google Analytics.

## Exclusion settings

### Exclude display on these posts

Comma-separated list of post, page or custom post type IDs. e.g. 188,320,500

### Exclude display on these post types

The related posts will not display on any of the selected post types.

### Exclude on Categories

The field above has an autocomplete. Start typing in the starting letters, and it will prompt you with options. This field requires a specific format as displayed by the autocomplete.

Related posts are not displayed on posts assigned to the selected categories. In Pro this setting is labeled **Exclude on Terms**. Its picker lists public taxonomies, but the display exclusion currently applies to categories.

## HTML to display

### Before the list of posts

HTML/text to display before the list of related posts. Default is `<ul>`.

### After the list of posts

HTML/text to display after the list of related posts. Default is `</ul>`.

### Before each list item

HTML/text to display before each related post item. Default is `<li>`.

### After each list item

HTML/text to display after each related post item. Default is `</li>`.

## Fallback posts *(Pro only)*

Pro adds these settings at the end of the **Output** tab. Select **Show fallback posts** under **Show when no posts are found** to see the source, limit, post IDs and heading. **Fill a short related posts list** is always visible. See [Fallback posts in Contextual Related Posts](https://webberzone.com/support/knowledgebase/fallback-posts-in-contextual-related-posts/) for how each source behaves.

### Fill a short related posts list *(Pro only)*

Off by default. Tops up a nonempty list that has fewer posts than **Number of posts to display** with random posts. This setting is independent of **Show when no posts are found** and its fallback choice. It is skipped on archives, for lists with an offset, and when **Minimum relevance (% of best match)** is above 0.

### Fallback source *(Pro only)*

Chooses the posts to show when no related posts are found. Options are **Most recent**, **Random**, **Same taxonomy terms**, **Manual post IDs** and **Cornerstone posts**. The default is **Most recent**.

### Fallback limit *(Pro only)*

The maximum number of fallback posts. The default is `0`, which uses **Number of posts to display**.

### Fallback post IDs *(Pro only)*

Comma-separated post IDs for the **Manual post IDs** source.

### Fallback heading *(Pro only)*

Optional heading shown above fallback posts. Leave it blank to use **Heading of posts**.

### Post type fallback source *(Pro only)*

Each post type in **Post types to include**, except attachments, has its own **fallback source** setting, such as **Post fallback source**. The default, **Use the default source**, follows **Fallback source**.
