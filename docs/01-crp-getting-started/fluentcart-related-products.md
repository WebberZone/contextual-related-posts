---
slug: fluentcart-related-products
title: "Related Products for FluentCart"
products: ["contextual-related-posts"]
sections: ["01-crp-getting-started"]
tags: ["contextual-related-posts", "fluentcart", "related products"]
status: publish
order: 0
---

[Contextual Related Posts Pro](https://webberzone.com/plugins/contextual-related-posts/pro/) can rank FluentCart's existing related products and add separate recommendations to the cart and checkout. These features are available from 4.6.0 and require FluentCart to be active.

## Rank FluentCart's related products

Under **Features**, keep **FluentCart integration** enabled. In the **FluentCart** tab, **Use CRP for related products** is on by default. FluentCart still decides where its related products section appears, how many products it lists and how they look. The integration covers the product page, Related Products block, shortcode and product modal.

- **Same category or brand only** is on by default. It restricts CRP matches to products that share a category or brand. The Related Products block's own category and brand settings still apply.
- **Exclude out of stock products** is off by default. Enable it to exclude products FluentCart marks as out of stock.

If CRP finds no matches, FluentCart uses its own matching rules for that section. To use FluentCart's matching on every product, turn off **Use CRP for related products**.

## Add cart and checkout recommendations

Turn on **Enable cart related products** in the **FluentCart** tab. This setting is off by default and works independently of **Use CRP for related products**. It works with FluentCart cart and checkout blocks and shortcodes, with or without ECSI.

CRP uses the eligible cart item with the highest unit price as the source and excludes products already in the cart. Recommendations refresh when the cart changes. Candidates must be published and in stock, with an active, in-stock, one-time payment variation. Variations with stock management enabled must have stock available.

- **Number of cart related products** defaults to 4 and accepts 1 to 12.
- **Cart target amount** defaults to zero, which shows ordinary recommendations. Set a positive target in your store currency to suggest physical products while the discounted item subtotal is below the target and the cart contains at least one physical item.
- **Price upper bound (%)** defaults to 20 and accepts 0 to 200. With a $20 gap and the default percentage, the two price bands are $20 to $24 and $10 to $12.

With a positive target, the recommendation section disappears once the discounted item subtotal reaches the target. The target does not change shipping charges or create a free shipping rule.
