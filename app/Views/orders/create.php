<section class="page-header">
    <div>
        <p class="eyebrow">Order Placement</p>
        <h1>Create a Delivery Order</h1>
        <p class="muted">Enter sender, receiver, and package details. The system will generate freshness and tracking information automatically.</p>
    </div>
</section>

<section class="info-card">
    <form method="POST" action="<?= e(route_url('order-create')) ?>" class="form-grid two-columns">
        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

        <label>
            <span>Item Name</span>
            <input type="text" name="item_name" value="<?= e(old('item_name')) ?>" required>
        </label>

        <label>
            <span>Category</span>
            <select name="category" required>
                <option value="">Select a category</option>
                <?php foreach (config('product_categories') as $category): ?>
                    <option value="<?= e($category) ?>" <?= selected_option((string) old('category'), $category) ?>><?= e($category) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            <span>Quantity</span>
            <input type="number" name="quantity" min="1" value="<?= e((string) old('quantity', '1')) ?>" required>
        </label>

        <label>
            <span>Special Instructions</span>
            <input type="text" name="special_instructions" value="<?= e(old('special_instructions')) ?>" placeholder="Example: Keep cool and avoid tilting">
        </label>

        <label>
            <span>Sender Name</span>
            <input type="text" name="sender_name" value="<?= e(old('sender_name')) ?>" required>
        </label>

        <label>
            <span>Sender Phone</span>
            <input type="text" name="sender_phone" value="<?= e(old('sender_phone')) ?>" required>
        </label>

        <label>
            <span>Receiver Name</span>
            <input type="text" name="receiver_name" value="<?= e(old('receiver_name')) ?>" required>
        </label>

        <label>
            <span>Receiver Phone</span>
            <input type="text" name="receiver_phone" value="<?= e(old('receiver_phone')) ?>" required>
        </label>

        <label class="full-width">
            <span>Pickup Address</span>
            <textarea name="pickup_address" rows="3" required><?= e(old('pickup_address')) ?></textarea>
        </label>

        <label class="full-width">
            <span>Delivery Address</span>
            <textarea name="delivery_address" rows="3" required><?= e(old('delivery_address')) ?></textarea>
        </label>

        <fieldset class="full-width check-grid">
            <legend>Handling Indicators</legend>
            <?php
            $oldBadges = (array) old('handling_badges', []);
            foreach (config('handling_badges') as $badge):
            ?>
                <label class="check-pill">
                    <input type="checkbox" name="handling_badges[]" value="<?= e($badge) ?>" <?= checked_value($badge, $oldBadges) ?>>
                    <span><?= e($badge) ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>

        <div class="full-width">
            <button class="button" type="submit">Place Order and Start Tracking</button>
        </div>
    </form>
</section>