---
slug: installing-contextual-related-posts
title: "Installing and Using Contextual Related Posts"
products: [contextual-related-posts]
sections: ["01-crp-getting-started"]
tags: [contextual-related-posts, installation]
status: publish
order: 0
featured_image: "https://webberzone.com/wp-content/uploads/2015/12/Installing-CRP.png"
toc: true
---

[toc]

[Contextual Related Posts](https://wordpress.org/plugins/contextual-related-posts/) core plugin is hosted on WordPress.org. This makes installing it on your site extremely easy and just like any other plugin.

## WordPress install (The easy way)

1. Navigate to “Plugins” within your WordPress Admin Area
2. Click “Add new” and in the search box enter “Contextual Related Posts”
3. Find the plugin in the list (usually the first result) and click “Install Now”
4. Activate or Network activate the Plugin in WP-Admin under the Plugins screen

![Installing Contextual Related Posts](https://webberzone.com/wp-content/uploads/2015/07/Installing-CRP.png)

## Manual install

1. Download the plugin
2. Extract the contents of contextual-related-posts.zip to wp-content/plugins/ folder. You should get a folder called contextual-related-posts.
3. Activate or Network activate the Plugin in WP-Admin under the Plugins screen

## Installing via WP CLI

If you’re using [WP CLI](http://wp-cli.org/), you can install and activate this plugin by running:

`wp plugin install contextual-related-posts --activate`

This plugin can also be network activated using:

`wp plugin install contextual-related-posts --activate-network`

## Configure Contextual Related Posts

Open the Setup Wizard when prompted after activation, or click **Start Settings Wizard** on the plugin's settings page to run it again.

1. In **Choose Where Related Posts Appear**, select the locations where related posts should appear automatically. Exclude the post types or terms where you do not want a list displayed. Leave all automatic locations unchecked to place related posts using a block, shortcode, or widget.
2. In **Choose Eligible Related Content**, select the post types that may appear in the related posts list. You can include pages in the list, for example, even if you excluded pages from displaying their own related posts. Exclude particular terms or limit the results to the same post type if needed.
3. In **Choose the Related Posts Style**, choose the layout, heading, number of items, and compatible display options. Rounded thumbnail styles hide author, date, and excerpts; Text only disables thumbnails.
4. If using Contextual Related Posts Pro, you can choose the optional ECSI custom index, then start indexing or continue and index later from Tools. Links to the WooCommerce and FluentCart settings are available at completion when those integrations are installed.
5. Finish setup. Visit a post where automatic display is enabled, or open a post to insert the Related Posts block or `[crp]` shortcode if using manual placement.

You can skip the wizard and configure related posts later from Settings. Advanced relevance, recency, indexing, and store-specific options remain in the settings screens.

## Using Contextual Related Posts

Contextual Related Posts can be used in these ways to display the related posts:

1. **Automatically**: This is the default option. You can enable/disable this using the setting *Automatically add related posts to* in [General Settings](https://webberzone.com/support/knowledgebase/contextual-related-posts-general-settings/).
2. **Blocks:** Contextual Related Posts includes blocks that allow you to insert the related posts in the Block and Site Editors. [Read more details of the blocks](https://webberzone.com/support/knowledgebase/contextual-related-posts-blocks/).
3. **Widget**: Drag and drop “Related Posts [CRP]” widget into your theme’s sidebar and configure it.
4. **Shortcode**: `[[crp]]`, so you can embed it inside a post or a page. [View details on the shortcode](https://webberzone.com/support/knowledgebase/contextual-related-posts-shortcode/).
5. **Template tags**: Use `echo_crp()` to display the related posts anywhere on your theme.
6. **CRP_Query**: You can use this for a more advanced implementation. [Read more details on CRP_Query](https://webberzone.com/support/knowledgebase/crp-query/).
