import * as bootstrap from 'bootstrap';
import 'bootstrap/dist/css/bootstrap.min.css';
import { Chart } from 'chart.js/auto';
import { createIcons, icons } from 'lucide';

window.Chart = Chart;
window.bootstrap = bootstrap;
createIcons({ icons });

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;
window.zyrFetch = async (url, options = {}) => {
    const config = { ...options, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...(options.headers || {}) } };
    if (csrf()) config.headers['X-CSRF-TOKEN'] = csrf();
    if (config.body instanceof FormData) delete config.headers['Content-Type'];
    else if (config.body && typeof config.body !== 'string') { config.headers['Content-Type'] = 'application/json'; config.body = JSON.stringify(config.body); }
    let response;
    try { response = await fetch(url, config); }
    catch (_) { const error = new Error('Network connection failed. Check your connection and try again.'); error.status = 0; error.userNotified = true; window.zyrToast?.(error.message, 'danger'); throw error; }
    const contentType = response.headers.get('content-type') || '';
    const payload = contentType.includes('application/json') ? await response.json() : await response.text();
    if (!response.ok) {
        const retryAfter = response.headers.get('Retry-After');
        const message = response.status === 429 ? 'Too many requests. Try again' + (retryAfter ? ' in ' + retryAfter + ' seconds.' : ' shortly.') : (payload?.message || Object.values(payload?.errors || {}).flat()[0] || 'Something went wrong. Please try again.');
        window.zyrToast?.(message, 'danger');
        const error = new Error(message); error.status = response.status; error.payload = payload; error.userNotified = true; throw error;
    }
    return payload;
};
window.zyrApplyTableLabels = (root = document) => {
    root.querySelectorAll('.table-responsive table').forEach(table => {
        const headers = [...table.querySelectorAll('thead th')].map(header => header.textContent.trim());
        table.querySelectorAll('tbody tr').forEach(row => [...row.cells].forEach((cell, index) => {
            if (!cell.hasAttribute('colspan') && !cell.dataset.label) cell.dataset.label = headers[index] || '';
        }));
    });
};
window.zyrForm = async (form, options = {}) => {
    const button = form.querySelector('[type="submit"]'); button?.setAttribute('disabled', 'disabled'); button?.classList.add('is-loading');
    try { return await window.zyrFetch(form.action, { method: form.method || 'POST', body: new FormData(form), ...options }); }
    finally { button?.removeAttribute('disabled'); button?.classList.remove('is-loading'); }
};
window.zyrToast = (message, type = 'success') => {
    const host = document.querySelector('#zyr-toasts') || (() => { const el = document.createElement('div'); el.id = 'zyr-toasts'; el.className = 'toast-container position-fixed bottom-0 end-0 p-3'; document.body.append(el); return el; })();
    const safeType = ['success', 'danger', 'warning', 'info'].includes(type) ? type : 'info';
    const toast = document.createElement('div'); toast.className = 'toast align-items-center text-bg-' + safeType + ' border-0'; toast.setAttribute('role', 'status');
    const row = document.createElement('div'); row.className = 'd-flex';
    const body = document.createElement('div'); body.className = 'toast-body'; body.textContent = String(message ?? '');
    const close = document.createElement('button'); close.type = 'button'; close.className = 'btn-close btn-close-white me-2 m-auto'; close.setAttribute('data-bs-dismiss', 'toast'); close.setAttribute('aria-label', 'Close');
    row.append(body, close); toast.append(row);
    host.append(toast); const instance = bootstrap.Toast.getOrCreateInstance(toast, { delay: 4500 }); instance.show(); toast.addEventListener('hidden.bs.toast', () => toast.remove());
};
document.addEventListener('DOMContentLoaded', () => {
    window.zyrApplyTableLabels();
    document.querySelectorAll('[data-product-gallery]').forEach(gallery => {
        const mainImage = gallery.querySelector('#product-gallery-main-image');
        if (!mainImage) return;
        document.querySelectorAll('[data-gallery-image]').forEach(button => button.addEventListener('click', () => {
            mainImage.src = button.dataset.galleryImage;
            mainImage.alt = button.dataset.galleryAlt || '';
            document.querySelectorAll('[data-gallery-image]').forEach(item => item.setAttribute('aria-pressed', String(item === button)));
        }));
    });
    const reportPage = document.querySelector('[data-report-page]');
    if (reportPage) {
        const form = reportPage.querySelector('[data-report-filter]'), endpoint = reportPage.dataset.reportEndpoint;
        const pageInput = form.querySelector('[name="page"]');
        const statusInput = form.querySelector('[name="status"]');
        const orderStatuses = ['pending', 'confirmed', 'processing', 'completed', 'cancelled', 'refunded'];
        const paymentStatuses = ['pending', 'submitted', 'verified', 'failed', 'partially_refunded', 'refunded'];
        const inventoryStatuses = ['in_stock', 'low_stock', 'out_of_stock'];
        const movementStatuses = ['receipt', 'sale', 'adjustment', 'return', 'reservation', 'release'];
        const recognizedSalesStatuses = ['completed'];
        const disableDownloads = () => ['csv', 'pdf'].forEach(format => {
            const link = reportPage.querySelector('[data-report-download="' + format + '"]');
            link.classList.add('disabled');
            link.setAttribute('aria-disabled', 'true');
        });
        const updateStatusOptions = () => {
            const type = form.querySelector('[name="type"]').value;
            const statuses = type === 'stock_movements' ? movementStatuses : type.includes('inventory') ? inventoryStatuses : type.includes('payment') ? paymentStatuses : ['sales_summary', 'daily_sales', 'monthly_sales', 'marketplace_sales'].includes(type) ? recognizedSalesStatuses : orderStatuses;
            const selected = statusInput.value;
            statusInput.replaceChildren(new Option('All statuses', ''));
            statuses.forEach(status => statusInput.add(new Option(status.replaceAll('_', ' '), status)));
            statusInput.value = statuses.includes(selected) ? selected : '';
        };
        const renderReport = async () => {
            let params = new URLSearchParams(new FormData(form));
            const type = params.get('type');
            reportPage.classList.add('is-loading');
            try {
                const data = await window.zyrFetch(endpoint + '/' + encodeURIComponent(type) + '?' + params);
                if (!form.elements.from.value) form.elements.from.value=data.from;
                if (!form.elements.to.value) form.elements.to.value=data.to;
                params = new URLSearchParams(new FormData(form));
                const head = reportPage.querySelector('[data-report-head]'), body = reportPage.querySelector('[data-report-body]');
                head.replaceChildren(); body.replaceChildren();
                (data.columns || []).forEach(column => { const th=document.createElement('th'); th.textContent=column.replaceAll('_',' '); head.append(th); });
                (data.rows || []).forEach(row => { const tr=document.createElement('tr'); (data.columns || []).forEach(column => { const td=document.createElement('td'); td.textContent=row[column] ?? ''; tr.append(td); }); body.append(tr); });
                window.zyrApplyTableLabels(reportPage);
                const summary=reportPage.querySelector('[data-report-summary]'); summary.replaceChildren();
                Object.entries(data.summary || {}).forEach(([label,value])=>{const span=document.createElement('span'); span.className='badge text-bg-light border p-2'; span.textContent=label.replaceAll('_',' ')+': '+value; summary.append(span);});
                reportPage.querySelector('[data-report-pagination]').textContent='Page '+data.pagination.current_page+' of '+data.pagination.last_page+' ('+data.pagination.total+' records)';
                reportPage.querySelector('[data-report-prev]').disabled=data.pagination.current_page<=1;
                reportPage.querySelector('[data-report-next]').disabled=data.pagination.current_page>=data.pagination.last_page;
                ['csv','pdf'].forEach(format=>{const link=reportPage.querySelector('[data-report-download="'+format+'"]'); link.href=(location.pathname.includes('/admin/')?'/admin/reports/':'/vendor/reports/')+type+'.'+format+'?'+params; link.classList.remove('disabled'); link.setAttribute('aria-disabled','false');});
            } catch(error) { if (!error.userNotified) window.zyrToast(error.message,'danger'); } finally { reportPage.classList.remove('is-loading'); }
        };
        form.addEventListener('submit', event => { event.preventDefault(); renderReport(); });
        form.addEventListener('change', () => { pageInput.value='1'; disableDownloads(); });
        form.querySelector('[name="type"]').addEventListener('change', updateStatusOptions);
        reportPage.querySelector('[data-report-prev]').addEventListener('click', () => { pageInput.value=Math.max(Number(pageInput.value)-1,1); renderReport(); });
        reportPage.querySelector('[data-report-next]').addEventListener('click', () => { pageInput.value=Number(pageInput.value)+1; renderReport(); });
        updateStatusOptions(); renderReport();
    }
    document.querySelectorAll('[data-loading-form]').forEach(form => form.addEventListener('submit', () => form.querySelector('[type="submit"]')?.classList.add('is-loading')));
    const workspaceSidebar = document.getElementById('zyrSidebar');
    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
    const sidebarClose = workspaceSidebar?.querySelector('[data-sidebar-close]');
    const sidebarOffcanvas = workspaceSidebar ? bootstrap.Offcanvas.getOrCreateInstance(workspaceSidebar) : null;
    const syncSidebarState = (open) => sidebarToggle?.setAttribute('aria-expanded', String(open));
    sidebarToggle?.addEventListener('click', () => {
        if (window.matchMedia('(max-width: 991.98px)').matches) sidebarOffcanvas?.show();
    });
    sidebarClose?.addEventListener('click', () => sidebarOffcanvas?.hide());
    workspaceSidebar?.addEventListener('shown.bs.offcanvas', () => syncSidebarState(true));
    workspaceSidebar?.addEventListener('hidden.bs.offcanvas', () => syncSidebarState(false));
    workspaceSidebar?.querySelectorAll('a').forEach(link => link.addEventListener('click', () => {
        if (window.matchMedia('(max-width: 991.98px)').matches) sidebarOffcanvas?.hide();
    }));
    document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    }));

    const notificationTrigger = document.querySelector('[aria-label="Notifications"]');
    if (notificationTrigger) {
        const dropdown = document.createElement('div'); dropdown.className='dropdown';
        notificationTrigger.parentElement.insertBefore(dropdown, notificationTrigger); dropdown.append(notificationTrigger);
        notificationTrigger.classList.add('dropdown-toggle'); notificationTrigger.setAttribute('data-bs-toggle','dropdown'); notificationTrigger.setAttribute('aria-expanded','false');
        const badge=notificationTrigger.querySelector('.badge'); const menu=document.createElement('div'); menu.className='dropdown-menu dropdown-menu-end p-2'; menu.style.minWidth='min(22rem, calc(100vw - 2rem))'; menu.setAttribute('aria-label','Notifications');
        const heading=document.createElement('h2'); heading.className='h6 px-2 py-1 mb-1'; heading.textContent='Notifications'; const state=document.createElement('p'); state.className='dropdown-item-text small text-muted mb-0'; state.dataset.notificationState=''; state.textContent='Loading notifications...'; menu.append(heading,state); dropdown.append(menu);
        const renderNotifications=async()=>{
            state.textContent='Loading notifications...';
            try {
                const payload=await window.zyrFetch('/api/notifications?limit=8');
                state.remove();
                badge.textContent=payload.unread_count; badge.classList.toggle('d-none',Number(payload.unread_count)===0);
                menu.querySelectorAll('[data-notification-row], [data-notification-empty]').forEach(element=>element.remove());
                if(!payload.notifications.length){const empty=document.createElement('p');empty.className='dropdown-item-text small text-muted mb-0';empty.dataset.notificationEmpty='';empty.textContent='No notifications';menu.append(empty);return;}
                payload.notifications.forEach(notification=>{
                    const row=document.createElement('div');row.className='d-flex align-items-start gap-2 px-2 py-2 border-top';row.dataset.notificationRow='';
                    const message=notification.url?document.createElement('a'):document.createElement('span');message.className='small flex-grow-1 text-decoration-none'+(notification.read_at?' text-muted':' fw-semibold');message.textContent=notification.message;
                    if(notification.url) message.href=notification.url;
                    row.append(message);
                    if(!notification.read_at){const read=document.createElement('button');read.type='button';read.className='btn btn-sm btn-link p-0';read.setAttribute('aria-label','Mark notification as read');read.title='Mark as read';const icon=document.createElement('i');icon.dataset.lucide='check';icon.setAttribute('aria-hidden','true');icon.width='16';read.append(icon);read.addEventListener('click',async event=>{event.stopPropagation();try{await window.zyrFetch('/api/notifications/'+encodeURIComponent(notification.id)+'/read',{method:'PATCH'});await renderNotifications();}catch(_error){}});row.append(read);}
                    menu.append(row);
                });
                createIcons({icons});
            } catch(_error) { state.textContent='Notifications are temporarily unavailable.'; }
        };
        dropdown.addEventListener('show.bs.dropdown',renderNotifications); renderNotifications();
    }

    const updateCartCounters = (payload) => document.querySelectorAll('[data-cart-counter]').forEach(counter => { counter.textContent = payload?.item_count ?? 0; });
    const cartPage = document.querySelector('[data-cart-page]');
    const cartRequest = async (url, method = 'GET', body = undefined) => window.zyrFetch(url, { method, body });
    const cartBusy = (busy) => document.querySelectorAll('[data-cart-page] button:not([data-checkout]), [data-cart-page] input:not([data-checkout])').forEach(control => { control.disabled = busy; control.classList.toggle('is-loading', busy); });
    const money = (value) => '₱' + Number(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 });
    if (cartPage) {
        const groupsHost = cartPage.querySelector('[data-cart-groups]'); const subtotal = cartPage.querySelector('[data-cart-subtotal]'); const error = cartPage.querySelector('[data-cart-error]');
        const checkoutButton = cartPage.querySelector('[data-checkout]'); let canCheckout = false;
        const updateCheckout = payload => {
            canCheckout = Number(payload?.item_count || 0) > 0 && !(payload?.invalid_items?.length);
            checkoutButton.disabled = !canCheckout;
            checkoutButton.setAttribute('aria-disabled', String(!canCheckout));
            groupsHost.querySelectorAll('.cart-quantity').forEach(group => {
                const row = group.closest('.cart-item'); const productName = row?.querySelector('a')?.textContent?.trim() || 'product';
                const input = group.querySelector('input'); if (input) input.setAttribute('aria-label', 'Quantity for ' + productName);
                const buttons = group.querySelectorAll('button'); buttons[0]?.setAttribute('aria-label', 'Decrease quantity for ' + productName); buttons[1]?.setAttribute('aria-label', 'Increase quantity for ' + productName);
            });
        };
        checkoutButton?.addEventListener('click', () => { if (canCheckout) window.location.assign(cartPage.dataset.cartCheckout); });
        const renderCart = (payload) => {
            updateCartCounters(payload); subtotal.textContent = money(payload.merchandise_subtotal); groupsHost.replaceChildren();
            if (payload.invalid_items?.length) { const alert = document.createElement('div'); alert.className = 'alert alert-warning'; alert.textContent = 'Some saved items are no longer available. Remove them before checkout.'; groupsHost.append(alert); payload.invalid_items.forEach(item=>{const row=document.createElement('div');row.className='zyr-card p-3 mb-3 d-flex justify-content-between align-items-center';const text=document.createElement('span');text.textContent='Product #'+item.product_id+' — '+item.message;const remove=document.createElement('button');remove.type='button';remove.className='btn btn-sm btn-outline-danger';remove.textContent='Remove';remove.addEventListener('click',()=>mutate('/api/cart/items/'+item.product_id,'DELETE'));row.append(text,remove);groupsHost.append(row);}); }
            if (!payload.vendors?.length) { const empty = document.createElement('div'); empty.className = 'zyr-empty'; const heading = document.createElement('h2'); heading.className = 'h5 fw-bold'; heading.textContent = 'Your cart is empty'; const text = document.createElement('p'); text.className = 'text-muted'; text.textContent = 'Find products from approved vendors to get started.'; const link = document.createElement('a'); link.className = 'btn btn-primary'; link.href = cartPage.dataset.cartMarketplace; link.textContent = 'Browse marketplace'; empty.append(heading,text,link); groupsHost.append(empty); return; }
            payload.vendors.forEach(vendor => { const card=document.createElement('section'); card.className='zyr-card p-4 mb-3'; const heading=document.createElement('h2'); heading.className='h5 fw-bold'; heading.textContent=vendor.vendor_name; card.append(heading); vendor.items.forEach(item=>{ const row=document.createElement('div'); row.className='cart-item d-flex flex-wrap align-items-center gap-3 py-3 border-top'; if(item.image_url){const img=document.createElement('img');img.className='cart-thumb';img.src=item.image_url;img.alt=item.name;row.append(img);} const info=document.createElement('div');info.className='flex-grow-1';const link=document.createElement('a');link.className='fw-semibold text-decoration-none';link.href='/products/'+encodeURIComponent(item.slug);link.textContent=item.name;const detail=document.createElement('div');detail.className='small text-muted';detail.textContent=money(item.price)+' / '+(item.unit||'unit')+' · MOQ '+item.minimum_order_quantity;info.append(link,detail);const controls=document.createElement('div');controls.className='input-group input-group-sm cart-quantity';const minus=document.createElement('button');minus.type='button';minus.className='btn btn-outline-secondary';minus.textContent='−';const input=document.createElement('input');input.className='form-control text-center';input.type='number';input.min=item.minimum_order_quantity;input.max=item.available_quantity;input.value=item.quantity;input.dataset.productId=item.product_id;const plus=document.createElement('button');plus.type='button';plus.className='btn btn-outline-secondary';plus.textContent='+';controls.append(minus,input,plus);const total=document.createElement('strong');total.className='cart-line-total';total.textContent=money(item.line_total);const remove=document.createElement('button');remove.type='button';remove.className='btn btn-sm btn-link text-danger';remove.textContent='Remove';remove.addEventListener('click',()=>{if(window.confirm('Remove this product from your cart?')) mutate('/api/cart/items/'+item.product_id,'DELETE');});minus.addEventListener('click',()=>setQuantity(input,-1));plus.addEventListener('click',()=>setQuantity(input,1));input.addEventListener('change',()=>mutate('/api/cart/items/'+item.product_id,'PATCH',{quantity:Number(input.value)}));row.append(info,controls,total,remove);card.append(row);});const vendorTotal=document.createElement('div');vendorTotal.className='text-end border-top pt-3';vendorTotal.textContent='Vendor subtotal: '+money(vendor.subtotal);card.append(vendorTotal);groupsHost.append(card); });
            const save=document.createElement('button');save.type='button';save.className='btn btn-outline-primary';save.textContent='Save all quantities';save.addEventListener('click',()=>{const items=[...cartPage.querySelectorAll('[data-product-id]')].map(input=>({product_id:Number(input.dataset.productId),quantity:Number(input.value)}));mutate('/api/cart/items','PATCH',{items});});groupsHost.append(save);
        };
        const setQuantity = (input, delta) => { input.value = Math.max(Number(input.min), Number(input.value) + delta); input.dispatchEvent(new Event('change')); };
        const mutate = async (url, method, body) => { cartBusy(true); error.classList.add('d-none'); try { const payload=await cartRequest(url,method,body);renderCart(payload);updateCheckout(payload);window.zyrToast('Cart updated.'); } catch (e) { error.textContent=e.message; error.classList.remove('d-none'); } finally { cartBusy(false); } };
        cartRequest(cartPage.dataset.cartUrl).then(payload=>{renderCart(payload);updateCheckout(payload);}).catch(e=>{error.textContent=e.message;error.classList.remove('d-none');});
    } else if (document.querySelector('[data-cart-counter]')) { cartRequest('/api/cart').then(updateCartCounters).catch(()=>{}); }

    const checkoutPage = document.querySelector('[data-checkout-page]');
    if (checkoutPage) {
        const form = checkoutPage.querySelector('[data-checkout-form]'); const error = checkoutPage.querySelector('[data-checkout-error]'); const changed = checkoutPage.querySelector('[data-quote-change]');
        const liveQuote = checkoutPage.querySelector('[data-live-quote]');
        const addressSelect = form.querySelector('[data-address-select]');
        const newAddress = form.querySelector('[data-new-address]');
        const addressRequired = new Set(['address[recipient_name]','address[line1]','address[city]','address[province]','address[postal_code]']);
        const updateAddressFields = () => {
            const useSavedAddress = Boolean(addressSelect.value);
            newAddress.classList.toggle('d-none', useSavedAddress);
            newAddress.querySelectorAll('input:not([type="hidden"])').forEach(input => {
                input.disabled = useSavedAddress;
                input.required = !useSavedAddress && addressRequired.has(input.name);
            });
        };
        addressSelect.addEventListener('change', updateAddressFields);
        updateAddressFields();
        const selections = () => [...form.querySelectorAll('select[name*="[fulfillment_method]"]')].map(select => { const match=select.name.match(/vendors\[([^\]]+)\]/); const payment=form.querySelector('select[name="vendors['+match[1]+'][payment_method_id]"]'); return {vendor_id:Number(match[1]),fulfillment_method:select.value,payment_method_id:Number(payment.value)}; });
        const refreshQuote = async () => { liveQuote.setAttribute('aria-busy','true'); liveQuote.textContent='Refreshing total...'; try { const quote=await cartRequest('/api/checkout/quote','POST',{vendors:selections()}); liveQuote.className='alert alert-success small mt-3 mb-0'; liveQuote.textContent='Updated total: '+money(quote.grand_total)+' (delivery '+money(quote.shipping_total)+')'; form.querySelector('[data-quote-hash]').value=quote.quote_hash; form.querySelector('[data-acknowledge-quote]').value='0'; } catch(e) { liveQuote.className='alert alert-danger small mt-3 mb-0'; liveQuote.textContent=e.message; } finally { liveQuote.removeAttribute('aria-busy'); } };
        form.querySelectorAll('select[name*="[fulfillment_method]"], select[name*="[payment_method_id]"]').forEach(select=>select.addEventListener('change',refreshQuote));
        form.addEventListener('submit',async event=>{ event.preventDefault(); error.classList.add('d-none'); changed.classList.add('d-none'); const button=form.querySelector('[type="submit"]');button.disabled=true;button.classList.add('is-loading'); try { const result=await window.zyrForm(form); window.location='/orders/'+result.order_id+'/success'; } catch(e) { if(e.payload?.requires_quote_acknowledgment){ changed.textContent=e.payload.message+' The updated quote is now loaded; review it and submit again.'; changed.classList.remove('d-none'); if(e.payload.quote?.quote_hash)form.querySelector('[data-quote-hash]').value=e.payload.quote.quote_hash; } else { error.textContent=e.message;error.classList.remove('d-none'); } } finally { button.disabled=false;button.classList.remove('is-loading'); } });
        refreshQuote();
    }

    document.querySelectorAll('[data-payment-proof-form]').forEach(form => form.addEventListener('submit', async event => {
        event.preventDefault();
        const error = form.parentElement.querySelector('[data-payment-error]'); const success = form.parentElement.querySelector('[data-payment-success]');
        error.classList.add('d-none'); success.classList.add('d-none');
        try { const result = await window.zyrForm(form); success.textContent = result.message; success.classList.remove('d-none'); form.reset(); } catch (requestError) { error.textContent=requestError.message; error.classList.remove('d-none'); }
    }));
    document.querySelectorAll('[data-payment-review]').forEach(button => button.addEventListener('click', async () => {
        const approve = button.dataset.approve === '1';
        const decision = await adminConfirm(approve ? 'Approve this payment proof?' : 'Reject this payment proof?', !approve);
        if (!decision?.confirmed) return;
        button.disabled = true;
        button.classList.add('is-loading');
        try { await window.zyrFetch(button.dataset.url, { method: 'POST', body: { approve, review_notes: decision.reason || '' } }); window.zyrToast(approve ? 'Payment proof approved.' : 'Payment proof rejected.'); button.closest('tr')?.remove(); } catch (_) { button.disabled = false; button.classList.remove('is-loading'); }
    }));

    const adminConfirm = (message, requireReason = false) => new Promise(resolve => {
        const modal = document.createElement('div'); modal.className = 'modal fade'; modal.tabIndex = -1; modal.setAttribute('aria-hidden', 'true');
        const dialog = document.createElement('div'); dialog.className = 'modal-dialog modal-dialog-centered'; const content = document.createElement('div'); content.className = 'modal-content';
        const header = document.createElement('div'); header.className = 'modal-header'; const title = document.createElement('h2'); title.className = 'modal-title h5'; title.textContent = 'Confirm action'; const close = document.createElement('button'); close.type = 'button'; close.className = 'btn-close'; close.setAttribute('data-bs-dismiss', 'modal'); close.setAttribute('aria-label', 'Close'); header.append(title, close);
        const body = document.createElement('div'); body.className = 'modal-body'; const text = document.createElement('p'); text.textContent = message; body.append(text); let input;
        if (requireReason) { input = document.createElement('textarea'); input.className = 'form-control'; input.rows = 3; input.placeholder = 'Required reason'; input.setAttribute('aria-label', 'Reason'); body.append(input); }
        const footer = document.createElement('div'); footer.className = 'modal-footer'; const cancel = document.createElement('button'); cancel.type = 'button'; cancel.className = 'btn btn-outline-secondary'; cancel.textContent = 'Cancel'; cancel.setAttribute('data-bs-dismiss', 'modal'); const confirm = document.createElement('button'); confirm.type = 'button'; confirm.className = 'btn btn-primary'; confirm.textContent = 'Confirm'; footer.append(cancel, confirm); content.append(header, body, footer); dialog.append(content); modal.append(dialog); document.body.append(modal);
        const instance = bootstrap.Modal.getOrCreateInstance(modal); let settled = false; const finish = value => { if (settled) return; settled = true; resolve(value); instance.hide(); modal.addEventListener('hidden.bs.modal', () => modal.remove(), { once: true }); }; confirm.addEventListener('click', () => { const reason = input?.value?.trim() || null; if (requireReason && !reason) { input.classList.add('is-invalid'); input.focus(); return; } finish({ confirmed: true, reason }); }); modal.addEventListener('hidden.bs.modal', () => { if (!settled) { settled = true; resolve(null); modal.remove(); } }, { once: true }); instance.show();
    });
    document.querySelectorAll('[data-admin-action]').forEach(button => button.addEventListener('click', async () => {
        const decision = await adminConfirm(button.textContent.trim() + '?', button.dataset.reason === '1'); if (!decision?.confirmed) return;
        button.disabled = true;
        try { await window.zyrFetch(button.dataset.url, { method: button.dataset.method || 'POST', body: decision.reason ? { reason: decision.reason } : undefined }); window.zyrToast('Action completed.'); window.location.reload(); } catch (_) { button.disabled = false; }
    }));
    document.querySelectorAll('[data-vendor-order-action]').forEach(button => button.addEventListener('click', async () => {
        const decision = await adminConfirm(button.dataset.message || 'Confirm this order action?', button.dataset.body === 'collection_notes');
        if (!decision?.confirmed) return;
        button.disabled = true;
        try {
            const body = button.dataset.body === 'collection_notes' ? { collection_notes: decision.reason || '' } : undefined;
            await window.zyrFetch(button.dataset.url, { method: 'POST', body });
            window.zyrToast('Order updated.');
            window.location.reload();
        } catch (_) { button.disabled = false; }
    }));
    document.querySelectorAll('[data-admin-form]').forEach(form => form.addEventListener('submit', async event => { event.preventDefault(); try { await window.zyrForm(form); window.zyrToast('Saved.'); window.location.reload(); } catch (_) {} }));
    document.querySelectorAll('[data-account-status-select]').forEach(select => select.addEventListener('change', async () => {
        const next = select.value; const decision = await adminConfirm('Change this account to ' + next + '?', next !== 'active');
        if (!decision?.confirmed) { window.location.reload(); return; }
        select.disabled = true;
        try { await window.zyrFetch(select.dataset.url, { method: 'POST', body: { status: next, reason: decision.reason || '' } }); window.zyrToast('Account status updated.'); window.location.reload(); } catch (_) { select.disabled = false; }
    }));
    document.querySelectorAll('[data-product-moderation]').forEach(select => select.addEventListener('change', async () => {
        const next = select.value;
        const decision = await adminConfirm('Change product moderation status to ' + next + '?'); if (!decision?.confirmed) { window.location.reload(); return; }
        select.disabled = true;
        try { await window.zyrFetch(select.dataset.url, { method: 'POST', body: { status: next } }); window.zyrToast('Product status updated.'); window.location.reload(); } catch (_) { select.disabled = false; }
    }));

    const inventoryModal = document.getElementById('inventoryAdjustmentModal');
    const inventoryForm = document.getElementById('inventoryAdjustmentForm');
    if (inventoryModal && inventoryForm) {
        const quantityInput = inventoryForm.querySelector('[name="quantity"]');
        const error = inventoryForm.querySelector('[data-inventory-error]');
        document.querySelectorAll('[data-adjust-inventory]').forEach(button => button.addEventListener('click', () => {
            inventoryForm.reset();
            inventoryForm.action = button.dataset.adjustUrl;
            inventoryModal.querySelector('.modal-title').textContent = 'Adjust stock: ' + button.dataset.product;
            error.classList.add('d-none');
            error.textContent = '';
            quantityInput.min = '1';
            bootstrap.Modal.getOrCreateInstance(inventoryModal).show();
        }));
        inventoryForm.querySelector('[name="type"]').addEventListener('change', event => { quantityInput.min = event.target.value === 'restock' ? '1' : '-1000000'; });
        inventoryForm.addEventListener('submit', async event => {
            event.preventDefault();
            error.classList.add('d-none');
            try {
                const payload = await window.zyrForm(inventoryForm);
                const row = document.querySelector('[data-inventory-row="' + payload.inventory.id + '"]');
                if (row) {
                    row.querySelector('[data-quantity]').textContent = Number(payload.inventory.quantity).toLocaleString('en-PH');
                    row.querySelector('[data-movement]').textContent = payload.movement.notes;
                    const quantity = Number(payload.inventory.quantity), threshold = Number(payload.inventory.low_stock_threshold);
                    const status = quantity === 0 ? 'out_of_stock' : (quantity <= threshold ? 'low_stock' : 'in_stock');
                    const badge = document.createElement('span');
                    badge.className = 'zyr-status zyr-status-' + (status === 'in_stock' ? 'success' : status === 'low_stock' ? 'warning' : 'danger');
                    badge.textContent = status.replace('_', ' ');
                    row.querySelector('[data-status]').replaceChildren(badge);
                    const filter = new URLSearchParams(location.search).get('status');
                    if ((filter === 'low' && status !== 'low_stock') || (filter === 'out' && status !== 'out_of_stock') || (filter === 'in_stock' && status === 'out_of_stock')) { window.location.reload(); return; }
                }
                bootstrap.Modal.getInstance(inventoryModal)?.hide();
                window.zyrToast(payload.message);
            } catch (requestError) {
                error.textContent = requestError.message;
                error.classList.remove('d-none');
            }
        });
    }

    const analyticsPage = document.querySelector('[data-analytics-dashboard]');
    if (analyticsPage) {
        const filter = analyticsPage.querySelector('[data-analytics-filter]'); const endpoint = analyticsPage.dataset.analyticsEndpoint; const charts = {};
        const renderChart = (name, chartData) => { const canvas = analyticsPage.querySelector('[data-analytics-chart="' + name + '"]'); if (!canvas || !chartData) return; charts[name]?.destroy(); const isStatus = name === 'order_status'; charts[name] = new Chart(canvas, { type: isStatus ? 'doughnut' : 'line', data: { labels: chartData.labels, datasets: chartData.datasets.map(dataset => ({ ...dataset, borderWidth: 2, tension: .3, fill: false })) }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: isStatus ? 'bottom' : 'top' }, tooltip: { callbacks: { label: context => context.dataset.label + ': ₱' + Number(context.parsed.y ?? context.parsed).toLocaleString('en-PH', { minimumFractionDigits: 2 }) } } }, scales: isStatus ? {} : { y: { beginAtZero: true, ticks: { callback: value => '₱' + Number(value).toLocaleString('en-PH') } } } } }); };
        const renderList = (key, rows) => {
            const host = analyticsPage.querySelector('[data-analytics-list="' + key + '"]'); if (!host) return; host.replaceChildren();
            if (!rows?.length) { const empty = document.createElement('p'); empty.className = 'text-muted small'; empty.textContent = 'No activity in this period.'; host.append(empty); return; }
            rows.forEach(row => {
                const item = document.createElement('div'); item.className = 'border-top py-2';
                const primary = document.createElement('strong'); primary.textContent = row.name || row.order_number || row.vendor || row.action || 'Activity';
                const secondary = document.createElement('div'); secondary.className = 'small text-muted';
                secondary.textContent = row.quantity ? row.quantity + ' units · ' + money(row.merchandise) : row.orders ? row.orders + ' orders · recognized ' + money(row.recognized) : row.customer ? row.customer + ' · ' + row.status + ' · ' + money(row.total) : (row.actor ? row.actor + ' · ' + row.created_at : '');
                item.append(primary, secondary);
                if (key === 'recent_orders' && row.status === 'pending' && row.payment_status === 'verified' && row.processing_url) {
                    const button = document.createElement('button'); button.type = 'button'; button.className = 'btn btn-sm btn-outline-primary mt-2'; button.textContent = 'Start processing';
                    button.addEventListener('click', async () => { button.disabled = true; button.classList.add('is-loading'); try { await window.zyrFetch(row.processing_url, { method: 'POST' }); window.zyrToast('Order moved to processing.'); await loadAnalytics(); } catch (_) { button.disabled = false; button.classList.remove('is-loading'); } });
                    item.append(button);
                }
                host.append(item);
            });
        };
        const loadAnalytics = async () => { const params = new URLSearchParams(new FormData(filter)); const submit = filter.querySelector('button'); submit.disabled = true; analyticsPage.classList.add('is-loading'); try { const payload = await window.zyrFetch(endpoint + '?' + params.toString()); Object.entries(payload.metrics || {}).forEach(([key, value]) => { const target = analyticsPage.querySelector('[data-analytics-metric="' + key + '"]'); if (target) target.textContent = value; }); analyticsPage.querySelectorAll('[data-analytics-range]').forEach(target => { target.textContent = payload.from + ' to ' + payload.to; }); Object.entries(payload.charts || {}).forEach(([name, data]) => renderChart(name, data)); Object.entries(payload).filter(([key]) => ['best_selling', 'recent_orders', 'vendor_performance', 'recent_activity'].includes(key)).forEach(([key, rows]) => renderList(key, rows)); const revenue = payload.charts?.revenue || payload.charts?.sales; const empty = analyticsPage.querySelector('[data-analytics-empty="' + (payload.charts?.revenue ? 'revenue' : 'sales') + '"]'); if (empty) empty.classList.toggle('d-none', !revenue || revenue.datasets.every(dataset => dataset.data.every(value => Number(value) === 0))); } catch (error) { if (!error.userNotified) window.zyrToast(error.message, 'danger'); } finally { submit.disabled = false; analyticsPage.classList.remove('is-loading'); } };
        filter.addEventListener('submit', event => { event.preventDefault(); loadAnalytics(); }); loadAnalytics();
    }

    const catalog = document.querySelector('[data-catalog-url]');
    if (catalog) {
        const forms = [...document.querySelectorAll('[data-catalog-filters]')];
        const search = document.querySelector('[data-catalog-search]');
        const sort = document.querySelector('[data-catalog-sort]');
        const grid = document.querySelector('[data-catalog-grid]');
        const pagination = document.querySelector('[data-catalog-pagination]');
        const resultCount = document.querySelector('[data-result-count]');
        const activeFilters = document.querySelector('[data-active-filters]');
        let controller; let timer;
        const values = () => { const params = new URLSearchParams(new FormData(forms[0])); params.set('q', search?.querySelector('[name="q"]')?.value || ''); if (sort?.value) params.set('sort', sort.value); params.delete('page'); [...params].forEach(([key, value]) => { if (!value) params.delete(key); }); return params; };
        const sync = (source) => forms.forEach(form => { if (form !== source) [...form.elements].forEach(control => { const peer = source.elements.namedItem(control.name); if (peer && control.type !== 'submit') control.value = peer.value; }); });
        const skeleton = () => { grid.replaceChildren(); for (let i=0;i<6;i++) { const col=document.createElement('div'); col.className='col-12 col-sm-6 col-xl-4'; const card=document.createElement('div'); card.className='catalog-skeleton zyr-card'; col.append(card); grid.append(col); } };
        const card = (item) => { const col=document.createElement('div'); col.className='col-12 col-sm-6 col-xl-4'; const article=document.createElement('article'); article.className='zyr-card overflow-hidden h-100 d-flex flex-column product-card'; const imageLink=document.createElement('a'); imageLink.className='zyr-product-thumb text-decoration-none'; imageLink.href='/products/'+encodeURIComponent(item.slug); if(item.image_url){const image=document.createElement('img'); image.src=item.image_url; image.alt=item.name; image.loading='lazy'; imageLink.append(image);}else{const icon=document.createElement('i'); icon.dataset.lucide='package-open'; imageLink.append(icon);} const body=document.createElement('div'); body.className='p-4 d-flex flex-column flex-grow-1'; const vendor=document.createElement('a'); vendor.className='small text-muted text-decoration-none mb-2'; vendor.href='/vendors/'+encodeURIComponent(item.vendor.slug); vendor.textContent=item.vendor.name || 'Approved vendor'; const title=document.createElement('h3'); title.className='h6 fw-bold mb-2'; const titleLink=document.createElement('a'); titleLink.className='text-dark text-decoration-none'; titleLink.href=imageLink.href; titleLink.textContent=item.name; title.append(titleLink); const description=document.createElement('p'); description.className='small text-muted flex-grow-1'; description.textContent=item.description || 'Quality wholesale product from a verified marketplace vendor.'; const meta=document.createElement('div'); meta.className='small text-muted mb-2'; meta.textContent='MOQ '+item.minimum_order_quantity+' '+(item.unit||'unit')+' · '+(item.verified_rating_avg ? item.verified_rating_avg+' ★ ('+item.verified_reviews_count+')' : 'No ratings'); const footer=document.createElement('div'); footer.className='d-flex justify-content-between align-items-center mt-2'; const price=document.createElement('strong'); price.className='fs-5'; price.textContent='₱'+Number(item.price).toLocaleString('en-PH',{minimumFractionDigits:2}); const unit=document.createElement('span'); unit.className='small text-muted'; unit.textContent='/ '+(item.unit||'unit'); footer.append(price,unit); body.append(vendor,title,description,meta,footer); article.append(imageLink,body); col.append(article); return col; };
        const renderPagination = (meta, params) => { pagination.replaceChildren(); if(meta.last_page<=1)return; const nav=document.createElement('nav'); nav.setAttribute('aria-label','Catalog pagination'); for(let page=1;page<=meta.last_page;page++){const button=document.createElement('button'); button.type='button'; button.className='btn btn-sm '+(page===meta.current_page?'btn-primary':'btn-outline-secondary')+' me-1 mb-1'; button.textContent=page; button.addEventListener('click',()=>load(page)); nav.append(button);} pagination.append(nav); };
        const renderFilters = (params) => { activeFilters.replaceChildren(); const labels={q:'Search',category_id:'Category',vendor_id:'Vendor',min_price:'Min price',max_price:'Max price',min_rating:'Rating',stock:'Availability'}; for(const [key,value] of params){if(labels[key]){const chip=document.createElement('span');chip.className='filter-chip';chip.textContent=labels[key]+': '+value;activeFilters.append(chip);}} };
        const load = async (page = 1) => {
            const params = values(); if (page > 1) params.set('page', page);
            history.replaceState({}, '', location.pathname + '?' + params.toString()); sync(forms[0]); skeleton(); grid.setAttribute('aria-busy', 'true');
            controller?.abort(); controller = new AbortController();
            try {
                const payload = await window.zyrFetch(catalog.dataset.catalogUrl + '?' + params.toString(), { signal: controller.signal });
                grid.replaceChildren(...payload.data.map(card)); resultCount.textContent = payload.meta.total; renderPagination(payload.meta, params); renderFilters(params); createIcons({ icons });
            } catch (error) {
                if (error.name === 'AbortError') return;
                grid.replaceChildren(); const empty = document.createElement('div'); empty.className = 'col-12 alert alert-danger'; empty.setAttribute('role', 'alert'); empty.textContent = error.message; grid.append(empty);
            } finally { grid.removeAttribute('aria-busy'); }
        };
        const queryInput = search?.querySelector('[name="q"]');
        forms.forEach(form=>form.addEventListener('change',()=>{sync(form);load();})); search?.addEventListener('submit',event=>{event.preventDefault();load();}); queryInput?.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(()=>load(),300);}); sort?.addEventListener('change',()=>load()); document.querySelectorAll('[data-clear-filters]').forEach(button=>button.addEventListener('click',()=>{forms.forEach(form=>form.reset());if(queryInput)queryInput.value='';sort.value='newest';load();}));
        const query=new URLSearchParams(location.search); if(query.get('sort'))sort.value=query.get('sort'); load(Number(query.get('page')||1));
    }
    document.querySelectorAll('[data-cart-form]').forEach(form => form.addEventListener('submit', async event => { event.preventDefault(); try { const payload=await window.zyrForm(form); updateCartCounters(payload); window.zyrToast('Product added to your cart.'); } catch (_) {} }));
});
