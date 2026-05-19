<section class="page-header">
    <div>
        <p class="eyebrow">Admin › Catalog</p>
        <h1>Manage Categories</h1>
        <p class="muted">Create and organise product categories. Categories with products cannot be deleted.</p>
    </div>
    <a class="button button-secondary" href="<?= e(route_url('admin-products')) ?>">← Back to Products</a>
</section>

<section class="grid-section two-up" style="align-items:start;">

    <section class="info-card">
        <div class="section-head"><h2>Add New Category</h2></div>
        <form method="POST" action="<?= e(route_url('admin-category-store')) ?>" class="form-grid">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <label>
                <span>Category Name <span style="color:var(--red)">*</span></span>
                <input type="text" name="name" required placeholder="e.g. Organic & Premium">
            </label>
            <label>
                <span>Emoji Icon</span>
                <input type="text" name="icon" maxlength="10" placeholder="🌿">
                <small class="muted">Optional single emoji used in the catalog.</small>
            </label>
            <div><button class="button" type="submit">Create Category</button></div>
        </form>
    </section>

    <section class="info-card" style="padding:0;overflow:hidden;">
        <div class="section-head" style="padding:1.2rem 1.4rem 0;"><h2>Existing Categories</h2></div>
        <div class="responsive-table">
            <table>
                <thead>
                    <tr><th>Icon</th><th>Name</th><th>Products</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if (!$categories): ?>
                    <tr><td colspan="4" class="muted" style="text-align:center;padding:2rem;">No categories yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td style="font-size:1.4rem;"><?= e($cat['icon'] ?? '') ?></td>
                        <td><strong><?= e($cat['name']) ?></strong></td>
                        <td><?= (int)($cat['product_count'] ?? 0) ?></td>
                        <td>
                            <div class="button-row" style="gap:0.4rem;">
                                <button class="button button-small button-secondary"
                                    onclick="openEditCategory(<?= (int)$cat['id'] ?>, <?= e(json_encode($cat['name'])) ?>, <?= e(json_encode($cat['icon'] ?? '')) ?>)">
                                    Edit
                                </button>
                                <?php if ((int)($cat['product_count'] ?? 0) === 0): ?>
                                    <form method="POST" action="<?= e(route_url('admin-category-delete')) ?>" onsubmit="return confirm('Delete this category?');" style="display:inline;">
                                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="category_id" value="<?= (int)$cat['id'] ?>">
                                        <button class="button button-small" type="submit" style="background:var(--red);color:#fff;border-color:var(--red);">Delete</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted" style="font-size:0.8rem;">Has products</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

</section>

<!-- Inline edit modal -->
<div id="editCategoryModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.45);z-index:100;align-items:center;justify-content:center;">
    <div class="info-card" style="width:min(420px,90vw);margin:0;">
        <div class="section-head"><h2>Edit Category</h2><button onclick="document.getElementById('editCategoryModal').style.display='none';" style="background:none;border:none;cursor:pointer;font-size:1.2rem;">✕</button></div>
        <form method="POST" action="<?= e(route_url('admin-category-update')) ?>" class="form-grid" style="margin-top:1rem;">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="category_id" id="editCatId">
            <label>
                <span>Category Name</span>
                <input type="text" name="name" id="editCatName" required>
            </label>
            <label>
                <span>Emoji Icon</span>
                <input type="text" name="icon" id="editCatIcon" maxlength="10">
            </label>
            <div class="button-row">
                <button class="button" type="submit">Save Changes</button>
                <button class="button button-secondary" type="button" onclick="document.getElementById('editCategoryModal').style.display='none';">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditCategory(id, name, icon) {
    document.getElementById('editCatId').value = id;
    document.getElementById('editCatName').value = name;
    document.getElementById('editCatIcon').value = icon;
    document.getElementById('editCategoryModal').style.display = 'flex';
}
</script>
