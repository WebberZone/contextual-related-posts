---
slug: contextual-related-posts-list-tuning-settings
title: "Contextual Related Posts Settings: List tuning"
products: [contextual-related-posts]
sections: ["01-crp-getting-started"]
tags: [contextual-related-posts, settings]
status: publish
order: 0
toc: true
featured_image: "https://webberzone.com/wp-content/uploads/2019/04/Contextual-Related-Posts-List-Tuning-Settings.webp"
---

[toc]

The **List Tuning** is the second tab in the [Contextual Related Posts](https://webberzone.com/plugins/contextual-related-posts/) settings screen and provides you with options that allow you to fine-tune the items in the related posts list.

## General List Settings

### Use global settings in block *(Pro only)*

If activated, the settings from this page are automatically inserted in the Related Posts block. This also applies to existing blocks which do not have any attributes set if the post is edited.

### Number of posts to display

The maximum number of posts that will be displayed in the list. This option is used if you do not specify the number of posts in the widget or shortcodes.

### Related posts should be newer than

Sets the cut-off period for which posts will be displayed. For example, setting it to 365 will show related posts from the last year only. Set to 0 to disable limiting posts by date.

### Order posts

Select how you want the related posts to be ordered. Selecting “Randomly” will not work with Caching HTML and could also increase the time it takes to execute the query.

### Randomize posts

Shuffles the selected related posts, similar to choosing “Randomly” in the above option. If you select to order by date in the previous option, then the related posts will first be sorted by date, and the selected ones are shuffled. Does not work if “Cache HTML” output is enabled.

## Relevance Matching

### Related posts based on title and content (Free version)

If unchecked, only the post titles are used. Each site is different, so toggle this option to see which setting gives you better quality related posts. Sometimes, fewer words will provide more relevant results.

### Minimum relevance (% of best match)

Set the lowest score a contextual match must reach as a percentage of the strongest eligible match for the current post. CRP calculates the cutoff separately for each post, so you do not need to find one absolute score that works across your site. For example, at 80%, a strongest score of 100 gives a cutoff of 80; a strongest score of 20 gives a cutoff of 16.

The default is `0`, which disables the filter. The accepted range is 0 to 100. This setting is unavailable on SQLite because SQLite matching does not provide graded relevance scores.

CRP applies the threshold before the display limit, so the list can contain fewer posts than requested. The filter applies to scored contextual matches. Manually selected posts, cornerstone posts, and matches from **Related Meta Keys** remain in the list because CRP does not score them. Random fallback posts are not added while the threshold is enabled. If any scored match remains eligible, the strongest one meets the cutoff; this setting is not an absolute score floor for returning no results.

Developers can set the threshold for an individual query or use the `crp_relevance_threshold` filter. See [Display related posts with CRP_Query](https://webberzone.com/support/knowledgebase/crp-query/) for details.

### Weight for post title *(Pro only)*

The weight to give to the post title when calculating the relevance of the post.

### Weight for post content *(Pro only)*

The weight to give to the post content when calculating the relevance of the post. This may make the query take longer to process.

### Weight for post excerpt *(Pro only)*

The weight to give to the post excerpt when calculating the relevance of the post.

### Weight for categories *(Pro only)*

Weight to give category matches when calculating relevance.

### Weight for tags *(Pro only)*

Weight to give tag matches when calculating relevance.

### Default taxonomy weight *(Pro only)*

Weight to give other taxonomy matches when calculating relevance.

### Primary term boost *(Pro only)*

Additional weight multiplier for primary terms. This is usually set using your SEO plugin and will default to the first category/term returned by WordPress. CRP supports Yoast, Rank Math SEO, The SEO Framework and SEOExpress plugins that allow you to set a primary category.

### Recency boost (%) *(Pro only)*

Blend post age into relevance ordering. The default is `0`, which disables the boost. Set a value from 0 to 200 to favor newer posts. A higher value gives freshness more influence, but a strongly relevant older post can still outrank a weakly relevant newer post. This setting applies when **Order posts** uses relevance and has no effect on date or random ordering. It is unavailable on SQLite.

### Recency half-life (days) *(Pro only)*

Set how quickly the recency boost decays. The default is `180` days and the accepted range is 1 to 36,500 days. At the half-life, a post receives half of its available recency boost. Larger values keep older posts competitive for longer. Values below 7 days recalculate hourly; values of 7 days or more recalculate daily.

### Use precomputed taxonomy score *(Pro only)*

Enable the use of the precomputed taxonomy score for relevance calculation. This can improve performance, but will ignore the above weights for taxonomies when running live queries. This only works if you have ECSI enabled in the [Performance tab](https://webberzone.com/support/knowledgebase/contextual-related-posts-performance-settings/).

### Limit the content to be compared

Sets the maximum words of the post content that will be matched. Set to 0 for no limit. The plugin constant `CRP_MAX_WORDS` defines the maximum value.

## Post Selection Criteria

### Post types to include

Select which post types you want to include in the list of posts. At least one option should be selected. This field can be overridden using a comma-separated list of post types when using the manual display.

### Cornerstone IDs *(Pro only)*

Comma-separated list of post/page or custom post type IDs to be used as cornerstone posts. Posts with these IDs will be randomly selected and then included in the list of related posts. Roughly 20% of the related posts will be chosen from this list. [Learn more about Cornerstone Posts](https://webberzone.com/support/knowledgebase/cornerstone-posts-in-contextual-related-posts/).

### Limit to the same post type

If checked, the related posts will only be selected from the same post type as the current post.

### Limit to the same author

If checked, the related posts will only be selected from the same author as the current post.

## Taxonomy & Term Filtering

### Limit to the same primary term

If enabled, then it will only select posts from the primary category/term. This is usually set via your SEO plugin and will default to the first category/term returned by WordPress.

### Only from the same

Limit the related posts only to the categories, tags, and/or taxonomies of the current post.

### Match all taxonomies

If enabled, then it will only select posts that match all the above selected taxonomies. This can result in no related posts being found.

### Number of common terms

Enter the minimum number of common terms that have to be matched before a post is considered related.

### Related Meta Keys

Enter a comma-separated list of meta keys. Posts that match the exact value of the meta key are displayed before the other related posts.

## Exclusion Rules

### Post/page IDs to exclude

Comma-separated list of post or page IDs to exclude from the list. e.g. 188,320,500

### Exclude Categories

The field above has an autocomplete. Start typing in the starting letters, and it will prompt you with options. This field requires a specific format as displayed by the autocomplete.

In Pro this setting is labeled **Exclude Terms** and accepts terms from any public taxonomy, not just categories.

## Advanced Options

### Disable contextual matching

This will disable the content matching described above. You can choose to fall back to just the first X posts from the selected categories mentioned below.

### Disable contextual matching ONLY for custom post types

Checking this option will disable contextual matching only for custom post types. For WordPress’ built-in post types, the plugin will continue as per your settings above. If you enable this option, ensure that you select either Manual related posts or Randomize posts above to achieve meaningful results.

### Also match posts that contain these words

If entered, posts containing any of these words are matched in addition to the contextual matches, and are ranked higher. This widens the list rather than restricting it. Separate words with commas and no spaces. e.g. samsung,apple,nokia

### Exclude posts that contain these words

If entered, the related posts will exclude posts that contain any of the specified terms. Separate terms with commas. A term may contain spaces, so `black friday` is matched as a phrase rather than as two separate words. e.g. apple,black friday,coding

This setting is now applied to the related posts query site-wide; previously it was only honored per post via the metabox's **Exclude terms** field.

### Frequency-ranked keywords

Available in Free and Pro from 4.6.0. Off by default. Turn this on to rank terms by how often they occur in the title and, when content matching is enabled, in up to the first 100,000 bytes of the post body.

### Keyword count *(Pro only)*

Available from 4.6.0. Sets how many frequent terms to use per field when **Frequency-ranked keywords** is on. Accepts 1 to 100 and defaults to 20.

### Stopwords and phrases *(Pro only)*

Available from 4.6.0. These controls apply to automatic keyword extraction with either keyword ranking mode. All three fields are empty by default.

- **Additional stopwords** removes extra words from automatic matching. Enter one word per line.
- **Keep default stopwords** restores words that the default stopword list removes. Enter one word per line.
- **Exclude phrases from matching** removes complete phrases from the source text before extracting keywords. Enter one phrase per line. This differs from **Exclude posts that contain these words**, which filters candidate posts out of the results.

A per-post **Keyword** override takes priority. Use the [saved-post keyword preview](https://webberzone.com/support/knowledgebase/contextual-related-posts-metabox/) to see the matching terms.

### Taxonomy archive recommendations *(Pro only)*

Available from 4.6.0 and off by default. Enable this setting and select the applicable category, tag or custom taxonomy archive locations in [General settings](https://webberzone.com/support/knowledgebase/contextual-related-posts-general-settings/). Contextual Related Posts ranks matches using the current term name and shows one list after the main archive loop.
