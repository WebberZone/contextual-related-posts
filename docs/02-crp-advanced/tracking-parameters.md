---
slug: tracking-parameters
title: "Tracking parameters for related post links"
products: [contextual-related-posts]
sections: ["02-crp-advanced"]
tags: [analytics, contextual-related-posts, pro, utm]
status: publish
order: 0
toc: true
---

[toc]

[Contextual Related Posts Pro](https://webberzone.com/plugins/contextual-related-posts/pro/) can add UTM parameters to related post links, so you can measure clicks on them in Google Analytics or another tool that reads UTM parameters.

## Add tracking parameters to URLs *(Pro only)*

Turn on this setting on the [Output tab](https://webberzone.com/support/knowledgebase/contextual-related-posts-output-settings/). It is off by default.

## Parameters added

| Parameter | Value |
| --- | --- |
| `utm_source` | `contextual-related-posts` |
| `utm_medium` | `related-posts` |
| `utm_campaign` | `crp-plugin` |
| `utm_content` | The ID of the post being viewed and the ID of the linked post, such as `12-to-34`. |

## Which links are tagged

CRP tags the links in the lists it renders itself: those added automatically or by the shortcode, widget, Related Posts block, and template tags. It does not tag links in archive lists, the Query Loop block, the Related Posts Advanced block, or WooCommerce and FluentCart product recommendations.

Cached HTML keeps the links it was built with, so [clear the cache](https://webberzone.com/support/knowledgebase/contextual-related-posts-settings-tools/) after you add or change either filter below.

Google Analytics treats a visit to a URL with UTM parameters as a new traffic source. Consider this before you use them for links within your own site.

## Developer filters

### `crp_tracking_utm_parameters`

Filters the parameters before CRP adds them to the URL.

```php
add_filter(
	'crp_tracking_utm_parameters',
	function ( $utm_params, $original_url, $result, $source_post, $args ) {
		$utm_params['utm_campaign'] = 'related-' . $source_post->post_type;
		return $utm_params;
	},
	10,
	5
);
```

### `crp_tracking_url`

Filters the final URL.

```php
add_filter(
	'crp_tracking_url',
	function ( $url, $original_url, $result, $source_post, $args ) {
		return 'page' === $result->post_type ? $original_url : $url;
	},
	10,
	5
);
```
