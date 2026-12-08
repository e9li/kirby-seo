<?php

namespace E9li\Seo;

use Kirby\Cms\App;
use Kirby\Cms\File;
use Kirby\Cms\Page;
use Kirby\Cms\Site;
use Kirby\Toolkit\Str;

class Meta
{
    public const ROBOTS_TYPES = ['index', 'follow', 'archive', 'imageindex', 'snippet'];

    /**
     * Meta Knight field used when the camelCase field on the same model is empty.
     *
     * @var array<string, string>
     */
    private const LEGACY_FIELDS = [
        'metaTitle' => 'meta_title',
        'metaDescription' => 'meta_description',
        'ogDescription' => 'og_description',
        'ogSiteName' => 'og_site_name',
    ];

    /**
     * @param array{title?: string, description?: string, canonical?: string, image?: string, ogTitle?: string} $overrides
     */
    public function __construct(protected Page $page, protected array $overrides = [])
    {
    }

    /**
     * A value is used only when it is a non-empty string. An empty string,
     * or any other type, falls through to the fields and templates.
     *
     * @param array{title?: string, description?: string, canonical?: string, image?: string, ogTitle?: string} $overrides
     */
    public static function for(Page $page, array $overrides = []): static
    {
        return new static($page, $overrides);
    }

    protected function override(string $key): string
    {
        $value = $this->overrides[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    public function hasCanonicalOverride(): bool
    {
        return $this->override('canonical') !== '';
    }

    public static function option(string $key, mixed $default = null): mixed
    {
        return App::instance()->option('e9li.kirby-seo.' . $key, $default);
    }

    public static function baseUrl(): string
    {
        $base = static::option('canonicalBase');

        return $base ? rtrim($base, '/') : App::instance()->url('index');
    }

    protected function site(): Site
    {
        return $this->page->site();
    }

    protected function value(string $field): string
    {
        return $this->stored($this->page, $field);
    }

    protected function siteValue(string $field): string
    {
        return $this->stored($this->site(), $field);
    }

    /**
     * CamelCase field first. The Meta Knight name is used only when that field is empty.
     */
    protected function stored(Page|Site $model, string $field): string
    {
        $value = trim((string) $model->content()->get($field)->value());
        if ($value !== '') {
            return $value;
        }

        $legacy = self::LEGACY_FIELDS[$field] ?? null;
        if ($legacy === null) {
            return '';
        }

        return trim((string) $model->content()->get($legacy)->value());
    }

    protected function render(string $template): string
    {
        return Str::template($template, [
            'page' => $this->page,
            'site' => $this->site(),
            'separator' => static::option('titleSeparator', '|'),
        ]);
    }

    public function title(): string
    {
        $override = $this->override('title');
        if ($override !== '') {
            return $override;
        }

        $custom = $this->value('metaTitle');
        if ($custom !== '') {
            return $custom;
        }

        $template = $this->siteValue('metaTemplate');
        if ($template === '') {
            $template = static::option(
                'defaultTitleTemplate',
                '{{ page.title }} | {{ site.title }}'
            );
        }

        return $this->render($template);
    }

    public function description(): string
    {
        $override = $this->override('description');
        if ($override !== '') {
            return $override;
        }

        $description = $this->value('metaDescription');

        return $description !== '' ? $description : $this->siteValue('metaDescription');
    }

    public function canonicalUrl(): string
    {
        $override = $this->override('canonical');

        return $override !== '' ? $override : static::canonicalUrlFor($this->page);
    }

    public static function canonicalUrlFor(Page $page, ?string $languageCode = null): string
    {
        $url = $page->url($languageCode);

        $base = static::option('canonicalBase');
        if (!$base) {
            return $url;
        }

        $kirbyUrl = App::instance()->url('index');
        if (!Str::startsWith($url, $kirbyUrl)) {
            return $url;
        }

        return rtrim($base, '/') . '/' . ltrim(Str::after($url, $kirbyUrl), '/');
    }

    /**
     * @return array<string, bool> robots type => allowed
     */
    public function robots(): array
    {
        $legacy = [
            'index' => 'robots_noindex',
            'follow' => 'robots_nofollow',
            'archive' => 'robots_noarchive',
            'imageindex' => 'robots_noimageindex',
            'snippet' => 'robots_nosnippet',
        ];

        $result = [];
        foreach (static::ROBOTS_TYPES as $type) {
            // Meta Knight polarity: enabled turns the no* directive on.
            $legacyValue = trim((string) $this->page->content()->get($legacy[$type])->value());
            if ($legacyValue === 'enabled') {
                $result[$type] = false;
                continue;
            }
            if ($legacyValue === 'disabled') {
                $result[$type] = true;
                continue;
            }

            $field = 'robots' . Str::ucfirst($type);
            $value = $this->value($field);

            if ($value === 'true') {
                $result[$type] = true;
            } elseif ($value === 'false') {
                $result[$type] = false;
            } else {
                $result[$type] = $this->siteValue($field) !== 'false';
            }
        }

        return $result;
    }

    public function robotsString(): string
    {
        $directives = [];
        foreach ($this->robots() as $type => $allowed) {
            if (!$allowed) {
                $directives[] = 'no' . $type;
            }
        }

        return implode(', ', $directives);
    }

    public function ogTitle(): string
    {
        $override = $this->override('ogTitle');
        if ($override !== '') {
            return $override;
        }

        // Meta Knight stores the finished Open Graph title, before ogTemplate.
        $legacy = trim((string) $this->page->content()->get('og_title')->value());
        if ($legacy !== '') {
            return $legacy;
        }

        $template = $this->siteValue('ogTemplate');
        if ($template !== '') {
            return $this->render($template);
        }

        return $this->title();
    }

    public function ogDescription(): string
    {
        return $this->value('ogDescription') !== ''
            ? $this->value('ogDescription')
            : ($this->siteValue('ogDescription') !== ''
                ? $this->siteValue('ogDescription')
                : $this->description());
    }

    public function ogSiteName(): string
    {
        $page = $this->value('ogSiteName');
        if ($page !== '') {
            return $page;
        }

        $site = $this->siteValue('ogSiteName');

        return $site !== '' ? $site : $this->site()->title()->value();
    }

    public function ogType(): string
    {
        return static::option('ogType', 'website');
    }

    public function ogImage(): ?File
    {
        return $this->page->content()->get('ogImage')->toFile()
            ?? $this->site()->content()->get('ogImage')->toFile()
            ?? $this->page->content()->get('og_image')->toFile()
            ?? $this->site()->content()->get('og_image')->toFile();
    }

    public function cropOgImage(): bool
    {
        if ($this->override('image') !== '') {
            return false;
        }

        $pageValue = $this->value('cropOgImage');
        if ($pageValue === 'true') {
            return true;
        }
        if ($pageValue === 'false') {
            return false;
        }

        $siteValue = $this->siteValue('cropOgImage');
        if ($siteValue !== '') {
            return $siteValue === 'true';
        }

        return true;
    }

    public function ogImageUrl(): ?string
    {
        $override = $this->override('image');
        if ($override !== '') {
            return $override;
        }

        $file = $this->ogImage();
        if ($file === null) {
            return null;
        }

        if ($this->cropOgImage()) {
            return $file->crop(
                (int) static::option('ogImage.width', 1200),
                (int) static::option('ogImage.height', 630)
            )->url();
        }

        return $file->url();
    }

    public function twitterCard(): string
    {
        return $this->ogImageUrl() !== null ? 'summary_large_image' : 'summary';
    }

    /**
     * @return string[] social profile URLs for JSON-LD sameAs
     */
    public function sameAs(): array
    {
        $social = $this->site()->content()->get('socialMedia')->toObject();
        $urls = [];

        foreach (['facebook', 'instagram', 'linkedin', 'x', 'youtube'] as $network) {
            $url = trim((string) $social->{$network}()->value());
            if ($url !== '') {
                $urls[] = $url;
            }
        }

        foreach (['facebook_url', 'instagram_url', 'linkedin_url'] as $field) {
            $url = $this->siteValue($field);
            if ($url !== '' && in_array($url, $urls, true) === false) {
                $urls[] = $url;
            }
        }

        return $urls;
    }
}
