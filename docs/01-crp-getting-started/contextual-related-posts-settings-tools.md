---
slug: contextual-related-posts-settings-tools
title: "Contextual Related Posts Settings: Tools"
products: [contextual-related-posts]
sections: ["01-crp-getting-started"]
tags: [contextual-related-posts, tools-page]
status: publish
order: 0
toc: true
---

[toc]

The Tools page in [Contextual Related Posts](https://webberzone.com/plugins/contextual-related-posts/) provides a set of utilities to help you manage, troubleshoot, and optimize the plugin’s performance and data. You can access this via **Tools > Related Posts Tools** in your WordPress admin area.

Below is a summary of each tool available, including Pro features.

## Status

The Status section summarizes the current plugin and database state without changing anything. It shows the plugin and database schema versions, database server, **Persistent object cache**, WordPress posts table size and storage engine, FULLTEXT index status, cache state, and post meta migration status.

**Persistent object cache** shows **Active** when WordPress is using an external object cache such as Redis or Memcached, and **Not active** otherwise. Neither value is an error.

Each FULLTEXT index shows **Installed** or **Not Installed**. An index created under a legacy name from an earlier version shows **Installed via legacy alias** and counts as present. Below the indexes, a note lists any legacy index aliases still on the posts table, or says that none were found.

If a FULLTEXT index is missing, the report links to **Recreate FULLTEXT index**. When post meta still needs migration, it links to the migration tool. Contextual Related Posts Pro also adds custom-table status, including whether the tables and indexes exist, the number of indexed posts, and any pending synchronization work.

On multisite, the Network Admin Tools page shows network-wide plugin and database details. Open a site's Tools page for table, cache, and migration details specific to that site.

### Copyable support report

Under the status table, **Copyable support report** repeats the same rows as plain text in a read-only box. Copy it into a support request instead of taking screenshots. It lists each row's label and value, and leaves out the links to the repair tools.

## Clear cache

Use this tool to clear the Contextual Related Posts cache. This is helpful if you want to refresh the related posts cache across your site immediately.

> [!WARNING]
> ⚠️ Clearing the cache might take a while if you have a large number of posts.

From 4.6.0, confirm **Clear cache** in the dialog before the tool runs. The result dialog reports the number of keys cleared, including zero, or displays the database error.

### Reindex diagnostics *(Pro only)*

From 4.6.0, **Related Posts Tools** shows up to 25 recorded indexing failures, including writes by Contextual Related Posts to an index shared with Better Search. Fix the underlying problem, then run a standard reindex or save an affected post to retry. Reload Tools to check which failures remain. The Tools page also displays the last recorded WP-Cron or WP-CLI reindex result.

## Command palette

From 4.6.0, on WordPress 6.9 or later, you can run these tasks from the WordPress command palette:

- **Output settings**: opens the **Output** tab of the settings page. Available to administrators.
- **Clear site-wide related posts cache**: clears the cache after you confirm. Available to administrators.
- **Clear related posts cache for this post**: appears on a post's edit screen for users who can edit that post.

## Recreate FULLTEXT index

Recreate the FULLTEXT index that Contextual Related Posts uses to find relevant related posts. This is useful if you suspect the index is corrupted or not performing optimally, or after a significant content update.

- Click the **Recreate Index** button to start the process.
- If the button fails, you can manually run the provided SQL queries in phpMyAdmin or Adminer.
- This process might take a long time on large sites.

> [!CAUTION]
> ⚠️ Always back up your database before running manual queries.

## Export/Import settings

Allows you to export the plugin settings as a `.json` file for backup or migration purposes, and import settings from another site.

- **Export:** Download your current settings for safekeeping or to migrate to another site.
- **Import:** Upload a previously exported settings file to restore or migrate your configuration.

## Migration Status

[Contextual Related Posts v4.2](https://webberzone.com/announcements/contextual-related-posts-v4-2-0/) changed how metadata was stored. Per‑post settings are no longer stored in a single `crp_post_meta` array. Each setting now lives in its own `_crp_*` meta key. This button allows you to migrate meta keys to the new format.

## Custom Tables *(Pro only)*

Use this tool to reindex all posts in the custom tables. This is especially useful if you have just enabled the custom tables feature or suspect the tables are out of sync.

- On multisite installations, you can select specific sites to reindex.
- The tool displays the current status, including the number of entries in the content table, the number of published posts, and the index percentage.
- When Better Search Pro is not installed, **Force complete reindex** clears the indexed rows before rebuilding. It does not delete WordPress posts. When Better Search Pro is installed, use a normal reindex to preserve the shared table.
- Progress is shown with a status bar and percentage.

### Shared ECSI indexing configuration *(Pro only)*

When Contextual Related Posts Pro and Better Search Pro both enable ECSI on a site, this panel appears here and in **Better Search → Tools**. Both panels control the same site-specific choice. Review the configured fields and any mismatch warning, stop any running reindex, and choose which plugin supplies indexed content. Click **Save shared indexing configuration**, then run a normal reindex. Saving does not reindex existing rows. Indexed custom-field text can affect matches in either plugin; the field lists are not automatically combined.

On multisite, make the choice on each site’s Tools page. Network Admin provides guidance and a network reindex uses each site’s selection. For the default behavior and upgrade guidance, see [Efficient Content Storage and Indexing](https://webberzone.com/support/knowledgebase/efficient-content-storage-and-indexing/).

### Clean Up Orphaned Records *(Pro only)*

Removes orphaned records from the custom tables. Orphaned records are entries that no longer correspond to existing posts, which can occur after bulk deletions or migrations.

- Click the **Clean Up Orphaned Records** button to run the cleanup.
- On multisite, you can target specific sites.

## Recreate Custom Table FULLTEXT Indexes *(Pro only)*

Manually drop and recreate the FULLTEXT indexes on the custom tables. This is useful if you suspect the indexes are corrupted or not performing optimally.

- Click **Recreate FULLTEXT Indexes** to start the process.
- If the button fails, manual SQL queries are provided for use in phpMyAdmin or Adminer.

> [!CAUTION]
> ⚠️ Always back up your database before running manual queries.

## Recreate Custom Tables *(Pro only)*

When Better Search Pro is not installed, this drops and recreates the custom table structure. All indexed data is permanently lost; run the reindex tool afterwards to repopulate the table. The destructive operation is blocked while Better Search Pro is installed, including through WP-CLI.

- Click **Recreate Custom Tables** and confirm the prompt to proceed.
- If the button fails, manual SQL queries are provided for use in phpMyAdmin or Adminer.
- You can also run this via WP-CLI: `wp crp tables recreate --force`

> [!CAUTION]
> ⚠️ Always back up your database before proceeding.

## Convert Custom Table to InnoDB *(Pro only)*

Converts the custom table storage engine to InnoDB and automatically regenerates the FULLTEXT indexes after conversion. This is recommended if the table is using MyISAM, which offers no crash recovery or row-level locking.

- The tool displays the current storage engine before you act.
- Click **Convert to InnoDB & Regenerate Indexes** and confirm the prompt to proceed.
- This operation may take some time on large tables.
