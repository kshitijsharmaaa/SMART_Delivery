<section class="page-header">
    <div>
        <p class="eyebrow">Blinkit-Style Catalog</p>
        <h1>Shop groceries by category</h1>
        <p class="muted">Pick a category, browse products, search instantly, and add multiple items to your cart.</p>
    </div>
    <div class="hero-actions">
        <?php if (is_logged_in() && current_user()['role'] === 'customer'): ?>
            <a class="button" href="<?= e(route_url('cart')) ?>">Open Cart</a>
            <a class="button button-secondary" href="<?= e(route_url('order-create')) ?>">Checkout</a>
        <?php else: ?>
            <a class="button" href="<?= e(route_url('login')) ?>">Login to shop</a>
        <?php endif; ?>
    </div>
</section>

<section class="info-card">
    <form method="GET" action="index.php" class="catalog-toolbar">
        <input type="hidden" name="page" value="catalog">
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search milk, noodles, chips, rice...">
        <?php if ($selectedCategory): ?>
            <input type="hidden" name="category_id" value="<?= (int) $selectedCategory['id'] ?>">
        <?php endif; ?>
        <button class="button button-small" type="submit">Search</button>
        <a class="button button-secondary button-small" href="<?= e(route_url('catalog')) ?>">Reset</a>
    </form>
</section>

<section class="info-card top-spaced">
    <div class="section-head"><div><h2>Categories</h2><p class="muted">Each product belongs to one category, just like a real grocery app.</p></div></div>
    <div class="category-grid">
        <?php foreach ($categories as $category): ?>
            <?php $isActive = $selectedCategory && (int) $selectedCategory['id'] === (int) $category['id']; ?>
            <a class="category-card <?= $isActive ? 'category-card-active' : '' ?>" href="<?= e(route_url('catalog', ['category_id' => $category['id']])) ?>">
                <span class="category-icon"><?= e($category['icon']) ?></span>
                <strong><?= e($category['name']) ?></strong>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="info-card top-spaced">
    <div class="section-head"><div><h2><?= e($heading) ?></h2><p class="muted"><?= e($subheading) ?></p></div><span class="nav-user"><?= count($products) ?> product(s)</span></div>
    <?php if (!$products): ?>
        <div class="empty-state"><h3>No products found</h3><p>Try a different category or search keyword after running the catalog SQL migration.</p></div>
    <?php else: ?>
        <?php
            $fs = new \App\Services\FreshnessService();
            \App\Models\Product::refreshAllFreshness();
        ?>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <?php
                    $outOfStock = isset($product['availability']) && $product['availability'] === 'out_of_stock';
                    $expiry     = $product['expiry_date'] ?? null;
                    $fScore     = $fs->scoreFromExpiry($expiry);
                    $fLabel     = $fs->label($fScore);
                    $fColor     = $fs->statusColor($fScore);
                    $isExpired  = $fs->isExpired($expiry);
                    $daysLeft   = $fs->daysUntilExpiry($expiry);
                    $nonEdibleCategories = ['Cleaning Essentials', 'Personal Care'];
                    $isEdible   = !in_array($product['category_name'] ?? '', $nonEdibleCategories, true);
                ?>
                <article class="product-card<?= ($outOfStock || $isExpired) ? ' product-card-oos' : '' ?>">
                    <div class="product-image-wrap">
                        <?php if (!empty($product['image_url'])): ?>
                            <img src="<?= e($product['image_url']) ?>"
                                 alt="<?= e($product['name']) ?>"
                                 loading="lazy"
                                 style="width:100%;height:100%;object-fit:cover;border-radius:inherit;">
                        <?php else: ?>
                        <div class="product-image placeholder">
                            <span class="placeholder-icon"><?= e($product['category_icon'] ?? '') ?></span>
                            <span class="placeholder-letter"><?= e(mb_substr($product['name'], 0, 1)) ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($isExpired): ?>
                            <span class="oos-badge" style="background:#ef4444;">Expired</span>
                        <?php elseif ($outOfStock): ?>
                            <span class="oos-badge">Out of Stock</span>
                        <?php elseif ($expiry && $daysLeft !== null && $daysLeft <= 3): ?>
                            <span class="oos-badge" style="background:#f97316;">Expiring Soon</span>
                        <?php endif; ?>
                        <!-- Freshness score pill -->
                        <?php if ($isEdible): ?>
                        <span style="position:absolute;top:8px;left:8px;background:<?= $fColor ?>;color:#fff;font-size:0.7rem;font-weight:700;padding:0.2rem 0.5rem;border-radius:999px;box-shadow:0 2px 6px rgba(0,0,0,0.15);">
                            <?= $fScore ?>% Fresh
                        </span>
                        <?php endif; ?>
                    </div>
                    <div class="product-card-body">
                        <span class="mini-badge"><?= e($product['category_name']) ?></span>
                        <h3><?= e($product['name']) ?></h3>
                        <p><?= e($product['description']) ?></p>

                        <!-- Freshness bar -->
                        <?php if ($isEdible): ?>
                        <div style="margin:0.4rem 0 0.2rem;font-size:0.75rem;color:<?= $fColor ?>;font-weight:600;">
                            <?= e($fLabel) ?>
                            <div style="height:4px;background:#f0f0f0;border-radius:4px;margin-top:3px;">
                                <div style="width:<?= $fScore ?>%;height:100%;background:<?= $fColor ?>;border-radius:4px;transition:width 0.4s;"></div>
                            </div>
                        </div>

                        <!-- Expiry info -->
                        <?php if ($expiry): ?>
                            <div style="font-size:0.75rem;margin-bottom:0.3rem;color:<?= $fColor ?>;">
                                <?php if ($isExpired): ?>
                                    ⚠ <strong>Expired</strong> on <?= e(date('d M Y', strtotime($expiry))) ?>
                                <?php elseif ($daysLeft === 0): ?>
                                    ⚠ <strong>Expires today!</strong>
                                <?php elseif ($daysLeft <= 3): ?>
                                    ⏳ Expires in <strong><?= $daysLeft ?> day(s)</strong> (<?= e(date('d M', strtotime($expiry))) ?>)
                                <?php else: ?>
                                    📅 Best before: <?= e(date('d M Y', strtotime($expiry))) ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php endif; // isEdible ?>

                        <div class="product-stock">Stock: <?= (int) $product['stock'] ?></div>
                        <div class="product-card-foot">
                            <strong>Rs. <?= number_format((float) $product['price'], 2) ?></strong>
                            <?php if ($outOfStock || $isExpired): ?>
                                <button class="button button-small" type="button" disabled style="opacity:0.45;cursor:not-allowed;">
                                    <?= $isExpired ? 'Expired' : 'Out of Stock' ?>
                                </button>
                            <?php elseif (is_logged_in() && current_user()['role'] === 'customer'): ?>
                                <div
                                    data-product-id="<?= (int) $product['id'] ?>"
                                    data-stock="<?= (int) $product['stock'] ?>"
                                    style="min-width:120px;"
                                >
                                    <!-- SmartCart renders here -->
                                    <noscript>
                                        <form method="POST" action="<?= e(route_url('cart-add')) ?>">
                                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                            <input type="hidden" name="quantity" value="1">
                                            <button class="button button-small" type="submit">Add to Cart</button>
                                        </form>
                                    </noscript>
                                </div>
                            <?php else: ?>
                                <a class="button button-small" href="<?= e(route_url('login')) ?>">Login</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>