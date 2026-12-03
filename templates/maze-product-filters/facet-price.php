<?php
/**
 * The price range: two number inputs that work without JavaScript; the script adds a two-handle slider.
 *
 * Override by copying to yourtheme/maze-product-filters/facet-price.php. Keep the data attributes and input names: the
 * script and the URL depend on them.
 *
 * @var array<string, mixed> $view  The panel.
 * @var array<string, mixed> $facet The facet.

 * @package MazewpMpf
 * @version 1.0.0
 */

defined('ABSPATH') || exit;

$mazewp_mpf_id = $view['id'] . '-' . $facet['id'];
?>
<details class="mpf-facet mpf-facet--price mpf-control--slider" data-mpf-facet="<?php echo esc_attr($facet['id']); ?>" <?php echo esc_attr(empty($facet['collapsed']) ? 'open' : ''); ?>>
	<summary class="mpf-facet__title"><?php echo esc_html($facet['label']); ?></summary>
	<fieldset class="mpf-facet__body mpf-price" data-mpf-slider data-min="<?php echo esc_attr((string) $facet['min']); ?>" data-max="<?php echo esc_attr((string) $facet['max']); ?>" data-step="<?php echo esc_attr((string) $facet['step']); ?>">
		<legend class="screen-reader-text"><?php echo esc_html($facet['label']); ?></legend>
		<div class="mpf-price__ranges" hidden>
			<input type="range" class="mpf-price__range" data-mpf-end="min" min="<?php echo esc_attr((string) $facet['min']); ?>" max="<?php echo esc_attr((string) $facet['max']); ?>" step="<?php echo esc_attr((string) $facet['step']); ?>" value="<?php echo esc_attr((string) $facet['from']); ?>" aria-label="<?php esc_attr_e('Lowest price', 'maze-product-filters'); ?>" />
			<input type="range" class="mpf-price__range" data-mpf-end="max" min="<?php echo esc_attr((string) $facet['min']); ?>" max="<?php echo esc_attr((string) $facet['max']); ?>" step="<?php echo esc_attr((string) $facet['step']); ?>" value="<?php echo esc_attr((string) $facet['to']); ?>" aria-label="<?php esc_attr_e('Highest price', 'maze-product-filters'); ?>" />
		</div>
		<div class="mpf-price__inputs">
			<label for="<?php echo esc_attr($mazewp_mpf_id . '-min'); ?>"><span><?php esc_html_e('Min', 'maze-product-filters'); ?></span> <span class="mpf-price__currency" aria-hidden="true"><?php echo esc_html($facet['currency']); ?></span>
				<input type="number" id="<?php echo esc_attr($mazewp_mpf_id . '-min'); ?>" name="min_price" inputmode="decimal" min="<?php echo esc_attr((string) $facet['min']); ?>" max="<?php echo esc_attr((string) $facet['max']); ?>" step="<?php echo esc_attr((string) $facet['step']); ?>" value="<?php echo esc_attr((string) $facet['from']); ?>" />
			</label>
			<label for="<?php echo esc_attr($mazewp_mpf_id . '-max'); ?>"><span><?php esc_html_e('Max', 'maze-product-filters'); ?></span> <span class="mpf-price__currency" aria-hidden="true"><?php echo esc_html($facet['currency']); ?></span>
				<input type="number" id="<?php echo esc_attr($mazewp_mpf_id . '-max'); ?>" name="max_price" inputmode="decimal" min="<?php echo esc_attr((string) $facet['min']); ?>" max="<?php echo esc_attr((string) $facet['max']); ?>" step="<?php echo esc_attr((string) $facet['step']); ?>" value="<?php echo esc_attr((string) $facet['to']); ?>" />
			</label>
		</div>
	</fieldset>
</details>
