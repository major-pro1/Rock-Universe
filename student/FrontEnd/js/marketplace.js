// Lightweight marketplace frontend client
(function(){
    const API_ROOT = 'BackEnd/api/marketplace';

    function showNotify(msg, type='success'){
        if(window.showNotification) return window.showNotification(msg, type);
        const n = document.getElementById('notification');
        if(!n) return alert(msg);
        n.textContent = msg;
        n.classList.add('show');
        setTimeout(()=> n.classList.remove('show'), 3500);
    }

    function fetchWithCsrf(url, opts={}){
        opts.headers = opts.headers || {};
        // If a global csrf token is available, attach it
        if(window.csrfToken) opts.headers['X-CSRF-Token'] = window.csrfToken;
        // Also send JSON by default when body is object
        return fetch(url, opts).then(r=> r.json().catch(()=>({success:false, raw:r})));
    }

    // Shops
    async function listShops(){
        const res = await fetchWithCsrf(`${API_ROOT}/list_shops.php`);
        if(res && res.success){
            renderShops(res.shops || []);
        } else {
            showNotify('Unable to load shops', 'danger');
        }
    }

    function renderShops(shops){
        const el = document.getElementById('shopsList');
        el.innerHTML = '';
        if(!shops || shops.length===0){
            el.innerHTML = '<div class="small-muted">No shops yet</div>';
            return;
        }
        shops.forEach(s=>{
            const d = document.createElement('div');
            d.className = 'resource-card';
            d.innerHTML = `<div style="display:flex;justify-content:space-between;align-items:center;">
                <div style="flex:1">
                    <strong>${escapeHtml(s.name)}</strong>
                    <div class="small-muted" style="font-size:0.9rem">${escapeHtml(s.description||'')}</div>
                </div>
                <div style="margin-left:12px">
                    <button class="btn btn-small" data-shop-id="${s.id}">Open</button>
                </div>
            </div>`;
            el.appendChild(d);
        });
        // wire open buttons
        el.querySelectorAll('button[data-shop-id]').forEach(b=>{
            b.addEventListener('click', ()=> openShop(parseInt(b.getAttribute('data-shop-id'))));
        });
    }

    function escapeHtml(s){
        if(!s) return '';
        return String(s).replace(/[&<>"']/g, c=>({
            '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
        }[c]));
    }

    // Create shop
    async function createShop(){
        const name = document.getElementById('shopName').value.trim();
        const desc = document.getElementById('shopDesc').value.trim();
        if(!name){ showNotify('Enter a shop name','danger'); return; }
        const payload = { name, description: desc };
        const res = await fetchWithCsrf(`${API_ROOT}/create_shop.php`, { method:'POST', body: JSON.stringify(payload), headers:{'Content-Type':'application/json'} });
        if(res && res.success){
            showNotify('Shop created');
            document.getElementById('shopName').value='';
            document.getElementById('shopDesc').value='';
            listShops();
            openShop(res.id);
        } else {
            showNotify(res && res.message ? res.message : 'Failed to create shop','danger');
        }
    }

    // Open shop view
    let currentShop = null;
    async function openShop(shopId){
        // find shop name from list or fetch
        currentShop = shopId;
        // render header and actions
        document.getElementById('shopTitle').textContent = 'Shop #' + shopId;
        const actions = document.getElementById('shopActions');
        actions.innerHTML = '';
        const uploadBtn = document.createElement('button');
        uploadBtn.className = 'btn btn-small';
        uploadBtn.textContent = 'Add Item';
        uploadBtn.addEventListener('click', ()=> showAddItemForm(shopId));
        actions.appendChild(uploadBtn);

        // load items
        const res = await fetchWithCsrf(`${API_ROOT}/list_shop_items.php?shop_id=${shopId}`);
        const area = document.getElementById('shopItemsArea');
        if(res && res.success){
            renderItems(area, res.items || []);
        } else {
            area.innerHTML = '<div class="small-muted">Unable to load items</div>';
        }
    }

    function renderItems(area, items){
        area.innerHTML = '';
        const wrap = document.createElement('div');
        wrap.className = 'cl-grid';
        if(!items || items.length===0){
            wrap.innerHTML = '<div class="empty-state">No items yet. Use "Add Item" to create one.</div>';
            area.appendChild(wrap);
            return;
        }
        items.forEach(it=>{
            const card = document.createElement('div');
            card.className = 'resource-card';
            card.innerHTML = `
                <div style="display:flex;gap:12px;align-items:flex-start;">
                    <div style="width:120px;height:90px;background:#111;border-radius:8px;overflow:hidden;flex-shrink:0;">
                        ${it.image?`<img src="${escapeHtml(it.image)}" style="width:100%;height:100%;object-fit:cover">`:'<div style="padding:18px;color:#bbb">No image</div>'}
                    </div>
                    <div style="flex:1">
                        <strong>${escapeHtml(it.title)}</strong>
                        <div class="small-muted">${escapeHtml(it.description||'')}</div>
                        <div style="margin-top:8px;display:flex;gap:8px;align-items:center;">
                            <div style="font-weight:800">K ${escapeHtml(it.price||0)}</div>
                            <button class="btn btn-small buyItemBtn" data-item-id="${it.id}">Buy</button>
                        </div>
                    </div>
                </div>
            `;
            wrap.appendChild(card);
        });
        area.appendChild(wrap);
        area.querySelectorAll('.buyItemBtn').forEach(b=>{
            b.addEventListener('click', ()=> buyItem(parseInt(b.getAttribute('data-item-id'))));
        });
    }

    // Show add item form
    function showAddItemForm(shopId){
        const area = document.getElementById('shopItemsArea');
        area.innerHTML = `
            <div class="form-container">
                <h4>Add Item</h4>
                <div class="form-group"><label>Title</label><input id="_mi_title" type="text" /></div>
                <div class="form-group"><label>Price (K)</label><input id="_mi_price" type="number" value="0" /></div>
                <div class="form-group"><label>Description</label><textarea id="_mi_desc" rows="3"></textarea></div>
                <div class="form-group"><label>Image</label><input id="_mi_image" type="file" accept="image/*" /></div>
                <div style="display:flex;gap:8px;"><button class="btn" id="_mi_submit">Create</button><button class="btn btn-outline" id="_mi_cancel">Cancel</button></div>
            </div>
        `;
        document.getElementById('_mi_cancel').addEventListener('click', ()=> openShop(shopId));
        document.getElementById('_mi_submit').addEventListener('click', ()=> submitNewItem(shopId));
    }

    async function submitNewItem(shopId){
        const title = document.getElementById('_mi_title').value.trim();
        const price = parseInt(document.getElementById('_mi_price').value) || 0;
        const desc = document.getElementById('_mi_desc').value.trim();
        const fileEl = document.getElementById('_mi_image');
        if(!title){ showNotify('Item title required','danger'); return; }
        const form = new FormData();
        form.append('title', title);
        form.append('price', price);
        form.append('description', desc);
        form.append('shop_id', shopId);
        if(fileEl && fileEl.files && fileEl.files[0]) form.append('image', fileEl.files[0]);
        // send multipart form
        const headers = {};
        if(window.csrfToken) headers['X-CSRF-Token'] = window.csrfToken;
        const resRaw = await fetch(`${API_ROOT}/create_shop_item.php`, { method:'POST', body: form, headers });
        let res;
        try{ res = await resRaw.json(); }catch(e){ res = { success:false, message:'Invalid server response' }; }
        if(res && res.success){
            showNotify('Item created');
            openShop(shopId);
        } else {
            showNotify(res && res.message ? res.message : 'Failed to create item','danger');
        }
    }

    async function buyItem(itemId){
        const res = await fetchWithCsrf(`${API_ROOT}/buy_item.php`, { method:'POST', body: JSON.stringify({ itemId }), headers:{'Content-Type':'application/json'} });
        if(res && res.success){
            showNotify('Purchase recorded. Complete payment with provider.');
            // optionally show purchase id
        } else {
            showNotify(res && res.message ? res.message : 'Unable to buy item','danger');
        }
    }

    // wiring
    function attachEvents(){
        const createShopBtn = document.getElementById('createShopBtn');
        if(createShopBtn) createShopBtn.addEventListener('click', createShop);
    }

    // public init
    function init(){
        attachEvents();
        listShops();
    }

    // initialize only when markup exists
    document.addEventListener('DOMContentLoaded', ()=>{
        if(document.getElementById('marketplacePage')) init();
    });

    // expose for debugging
    window.MarketplaceClient = { listShops, openShop };
})();
