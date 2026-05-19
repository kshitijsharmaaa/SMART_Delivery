<section class="page-header">
    <div>
        <p class="eyebrow">Admin › Products</p>
        <h1>Edit Product</h1>
        <p class="muted">Update details for <strong><?= e($product['name']) ?></strong>.</p>
    </div>
    <a class="button button-secondary" href="<?= e(route_url('admin-products')) ?>">← Back to Products</a>
</section>

<section class="info-card">
    <form method="POST" action="<?= e(route_url('admin-product-update')) ?>" class="form-grid two-columns" id="edit-form">
        <input type="hidden" name="_token"     value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">

        <label class="full-width">
            <span>Product Name <span style="color:var(--red)">*</span></span>
            <input type="text" name="name" value="<?= e(old('name', $product['name'])) ?>" required>
        </label>

        <label>
            <span>Category <span style="color:var(--red)">*</span></span>
            <select name="category_id" required>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>"
                            <?= (int) $product['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['icon'] ?? '') ?> <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            <span>Price (₹)</span>
            <input type="number" name="price" value="<?= e(old('price', $product['price'])) ?>" min="0" step="0.01">
        </label>

        <label>
            <span>Stock Quantity</span>
            <input type="number" name="stock" value="<?= e(old('stock', $product['stock'])) ?>" min="0">
        </label>

        <label>
            <span>Availability</span>
            <select name="availability">
                <?php $curAvail = $product['availability'] ?? 'available'; ?>
                <option value="available"    <?= $curAvail === 'available'    ? 'selected' : '' ?>>Available</option>
                <option value="out_of_stock" <?= $curAvail === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
            </select>
        </label>

        <label>
            <span>Image URL</span>
            <input type="url" name="image_url"
                   value="<?= e(old('image_url', $product['image_url'] ?? '')) ?>"
                   placeholder="Leave blank — category icon shown automatically">
            <small style="color:var(--muted);font-size:0.78rem;">Optional. Leave blank to show the category icon placeholder.</small>
        </label>

        <!-- Expiry / Freshness -->
        <label>
            <span>Expiry / Best-Before Date</span>
            <?php
                $fs             = new \App\Services\FreshnessService();
                $existingExpiry = $product['expiry_date'] ?? '';
                $fsScore        = $fs->scoreFromExpiry($existingExpiry ?: null);
                $fsLabel        = $fs->label($fsScore);
                $fsColor        = $fs->statusColor($fsScore);
            ?>
            <input type="date" name="expiry_date"
                   value="<?= e(old('expiry_date', $existingExpiry)) ?>"
                   title="Leave blank for non-perishable items">
            <?php if ($existingExpiry): ?>
                <small style="color:<?= $fsColor ?>;font-weight:600;font-size:0.8rem;">
                    Freshness: <?= $fsScore ?>/100 — <?= e($fsLabel) ?>
                    <?php $days = $fs->daysUntilExpiry($existingExpiry); ?>
                    <?php if ($days !== null): ?>
                        (<?= $days >= 0 ? $days . ' day(s) left' : abs($days) . ' day(s) ago — EXPIRED' ?>)
                    <?php endif; ?>
                </small>
            <?php else: ?>
                <small style="color:var(--muted);font-size:0.78rem;">No expiry set — freshness: 100/100</small>
            <?php endif; ?>
        </label>

        <label class="full-width">
            <span>Description</span>
            <textarea name="description" rows="3"><?= e(old('description', $product['description'] ?? '')) ?></textarea>
        </label>

        <label>
            <span>Health Tags</span>
            <input type="text" name="health_tags"
                   value="<?= e(old('health_tags', $product['health_tags'] ?? '')) ?>"
                   placeholder="e.g. healthy, organic, protein, low sugar">
            <small style="color:var(--muted);font-size:0.78rem;">
                Comma-separated tags for the "Healthy Picks Under ₹500" dashboard section.
            </small>
        </label>

        <label>
            <span>Event Tag</span>
            <select name="event_tag">
                <option value="">None</option>
                <?php
                    $curEventTag = old('event_tag', $product['event_tag'] ?? '');
                    foreach (['birthday','diwali','holi','christmas','new_year'] as $ev):
                ?>
                    <option value="<?= $ev ?>" <?= $curEventTag === $ev ? 'selected' : '' ?>>
                        <?= ucwords(str_replace('_',' ', $ev)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small style="color:var(--muted);font-size:0.78rem;">
                Auto-shown on customer dashboard during the event window.
            </small>
        </label>

        <div class="full-width button-row">
            <button class="button" type="submit">Save Changes</button>
            <a class="button button-secondary" href="<?= e(route_url('admin-products')) ?>">Cancel</a>
        </div>
    </form>
</section>

