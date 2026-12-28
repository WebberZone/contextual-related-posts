---
slug: caching-in-contextual-related-posts
title: "Caching in Contextual Related Posts"
products: [contextual-related-posts]
sections: ["01-crp-getting-started"]
tags: [cache, contextual-related-posts]
status: publish
order: 0
toc: true
---

[toc]

To improve the performance of your WordPress site, the [Contextual Related Posts](https://webberzone.com/plugins/contextual-related-posts/) plugin offers two inbuilt caching options: **Cache Posts only** and **Cache HTML output**. This guide will walk you through enabling and configuring these settings.

## Why Enable Caching?

Caching helps reduce the load on your database and speeds up the delivery of related posts to your users. By enabling caching, you ensure that your website runs efficiently, even under heavy traffic.

- **Cache Posts only** allows you to cache the output of the main related posts query which subsequently reduces future page loads.
- **Cache HTML output** is more aggressive as it caches the HTML generated for the related posts and thereby reduces all the queries needed to look up the posts, thumbnails, etc.

## Enabling/disabling caching

Both settings are enabled by default to optimize the related posts out-of-the-box. You can toggle the settings by navigating to **Settings** > **Related Posts** and the [**Performance** tab](https://webberzone.com/support/knowledgebase/contextual-related-posts-performance-settings/).

The **Cache HTML output** setting will supersede **Cache Posts only** and is recommended particularly on busy sites. This setting will not work with the [Related Posts Query Loop Block](https://webberzone.com/support/knowledgebase/contextual-related-posts-blocks/#contextual-related-posts-query-loop-block) and so it is recommended that you keep **Cache Posts only** enabled.

## What is never served from the HTML cache

The HTML cache is shared by every visitor to a post in the same language, so output that is not the same for everyone is skipped. Since v4.5.0, the cache key includes the current language through `Language_Handler::get_cache_language()`, so cached posts and HTML are never shared across languages. Contextual Related Posts bypasses the HTML cache when:

- The visitor is logged in
- The post is password-protected, or the visitor holds a password cookie for any post

These requests still generate related posts; they are built fresh and are not written to or read from the shared cache. **Cache Posts only** is unaffected, because it caches post IDs rather than rendered markup.

## Fallback posts and the cache

CRP selects [fallback posts](https://webberzone.com/support/knowledgebase/fallback-posts-in-contextual-related-posts/) on each request. It skips the HTML cache for lists that include fallback posts or random posts added to a short list.

With **Cache posts only** enabled, CRP can reuse an empty result while it shows fallback posts. The empty result expires after one hour, even if the normal cache never expires. A shorter cache duration takes precedence. Developers can change the lifetime with the `crp_fallback_cache_time` filter, described in [Fallback post filters](https://webberzone.com/support/knowledgebase/crp-fallback-filters/).

## Clearing the cache

Contextual Related Posts caches all related posts for one week by default.

You can manually clear the plugin cache by visiting the [Tools page](https://webberzone.com/support/knowledgebase/contextual-related-posts-settings-tools/) and using the **Clear Cache** button. Contextual Related Posts Pro users also have a dedicated **Clear cache** button in the Settings page at the bottom.

The cache of a post is also cleared when it is edited. This is to ensure that the related posts are generated using the latest content.

From 4.7.2, when you delete, trash or unpublish a post, CRP also clears the cached lists that show it. It finds those lists through **Cache posts only**, so a list cached only as HTML stays until it expires. See [Cache invalidation filters](https://webberzone.com/support/knowledgebase/cache-invalidation-filters/).

The entire cache is cleared when you save settings that affect ranking (the relevance weights, the minimum relevance threshold, and the recency boost) or when you reset the settings to their defaults. Cached lists are keyed on the query rather than the settings, so without this the old ranking would be served until each entry expired.

You can also enable the **Clear cache when a post is trashed or restored** option in the [**Performance** tab](https://webberzone.com/support/knowledgebase/contextual-related-posts-performance-settings/) to automatically clear the entire cache whenever a post is moved to Trash or restored from Trash. This option is disabled by default.

## Changing the caching duration

The duration of the cache is one week by default. Contextual Related Posts Pro users can change it with the **Cache Time** setting on the [**Performance** tab](https://webberzone.com/support/knowledgebase/contextual-related-posts-performance-settings/), which offers presets from no expiry up to one year.

Without the Pro setting, the duration is controlled by the constant `CRP_CACHE_TIME`, which is set to one week by default. The easiest way to modify this constant is by setting it to a different period in your **wp-config.php**. e.g. the below will set it to a week using the inbuilt WordPress constant.

```php
define( 'CRP_CACHE_TIME', WEEK_IN_SECONDS );
```

Developers can adjust the lifetime per query with the `crp_cache_time` filter, which runs before every cache entry is written and receives the post ID and query arguments. When the recency boost is active, Pro caps the lifetime so cached ordering cannot go stale as the reference date moves.
