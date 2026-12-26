---
slug: efficient-content-storage-and-indexing
title: "Efficient Content Storage and Indexing (ECSI) in Contextual Related Posts Pro and Better Search Pro"
products: [contextual-related-posts]
sections: ["02-bs-advanced", "02-crp-advanced"]
tags: [contextual-related-posts, pro, related-posts, settings]
status: publish
order: 0
toc: true
featured_image: "https://webberzone.com/wp-content/uploads/2025/04/Efficient-Content-Storage-and-Indexing-ECSI.webp"
---

[toc]

**Efficient Content Storage & Indexing (ECSI)** is an advanced data storage system for [Contextual Related Posts Pro](https://webberzone.com/plugins/contextual-related-posts/pro/) and [Better Search Pro](https://webberzone.com/plugins/better-search/pro/), significantly improving the quality of related posts and search results with enhanced performance. The post content is stored in custom database tables optimized for search and retrieval. This feature was first introduced in [Contextual Related Posts Pro v4](https://webberzone.com/announcements/contextual-related-posts-v4-0-0/) and Better Search Pro v4.2.

By creating custom database tables with intelligent indexing, ECSI delivers better performance without requiring technical expertise. WordPress multisite users will particularly benefit as queries are simpler and faster.

## Overview

ECSI moves processed post content into dedicated, optimized tables, rather than using WordPress’s native post tables. This approach:

- Post content is pre-processed for shortcodes and blocks, eliminating the superfluous markup created by WordPress when saving post content.
- Custom FULLTEXT indices to improve contextual matching.
- Provides better support for multisite WordPress installations.
- Advanced related posts storage and tracking (coming soon in a future version of CRP Pro)

> [!NOTE]
> ⓘ Efficient Content Storage and Indexing is only available in Contextual Related Posts Pro and Better Search Pro.

## Benefits of ECSI

1. **Faster Queries**
    - Pre-processed content eliminates runtime processing
    - Optimized table structure for related posts/search queries
    - Efficient FULLTEXT indices for content searching
2. **Better Resource Usage**
    - Reduced database load
    - Optimized storage format
    - Efficient taxonomy relationship handling
3. **Scalability**
    - Handles large post volumes efficiently
    - Optimized for multisite installations
    - Batch processing for large indexing operations

## How ECSI works behind the scenes

When you enable ECSI, the plugin creates a custom table to store processed content. Its name uses your WordPress database prefix, for example `wp_wz_posts`. The table includes:

- **Multisite Support:** Optimized for sites with multiple networks.
- **FULLTEXT Indices:** Speed up title, content, and excerpt searches.
- **JSON Columns:** Store taxonomy terms and relationships in a flexible format.
- **Generated Columns:** Pre-compute values to boost query performance.
- **UTC publish dates:** Store `post_date_gmt` for Pro recency weighting.

Contextual Related Posts Pro and Better Search Pro use the same tables, eliminating any duplication if you’re running both plugins.

When you save a post, ECSI processes it in several steps:

- Renders blocks and shortcodes
- Strips HTML tags and Gutenberg comments
- Optimizes content length (max 50,000 characters)
- Extracts and stores taxonomy relationships
- Maintains primary term information
- Stores processed data in the custom table

This approach eliminates processing time during content retrieval, resulting in faster queries and reduced server load. ECSI queries fully support caching; just remember to enable caching on the settings page.

| Feature | Free Version | Pro Version (with ECSI) |
| --- | --- | --- |
| Storage | Uses WordPress's native `wp_posts` table | Uses optimized custom tables |
| Indexing | MySQL FULLTEXT indices on raw post data | MySQL FULLTEXT indices on pre-processed and indexed content |
| Query Performance | Processes content during each query | Faster processing from pre-stored content |
| Taxonomy Integration | Fetched and processed on each load | Efficient taxonomy integration |
| Performance | Basic | Better performance on large sites |
| Multisite Support | Not optimized for multisite | Multisite-aware optimization |
| Content Sync | None | Automatic content synchronization |

## Enabling ECSI

### Prerequisites

- Contextual Related Posts Pro and/or Better Search Pro activated
- Super Admin for Multisite or Administrator access to your WordPress site

### Enable for a single site

1. Go to **Settings → Related Posts** or **Better Search → Settings**
2. Click the **Performance** tab
3. Toggle **Use Custom Tables** to ON
4. Save changes
5. Go to **Tools → Related Posts Tools** or **Better Search → Tools**
6. If the other Pro plugin is not installed, you can optionally select **Force complete reindex** to clear indexed rows before rebuilding. This does not delete WordPress posts. If the other Pro plugin is installed, use a normal reindex; clearing the shared table is blocked.
7. Click **Reindex Custom Tables**
8. Wait for the process to complete

### Enable on a multisite network

1. In Network Admin, go to **Contextual Related Posts → Settings** or **Better Search → Settings**
2. In the **Efficient Content Storage and Indexing (ECSI)** box, click **Enable on All Sites**. The change applies immediately.
3. Go to **Network Admin → Contextual Related Posts → Tools** or **Network Admin → Better Search → Tools**
4. Select specific sites or leave all unchecked to process the entire network
5. Click **Reindex Custom Tables**

> [!NOTE]
> ⓘ The reindexing process runs in batches of 25 posts. For large sites, this may take several minutes.

## Sharing the index between both Pro plugins

From Better Search Pro 4.7.1 and Contextual Related Posts Pro 4.7.2, when both plugins enable ECSI on the same site, their Tools pages show the same **Shared ECSI indexing configuration**. Open **Better Search → Tools → Reindex Custom Tables** or **Tools → Related Posts Tools → Custom Tables** to choose which plugin supplies the indexed content.

The panel shows each plugin's configured meta keys and warns if its saved fields, product attribute settings, or taxonomy weights differ. Integrations can also change fields for individual posts. Indexed custom-field text can affect matches in either plugin, so review the fields before choosing. The plugins do not automatically combine their configured fields.

Stop any reindex in progress, select a plugin, and click **Save shared indexing configuration**. Then run a normal reindex for that site. Saving the choice does not start a reindex; existing rows keep their previous indexed text until rewritten. If custom code limits indexed post types, align those limits before rebuilding. The selected plugin supplies indexed content, excerpts, and stored taxonomy scores. Each plugin keeps its own query and ranking settings.

Until a choice is saved, automatic indexing uses Contextual Related Posts when both indexers are enabled. A manual rebuild from either plugin can replace indexed content with that plugin's configuration. If one plugin stops indexing, the other uses its own configuration. The saved choice applies again when both are enabled.

On multisite, choose a configuration separately on each site's Tools page. The Network Admin Tools page provides guidance, and a network reindex uses each site's choice. When upgrading the plugins at different times, update both before relying on the shared selector. Older Contextual Related Posts versions can perform duplicate indexing writes until updated.

## Content Synchronization

### Automatic Updates

ECSI keeps the custom tables consistent with your content through:

1. Real-time synchronization when a post is saved
2. Synchronization when taxonomy terms are added, changed, or removed outside a post save
3. Synchronization when an indexed meta key or a primary-term meta key changes
4. Synchronization of `post_date_gmt` when a post is saved
5. Automatic removal of deleted posts
6. Handling of post status changes
7. Skipping revisions and autosaves
8. Multisite synchronization

Changes made outside the post editor are picked up as well. Quick Edit, bulk term changes, REST API updates, and the primary-term keys written by Yoast SEO, Rank Math, and SEOPress all queue a resync of the affected post.

Meta changes queue a resync when the key is configured for the active indexing profile, or is a supported keyword or primary-term key. In Contextual Related Posts Pro that is the **Meta keys to index** setting on the Performance tab, extendable with the `crp_index_meta_keys` filter. Better Search Pro has no equivalent setting on its settings page; list the keys you want indexed with the `bsearch_index_meta_keys` filter instead.

### Term renames and large terms

Renaming a term or changing its slug changes the stored taxonomy data for every post assigned to it. Rather than rewriting all of them in the request that saved the term, the plugin schedules a background job and works through the posts in batches of 100, rescheduling itself until the term is fully refreshed.

| Plugin | Scheduled action |
| --- | --- |
| Contextual Related Posts Pro | `crp_refresh_term_posts` |
| Better Search Pro | `bsearch_refresh_term_posts` |

This keeps the term save fast on sites where one category holds thousands of posts. The job runs through WP-Cron, so the refresh completes only as quickly as cron runs on your site. If you have disabled WP-Cron, schedule a real cron job that calls `wp-cron.php`, or run a normal reindex from the Tools page.

### Batch Processing

For bulk operations:

- Processes posts in batches of 25
- Shows progress indicators
- Allows stopping and resuming
- Marks tables as ready at 80% completion
- Handles network-wide operations

## Compatibility

ECSI is compatible with:

- WordPress multisite networks
- Custom post types (if enabled in Contextual Related Posts and/or Better Search settings)
- Most caching plugins
- Popular WordPress themes and plugins

## Frequently Asked Questions

### How long does reindexing take?

Reindexing processes posts in batches of 25. A site with:

- 500 posts: about 2-3 minutes
- 5,000 posts: about 15-20 minutes
- 50,000+ posts: may take several hours

This will depend on the server resources on which your site is hosted. The process can run in the background using WordPress’ cron, which is particularly useful if you have a large number of posts.

### Will enabling ECSI affect my existing related posts?

Existing related posts will be updated once the cache is invalidated and served from the custom table. You can manually clear the cache to speed up this process.

### What happens if I disable ECSI later?

The plugin will revert to using standard WordPress tables. Custom tables remain in your database until manually removed.

### Do I need to reindex after adding new content?

No. New and updated content is automatically processed and added to the custom tables.

## Troubleshooting

| Issue | Possible Causes | Solutions |
| --- | --- | --- |
| Empty or missing related posts | Reindexing not completed; Custom tables are not enabled properly | Check if custom tables are enabled; Run a normal reindex; Verify that the `wp_wz_posts` table exists and contains data |
| Synchronization issues | WordPress cron is not running; Post hooks are not firing correctly | Check WordPress cron status; Review error logs; Try a normal reindex |
| Performance issues | Database server load; Large tables; Insufficient server resources | Monitor database server load; Optimize the database if performance drops; Consider database server upgrades if necessary |
| Renamed term not reflected in results | The background term-refresh job has not run yet; WP-Cron is disabled | Wait for WP-Cron to process `crp_refresh_term_posts` / `bsearch_refresh_term_posts`; if WP-Cron is disabled, schedule a real cron job for `wp-cron.php` or run a normal reindex |
| Admin notice: "Some FULLTEXT indexes are missing" | Custom tables are enabled but one or more FULLTEXT indexes were not created or were dropped | Go to **Tools → Related Posts Tools** and click **Recreate FULLTEXT Indexes**; alternatively run `wp crp tables indexes recreate` |
| Admin notice: "Custom tables require MySQL 5.7.8+ or MariaDB 10.2.7+" | Database server version is too old to support the JSON columns ECSI requires | Upgrade your database server, or disable **Use Custom Tables** in the Performance settings and use standard FULLTEXT search instead |

## Best practices

### For optimal performance

- Enable ECSI before adding large amounts of content
- Reindex during off-peak hours
- Regularly monitor database performance
- Use a good-quality hosting provider

### For multisite networks

- Consider storage requirements before enabling network-wide
- Monitor performance on individual sites
- Use network-wide reindexing for consistency
