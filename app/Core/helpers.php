<?php

use App\Core\Blocks\BlockTypes;
use App\Core\Content\LocalizedUrls;
use App\Core\Media\ResponsiveImage;
use App\Core\Support\CurrencyContext;
use App\Core\Support\Price;
use App\Core\Themes\ThemeManager;
use App\Models\BlockLayout;
use Illuminate\Support\HtmlString;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

if (! function_exists('format_price')) {
    /**
     * Naformátuje cenu pre zobrazenie v šablóne, napr. format_price(1290) → „12,90 €".
     *
     * @param  int  $amount  Suma v najmenších jednotkách meny (centy, haliere).
     */
    function format_price(int $amount, ?string $currency = null): string
    {
        return Price::format($amount, $currency ?? app(CurrencyContext::class)->current());
    }
}

if (! function_exists('shop_current_url')) {
    /**
     * Adresa aktuálnej stránky obchodu v jej jazyku (s predponou a preloženými časťami, bez dopytu).
     * V šablónach namiesto url()->current(), ktoré vráti internú slovenskú adresu bez predpony jazyka.
     */
    function shop_current_url(): string
    {
        return app(LocalizedUrls::class)->currentUrl();
    }
}

if (! function_exists('theme_asset')) {
    /**
     * Adresa súboru z priečinka assets/ šablóny (predvolene aktívnej), napr. theme_asset('css/theme.css').
     */
    function theme_asset(string $path, ?string $theme = null): string
    {
        $theme ??= app(ThemeManager::class)->active()?->name ?? (string) config('eshop.default_theme');

        return route('theme.asset', ['theme' => $theme, 'path' => ltrim($path, '/')]);
    }
}

if (! function_exists('render_blocks')) {
    /**
     * Vykreslí bloky (napr. z úvodnej stránky, stránky alebo kategórie) šablónou blocks/{typ}.
     *
     * @param  list<array<string, mixed>>|null  $blocks
     */
    function render_blocks(?array $blocks): HtmlString
    {
        return app(BlockTypes::class)->render($blocks);
    }
}

if (! function_exists('block_area')) {
    /**
     * Vykreslí bloky oblasti šablóny (oblasti definuje theme.json, obsah sa vkladá v administrácii).
     */
    function block_area(string $area): HtmlString
    {
        return render_blocks(BlockLayout::blocksFor('area:'.$area));
    }
}

if (! function_exists('safe_html')) {
    /**
     * Obsah z editora (popisy, stránky, texty blokov) bez skriptov, obsluhy udalostí a odkazov javascript:.
     * Zachová bežné formátovanie, obrázky, tabuľky, odkazy aj vložené videá z YouTube a Vimeo.
     */
    function safe_html(?string $html): HtmlString
    {
        static $sanitizer = null;

        $sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                ->allowElement('iframe', ['src', 'width', 'height', 'title', 'allow', 'allowfullscreen', 'frameborder', 'loading'])
                ->allowAttribute('class', '*')
                ->allowAttribute('style', '*')
                ->allowAttribute('target', 'a')
                ->allowAttribute('rel', 'a')
                ->allowRelativeLinks()
                ->allowRelativeMedias()
                ->forceAttribute('a', 'rel', 'noopener')
                ->withMaxInputLength(1_000_000)
        );

        $clean = $sanitizer->sanitize((string) $html);

        // Iframe iba z overených služieb na videá.
        $clean = preg_replace_callback('/<iframe\b[^>]*>.*?<\/iframe>/is', function (array $match): string {
            return preg_match('/src="https:\/\/(www\.)?(youtube\.com|youtube-nocookie\.com|player\.vimeo\.com)\//i', $match[0]) ? $match[0] : '';
        }, $clean) ?? '';

        // Odkaz na YouTube alebo Vimeo v samostatnom odseku sa zobrazí ako video.
        $clean = preg_replace_callback('#<p>\s*(?:<a [^>]*href="([^"]+)"[^>]*>[^<]*</a>|(https?://[^\s<]+))\s*</p>#i', function (array $match): string {
            $url = html_entity_decode($match[1] !== '' ? $match[1] : ($match[2] ?? ''));

            if (preg_match('#(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})#', $url, $id)) {
                $src = 'https://www.youtube-nocookie.com/embed/'.$id[1];
            } elseif (preg_match('#vimeo\.com/(?:video/)?(\d+)#', $url, $id)) {
                $src = 'https://player.vimeo.com/video/'.$id[1];
            } else {
                return $match[0];
            }

            return '<div class="video-embed"><iframe src="'.e($src).'" title="Video" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen></iframe></div>';
        }, $clean) ?? $clean;

        return new HtmlString($clean);
    }
}

if (! function_exists('image_srcset')) {
    /**
     * Atribút srcset so zmenšenými WebP verziami obrázka z verejného disku (null pre SVG, GIF či externé adresy).
     */
    function image_srcset(?string $image): ?string
    {
        return rescue(fn () => app(ResponsiveImage::class)->srcset($image), report: false);
    }
}

if (! function_exists('responsive_img')) {
    /**
     * Atribúty src, srcset a sizes pre značku <img>, napr. <img {{ responsive_img($url, '(min-width: 1024px) 25vw, 50vw') }} alt="">.
     */
    function responsive_img(?string $image, string $sizes = '100vw'): HtmlString
    {
        $srcset = image_srcset($image);

        return new HtmlString('src="'.e((string) $image).'"'.($srcset ? ' srcset="'.e($srcset).'" sizes="'.e($sizes).'"' : ''));
    }
}
