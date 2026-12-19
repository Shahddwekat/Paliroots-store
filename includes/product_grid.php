<?php
/**
 * Renders product cards. Set $cards (from product_cards()) before including.
 * Optional: $emptyMessage
 */
require_once __DIR__ . '/catalog.php';
?>
<div class="pr-grid">
    <?php if (empty($cards)): ?>
        <p class="pr-grid-empty"><?= e($emptyMessage ?? 'No products found.') ?></p>
    <?php endif; ?>
    <?php foreach ($cards as $c):
        $wish = ['key' => $c['id'] . '|' . $c['variant'], 'id' => $c['id'], 'variant' => $c['variant'],
                 'name' => $c['name'], 'price' => $c['price'], 'image' => asset_url($c['image']), 'url' => $c['url']];
        $quick = ['id' => $c['id'], 'variant' => $c['variant'], 'size' => '', 'name' => $c['name'],
                  'price' => $c['price'], 'image' => asset_url($c['image']), 'url' => $c['url']];
    ?>
        <article class="pr-card">
            <div class="pr-card__media">
                <img src="<?= e(asset_url($c['image'])) ?>" alt="<?= e($c['name']) ?>" loading="lazy">
                <?php if ($c['hover'] && $c['hover'] !== $c['image']): ?>
                    <img class="pr-card__hover" src="<?= e(asset_url($c['hover'])) ?>" alt="" loading="lazy">
                <?php endif; ?>
                <?php if (!empty($c['soldOut'])): ?>
                    <span class="pr-card__badge pr-card__badge--soldout">Sold out</span>
                <?php elseif ($c['badge']): ?>
                    <span class="pr-card__badge"><?= e($c['badge']) ?></span>
                <?php endif; ?>
                <button type="button" class="pr-wish" data-wish="<?= e(json_encode($wish, JSON_UNESCAPED_UNICODE)) ?>" aria-pressed="false" aria-label="Save to wishlist: <?= e($c['name']) ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z"/></svg>
                </button>
                <?php if (!empty($c['swatches'])): ?>
                    <div class="pr-swatches" aria-label="Colours">
                        <?php foreach ($c['swatches'] as $sw): ?>
                            <a class="pr-swatch<?= $sw['label'] === $c['variant'] ? ' is-current' : '' ?>" href="<?= e($sw['url']) ?>" title="<?= e($sw['label']) ?>" aria-label="<?= e($sw['label']) ?>">
                                <img src="<?= e(asset_url($sw['image'])) ?>" alt="" loading="lazy">
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($c['quickAdd']): ?>
                    <div class="pr-quick">
                        <button type="button" class="pr-btn pr-btn--sm" data-quick-add="<?= e(json_encode($quick, JSON_UNESCAPED_UNICODE)) ?>">Quick add</button>
                    </div>
                <?php endif; ?>
            </div>
            <div class="pr-card__body">
                <a class="pr-card__link" href="<?= e($c['url']) ?>"><h3 class="pr-card__name"><?= e($c['name']) ?></h3></a>
                <p class="pr-card__price"><?= money($c['price']) ?></p>
                <?php if ($c['options']): ?><div class="pr-card__options"><?= e($c['options']) ?></div><?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>
