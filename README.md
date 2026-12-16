# Contao: A/B Testing

This extension provides a page type that splits visitor traffic evenly between the selected variant pages. Returning visitors are shown the variant they have seen before.

This way A/B tests can be performed in Contao Open Source CMS.

## Requirements

- Contao 5.7 or newer
- PHP 8.3 or newer

The page type is a regular Contao page controller (`#[AsPage]`). It works with legacy layouts (`fe_page`) and with the Twig layouts introduced in Contao 5.7.

## Features

- Select two or more pages as variants of a test
- The variants are rendered under the URL of the A/B test page, so all variants share one URL – no redirect
- A cookie identifies returning visitors, name and lifetime are configurable
- The delivered variant can be reported to Matomo as a custom dimension

## Setup

1. Build the variants as regular pages. Recommended settings for each variant: hide it in the navigation and set its robots tag to `noindex,nofollow`, so the variant is not indexed under its own URL.
2. Create a page of type **A/B test**, pick the variants, choose a cookie name and a cookie lifetime in seconds (`0` = until the end of the browser session).
3. Optional: enter the ID of a Matomo custom dimension, see below.

### What the A/B test page controls

The URL belongs to the A/B test page. Therefore, when a variant is delivered through the test:

- the **robots tag** is taken from the A/B test page (default `index,follow`), not from the variant,
- the response is **never cached** in a shared cache (`Cache-Control: no-store, private`), because it differs per visitor,
- the content is **not added to the Contao search index**, because it changes from visitor to visitor,
- the A/B test page is listed in the **XML sitemap** (unless its robots tag contains `noindex`).

Everything else (title, description, layout, content) comes from the variant. Each variant renders through its own page controller, exactly as if it had been requested directly. Access protection of a variant is respected.

Unpublished variants are skipped. If no variant is published, the A/B test page answers with a 404.

## Tracking with Matomo

This extension does not provide analytics itself. To tell the variants apart in Matomo:

1. In Matomo, create a **custom dimension** (Administration → Websites → Custom Dimensions). Scope *visit* is recommended, so conversions can be compared per variant. Matomo shows the ID of the new dimension.
2. Enter this ID in the A/B test page (field *Matomo: custom dimension (ID)*).

The extension then adds this to the `<head>` of every delivered variant:

```js
_paq.push(['setCustomDimension', <ID>, '<title of the variant page>']);
```

It is placed before the Matomo tracking code, so the value is sent with `trackPageView`. If a Content Security Policy is active, the script gets the nonce automatically.

To track differently (another tool, another call), override the template `ab_testing/matomo_dimension.html.twig` in your project.

## How visitors are distributed

1. A visitor without a cookie gets the variant that follows the one delivered last (round robin). The delivered variant is stored in the cookie.
2. A visitor with a cookie gets the variant stored in it, as long as this variant is still part of the test and published. Returning visitors do not move the round robin forward.

## Notes on cookies and caching

- The cookie is set with `HttpOnly`, `SameSite=Lax` and `Secure` (on HTTPS).
- Contao's HTTP cache removes some cookies from requests before they reach the application. Do not pick a cookie name from Contao's deny list (e.g. names containing `modal` or starting with `_pk_`). If you use `COOKIE_ALLOW_LIST`, add the cookie name to it.
- Whether the cookie requires consent depends on your legal situation – it is not set by a consent tool.

## Upgrading from the Contao 4 version

- The page type `ab_testing` and its settings are kept, no data migration is needed. Run the database migration to add the new field.
- The content element *Matomo: Custom Variable* (`piwik_setCustomVariable`) was removed. Matomo has replaced custom variables with custom dimensions; the variant is now reported by the A/B test page itself. Existing elements of this type must be deleted.
- Check the robots tag of the A/B test page: it now applies to all variants delivered through the test.
