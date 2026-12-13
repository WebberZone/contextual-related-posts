---
slug: fallback-posts-in-contextual-related-posts
title: "Fallback posts in Contextual Related Posts"
products: [contextual-related-posts]
sections: ["02-crp-advanced"]
tags: [contextual-related-posts, fallback, related-posts]
status: publish
order: 0
toc: true
---

[toc]

[Contextual Related Posts](https://webberzone.com/plugins/contextual-related-posts/) 4.7.0 can show other posts when it finds no related posts for the current post, so the space under the content is not left empty. Choose the option on the **Output** tab under [**Show when no posts are found**](https://webberzone.com/support/knowledgebase/contextual-related-posts-output-settings/).

## Show recent posts in the free plugin

Select **Show recent posts of the same post type** to replace the empty result with the most recent published posts of the current post's type. The current post is left out.

- The list can contain up to **Number of posts to display** posts.
- The List tuning exclusions **Post/page IDs to exclude**, **Exclude Categories** and **Limit to the same author** apply. Password-protected and non-public posts are skipped.
- It uses your chosen style and the heading set in **Heading of posts**.
- The wrapper also gets the class `crp_fallback`, so you can style it differently.
- If no recent posts qualify, the output is blank.

The default is still **Blank output**, so existing sites do not change until you select the new option.

Fallback posts are not added when the list uses an offset or is shown on an archive page. If no related posts are found in those cases, the output is blank.

## Choose fallback posts in Pro

In Contextual Related Posts Pro the option is labeled **Show fallback posts**. The Pro settings below are added at the end of the **Output** tab. All of them except **Fill a short related posts list** stay hidden until the option is selected.

![Fallback settings in Contextual Related Posts Pro with Most recent selected, a limit of 0, blank post IDs and heading, and Post fallback source set to Use the default source.](https://webberzone.com/wp-content/uploads/2026/12/crp-pro-fallback-settings.webp)

### Fallback source *(Pro only)*

Chooses which posts to show. The default is **Most recent**.

| Source | Posts shown |
| --- | --- |
| Most recent | The newest published posts of the current post's type. |
| Random | Random posts of the current post's type. |
| Same taxonomy terms | Posts that share at least one term in a public taxonomy with the current post. Nothing is shown when the post has no terms. |
| Manual post IDs | The posts listed in **Fallback post IDs**, in that order. |
| Cornerstone posts | Only the posts listed in [**Cornerstone IDs**](https://webberzone.com/support/knowledgebase/cornerstone-posts-in-contextual-related-posts/), in that order. |

Manual and cornerstone sources use the post types from **Post types to include** when **Limit to the same post type** is off.

### Fallback limit *(Pro only)*

The maximum number of fallback posts. Leave it at `0` to use **Number of posts to display**.

### Fallback post IDs *(Pro only)*

A comma-separated list of post IDs for the **Manual post IDs** source.

### Fallback heading *(Pro only)*

An optional heading shown above fallback posts. Leave it blank to use **Heading of posts**. The `%postname%` placeholder works here as in the main heading.

### Post type fallback source *(Pro only)*

Each post type in **Post types to include**, except attachments, gets its own setting named after the type, such as **Post fallback source** or **Page fallback source**. Set it to **Use the default source** to follow **Fallback source**, or pick a different source for that post type. The choice depends on the type of the post being viewed.

### Fill a short related posts list *(Pro only)*

Off by default. This option is independent of **Show when no posts are found** and its fallback choice. It tops up a list only when at least one related post was found but the list has fewer posts than **Number of posts to display**. An empty list follows **Show when no posts are found** instead.

Random posts have no relevance score, so this option does nothing while **Minimum relevance (% of best match)** is above 0. It is also skipped on archives and for lists with an offset. Filled posts are not cached and do not use the fallback heading or the `crp_fallback` class.

## Caching

Fallback posts and posts added by **Fill a short related posts list** are never cached. They are chosen again on every request, and the HTML output cache is skipped for a list that contains them.

When post-list caching is enabled, an empty related posts result is cached so CRP does not repeat the search on every page view. That entry expires after one hour, or sooner when the cache time is shorter, so real matches replace the fallback when they appear. This holds even if the cache time is set to never expire. Change the one-hour lifetime with the `crp_fallback_cache_time` filter. A value of `0` stops the empty result from being cached.

Cache entries are also cleared as described in [Caching in Contextual Related Posts](https://webberzone.com/support/knowledgebase/caching-in-contextual-related-posts/).

## Developer hooks

The filters `crp_fallback_heading`, `crp_fallback_query_args`, `crp_fill_partial_results`, `crp_fill_random_posts` and `crp_fallback_cache_time` are described in [Fallback post filters](https://webberzone.com/support/knowledgebase/crp-fallback-filters/).
