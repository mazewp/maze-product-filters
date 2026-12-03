<?php
/**
 * The setup assistant's suggestion (P7-12): search, categories, the attributes that have terms, price, availability
 * and on sale, as a draft definition the merchant reviews before publishing.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Application;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Contracts\Catalogue;
use MazewpMpf\Core\Presets\DefinitionValidator;

/**
 * @since 1.0.0
 */
class SuggestFacets
{
    public const MAX_ATTRIBUTES = 5;

    public function __construct(private readonly Catalogue $catalogue)
    {
    }

    /**
     * @return array<string, mixed> A definition (not yet cleaned) and the reasons, by facet ID.
     */
    public function suggest(): array
    {
        $facets = [['id' => 'f_search', 'type' => 'search', 'label' => __('Search', 'maze-product-filters'), 'control' => 'search', 'placeholder' => __('Name or SKU', 'maze-product-filters')]];
        $reasons = ['f_search' => __('Shoppers can find a product by name, SKU or barcode.', 'maze-product-filters')];
        $attributes = [];
        foreach ($this->catalogue->sources() as $source) {
            if ($source['terms'] === 0) {
                continue;
            }
            if ($source['type'] === 'taxonomy' && $source['source'] === 'product_cat') {
                $facets[] = ['id' => 'f_cat', 'type' => 'taxonomy', 'source' => 'product_cat', 'label' => $source['label'], 'control' => 'checkbox_tree'];
                /* translators: %d: number of categories. */
                $reasons['f_cat'] = sprintf(_n('%d category.', '%d categories.', $source['terms'], 'maze-product-filters'), $source['terms']);
            } elseif ($source['type'] === 'taxonomy' && $source['source'] === 'product_brand') {
                $facets[] = ['id' => 'f_brand', 'type' => 'taxonomy', 'source' => 'product_brand', 'label' => $source['label'], 'control' => 'checkbox'];
                /* translators: %d: number of brands. */
                $reasons['f_brand'] = sprintf(_n('%d brand.', '%d brands.', $source['terms'], 'maze-product-filters'), $source['terms']);
            } elseif ($source['type'] === 'attribute') {
                $attributes[] = $source;
            }
        }
        usort($attributes, static fn (array $a, array $b): int => $b['terms'] <=> $a['terms']);
        foreach (array_slice($attributes, 0, self::MAX_ATTRIBUTES) as $n => $source) {
            $id = 'f_a' . $n;
            $colour = (bool) preg_match('/colou?r/i', $source['source'] . ' ' . $source['label']);
            $facets[] = ['id' => $id, 'type' => 'attribute', 'source' => $source['source'], 'label' => $source['label'], 'control' => $colour ? 'swatch' : 'checkbox', 'logic' => 'or'];
            /* translators: %d: number of values. */
            $reasons[$id] = sprintf(_n('An attribute with %d value.', 'An attribute with %d values.', $source['terms'], 'maze-product-filters'), $source['terms']) . ($colour ? ' ' . __('Shown as colour swatches.', 'maze-product-filters') : '');
        }
        $facets[] = ['id' => 'f_price', 'type' => 'price', 'label' => __('Price', 'maze-product-filters'), 'control' => 'slider'];
        $facets[] = ['id' => 'f_stock', 'type' => 'stock', 'label' => __('Availability', 'maze-product-filters'), 'control' => 'checkbox', 'values' => ['instock', 'onbackorder']];
        $facets[] = ['id' => 'f_sale', 'type' => 'sale', 'label' => __('On sale', 'maze-product-filters'), 'control' => 'toggle'];

        return ['definition' => ['v' => DefinitionValidator::SCHEMA, 'facets' => $facets], 'reasons' => $reasons, 'placement' => ['rules' => [['on' => 'shop'], ['on' => 'category'], ['on' => 'search']], 'auto' => 'none']];
    }
}
