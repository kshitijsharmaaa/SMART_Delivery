<script>
/* ============================================================
   SMART Delivery — Admin Substitution JS
   Handles: auto-suggest load, product card select,
            manual item entry, form validation
   ============================================================ */

(function () {
    'use strict';

    // Track selected substitutes per order: { orderId: [{id, name, price, image}] }
    var selected = {};

    /* ── Load suggestions from API ── */
    window.loadSubstituteSuggestions = function (orderId) {
        var form      = document.getElementById('sub-form-' + orderId);
        var itemName  = form.dataset.itemName  || '';
        var itemPrice = parseFloat(form.dataset.itemPrice) || 0;

        var container = document.getElementById('suggestions-' + orderId);
        var grid      = document.getElementById('suggestions-grid-' + orderId);
        grid.innerHTML = '<p style="font-size:0.8rem;color:var(--muted)">Loading…</p>';
        container.style.display = 'block';

        var url = '?page=admin-substitution-suggest'
            + '&product_name=' + encodeURIComponent(itemName)
            + '&price='        + encodeURIComponent(itemPrice);

        fetch(url)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.ok || !data.suggestions || data.suggestions.length === 0) {
                    grid.innerHTML = '<p style="font-size:0.8rem;color:var(--muted)">No suggestions found. Use "Add manually" below.</p>';
                    return;
                }
                grid.innerHTML = '';
                data.suggestions.forEach(function (p, idx) {
                    var card = buildSuggestionCard(orderId, p);
                    grid.appendChild(card);
                    // Auto-select the first 3 as a starting point for the admin
                    if (idx < 3) {
                        addSelectedItem(orderId, {
                            id:    p.id,
                            name:  p.name,
                            price: parseFloat(p.price),
                            image: p.image_url || '',
                        });
                        card.style.borderColor = '#6366f1';
                        card.style.background  = 'rgba(99,102,241,0.06)';
                    }
                });
            })
            .catch(function () {
                grid.innerHTML = '<p style="font-size:0.8rem;color:#ef4444">Failed to load suggestions.</p>';
            });
    };

    function buildSuggestionCard(orderId, product) {
        var div = document.createElement('div');
        div.style.cssText = 'border:1.5px solid rgba(99,102,241,0.2);border-radius:8px;padding:0.6rem;cursor:pointer;background:#fff;transition:border-color 0.15s,background 0.15s;position:relative;';
        div.dataset.productId = product.id;

        var imgSrc = product.image_url || 'https://via.placeholder.com/60x60?text=📦';
        div.innerHTML =
            '<img src="' + esc(imgSrc) + '" alt="" style="width:100%;height:60px;object-fit:cover;border-radius:5px;margin-bottom:0.4rem;">' +
            '<p style="font-size:0.78rem;font-weight:600;margin:0 0 0.2rem;line-height:1.2;">' + esc(product.name) + '</p>' +
            '<p style="font-size:0.78rem;color:#6366f1;font-weight:700;margin:0;">₹' + parseFloat(product.price).toFixed(2) + '</p>' +
            '<p style="font-size:0.72rem;color:var(--muted);margin:0.1rem 0 0;">' + esc(product.category_name || '') + '</p>';

        div.addEventListener('click', function () {
            var alreadySelected = isSelected(orderId, product.id);
            if (alreadySelected) {
                removeSelectedItem(orderId, product.id);
                div.style.borderColor = 'rgba(99,102,241,0.2)';
                div.style.background  = '#fff';
            } else {
                addSelectedItem(orderId, {
                    id:    product.id,
                    name:  product.name,
                    price: parseFloat(product.price),
                    image: product.image_url || '',
                });
                div.style.borderColor = '#6366f1';
                div.style.background  = 'rgba(99,102,241,0.06)';
            }
        });
        return div;
    }

    /* ── Manual item entry ── */
    window.addManualItem = function (orderId) {
        addSelectedItem(orderId, { id: 0, name: '', price: 0, image: '' }, true);
    };

    /* ── Selected items list ── */
    function isSelected(orderId, productId) {
        return (selected[orderId] || []).some(function (i) { return i.id === productId && productId !== 0; });
    }

    function addSelectedItem(orderId, item, isManual) {
        if (!selected[orderId]) { selected[orderId] = []; }
        if (!isManual && isSelected(orderId, item.id)) { return; }
        selected[orderId].push(item);
        renderSelectedItems(orderId);
    }

    function removeSelectedItem(orderId, productId) {
        if (!selected[orderId]) { return; }
        selected[orderId] = selected[orderId].filter(function (i) {
            return !(i.id === productId && productId !== 0);
        });
        renderSelectedItems(orderId);
    }

    function renderSelectedItems(orderId) {
        var container = document.getElementById('selected-items-' + orderId);
        if (!container) { return; }

        // Clear hidden inputs belonging to this form (except _token / order_id)
        var form = document.getElementById('sub-form-' + orderId);
        var toRemove = form.querySelectorAll('input[data-sub-item]');
        toRemove.forEach(function (el) { el.remove(); });

        container.innerHTML = '';
        (selected[orderId] || []).forEach(function (item, idx) {
            var row = document.createElement('div');
            row.style.cssText = 'display:flex;align-items:center;gap:0.6rem;padding:0.5rem 0.7rem;background:rgba(99,102,241,0.04);border:1px solid rgba(99,102,241,0.18);border-radius:7px;';

            if (item.id === 0) {
                // Manual entry — show inputs
                row.innerHTML =
                    '<span style="font-size:0.8rem;color:var(--muted);white-space:nowrap;">📝</span>' +
                    '<input type="text" placeholder="Product name" value="' + esc(item.name) + '"' +
                    '  style="flex:2;font-size:0.82rem;" data-idx="' + idx + '" data-field="name"' +
                    '  oninput="updateManualItem(' + orderId + ',' + idx + ',\'name\',this.value)">' +
                    '<input type="number" placeholder="Price ₹" value="' + (item.price || '') + '"' +
                    '  style="width:80px;font-size:0.82rem;" data-idx="' + idx + '" data-field="price" min="0" step="0.01"' +
                    '  oninput="updateManualItem(' + orderId + ',' + idx + ',\'price\',this.value)">' +
                    '<button type="button" onclick="removeByIndex(' + orderId + ',' + idx + ')"' +
                    '  style="background:none;border:none;cursor:pointer;color:#ef4444;font-size:1rem;padding:0 0.2rem;">✕</button>';
            } else {
                // Product-based entry
                var imgEl = item.image
                    ? '<img src="' + esc(item.image) + '" style="width:36px;height:36px;object-fit:cover;border-radius:5px;">'
                    : '<span style="font-size:1.3rem;">📦</span>';
                row.innerHTML =
                    imgEl +
                    '<span style="flex:1;font-size:0.83rem;font-weight:600;">' + esc(item.name) + '</span>' +
                    '<span style="font-size:0.83rem;color:#6366f1;font-weight:700;">₹' + item.price.toFixed(2) + '</span>' +
                    '<button type="button" onclick="removeByIndexForProduct(' + orderId + ',' + item.id + ')"' +
                    '  style="background:none;border:none;cursor:pointer;color:#ef4444;font-size:1rem;padding:0 0.2rem;">✕</button>';

                // Hidden inputs for the form
                appendHidden(form, 'substitute_ids[]',    item.id);
                appendHidden(form, 'substitute_names[]',  item.name);
                appendHidden(form, 'substitute_prices[]', item.price);
            }

            container.appendChild(row);
        });

        // Append hidden inputs for manual items
        (selected[orderId] || []).filter(function (i) { return i.id === 0; }).forEach(function (item) {
            appendHidden(form, 'substitute_ids[]',    0);
            appendHidden(form, 'substitute_names[]',  item.name);
            appendHidden(form, 'substitute_prices[]', item.price || 0);
        });
    }

    window.updateManualItem = function (orderId, idx, field, value) {
        if (selected[orderId] && selected[orderId][idx]) {
            selected[orderId][idx][field] = field === 'price' ? parseFloat(value) || 0 : value;
            // Re-sync hidden inputs without full re-render (avoids cursor jump in input)
            var form = document.getElementById('sub-form-' + orderId);
            form.querySelectorAll('input[data-sub-item]').forEach(function (el) { el.remove(); });
            (selected[orderId] || []).forEach(function (item) {
                appendHidden(form, 'substitute_ids[]',    item.id);
                appendHidden(form, 'substitute_names[]',  item.name);
                appendHidden(form, 'substitute_prices[]', item.price || 0);
            });
        }
    };

    window.removeByIndex = function (orderId, idx) {
        if (selected[orderId]) {
            selected[orderId].splice(idx, 1);
            renderSelectedItems(orderId);
        }
    };

    window.removeByIndexForProduct = function (orderId, productId) {
        removeSelectedItem(orderId, productId);
        // De-highlight the suggestion card if visible
        var grid = document.getElementById('suggestions-grid-' + orderId);
        if (grid) {
            grid.querySelectorAll('[data-product-id="' + productId + '"]').forEach(function (card) {
                card.style.borderColor = 'rgba(99,102,241,0.2)';
                card.style.background  = '#fff';
            });
        }
    };

    function appendHidden(form, name, value) {
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        input.dataset.subItem = '1';
        form.appendChild(input);
    }

    /* ── Form submit guard ── */
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.id || form.id.indexOf('sub-form-') !== 0) { return; }
        var orderId = parseInt(form.dataset.orderId, 10);
        var items   = selected[orderId] || [];
        var hasValid = items.some(function (i) {
            return (i.id > 0) || (i.id === 0 && i.name.trim() !== '');
        });
        if (!hasValid) {
            e.preventDefault();
            alert('Please select or enter at least one substitute product before sending the request.');
        }
    });

    function esc(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }
}());
</script>
