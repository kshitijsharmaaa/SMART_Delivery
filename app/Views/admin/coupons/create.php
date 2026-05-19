<section class="page-header">
    <div>
        <p class="eyebrow">Admin › Coupons</p>
        <h1>Create Coupon</h1>
    </div>
    <a class="button button-secondary" href="<?= e(route_url('admin-coupons')) ?>">← Back</a>
</section>

<section class="info-card" style="max-width:620px;">
    <form method="POST" action="<?= e(route_url('admin-coupon-store')) ?>" class="form-grid two-columns">
        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

        <label>
            <span>Coupon Code <span style="color:var(--red);">*</span></span>
            <input type="text" name="code" value="<?= e(old('code')) ?>"
                   placeholder="e.g. SAVE100" required
                   style="text-transform:uppercase;font-family:monospace;letter-spacing:.08em;"
                   oninput="this.value=this.value.toUpperCase()">
        </label>

        <label>
            <span>Type <span style="color:var(--red);">*</span></span>
            <select name="type" id="coupon-type" onchange="toggleCategoryField()" required>
                <option value="percent"       <?= old('type') === 'percent'       ? 'selected' : '' ?>>% Percentage Discount</option>
                <option value="flat"          <?= old('type') === 'flat'          ? 'selected' : '' ?>>₹ Flat Discount</option>
                <option value="free_delivery" <?= old('type') === 'free_delivery' ? 'selected' : '' ?>>🚚 Free Delivery</option>
                <option value="category"      <?= old('type') === 'category'      ? 'selected' : '' ?>>🏷️ Category Discount</option>
            </select>
        </label>

        <label>
            <span>Value</span>
            <input type="number" name="value" value="<?= e(old('value', '0')) ?>"
                   min="0" step="0.01" placeholder="e.g. 10 for 10% or ₹10">
            <small style="color:var(--muted);font-size:0.76rem;">Leave 0 for Free Delivery type.</small>
        </label>

        <label>
            <span>Max Discount ₹ (for % coupons)</span>
            <input type="number" name="max_discount" value="<?= e(old('max_discount')) ?>"
                   min="0" step="1" placeholder="Leave blank = no cap">
        </label>

        <label id="category-tag-row" style="display:none;">
            <span>Category Tag</span>
            <input type="text" name="category_tag" value="<?= e(old('category_tag')) ?>"
                   placeholder="e.g. healthy (matches product health_tags)">
            <small style="color:var(--muted);font-size:0.76rem;">Must match a product health_tag value.</small>
        </label>

        <label>
            <span>Min Order Amount ₹</span>
            <input type="number" name="min_order_amount" value="<?= e(old('min_order_amount', '0')) ?>"
                   min="0" step="1" placeholder="0 = no minimum">
        </label>

        <label>
            <span>Valid From <span style="color:var(--red);">*</span></span>
            <input type="date" name="valid_from" value="<?= e(old('valid_from', date('Y-m-d'))) ?>" required>
        </label>

        <label>
            <span>Valid To <span style="color:var(--red);">*</span></span>
            <input type="date" name="valid_to" value="<?= e(old('valid_to')) ?>" required>
        </label>

        <label>
            <span>Total Usage Limit</span>
            <input type="number" name="usage_limit" value="<?= e(old('usage_limit')) ?>"
                   min="1" placeholder="Leave blank = unlimited">
        </label>

        <label>
            <span>Per-User Limit</span>
            <input type="number" name="per_user_limit" value="<?= e(old('per_user_limit', '1')) ?>"
                   min="1" required>
        </label>

        <label class="full-width">
            <span>Description</span>
            <input type="text" name="description" value="<?= e(old('description')) ?>"
                   placeholder="Short note shown to customers e.g. 10% OFF on your birthday!">
        </label>

        <div style="display:flex;gap:1.2rem;align-items:center;">
            <label style="display:flex;align-items:center;gap:0.4rem;cursor:pointer;">
                <input type="checkbox" name="active" value="1" <?= old('active', '1') ? 'checked' : '' ?>>
                <span>Active</span>
            </label>
            <label style="display:flex;align-items:center;gap:0.4rem;cursor:pointer;">
                <input type="checkbox" name="is_birthday" value="1" <?= old('is_birthday') ? 'checked' : '' ?>>
                <span>🎂 Birthday Coupon</span>
            </label>
        </div>

        <div class="full-width button-row">
            <button class="button" type="submit">Create Coupon</button>
            <a class="button button-secondary" href="<?= e(route_url('admin-coupons')) ?>">Cancel</a>
        </div>
    </form>
</section>

<script>
function toggleCategoryField() {
    var type = document.getElementById('coupon-type').value;
    document.getElementById('category-tag-row').style.display =
        type === 'category' ? '' : 'none';
}
toggleCategoryField();
</script>
