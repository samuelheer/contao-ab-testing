# Contao: A/B Testing

This extension brings A/B tests to Contao Open Source CMS, on two levels:

- **A/B test page** – a page type that splits visitors evenly between whole pages. Use it when the variants are different pages.
- **A/B test element** – a content element that delivers exactly one of its child elements. Use it when only a part of a page differs (a headline, an image, a call to action).

Both follow the same rules: new visitors are distributed evenly, returning visitors are shown the variant they have seen before.

## Requirements

- Contao 5.7 or newer
- PHP 8.3 or newer

The page type is a regular Contao page controller (`#[AsPage]`), the element a regular fragment controller (`#[AsContentElement]`) with nested elements. Both work with legacy layouts (`fe_page`) and with the Twig layouts introduced in Contao 5.7.

## Features

- All variants share one URL – no redirect
- A cookie identifies returning visitors, name and lifetime are configurable per test
- The delivered variant can be reported to Matomo as a custom dimension
- Several tests can run at the same time, also on the same page

## A/B test page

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

## A/B test element

1. Add a content element of type **A/B test** (category *Miscellaneous*) to an article and give it a title – the title is the name of the test. Choose a cookie name and a cookie lifetime.
2. Open the element's children and add one element per variant. The first child is variant A, the second variant B, and so on. Give a child a title to name the variant in the reports, otherwise its letter is used.
3. To vary several elements at once, use an *element group* as the variant and put the elements into it.

The element adds no markup of its own: the delivered variant sits in the page exactly as if it had been placed there directly.

### Reusing a test

The element itself is the test. Wherever it is rendered, a visitor gets the same variant:

- Create it as a **global element of a theme** (Themes → Content elements) to manage all tests in one place, and include it with the *element alias* content element, in a layout, or with `{{insert_content::ID}}`.
- Or include an element from an article elsewhere with the *element alias* content element.

### Running and ending a test

- A test runs as long as **two or more variants are published**. While it runs, the page is never cached in a shared cache and the variants are excluded from the Contao search index.
- To end a test, unpublish the losing variants. With one published variant the element behaves like a regular element: no cookie, no tracking, the page can be cached again.
- A variant keeps its letter when another variant is unpublished.

### What the element cannot do

It varies content elements, not the article around them. Settings of the article (its CSS classes, for example a background image set on the article) are the same for all variants. If the variants need different articles or layouts, use the A/B test page.

## Tracking with Matomo

This extension does not provide analytics itself. To tell the variants apart in Matomo:

1. In Matomo, create a **custom dimension** (Administration → Websites → Custom Dimensions). Scope *visit* is recommended, so conversions can be compared per variant. Matomo shows the ID of the new dimension.
2. Enter this ID in the A/B test page or the A/B test element (field *Matomo: custom dimension (ID)*).

The extension then adds this to the `<head>` of every delivered variant:

```js
_paq.push(['setCustomDimension', <ID>, '<value>']);
```

The value is the title of the variant page (A/B test page) or `<title of the element>: <variant>` (A/B test element, e.g. `Hero image: B`).

It is placed before the Matomo tracking code, so the value is sent with `trackPageView`. If a Content Security Policy is active, the script gets the nonce automatically.

A custom dimension holds one value. If several tests can be seen during one visit, give each test a custom dimension of its own – otherwise the test seen last overwrites the others.

To track differently (another tool, another call), override the template `ab_testing/matomo_dimension.html.twig` in your project.

## How visitors are distributed

1. A visitor without a cookie gets the variant that follows the one delivered last (round robin). The delivered variant is stored in the cookie.
2. A visitor with a cookie gets the variant stored in it, as long as this variant is still part of the test and published. Returning visitors do not move the round robin forward.

Every test counts on its own. Two tests on one page are distributed independently of each other.

## Notes on cookies and caching

- Every test needs a cookie name of its own; the back end rejects a name that another test already uses.
- The cookie is set with `HttpOnly`, `SameSite=Lax` and `Secure` (on HTTPS).
- Contao's HTTP cache removes some cookies from requests before they reach the application. Do not pick a cookie name from Contao's deny list (e.g. names containing `modal` or starting with `_pk_`). If you use `COOKIE_ALLOW_LIST`, add the cookie name to it.
- Whether the cookie requires consent depends on your legal situation – it is not set by a consent tool.

## Upgrading from the Contao 4 version

- The page type `ab_testing` and its settings are kept, no data migration is needed. Run the database migration to add the new fields.
- The content element *Matomo: Custom Variable* (`piwik_setCustomVariable`) was removed. Matomo has replaced custom variables with custom dimensions; the variant is now reported by the A/B test page itself. Existing elements of this type must be deleted.
- Check the robots tag of the A/B test page: it now applies to all variants delivered through the test.
