<section class="page-header">
    <div>
        <p class="eyebrow">Admin › Products</p>
        <h1>Add New Product</h1>
        <p class="muted">Fill in the details below to add a product to the catalog.</p>
    </div>
    <a class="button button-secondary" href="<?= e(route_url('admin-products')) ?>">← Back to Products</a>
</section>

<section class="info-card">
    <form method="POST" action="<?= e(route_url('admin-product-store')) ?>" class="form-grid two-columns">
        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

        <label class="full-width">
            <span>Product Name <span style="color:var(--red)">*</span></span>
            <input type="text" name="name" value="<?= e(old('name')) ?>" required placeholder="e.g. Amul Butter 500g">
        </label>

        <label>
            <span>Category <span style="color:var(--red)">*</span></span>
            <select name="category_id" required>
                <option value="">Select category</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= (int)old('category_id') === (int)$cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['icon'] ?? '') ?> <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            <span>Price (₹) <span style="color:var(--red)">*</span></span>
            <input type="number" name="price" value="<?= e(old('price', '0')) ?>" min="0" step="0.01" required>
        </label>

        <label>
            <span>Stock Quantity</span>
            <input type="number" name="stock" value="<?= e(old('stock', '0')) ?>" min="0">
        </label>

        <label>
            <span>Availability</span>
            <select name="availability">
                <option value="available" <?= old('availability', 'available') === 'available' ? 'selected' : '' ?>>Available</option>
                <option value="out_of_stock" <?= old('availability') === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
            </select>
        </label>

        <label>
            <span>Image URL</span>
            <input type="url" name="image_url"
                   value="<?= e(old('image_url')) ?>"
                   placeholder="Leave blank — category icon shown automatically">
            <small style="color:var(--muted);font-size:0.78rem;">Optional. Leave blank to use the category icon as the product thumbnail.</small>
        </label>

        <label>
            <span>Expiry / Best-Before Date</span>
            <input type="date" name="expiry_date" value="<?= e(old('expiry_date')) ?>"
                   min="<?= date('Y-m-d') ?>" title="Leave blank for non-perishable items">
            <small style="color:var(--muted,#888);font-size:0.78rem;">Leave blank for non-perishable items. Freshness score is calculated automatically.</small>
        </label>

        <label class="full-width">
            <span>Description</span>
            <textarea name="description" rows="3" placeholder="Brief product description..."><?= e(old('description')) ?></textarea>
        </label>

        <label>
            <span>Health Tags</span>
            <input type="text" name="health_tags" value="<?= e(old('health_tags')) ?>"
                   placeholder="e.g. healthy, organic, protein, low sugar">
            <small style="color:var(--muted,#888);font-size:0.78rem;">
                Comma-separated. Used for "Healthy Picks" section. Tags: healthy, organic, protein, low sugar, fitness snacks
            </small>
        </label>

        <label>
            <span>Event Tag</span>
            <select name="event_tag">
                <option value="">None</option>
                <?php foreach (['birthday','diwali','holi','christmas','new_year'] as $ev): ?>
                    <option value="<?= $ev ?>" <?= old('event_tag') === $ev ? 'selected' : '' ?>>
                        <?= ucwords(str_replace('_',' ',$ev)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small style="color:var(--muted,#888);font-size:0.78rem;">Seasonal event recommendation — shown on dashboard during the event window.</small>
        </label>

        <div class="full-width button-row">
            <button class="button" type="submit">Add Product</button>
            <a class="button button-secondary" href="<?= e(route_url('admin-products')) ?>">Cancel</a>
        </div>
    </form>
</section>

<script>
(function () {
    var urlInput = document.getElementById('create-image-url');
    var wrap     = document.getElementById('create-preview-wrap');
    var img      = document.getElementById('create-preview-img');
    var btn      = document.getElementById('btn-create-preview');
    if (btn) {
        btn.addEventListener('click', function () {
            var url = urlInput.value.trim();
            if (!url) { wrap.style.display = 'none'; return; }
            img.src = url;
            wrap.style.display = 'block';
        });
    }
})();
</script>