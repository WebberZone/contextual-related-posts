---
slug: crp-fallback-filters
title: "Fallback post filters"
products: [contextual-related-posts]
sections: ["03-crp-developer-docs"]
tags: [contextual-related-posts, fallback, filters]
status: publish
order: 0
toc: true
---

[toc]

[Contextual Related Posts](https://webberzone.com/plugins/contextual-related-posts/) 4.7.0 can show [fallback posts](https://webberzone.com/support/knowledgebase/fallback-posts-in-contextual-related-posts/) when a post has no related posts, and top up short lists. These filters change what is shown, how it is headed and how long the empty result is cached. All of them run in the free and Pro plugins. Contextual Related Posts Pro hooks the first three to read its own settings.

## Filters

### `crp_fallback_heading`

Filters the heading above a fallback list. It runs only for a list that was built from the **Show when no posts are found** fallback, and for widget titles on such a list.

| | |
|---|---|
| `$title` | `string`: the heading, normally **Heading of posts**. |
| `$args` | `array`: the display arguments. |

The `%postname%` placeholder is replaced after the filter runs. Pro returns its **Fallback heading** setting when it is not blank.

```php
add_filter(
	'crp_fallback_heading',
	function ( $title ) {
		return '<h3>Latest posts</h3>';
	}
);
```

### `crp_fallback_query_args`

Filters the `WP_Query` arguments used to find posts when the related posts list is empty and **Show when no posts are found** is set to the fallback option. It does not run for top-ups.

| | |
|---|---|
| `$args` | `array`: the query arguments. |
| `$source_post` | `WP_Post`: the post that has no related posts. |
| `$query_args` | `array`: the related posts query arguments. |

The defaults are published posts of the source post's type, newest first, limited to the number of posts still needed, with the source post and excluded posts removed. Return an empty array, or an array without `posts_per_page`, to show no fallback.

CRP applies its own limits after the filter: excluded post IDs are removed from `post__in`, **Limit to the same author** and **Exclude Categories** still apply, and password-protected or non-public posts are discarded.

```php
add_filter(
	'crp_fallback_query_args',
	function ( $args, $source_post ) {
		$args['category_name'] = 'news';
		return $args;
	},
	10,
	2
);
```

### `crp_fill_partial_results`

Whether to top up a nonempty list that has fewer related posts than the limit, using random posts. This is independent of **Show when no posts are found** and its fallback choice. An empty list follows that setting instead.

| | |
|---|---|
| `$enabled` | `bool`: whether to fill the list. Default `false`. |
| `$args` | `array`: the related posts query arguments. |
| `$source_post` | `WP_Post`: the post that the list is for. |

Pro returns `true` when **Fill a short related posts list** is on. The top-up is skipped on archives, for queries with an offset, and while **Minimum relevance (% of best match)** is above 0, because random posts have no score.

```php
add_filter( 'crp_fill_partial_results', '__return_true' );
```

### `crp_fill_random_posts`

Whether to fill a list with random posts when it is shorter than the limit. This filter has existed since 3.2.0 and applies to lists of any length, including an empty one.

| | |
|---|---|
| `$fill_random_posts` | `bool`: whether to fill. Default `false`. |
| `$posts` | `WP_Post[]`: the posts found so far. |
| `$query` | `WP_Query\|CRP_Query`: the query object. |

In 4.7.0 the random posts come from the same routine as the other fallbacks. They now respect post exclusions, **Limit to the same author**, **Limit to the same post type** and **Exclude Categories**, and they skip password-protected posts. Filling is disabled on archives and in queries with an offset, and it is skipped while the minimum relevance setting is above 0.

### `crp_fallback_cache_time`

Filters how long an empty related posts result is cached while fallback posts are shown. Real matches replace the fallback once the entry expires.

| | |
|---|---|
| `$empty_cache_time` | `int`: lifetime in seconds. Default `HOUR_IN_SECONDS`. |
| `$source_post` | `WP_Post`: the source post. |
| `$args` | `array`: the related posts query arguments. |

When the normal cache time is shorter than this value, the normal cache time is used. Return `0` to stop caching the empty result, so CRP checks for matches on every request.

```php
add_filter(
	'crp_fallback_cache_time',
	function () {
		return 15 * MINUTE_IN_SECONDS;
	}
);
```

## CSS class

A fallback list gets the class `crp_fallback` on the wrapper `div`, next to `crp_related`.

```css
.crp_related.crp_fallback {
	border-top: 1px solid #ddd;
}
```

## See also

- [Fallback posts in Contextual Related Posts](https://webberzone.com/support/knowledgebase/fallback-posts-in-contextual-related-posts/)
- [Cache invalidation filters](https://webberzone.com/support/knowledgebase/cache-invalidation-filters/)
