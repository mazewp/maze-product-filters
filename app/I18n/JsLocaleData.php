<?php
/**
 * The translations the admin app needs, in the shape wp.i18n reads.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\I18n;

defined('ABSPATH') || exit;

/**
 * Builds the Jed locale data for `wp.i18n.setLocaleData()` from the translations WordPress already loaded for the
 * `maze-product-filters` text domain. The app's strings come from the same language pack as the PHP ones, so no
 * per-script JSON file is involved, and the hashed Vite filename does not matter. English locales and untranslated
 * strings add nothing: the app falls back to the source text.
 *
 * @since 1.0.0
 */
final class JsLocaleData
{
    public const DOMAIN = 'maze-product-filters';

    /**
     * @param iterable<int|string, object> $entries Translation_Entry objects (`singular`, `context`, `translations`). WordPress 6.5 and later returns a plain list; older releases key them by "context\4singular", which is the fallback.
     * @param string                                                     $pluralForms Gettext Plural-Forms header, e.g. "nplurals=2; plural=n != 1;".
     * @param list<string>|null $only Keys to keep (see JsStringCatalog::keys()); null keeps every translated entry.
     * @return array<string, mixed>|null Null when there is nothing to translate.
     */
    public static function build(iterable $entries, string $locale, string $pluralForms, ?array $only = null): ?array
    {
        $wanted = $only === null ? null : array_flip($only);
        $data   = [];
        foreach ($entries as $key => $entry) {
            $translations = array_values(array_map('strval', $entry->translations ?? []));
            if ($translations === [] || implode('', $translations) === '') {
                continue;
            }
            $singular = $entry->singular ?? null;
            if (is_string($singular) && $singular !== '') {
                $context = $entry->context ?? null;
                $key     = is_string($context) && $context !== '' ? $context . "\4" . $singular : $singular;
            }
            if ($wanted !== null && !isset($wanted[(string) $key])) {
                continue;
            }
            $data[(string) $key] = $translations;
        }
        if ($data === []) {
            return null;
        }

        return ['' => ['domain' => self::DOMAIN, 'lang' => $locale, 'plural_forms' => $pluralForms]] + $data;
    }

    /**
     * The inline script that registers the data before the app runs, or null when there is none.
     *
     * @param array<string, mixed>|null $data
     */
    public static function script(?array $data): ?string
    {
        if ($data === null) {
            return null;
        }

        return 'wp.i18n.setLocaleData(' . wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ', ' . wp_json_encode(self::DOMAIN) . ');';
    }
}
