# e9li SEO

Lightweight SEO for Kirby 5 and Kirby 6: an SEO tab for pages and the site, meta tags, Open Graph,
Twitter Card, canonical and hreflang links, JSON-LD (Organization/WebSite), `robots.txt`
and `sitemap.xml`. No Panel preview, no AI — just the fields and the output.

## Installation

Requires Kirby 5.2+ or Kirby 6.0+, and PHP 8.2–8.6.

```bash
composer require e9li/kirby-seo
```

Or copy the folder to `site/plugins/seo`.

## Usage

Add the tabs to your blueprints:

```yaml
# site/blueprints/site.yml
tabs:
    seo: seo/site

# site/blueprints/pages/default.yml (or a shared layout)
tabs:
    seo: seo/page
```

Render the tags in your templates:

```php
<?php snippet('seo/head') ?>   <!-- inside <head> -->
<?php snippet('seo/schemas') ?> <!-- JSON-LD, anywhere -->
```

In templates you can also use the page method: `$page->meta()->title()`,
`$page->meta()->ogImageUrl()`, `$page->meta()->robots()` …
(see `src/Meta.php`).

## Virtual pages

`Meta::for($page, $overrides)`, `$page->meta($overrides)` and the `seo/head`
snippet accept an optional array for pages that are not content pages (a shop
product, a vehicle, a shared news URL). A value is used only when it is a
non-empty string. An empty string falls through to the fields and templates.

| Key | Used as |
| --- | --- |
| `title` | `<title>` and the Open Graph title when no OG title is set |
| `description` | meta description |
| `canonical` | canonical link, `og:url`, and every hreflang |
| `image` | `og:image` and `twitter:image`, without width and height |
| `ogTitle` | Open Graph title, before the site `ogTemplate` |

```php
<?php snippet('seo/head', ['seo' => [
    'title' => $product->title() . ' - ' . $site->title(),
    'description' => $description,
    'canonical' => 'https://example.com/shop/product',
    'image' => $imageUrl, // empty string keeps the page or site image
    'ogTitle' => $product->title(),
]]) ?>
```

```php
$meta = $page->meta([
    'canonical' => 'https://example.com/news/artikel/example',
]);
```

When `canonical` is set, the canonical link, `og:url` and every `hreflang`
alternate use that URL. When `image` is a URL string, the snippet emits
`og:image` and `twitter:image` and omits `og:image:width` and `og:image:height`.

## Fallback logic

| Output | Page | Site | Fallback |
| --- | --- | --- | --- |
| `<title>` | `metaTitle` | `metaTemplate` pattern | `defaultTitleTemplate` option |
| description | `metaDescription` | `metaDescription` | – |
| OG title | `og_title` (full title) | `ogTemplate` pattern | meta title |
| OG description | `ogDescription` | `ogDescription` | meta description |
| OG image | `ogImage` | `ogImage` | – |
| robots | `robotsIndex` … (`default/true/false`) | site value | allow |

Title templates support `{{ page.title }}`, `{{ site.title }}` and `{{ separator }}`.
Shipped languages: `de`, `de-ch`, `en`, `fr`, `it`, `ru`.

## Meta Knight fields

Snake_case fields from diesdasdigital/meta-knight are read only when the
matching field is empty.

| Stored field | Used as |
| --- | --- |
| `meta_title` | `metaTitle` |
| `meta_description` | `metaDescription` |
| `og_description` | `ogDescription` |
| `og_site_name` | `ogSiteName` |
| `og_image` | `ogImage` file |
| `og_title` | the full Open Graph title, before `ogTemplate` |

`robots_noindex`, `robots_nofollow`, `robots_noarchive`, `robots_noimageindex`
and `robots_nosnippet` keep Meta Knight's polarity. `enabled` turns the `no*`
directive on, `disabled` allows it, and `default` or an empty value falls
through to the camelCase field (`robotsIndex`, …) and then the site setting.

`sameAs()` also reads the site fields `facebook_url`, `instagram_url` and
`linkedin_url`, and skips a URL already present in `socialMedia`.

## Options (`config.php`)

```php
return [
    'e9li.kirby-seo.canonicalBase' => 'https://example.com',
    'e9li.kirby-seo.titleSeparator' => '|',
    'e9li.kirby-seo.defaultTitleTemplate' => '{{ page.title }} {{ separator }} {{ site.title }}',
    'e9li.kirby-seo.ogImage' => ['width' => 1200, 'height' => 630],
    'e9li.kirby-seo.ogType' => 'website',
    'e9li.kirby-seo.robots' => [
        'enabled' => true, // false hands robots.txt to the next route
        'content' => null, // string or array of lines
    ],
    'e9li.kirby-seo.sitemap' => [
        'enabled' => true, // false hands sitemap.xml to the next route
        'excludeTemplates' => ['error'],
        'excludePages' => [],
    ],
    'e9li.kirby-seo.schemas' => [
        'organization' => true,
        'website' => true,
    ],
];
```

## Field compatibility

Field names match the ones used by tobimori/kirby-seo (`metaTitle`, `metaDescription`,
`ogImage`, `robotsIndex`, …), so existing content keeps working when migrating.
Not carried over: Panel preview, Search Console, AI fields, per-page title templates
and the `metaInherit` multiselect — page fields simply fall back to the site settings
when empty or set to «Standard».

## License

MIT
