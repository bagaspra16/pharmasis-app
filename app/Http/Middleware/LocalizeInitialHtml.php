<?php

namespace App\Http\Middleware;

use App\Services\UiTranslationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Eliminates the English flash on initial paint by applying the canonical
 * 11-locale dictionary to server-rendered public HTML before it reaches the browser.
 *
 * Guarantees:
 * - Never touches <script> or <style> bodies.
 * - Never overwrites elements containing nested HTML markup/icons or clinical content.
 * - Preserves all other attributes (Alpine, Blade, ARIA, classes).
 * - Sets accurate lang, dir ("rtl" for ar), and data-ssr-locale on <html>.
 */
class LocalizeInitialHtml
{
    public function __construct(private UiTranslationService $translations) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $contentType = (string) $response->headers->get('Content-Type', '');
        if (! str_contains(strtolower($contentType), 'text/html')) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content) || $content === '' || ! str_contains($content, 'data-i18n')) {
            return $response;
        }

        $supported = config('pharmasis_identity.locales', ['en']);
        $locale = app()->getLocale();
        if (! in_array($locale, $supported, true)) {
            $locale = 'en';
        }
        $isRtl = in_array($locale, config('pharmasis_identity.rtl_locales', ['ar']), true);
        $dict = $this->translations->forLocale($locale);

        // Shield <script> and <style> blocks so JS/CSS strings are never modified.
        $placeholders = [];
        $protected = preg_replace_callback(
            '/<(script|style)\b[^>]*>.*?<\/\1>/is',
            static function (array $match) use (&$placeholders): string {
                $token = '<!--PHARMASIS_SHIELD_' . count($placeholders) . '-->';
                $placeholders[$token] = $match[0];

                return $token;
            },
            $content
        );

        if (! is_string($protected)) {
            return $response;
        }

        // 1. Ensure <html> carries the resolved lang, dir, and data-ssr-locale.
        $protected = preg_replace_callback(
            '/<html\b((?:"[^"]*"|\'[^\']*\'|[^>"\'])*)>/i',
            static function (array $match) use ($locale, $isRtl): string {
                $attrs = $match[1];
                $attrs = self::setHtmlAttr($attrs, 'lang', $locale);
                $attrs = self::setHtmlAttr($attrs, 'dir', $isRtl ? 'rtl' : 'ltr');
                $attrs = self::setHtmlAttr($attrs, 'data-ssr-locale', $locale);

                return '<html' . $attrs . '>';
            },
            $protected,
            1
        ) ?? $protected;

        // 2. Localize data-i18n-placeholder, data-i18n-title, data-i18n-aria safely on opening tags.
        $attrMap = [
            'data-i18n-placeholder' => 'placeholder',
            'data-i18n-title' => 'title',
            'data-i18n-aria' => 'aria-label',
        ];

        $protected = preg_replace_callback(
            '/<([a-z][a-z0-9-]*)\b((?:"[^"]*"|\'[^\']*\'|[^>"\'])*)>/i',
            static function (array $match) use ($dict, $attrMap): string {
                $tag = $match[1];
                $attrs = $match[2];
                if (! str_contains($attrs, 'data-i18n-')) {
                    return $match[0];
                }

                foreach ($attrMap as $dataAttr => $targetAttr) {
                    if (preg_match('/\b' . preg_quote($dataAttr, '/') . '="([^"]+)"/i', $attrs, $km)) {
                        $key = $km[1];
                        if (isset($dict[$key]) && is_string($dict[$key]) && $dict[$key] !== '') {
                            $attrs = self::setHtmlAttr($attrs, $targetAttr, $dict[$key]);
                        }
                    }
                }

                return '<' . $tag . $attrs . '>';
            },
            $protected
        ) ?? $protected;

        // 3. Localize plain-text inner content of elements with data-i18n="key" (skip any nested HTML).
        $protected = preg_replace_callback(
            '/<([a-z][a-z0-9-]*)\b((?:"[^"]*"|\'[^\']*\'|[^>"\'])*\bdata-i18n="([^"]+)"(?:"[^"]*"|\'[^\']*\'|[^>"\'])*)>([^<]*)<\/\1>/i',
            static function (array $match) use ($dict): string {
                $key = $match[3];
                if (! isset($dict[$key]) || ! is_string($dict[$key]) || $dict[$key] === '') {
                    return $match[0];
                }

                // Preserve safe formatting tags if a translation itself contains plain text.
                $escaped = htmlspecialchars($dict[$key], ENT_QUOTES | ENT_HTML5, 'UTF-8');

                return '<' . $match[1] . $match[2] . '>' . $escaped . '</' . $match[1] . '>';
            },
            $protected
        ) ?? $protected;

        // Specialized pages have their own established client dictionaries. Render
        // the same static labels before hydration rather than flashing English.
        $page = match (true) {
            $request->routeIs('drugs.search') => 'catalog',
            $request->routeIs('interactions.index') => 'interactions',
            $request->routeIs('facilities.index') => 'facilities',
            default => null,
        };
        if ($page !== null) {
            $protected = $this->localizePage($protected, $page, $locale);
        }

        // Restore <script> and <style> blocks verbatim.
        if (! empty($placeholders)) {
            $protected = strtr($protected, $placeholders);
        }

        if ($protected !== $content) {
            $response->setContent($protected);
            $response->headers->remove('Content-Length');
            $response->setVary('Cookie', false);
        }

        return $response;
    }

    private function localizePage(string $html, string $page, string $locale): string
    {
        $dict = $this->translations->pageForLocale($page, $locale);
        if ($dict === []) {
            return $html;
        }

        // Match only simple static bindings. Keep dynamic Alpine expressions,
        // clinical content and the script/style shields entirely untouched.
        $lookup = static function (string $attrs, string $kind) use ($dict, $page): ?string {
            $patterns = match ($page) {
                'catalog' => [
                    'text' => '/\bdata-catalog-i18n="([a-z0-9_]+)"/i',
                    'placeholder' => '/\bdata-catalog-placeholder="([a-z0-9_]+)"/i',
                    'aria-label' => '/\bdata-catalog-aria="([a-z0-9_]+)"/i',
                ],
                'interactions' => [
                    'text' => '/\bx-text="t\(\'([a-z0-9_]+)\'\)"/i',
                    'placeholder' => '/\s:placeholder="t\(\'([a-z0-9_]+)\'\)"/i',
                    'aria-label' => '/\s:aria-label="t\(\'([a-z0-9_]+)\'\)"/i',
                ],
                'facilities' => [
                    'text' => '/\bx-text="u\.([a-z0-9_]+)"/i',
                    'placeholder' => '/\s:placeholder="u\.([a-z0-9_]+)"/i',
                    'aria-label' => '/\s:aria-label="u\.([a-z0-9_]+)"/i',
                ],
                default => [],
            };
            if (! isset($patterns[$kind]) || ! preg_match($patterns[$kind], $attrs, $match)) {
                return null;
            }
            $value = $dict[$match[1]] ?? null;
            if (! is_string($value) || $value === '') {
                return null;
            }
            $complete = true;
            $value = preg_replace_callback('/\{(\w+)\}/', static function (array $param) use ($attrs, &$complete): string {
                if (preg_match('/\bdata-' . preg_quote($param[1], '/') . '="([^"]*)"/i', $attrs, $data)) {
                    return html_entity_decode($data[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                }
                $complete = false;

                return $param[0];
            }, $value);

            return $complete ? $value : null;
        };

        $html = preg_replace_callback(
            '/<([a-z][a-z0-9-]*)\b((?:"[^"]*"|\'[^\']*\'|[^>"\'])*)>/i',
            static function (array $match) use ($lookup): string {
                $attrs = $match[2];
                foreach (['placeholder', 'aria-label'] as $kind) {
                    $value = $lookup($attrs, $kind);
                    if ($value !== null) {
                        $attrs = self::setHtmlAttr($attrs, $kind, $value);
                    }
                }

                return '<' . $match[1] . $attrs . '>';
            },
            $html
        ) ?? $html;

        return preg_replace_callback(
            '/<([a-z][a-z0-9-]*)\b((?:"[^"]*"|\'[^\']*\'|[^>"\'])*)>([^<]*)<\/\1>/i',
            static function (array $match) use ($lookup): string {
                $value = $lookup($match[2], 'text');
                if ($value === null) {
                    return $match[0];
                }

                return '<' . $match[1] . $match[2] . '>' . htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '</' . $match[1] . '>';
            },
            $html
        ) ?? $html;
    }

    private static function setHtmlAttr(string $attrs, string $name, string $value): string
    {
        $escaped = htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $pattern = '/\s\b' . preg_quote($name, '/') . '=(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i';

        if (preg_match($pattern, $attrs)) {
            return (string) preg_replace_callback($pattern, static fn () => ' ' . $name . '="' . $escaped . '"', $attrs, 1);
        }

        return $attrs . ' ' . $name . '="' . $escaped . '"';
    }
}
