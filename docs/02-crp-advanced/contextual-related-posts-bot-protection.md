---
slug: contextual-related-posts-bot-protection
title: "Bot protection in Contextual Related Posts"
products: [contextual-related-posts]
sections: ["02-crp-advanced"]
tags: [bots, contextual-related-posts, performance, pro]
status: publish
order: 0
toc: true
---

[toc]

Bot protection in [Contextual Related Posts Pro](https://webberzone.com/plugins/contextual-related-posts/pro/) 4.2.0 and later skips related posts for known bots and crawlers, which saves database queries on requests from automated traffic.

## Enable bot protection *(Pro only)*

Turn on **Enable bot protection** on the [General settings tab](https://webberzone.com/support/knowledgebase/contextual-related-posts-general-settings/). It is off by default.

The **Bot protection module** toggle on the [Features settings tab](https://webberzone.com/support/knowledgebase/contextual-related-posts-features-settings/) must also be on. It is on by default.

## What it affects

When a request comes from a detected bot, CRP outputs nothing for related posts added automatically or by the shortcode, widget, Related Posts block, template tags, and lazy loading. It also skips the archive lists.

It does not affect the Query Loop block, the Related Posts Advanced block, WooCommerce or FluentCart product recommendations, or your own `CRP_Query` calls.

If a page cache stores the copy of a page that a bot requested, later visitors can receive that copy without related posts.

## How bots are detected

CRP compares the request's user agent with a list of signatures, ignoring case. A user agent that contains any signature counts as a bot. The list includes search engine crawlers such as `googlebot` and `bingbot`, SEO tools such as `ahrefs` and `semrushbot`, and HTTP clients such as `curl` and `wget`. A request with no user agent does not count as a bot.

The list also includes some strings used by browsers and apps that people use, such as `ucbrowser`, `mqqbrowser` and `micromessenger` (WeChat). Remove them with the filter below if your visitors use these.

## Developer filters

### `crp_bot_protection_signatures`

Filters the signature list. It receives the array of signatures and the current user agent.

```php
add_filter(
	'crp_bot_protection_signatures',
	function ( $signatures ) {
		$signatures   = array_diff( $signatures, array( 'micromessenger' ) );
		$signatures[] = 'mycustombot';
		return $signatures;
	}
);
```

### `crp_is_bot_request`

Filters the detection result. It receives a boolean, `true` when a signature matched, and the user agent. It does not run when the user agent or the signature list is empty.

```php
add_filter(
	'crp_is_bot_request',
	function ( $is_bot, $user_agent ) {
		if ( false !== stripos( $user_agent, 'googlebot' ) ) {
			return false; // Show related posts to Googlebot.
		}
		return $is_bot;
	},
	10,
	2
);
```

To let search engines follow your related post links, allow their crawlers as in this example.
