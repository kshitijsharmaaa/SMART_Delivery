<section class="page-header">
    <div>
        <p class="eyebrow">Admin › Coupons</p>
        <h1>Edit Coupon: <span style="font-family:monospace;"><?= e($coupon['code']) ?></span></h1>
    </div>
    <a class="button button-secondary" href="<?= e(route_url('admin-coupons')) ?>">← Back</a>
</section>

<section class="info-card" style="max-width:620px;">
    <form method="POST" action="<?= e(route_url('admin-coupon-update')) ?>" class="form-grid two-columns">
        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= (int)$coupon['id'] ?>">

        <label>
            <span>Coupon Code <span style="color:var(--red);">*</span></span>
            <input type="text" name="code" value="<?= e(old('code', $coupon['code'])) ?>"
                   required style="text-transform:uppercase;font-family:monospace;letter-spacing:.08em;"
                   oninput="this.value=this.value.toUpperCase()">
        </label>

        <label>
            <span>Type <span style="color:var(--red);">*</span></span>
            <select name="type" id="coupon-type" onchange="toggleCategoryField()" required>
                <?php foreach (['percent','flat','free_delivery','category'] as $t): ?>
                <option value="<?= $t ?>" <?= old('type', $coupon['type']) === $t ? 'selected' : '' ?>>
                    <?= \App\Models\Coupon::typeLabel($t) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            <span>Value</span>
            <input type="number" name="value" value="<?= e(old('value', $coupon['value'])) ?>"
                   min="0" step="0.01">
        </label>

        <label>
            <span>Max Discount ₹</span>
            <input type="number" name="max_discount" value="<?= e(old('max_discount', $coupon['max_discount'] ?? '')) ?>"
                   min="0" step="1" placeholder="No cap">
        </label>

        <label id="category-tag-row">
            <span>Category Tag</span>
            <input type="text" name="category_tag"
                   value="<?= e(old('category_tag', $coupon['category_tag'] ?? '')) ?>"
                   placeholder="e.g. healthy">
        </label>

        <label>
            <span>Min Order Amount ₹</span>
            <input type="number" name="min_order_amount"
                   value="<?= e(old('min_order_amount', $coupon['min_order_amount'])) ?>"
                   min="0" step="1">
        </label>

        <label>
            <span>Valid From <span style="color:var(--red);">*</span></span>
            <input type="date" name="valid_from"
                   value="<?= e(old('valid_from', $coupon['valid_from'])) ?>" required>
        </label>

        <label>
            <span>Valid To <span style="color:var(--red);">*</span></span>
            <input type="date" name="valid_to"
                   value="<?= e(old('valid_to', $coupon['valid_to'])) ?>" required>
        </label>

        <label>
            <span>Total Usage Limit</span>
            <input type="number" name="usage_limit"
                   value="<?= e(old('usage_limit', $coupon['usage_limit'] ?? '')) ?>"
                   min="1" placeholder="Unlimited">
        </label>

        <label>
            <span>Per-User Limit</span>
            <input type="number" name="per_user_limit"
                   value="<?= e(old('per_user_limit', $coupon['per_user_limit'])) ?>"
                   min="1" required>
        </label>

        <label class="full-width">
            <span>Description</span>
            <input type="text" name="description"
                   value="<?= e(old('description', $coupon['description'] ?? '')) ?>">
        </label>

        <div style="display:flex;gap:1.2rem;align-items:center;">
            <label style="display:flex;align-items:center;gap:0.4rem;cursor:pointer;">
                <input type="checkbox" name="active" value="1"
                       <?= (int)($coupon['active'] ?? 1) ? 'checked' : '' ?>>
                <span>Active</span>
            </label>
            <label style="display:flex;align-items:center;gap:0.4rem;cursor:pointer;">
                <input type="checkbox" name="is_birthday" value="1"
                       <?= (int)($coupon['is_birthday'] ?? 0) ? 'checked' : '' ?>>
                <span>🎂 Birthday Coupon</span>
            </label>
        </div>

        <div class="full-width button-row">
            <button class="button" type="submit">Save Changes</button>
            <a class="button button-secondary" href="<?= e(route_url('admin-coupons')) ?>">Cancel</a>
        </div>
    </form>
</section>

<script>
function toggleCategoryField() {
    var type  = document.getElementById('coupon-type').value;
    var row   = document.getElementById('category-tag-row');
    row.style.display = type === 'category' ? '' : 'none';
}
toggleCategoryField();
</script>
