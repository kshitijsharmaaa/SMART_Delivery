<?php
$expiringNow = \App\Models\Product::expiringProducts(3);
if ($expiringNow):
    $expired  = array_filter($expiringNow, fn($p) => (new \App\Services\FreshnessService())->isExpired($p['expiry_date']));
    $soonList = array_filter($expiringNow, fn($p) => !(new \App\Services\FreshnessService())->isExpired($p['expiry_date']));
?>
<div style="margin-bottom:1.2rem;border-radius:10px;overflow:hidden;">
    <?php if ($expired): ?>
    <div style="background:rgba(248,113,113,0.08);border:1px solid #fca5a5;border-radius:10px;padding:1rem 1.2rem;margin-bottom:0.6rem;">
        <strong style="color:var(--red);">⚠ Expired Products (<?= count($expired) ?>)</strong>
        <div style="margin-top:0.5rem;font-size:0.85rem;color:var(--red);">
            <?php foreach ($expired as $ep): ?>
                <span style="display:inline-block;background:rgba(248,113,113,0.12);border-radius:6px;padding:0.2rem 0.6rem;margin:0.2rem;">
                    <?= e($ep['name']) ?> — expired <?= e(date('d M Y', strtotime($ep['expiry_date']))) ?>
                </span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($soonList): ?>
    <div style="background:rgba(251,146,60,0.07);border:1px solid #fdba74;border-radius:10px;padding:1rem 1.2rem;">
        <strong style="color:#fb923c;">🕐 Expiring Within 3 Days (<?= count($soonList) ?>)</strong>
        <div style="margin-top:0.5rem;font-size:0.85rem;color:#fb923c;">
            <?php $fs2 = new \App\Services\FreshnessService(); foreach ($soonList as $sp): $d = $fs2->daysUntilExpiry($sp['expiry_date']); ?>
                <span style="display:inline-block;background:rgba(251,146,60,0.10);border-radius:6px;padding:0.2rem 0.6rem;margin:0.2rem;">
                    <?= e($sp['name']) ?> — <?= $d === 0 ? 'today' : $d . ' day(s)' ?>
                </span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<section class="page-header">
    <div>
        <p class="eyebrow">Admin › Catalog</p>
        <h1>Manage Products</h1>
        <p class="muted">Add, edit, delete products and manage images.</p>
    </div>
    <div class="button-row">

        <a class="button button-secondary" href="<?= e(route_url('admin-categories')) ?>">Manage Categories</a>
        <a class="button" href="<?= e(route_url('admin-product-create')) ?>">+ Add Product</a>
    </div>
</section>


<?php $s = $search ?? []; ?>

<!-- ── Search & Filter Bar ─────────────────────────────────────────────── -->
<section class="info-card" style="margin-bottom:1.2rem;padding:1rem 1.2rem;">
    <form method="GET" action="index.php"
          style="display:flex;flex-wrap:wrap;gap:0.7rem;align-items:flex-end;">
        <input type="hidden" name="page" value="admin-products">
        <label style="flex:2;min-width:180px;">
            <span style="font-size:0.8rem;font-weight:600;color:var(--muted);">Search</span>
            <input type="text" name="q" value="<?= e($s['q'] ?? '') ?>"
                   placeholder="Search by name or description…"
                   style="padding:0.45rem 0.7rem;border:1px solid var(--line);border-radius:8px;font-size:0.88rem;width:100%;">
        </label>

        <label style="flex:1;min-width:140px;">
            <span style="font-size:0.8rem;font-weight:600;color:var(--muted);">Category</span>
            <select name="category_id"
                    style="padding:0.45rem 0.7rem;border:1px solid var(--line);border-radius:8px;font-size:0.88rem;width:100%;">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>"
                            <?= ((int)($s['category_id'] ?? 0)) === (int)$cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label style="min-width:130px;">
            <span style="font-size:0.8rem;font-weight:600;color:var(--muted);">Availability</span>
            <select name="availability"
                    style="padding:0.45rem 0.7rem;border:1px solid var(--line);border-radius:8px;font-size:0.88rem;width:100%;">
                <option value="">All</option>
                <option value="available"    <?= ($s['availability'] ?? '') === 'available'    ? 'selected' : '' ?>>Available</option>
                <option value="out_of_stock" <?= ($s['availability'] ?? '') === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
            </select>
        </label>

        <label style="min-width:90px;">
            <span style="font-size:0.8rem;font-weight:600;color:var(--muted);">Min ₹</span>
            <input type="number" name="price_min" value="<?= e($s['price_min'] ?? '') ?>" min="0" step="1"
                   style="padding:0.45rem 0.7rem;border:1px solid var(--line);border-radius:8px;font-size:0.88rem;width:100%;">
        </label>

        <label style="min-width:90px;">
            <span style="font-size:0.8rem;font-weight:600;color:var(--muted);">Max ₹</span>
            <input type="number" name="price_max" value="<?= e($s['price_max'] ?? '') ?>" min="0" step="1"
                   style="padding:0.45rem 0.7rem;border:1px solid var(--line);border-radius:8px;font-size:0.88rem;width:100%;">
        </label>

        <label style="min-width:130px;">
            <span style="font-size:0.8rem;font-weight:600;color:var(--muted);">Sort</span>
            <select name="sort"
                    style="padding:0.45rem 0.7rem;border:1px solid var(--line);border-radius:8px;font-size:0.88rem;width:100%;">
                <option value="newest"    <?= ($s['sort'] ?? 'newest') === 'newest'    ? 'selected' : '' ?>>Newest First</option>
                <option value="name_asc"  <?= ($s['sort'] ?? '') === 'name_asc'        ? 'selected' : '' ?>>Name A–Z</option>
                <option value="price_asc" <?= ($s['sort'] ?? '') === 'price_asc'       ? 'selected' : '' ?>>Price Low–High</option>
                <option value="price_desc"<?= ($s['sort'] ?? '') === 'price_desc'      ? 'selected' : '' ?>>Price High–Low</option>
                <option value="stock_asc" <?= ($s['sort'] ?? '') === 'stock_asc'       ? 'selected' : '' ?>>Stock Low–High</option>
            </select>
        </label>

        <div style="display:flex;gap:0.5rem;align-items:flex-end;">
            <button class="button" type="submit" style="padding:0.45rem 1rem;font-size:0.88rem;">Search</button>
            <a class="button button-secondary" href="<?= e(route_url('admin-products')) ?>"
               style="padding:0.45rem 0.8rem;font-size:0.88rem;">Reset</a>
        </div>
    </form>

    <?php if (!empty($s['q']) || !empty($s['category_id']) || !empty($s['availability'])): ?>
    <p style="margin:0.6rem 0 0;font-size:0.83rem;color:var(--muted);">
        Showing <strong><?= (int)($search['total_count'] ?? count($products)) ?></strong> product(s)
        <?php if (!empty($s['q'])): ?> matching "<em><?= e($s['q']) ?></em>"<?php endif; ?>
        &nbsp;
        <a href="<?= e(route_url('admin-products')) ?>" style="font-size:0.8rem;">Clear filters</a>
    </p>
    <?php endif; ?>
</section>

<!-- ── Product Table ──────────────────────────────────────────────────── -->
<section class="info-card" style="padding:0;overflow:hidden;">
    <div class="responsive-table">
        <table>
            <thead>
                <tr>
                    <th style="width:56px;">Image</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Freshness</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php
                $fs = new \App\Services\FreshnessService();
                \App\Models\Product::refreshAllFreshness();
            ?>
            <?php if (!$products): ?>
                <tr><td colspan="8" class="muted" style="text-align:center;padding:2rem;">
                    No products found. <a href="<?= e(route_url('admin-product-create')) ?>">Add the first one.</a>
                </td></tr>
            <?php endif; ?>
            <?php foreach ($products as $p): ?>
                <?php
                    $expiry    = $p['expiry_date'] ?? null;
                    $fScore    = $fs->scoreFromExpiry($expiry);
                    $fLabel    = $fs->label($fScore);
                    $fColor    = $fs->statusColor($fScore);
                    $isExpired = $fs->isExpired($expiry);
                    $avail     = $p['availability'] ?? 'available';
                    $hasImg    = !empty($p['image_url']) && !str_contains($p['image_url'], 'placehold.co');
                ?>
                <tr <?= $isExpired ? 'style="background:rgba(239,68,68,0.05);"' : '' ?>>

                    <!-- Thumbnail -->
                    <td style="padding:0.5rem;">
                        <?php if ($hasImg): ?>
                            <img src="<?= e($p['image_url']) ?>"
                                 alt="<?= e($p['name']) ?>"
                                 loading="lazy"
                                 style="width:48px;height:48px;object-fit:cover;border-radius:8px;border:1px solid var(--line);">
                        <?php else: ?>
                        <div style="width:48px;height:48px;background:var(--surface);border-radius:8px;
                                    border:1px solid var(--line);display:flex;flex-direction:column;
                                    align-items:center;justify-content:center;gap:2px;">
                            <span style="font-size:1.4rem;line-height:1;"><?= e($p['category_icon'] ?? '📦') ?></span>
                            <span style="font-size:0.55rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:0.05em;"><?= e(mb_substr($p['name'],0,1)) ?></span>
                        </div>
                        <?php endif; ?>
                    </td>

                    <td>
                        <strong><?= e($p['name']) ?></strong>
                        <?php if ($p['description']): ?>
                            <br><small class="muted"><?= e(mb_strimwidth($p['description'], 0, 55, '…')) ?></small>
                        <?php endif; ?>
                        <?php if (!empty($p['health_tags'])): ?>
                            <br><small style="color:#16a34a;font-size:0.72rem;">🌿 <?= e($p['health_tags']) ?></small>
                        <?php endif; ?>
                    </td>

                    <td><?= e($p['category_icon'] ?? '') ?> <?= e($p['category_name']) ?></td>
                    <td>₹<?= number_format((float)$p['price'], 2) ?></td>
                    <td><?= (int)$p['stock'] ?></td>

                    <td>
                        <span style="font-size:0.82rem;font-weight:700;color:<?= $fColor ?>;">
                            <?= $fScore ?>/100
                        </span>
                        <br><small style="color:<?= $fColor ?>;font-size:0.75rem;"><?= e($fLabel) ?></small>
                    </td>

                    <td>
                        <span class="badge <?= $avail === 'available' ? 'badge-green' : 'badge-red' ?>">
                            <?= $avail === 'available' ? 'Available' : 'Out of Stock' ?>
                        </span>
                    </td>

                    <td>
                        <div class="button-row" style="gap:0.4rem;flex-wrap:nowrap;">
                            <a class="button button-small button-secondary"
                               href="<?= e(route_url('admin-product-edit', ['id' => $p['id']])) ?>">Edit</a>

                            <form method="POST" action="<?= e(route_url('admin-product-availability')) ?>"
                                  style="display:inline;">
                                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                                <?php if ($avail === 'available'): ?>
                                    <input type="hidden" name="availability" value="out_of_stock">
                                    <button class="button button-small button-secondary" type="submit"
                                            style="color:var(--red);">Mark OOS</button>
                                <?php else: ?>
                                    <input type="hidden" name="availability" value="available">
                                    <button class="button button-small button-secondary" type="submit"
                                            style="color:var(--green);">Mark Available</button>
                                <?php endif; ?>
                            </form>

                            <form method="POST" action="<?= e(route_url('admin-product-delete')) ?>"
                                  onsubmit="return confirm('Delete this product?');" style="display:inline;">
                                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                                <button class="button button-small" type="submit"
                                        style="background:var(--red);color:#fff;border-color:var(--red);">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- ── Pagination ─────────────────────────────────────────────────────── -->
<?php if (!empty($search['total_pages']) && $search['total_pages'] > 1): ?>
<div style="display:flex;justify-content:center;align-items:center;gap:0.4rem;margin-top:1.5rem;flex-wrap:wrap;">
    <?php
        $cur = (int)($search['page'] ?? 1);
        $tot = (int)$search['total_pages'];

        // Build base filter params — NEVER include 'page' key here (it is the route name)
        // Use 'pno' for page number to avoid collision with the router's 'page' param
        $base = [];
        if (!empty($s['q']))            $base['q']            = $s['q'];
        if (!empty($s['category_id']))  $base['category_id']  = $s['category_id'];
        if (!empty($s['availability'])) $base['availability']  = $s['availability'];
        if (!empty($s['price_min']))    $base['price_min']     = $s['price_min'];
        if (!empty($s['price_max']))    $base['price_max']     = $s['price_max'];
        if (!empty($s['sort']) && $s['sort'] !== 'newest') $base['sort'] = $s['sort'];

        // ‹ Prev
        if ($cur > 1):
            $url = route_url('admin-products', array_merge($base, ['pno' => $cur - 1]));
    ?>
        <a href="<?= e($url) ?>"
           style="padding:0.4rem 0.8rem;border-radius:8px;font-size:0.9rem;font-weight:700;
                  background:var(--surface);color:var(--text);border:1px solid var(--line);
                  text-decoration:none;">‹</a>
    <?php endif; ?>

    <?php
        // Smart window: first page, last page, current ±2, ellipsis for gaps
        $window = [];
        for ($pg = 1; $pg <= $tot; $pg++) {
            if ($pg === 1 || $pg === $tot || abs($pg - $cur) <= 2) {
                $window[] = $pg;
            }
        }
        $prev = null;
        foreach ($window as $pg):
            if ($prev !== null && $pg - $prev > 1): ?>
                <span style="padding:0 0.2rem;color:var(--muted);font-size:0.85rem;line-height:2;">…</span>
            <?php endif;
            $active = ($pg === $cur);
            $url    = route_url('admin-products', array_merge($base, ['pno' => $pg]));
    ?>
        <a href="<?= e($url) ?>"
           style="padding:0.4rem 0.75rem;border-radius:8px;font-size:0.85rem;font-weight:600;
                  background:<?= $active ? 'var(--accent)' : 'var(--surface)' ?>;
                  color:<?= $active ? '#fff' : 'var(--text)' ?>;
                  border:1px solid <?= $active ? 'var(--accent)' : 'var(--line)' ?>;
                  text-decoration:none;min-width:2rem;text-align:center;display:inline-block;">
            <?= $pg ?>
        </a>
    <?php $prev = $pg; endforeach; ?>

    <?php if ($cur < $tot):
        $url = route_url('admin-products', array_merge($base, ['pno' => $cur + 1]));
    ?>
        <a href="<?= e($url) ?>"
           style="padding:0.4rem 0.8rem;border-radius:8px;font-size:0.9rem;font-weight:700;
                  background:var(--surface);color:var(--text);border:1px solid var(--line);
                  text-decoration:none;">›</a>
    <?php endif; ?>
</div>
<p style="text-align:center;font-size:0.8rem;color:var(--muted);margin-top:0.5rem;">
    Page <?= $cur ?> of <?= $tot ?> &nbsp;·&nbsp; <?= (int)($search['total_count'] ?? 0) ?> products total
</p>
<?php endif; ?>

<script>
(function () {
    function getCsrf() {
        return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    }

    // ── Bulk image refresh ─────────────────────────────────────────────
    var refreshBtn = document.getElementById('btn-refresh-images');
    var banner     = document.getElementById('img-refresh-banner');

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            refreshBtn.disabled    = true;
            refreshBtn.textContent = '⏳ Refreshing images…';
            banner.style.display   = 'block';
            banner.textContent     = 'Scanning products and assigning images…';

            fetch('index.php?page=admin-image-refresh', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-Token': getCsrf()
                },
                body: '_token=' + encodeURIComponent(getCsrf())
            })
            .then(r => r.json())
            .then(function (data) {
                if (data.ok) {
                    banner.style.background = '#f0fdf4';
                    banner.style.borderColor = '#86efac';
                    banner.style.color = '#166534';
                    banner.innerHTML =
                        '✅ <strong>Done!</strong> Scanned ' + data.scanned + ' products — ' +
                        '<strong>' + data.updated + ' images assigned</strong> ' +
                        '(' + data.exact + ' exact keyword, ' +
                        data.partial + ' partial match, ' +
                        data.category + ' category fallback, ' +
                        data.generic + ' generic). ' +
                        '<a href="' + window.location.href + '" style="color:var(--green);font-weight:600;">Reload page to see thumbnails →</a>';
                } else {
                    banner.style.background = 'rgba(248,113,113,0.12)';
                    banner.style.borderColor = '#fca5a5';
                    banner.style.color = '#dc2626';
                    banner.textContent = '❌ ' + (data.message || 'Image refresh failed.');
                }
            })
            .catch(function (err) {
                banner.style.background = 'rgba(248,113,113,0.12)';
                banner.style.color = '#dc2626';
                banner.textContent = '❌ Network error: ' + err.message;
            })
            .finally(function () {
                refreshBtn.disabled    = false;
                refreshBtn.innerHTML   = '🖼 Refresh Missing Images';
            });
        });
    }

    // ── Single product image assign (click on 📷 placeholder) ─────────
    window.assignOneImage = function (productId, el) {
        el.textContent = '⏳';
        el.style.cursor = 'wait';

        fetch('index.php?page=admin-image-refresh-one', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-Token': getCsrf()
            },
            body: '_token=' + encodeURIComponent(getCsrf()) + '&product_id=' + productId
        })
        .then(r => r.json())
        .then(function (data) {
            if (data.ok && data.image_url) {
                // Replace the placeholder div with a real thumbnail
                var img = document.createElement('img');
                img.src = data.image_url;
                img.alt = 'Product image';
                img.style.cssText = 'width:48px;height:48px;object-fit:cover;border-radius:8px;border:1px solid var(--line);';
                img.loading = 'lazy';
                el.parentNode.replaceChild(img, el);
            } else {
                el.textContent = '❌';
                el.title = data.message || 'Failed';
                setTimeout(() => { el.textContent = '📷'; el.style.cursor = 'pointer'; }, 2000);
            }
        })
        .catch(function () {
            el.textContent = '❌';
            setTimeout(() => { el.textContent = '📷'; el.style.cursor = 'pointer'; }, 2000);
        });
    };
})();
</script>
