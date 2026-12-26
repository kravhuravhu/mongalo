// ─── LIBRARY PAGE ───
document.addEventListener('DOMContentLoaded', function() {
    const root = document.querySelector('.library');
    if (!root) return;
    // ─── TABS ───
    const tabs = root.querySelectorAll('.library__tab');
    const panes = root.querySelectorAll('.library__pane');
    function showTab(name) {
        tabs.forEach(function(tab) {
            const active = tab.dataset.tab === name;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panes.forEach(function(pane) {
            pane.classList.toggle('is-active', pane.id === 'libraryPane-' + name);
        });
        root.querySelectorAll('.library__title-row').forEach(function(row) {
            row.classList.toggle('is-active', row.dataset.for === name);
        });
    }
    history.replaceState({ tab: root.dataset.activeTab }, '');
    tabs.forEach(function(tab) {
        tab.addEventListener('click', function() {
            if (tab.classList.contains('is-active')) return;
            showTab(tab.dataset.tab);
            history.pushState({ tab: tab.dataset.tab }, '', tab.dataset.url);
        });
    });
    window.addEventListener('popstate', function(e) {
        showTab((e.state && e.state.tab) || root.dataset.activeTab);
    });
    // ─── FILTERS + LOAD MORE ───
    const cards = Array.from(root.querySelectorAll('.library__res'));
    const chips = root.querySelectorAll('.library__chip');
    const loadWrap = document.getElementById('libraryMore');
    const loadMore = document.getElementById('libraryLoadMore');
    const emptyState = document.getElementById('libraryEmpty');
    let expanded = false;
    let current = root.dataset.category || 'all';
    function render() {
        let shown = 0;
        cards.forEach(function(card) {
            const matchType = current === 'all' || card.dataset.type === current;
            const allowed = expanded || !card.dataset.more || current !== 'all';
            const show = matchType && allowed;
            card.classList.remove('library__reveal');
            card.style.opacity = '';
            if (show) {
                card.classList.remove('is-hidden');
                card.classList.remove('is-pop');
                void card.offsetWidth;
                card.style.animationDelay = (shown * 90) + 'ms';
                card.classList.add('is-pop');
                shown++;
            } else {
                card.classList.add('is-hidden');
            }
        });
        emptyState.classList.toggle('is-hidden', shown > 0);
        loadWrap.classList.toggle('is-hidden', expanded || current !== 'all' || cards.length <= 3);
    }
    chips.forEach(function(chip) {
        chip.addEventListener('click', function() {
            chips.forEach(function(c) { c.classList.remove('is-active'); });
            chip.classList.add('is-active');
            current = chip.dataset.filter;
            render();
        });
    });
    if (loadMore) {
        loadMore.addEventListener('click', function() {
            loadMore.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Loading';
            setTimeout(function() {
                expanded = true;
                render();
            }, 600);
        });
    }
    // ─── FREE RESOURCE LINKS (BOOKS TAB) ───
    root.querySelectorAll('[data-goto-category]').forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            showTab('resources');
            history.pushState({ tab: 'resources' }, '', link.href);
            current = link.dataset.gotoCategory;
            chips.forEach(function(chip) {
                chip.classList.toggle('is-active', chip.dataset.filter === current);
            });
            render();
            root.querySelector('.library__tabs').scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });
    // ─── QUICK DOWNLOAD FEEDBACK ───
    root.querySelectorAll('.library__res-dl').forEach(function(link) {
        link.addEventListener('click', function() {
            const original = link.textContent;
            link.innerHTML = '<i class="fa-solid fa-circle-check"></i> Downloading';
            setTimeout(function() { link.textContent = original; }, 1800);
        });
    });
    // ─── MODAL CONTROLLER ───
    let lastFocusedTrigger = null;

    // Each modal owns a separate Cloudflare widget. Tokens expire and are single-use.
    function verificationWidget(form) {
        return form ? form.querySelector('.cf-turnstile') : null;
    }
    function verificationToken(form) {
        const token = new FormData(form).get('cf-turnstile-response');
        return typeof token === 'string' ? token.trim() : '';
    }
    function refreshVerification(form) {
        const widget = verificationWidget(form);
        if (!widget || !window.turnstile) return false;
        try {
            if (widget.querySelector('iframe') && typeof window.turnstile.reset === 'function') {
                window.turnstile.reset(widget);
            } else if (widget.dataset.sitekey && typeof window.turnstile.render === 'function') {
                // A widget inside a hidden modal may not have been rendered yet.
                window.turnstile.render(widget);
            } else {
                return false;
            }
            return true;
        } catch (error) {
            console.warn('Security verification could not be refreshed.');
            return false;
        }
    }
    function showFormError(container, message) {
        if (!container) return;
        container.textContent = '';
        const alert = document.createElement('div');
        alert.className = 'library__message-error';
        alert.setAttribute('role', 'alert');
        alert.textContent = message;
        container.appendChild(alert);
    }
    function verificationReady(form, container) {
        if (verificationToken(form)) return true;
        showFormError(container, 'Complete the security check above before submitting. If it does not appear, select Refresh verification.');
        const widget = verificationWidget(form);
        if (widget) widget.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return false;
    }
    root.querySelectorAll('[data-turnstile-refresh]').forEach(function(button) {
        button.addEventListener('click', function() {
            const form = button.closest('form');
            const note = form && form.querySelector('[data-turnstile-note]');
            if (note) note.textContent = refreshVerification(form)
                ? 'Security check refreshed. Complete the check before submitting.'
                : 'The security check is not ready. Check your connection and try again.';
        });
    });

    function openModal(modal) {
        lastFocusedTrigger = document.activeElement;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        const panel = modal.querySelector('.library__modal-panel');
        if (panel) {
            requestAnimationFrame(function() {
                panel.focus();
                if (modal.id === 'libraryCartModal') {
                    const cartCheckout = modal.querySelector('#cartCheckoutForm');
                    if (cartCheckout && !cartCheckout.hidden) refreshVerification(cartCheckout);
                }
            });
        }
    }
    function closeModal(modal) {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        if (lastFocusedTrigger && typeof lastFocusedTrigger.focus === 'function') {
            lastFocusedTrigger.focus();
            lastFocusedTrigger = null;
        }
    }
    root.querySelectorAll('.library__modal').forEach(function(modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) closeModal(modal);
        });
        modal.querySelectorAll('[data-modal-close]').forEach(function(btn) {
            btn.addEventListener('click', function() { closeModal(modal); });
        });
    });
    document.addEventListener('keydown', function(e) {
        if (e.key !== 'Escape') return;
        const open = root.querySelector('.library__modal.is-open');
        if (open) closeModal(open);
    });
    // ─── RESOURCE MODAL ───
    const resModal = document.getElementById('libraryResModal');
    const resDl = document.getElementById('libraryResDl');
    const dlBar = document.getElementById('libraryDlBar');
    const dlLabel = document.getElementById('libraryDlLabel');
    const resCoverImg = document.getElementById('libraryResCoverImg');
    const resCoverIcon = document.getElementById('libraryResCoverIcon');
    const resCoverLabel = document.getElementById('libraryResCoverLabel');
    const resCoverTitle = document.getElementById('libraryResCoverTitle');
    const resAddHardcopy = document.getElementById('libraryResAddHardcopy');
    const resAddDigital = document.getElementById('libraryResAddDigital');
    let activeResourceId = null;
    function openResource(card) {
        const data = card.dataset;
        activeResourceId = data.bookId || null;
        const cover = document.getElementById('libraryResCover');
        cover.style.setProperty('background', card.style.getPropertyValue('--res-bg'));
        cover.style.setProperty('color', card.style.getPropertyValue('--res-fg'));
        resCoverLabel.textContent = data.label || 'Free Resource';
        resCoverTitle.textContent = data.title;
        if (data.cover) {
            resCoverImg.src = data.cover;
            resCoverImg.alt = data.title + ' cover';
            resCoverImg.hidden = false;
            cover.classList.add('has-cover-img');
            resCoverLabel.style.visibility = 'hidden';
            resCoverTitle.style.visibility = 'hidden';
            if (resCoverIcon) resCoverIcon.style.visibility = 'hidden';
        } else {
            resCoverImg.hidden = true;
            resCoverImg.removeAttribute('src');
            cover.classList.remove('has-cover-img');
            resCoverLabel.style.visibility = '';
            resCoverTitle.style.visibility = '';
            if (resCoverIcon) resCoverIcon.style.visibility = '';
        }
        document.getElementById('libraryResTitle').textContent = data.title;
        document.getElementById('libraryResSub').textContent = data.sub || '';
        document.getElementById('libraryResDesc').textContent = data.desc || '';
        const format = [data.format, data.size].filter(Boolean).join(' · ');
        document.getElementById('libraryResFormat').textContent = format ? format + ' · Mobile friendly' : (data.hasHardcopy === '1' ? 'Printed Hard Copy' : 'Free Resource');
        const downloads = parseInt(data.downloads, 10) || 0;
        const downloadsRow = document.getElementById('libraryResDownloadsRow');
        downloadsRow.style.display = downloads > 0 ? 'flex' : 'none';
        document.getElementById('libraryResDownloads').textContent = downloads.toLocaleString();
        dlBar.style.width = '0';
        dlLabel.innerHTML = '<i class="fa-solid fa-download"></i> Free Download';
        if (data.downloadUrl) {
            resDl.href = data.downloadUrl;
            resDl.hidden = false;
            if (resAddDigital) resAddDigital.hidden = false;
        } else {
            resDl.hidden = true;
            if (resAddDigital) resAddDigital.hidden = true;
        }
        if (resAddHardcopy) {
            resAddHardcopy.hidden = data.hasHardcopy !== '1';
        }
        openModal(resModal);
    }
    root.querySelectorAll('.library__res-open').forEach(function(btn) {
        btn.addEventListener('click', function() {
            openResource(btn.closest('.library__res'));
        });
    });
    resDl.addEventListener('click', function() {
        dlBar.style.width = '100%';
        dlLabel.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Preparing…';
        setTimeout(function() {
            dlLabel.innerHTML = '<i class="fa-solid fa-circle-check"></i> Download started';
        }, 1300);
    });
    // ─── BOOK MODAL ───
    const bookModal = document.getElementById('libraryBookModal');
    const currency = bookModal.dataset.currency || 'R';
    const paymentForm = document.getElementById('paymentForm');
    const detailsView = document.getElementById('libraryBookDetails');
    const checkoutView = document.getElementById('libraryCheckout');
    const bookIdInput = document.getElementById('libraryBookId');
    const deliveryInput = document.getElementById('libraryDeliveryType');
    const editionButtons = bookModal.querySelectorAll('.library__edition');
    const digitalEdition = document.getElementById('libraryEditionDigital');
    const hardEdition = document.getElementById('libraryEditionHard');
    const hardcopyFields = document.getElementById('hardcopyFields');
    const hardcopyQuantity = document.getElementById('buy_quantity');
    const orderSummary = document.getElementById('orderSummary');
    const summaryBookPrice = document.getElementById('summaryBookPrice');
    const summaryShipping = document.getElementById('summaryShipping');
    const summaryTotal = document.getElementById('summaryTotal');
    const summaryDeliveryDays = document.getElementById('summaryDeliveryDays');
    const regionSelect = document.getElementById('delivery_region');
    const countryInput = document.getElementById('delivery_country');
    const submitBtn = document.getElementById('buyNowBtn');
    const btnText = document.getElementById('buyBtnText');
    const btnLoader = document.getElementById('buyBtnLoader');
    const messageDiv = document.getElementById('paymentMessage');
    const book = { id: null, price: 0, hardcopyPrice: 0, hasDigital: true, hasHardcopy: false, priceLabel: '', edition: 'digital' };
    function fmt(n) {
        return currency + ' ' + n.toFixed(2);
    }
    function syncCountryForRegion(selectEl, countryEl) {
        if (!selectEl || !countryEl || !selectEl.options.length) return;
        const opt = selectEl.options[selectEl.selectedIndex];
        const key = (opt.value || '').toLowerCase();
        const label = (opt.textContent || '').toLowerCase();
        if (key === 'za' || label.includes('south africa')) {
            countryEl.value = 'South Africa';
        } else if (key === 'us' || label.includes('united states')) {
            countryEl.value = 'United States';
        }
    }
    function getShippingFee() {
        if (!regionSelect || !regionSelect.options.length) return 0;
        return parseFloat(regionSelect.options[regionSelect.selectedIndex].getAttribute('data-fee') || '0');
    }
    function getShippingDays() {
        if (!regionSelect || !regionSelect.options.length) return '';
        return regionSelect.options[regionSelect.selectedIndex].getAttribute('data-days') || '';
    }
    function setPayLabel(text) {
        btnText.innerHTML = '<i class="fa-solid fa-lock"></i> Pay ' + text;
    }
    function updateSummary() {
        const isHard = book.edition === 'hard';
        deliveryInput.value = isHard ? 'hardcopy' : 'digital';
        hardcopyFields.hidden = !isHard;
        orderSummary.hidden = !isHard;
        hardcopyFields.querySelectorAll('input, select').forEach(function(el) {
            el.required = isHard && el.dataset.required !== 'false';
        });
        if (isHard) {
            syncCountryForRegion(regionSelect, countryInput);
            const count = Math.max(1, Math.min(30, parseInt(hardcopyQuantity.value, 10) || 1));
            const shipping = getShippingFee();
            const copiesTotal = book.hardcopyPrice * count;
            const total = copiesTotal + shipping;
            summaryBookPrice.textContent = fmt(copiesTotal) + ' (' + count + ' copies)';
            summaryShipping.textContent = fmt(shipping);
            summaryTotal.textContent = fmt(total);
            summaryDeliveryDays.textContent = getShippingDays();
            setPayLabel(fmt(total));
        } else {
            setPayLabel(book.priceLabel);
        }
    }
    function showStep(step) {
        detailsView.hidden = step !== 'details';
        checkoutView.hidden = step !== 'checkout';
        if (step === 'checkout') {
            requestAnimationFrame(function() { refreshVerification(paymentForm); });
        }
    }
    function selectEdition(button) {
        editionButtons.forEach(function(btn) {
            btn.classList.toggle('is-active', btn === button);
        });
        book.edition = button.dataset.ed;
    }
    editionButtons.forEach(function(button) {
        button.addEventListener('click', function() {
            selectEdition(button);
        });
    });
    if (regionSelect) {
        regionSelect.addEventListener('change', function() {
            syncCountryForRegion(regionSelect, countryInput);
            updateSummary();
        });
    }
    if (hardcopyQuantity) {
        hardcopyQuantity.addEventListener('input', updateSummary);
        hardcopyQuantity.addEventListener('change', updateSummary);
    }
    document.getElementById('libraryBuyBtn').addEventListener('click', function() {
        updateSummary();
        showStep('checkout');
        setTimeout(function() {
            document.getElementById('buyer_name').focus();
        }, 100);
    });
    document.getElementById('libraryBackStep').addEventListener('click', function() {
        showStep('details');
    });
    function openBook(btn) {
        const data = btn.dataset;
        book.id = data.bookId;
        book.price = parseFloat(data.price) || 0;
        book.hardcopyPrice = parseFloat(data.hardcopyPrice) || 0;
        book.hasDigital = data.hasDigital !== '0';
        book.hasHardcopy = data.hardcopy === '1';
        book.priceLabel = data.priceLabel;
        book.edition = book.hasDigital ? 'digital' : 'hard';
        hardcopyQuantity.value = '1';
        bookIdInput.value = data.bookId;
        document.getElementById('libraryBookTitle').textContent = data.title;
        document.getElementById('libraryBookSub').textContent = data.subtitle || '';
        document.getElementById('libraryBookDesc').textContent = data.desc || '';
        // ─── COVER ───
        const img = document.getElementById('libraryBookImg');
        const fallback = document.getElementById('libraryBookFallback');
        if (data.cover) {
            img.src = data.cover;
            img.alt = data.title + ' book cover';
            img.hidden = false;
            fallback.hidden = true;
        } else {
            img.hidden = true;
            fallback.hidden = false;
            fallback.style.background = data.color;
            document.getElementById('libraryBookFallbackTitle').textContent = data.title;
        }
        // ─── EDITIONS ───
        document.getElementById('libraryPriceDigital').textContent = data.priceLabel;
        document.getElementById('libraryPriceHard').textContent = data.hardcopyLabel + ' + delivery';
        if (digitalEdition) digitalEdition.hidden = !book.hasDigital;
        hardEdition.hidden = !book.hasHardcopy;
        selectEdition(book.hasDigital ? digitalEdition : hardEdition);
        // ─── RESET STATE ───
        messageDiv.innerHTML = '';
        submitBtn.disabled = !paymentForm.querySelector('input[name="gateway"]');
        btnText.hidden = false;
        btnLoader.hidden = true;
        paymentForm.querySelectorAll('input').forEach(function(el) {
            el.style.borderColor = '';
        });
        updateSummary();
        showStep('details');
        openModal(bookModal);
    }
    root.querySelectorAll('.library__book-open').forEach(function(btn) {
        btn.addEventListener('click', function() {
            openBook(btn);
        });
    });
    // ─── PAYMENT FORM SUBMIT ───
    let paymentInFlight = false;
    function showError(message) {
        showFormError(messageDiv, message);
    }
    function resetSubmit() {
        if (typeof window.hideAppOverlay === 'function') window.hideAppOverlay();
        submitBtn.disabled = !paymentForm.querySelector('input[name="gateway"]');
        btnText.hidden = false;
        btnLoader.hidden = true;
    }
    paymentForm.addEventListener('submit', function(e) {
        e.preventDefault();
        if (paymentInFlight || !verificationReady(paymentForm, messageDiv)) return;
        paymentInFlight = true;
        let redirecting = false;
        if (typeof window.showAppOverlay === 'function') window.showAppOverlay();
        submitBtn.disabled = true;
        btnText.hidden = true;
        btnLoader.hidden = false;
        messageDiv.textContent = '';

        fetch(paymentForm.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: new FormData(paymentForm),
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.success && data.redirect_url) {
                redirecting = true;
                window.location.href = data.redirect_url;
                return;
            }
            if (data.success && data.access_resent) {
                messageDiv.textContent = data.message || 'Your original digital link was emailed. No payment was started.';
                messageDiv.setAttribute('role', 'status');
                return;
            }
            if (data.field === 'phone' || data.field === 'email') {
                const input = document.getElementById('buyer_' + data.field);
                if (input) {
                    input.style.borderColor = '#dc3545';
                    input.focus();
                    input.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
            showError(data.message || 'Something went wrong. Please try again.');
        })
        .catch(function() {
            showError('We could not confirm your checkout. Check whether an order was created before trying again, to avoid a duplicate order.');
        })
        .finally(function() {
            if (redirecting) return;
            // Even field-validation failures can consume the verification token.
            refreshVerification(paymentForm);
            paymentInFlight = false;
            resetSubmit();
        });
    });

    // ─── MULTI-BOOK CART (PAID + FREE) ───
    const cartModal = document.getElementById('libraryCartModal');
    const cartOpenBtn = document.getElementById('libraryCartOpen');
    const cartCountEl = document.getElementById('libraryCartCount');
    const cartListEl = document.getElementById('libraryCartList');
    const cartEmptyEl = document.getElementById('libraryCartEmpty');
    const cartForm = document.getElementById('cartCheckoutForm');
    const cartCollectionFields = document.getElementById('cartCollectionFields');
    const cartShippingFields = document.getElementById('cartShippingFields');
    const cartRegionSelect = document.getElementById('cart_delivery_region');
    const cartCountryInput = document.getElementById('cart_delivery_country');
    const cartSummary = document.getElementById('cartSummary');
    const cartSubtotalEl = document.getElementById('cartSummarySubtotal');
    const cartShippingRow = document.getElementById('cartSummaryShippingRow');
    const cartShippingEl = document.getElementById('cartSummaryShipping');
    const cartTotalEl = document.getElementById('cartSummaryTotal');
    const cartSubmitBtn = document.getElementById('cartSubmitBtn');
    const cartBtnText = document.getElementById('cartBtnText');
    const cartBtnLoader = document.getElementById('cartBtnLoader');
    const cartMessageEl = document.getElementById('cartMessage');
    const cartAccessNotice = document.getElementById('cartAccessNotice');
    const cartGatewayFieldset = document.getElementById('cartPaymentGateways');
    const cartGatewayUnavailable = document.getElementById('cartGatewayUnavailable');
    const cartGatewayInputs = cartForm ? cartForm.querySelectorAll('input[name="gateway"]') : [];
    let currentCart = { items: [], item_count: 0, paid_subtotal: 0, needs_shipping_address: false, needs_collection_location: false };
    // Drafts hold book selections only and never grant access to an existing order.
    const cartDraft = window.MongaloCartDraft
        ? window.MongaloCartDraft.create(root, csrfToken, fetchCart) : null;

    function csrfToken() {
        return document.querySelector('meta[name="csrf-token"]').content;
    }

    function renderCart(cart) {
        currentCart = cart;
        if (cartCountEl) cartCountEl.textContent = cart.item_count || 0;
        if (!cartListEl) return;

        cartListEl.innerHTML = '';
        const hasItems = cart.items && cart.items.length > 0;
        cartEmptyEl.hidden = hasItems;
        cartForm.hidden = !hasItems;

        if (hasItems) {
            cart.items.forEach(function(item) {
                const row = document.createElement('div');
                row.className = 'library__cart-item';
                const thumbHtml = item.cover_url
                    ? '<img src="' + item.cover_url + '" alt="">'
                    : '<span>' + item.title.slice(0, 2).toUpperCase() + '</span>';
                const qtyControls = item.edition === 'hardcopy'
                    ? '<div class="library__cart-qty">' +
                        '<button type="button" data-cart-qty="' + item.key + '" data-delta="-1" aria-label="Decrease quantity">-</button>' +
                        '<span>' + item.quantity + '</span>' +
                        '<button type="button" data-cart-qty="' + item.key + '" data-delta="1" aria-label="Increase quantity">+</button>' +
                      '</div>'
                    : '';
                row.innerHTML =
                    '<div class="library__cart-thumb" style="background:' + item.cover_color + '">' + thumbHtml + '</div>' +
                    '<div class="library__cart-info">' +
                        '<strong>' + item.title + '</strong>' +
                        '<span>' + (item.edition === 'hardcopy' ? 'Hard Copy' : 'Soft Copy') + ' · ' + item.price_label + '</span>' +
                    '</div>' +
                    qtyControls +
                    '<button type="button" class="library__cart-remove" data-cart-remove="' + item.key + '" aria-label="Remove item"><i class="fa-solid fa-trash"></i></button>';
                cartListEl.appendChild(row);
            });
        }

        cartCollectionFields.hidden = !cart.needs_collection_location;
        cartCollectionFields.querySelectorAll('input').forEach(function(el) {
            el.required = !!cart.needs_collection_location && el.dataset.required !== 'false';
        });

        cartShippingFields.hidden = !cart.needs_shipping_address;
        cartShippingFields.querySelectorAll('input, select').forEach(function(el) {
            el.required = !!cart.needs_shipping_address && el.dataset.required !== 'false';
        });

        let shippingFee = 0;
        if (cart.needs_shipping_address && cartRegionSelect && cartRegionSelect.options.length) {
            syncCountryForRegion(cartRegionSelect, cartCountryInput);
            shippingFee = parseFloat(cartRegionSelect.options[cartRegionSelect.selectedIndex].getAttribute('data-fee') || '0');
        }

        const total = (cart.paid_subtotal || 0) + shippingFee;
        const needsPayment = hasItems && total > 0;
        if (cartGatewayFieldset) cartGatewayFieldset.hidden = !needsPayment;
        if (cartGatewayUnavailable) cartGatewayUnavailable.hidden = !needsPayment;
        cartGatewayInputs.forEach(function(input) {
            input.disabled = !needsPayment;
            input.required = needsPayment;
        });
        if (cartSubmitBtn) cartSubmitBtn.disabled = !hasItems || (needsPayment && !cartGatewayInputs.length);
        cartSummary.hidden = !hasItems;
        cartSubtotalEl.textContent = (cart.paid_subtotal || 0) > 0 ? fmt(cart.paid_subtotal) : 'Free';
        cartShippingRow.hidden = !cart.needs_shipping_address;
        cartShippingEl.textContent = fmt(shippingFee);
        cartTotalEl.textContent = total > 0 ? fmt(total) : 'Free';
        cartBtnText.innerHTML = total > 0
            ? '<i class="fa-solid fa-lock"></i> Checkout & Pay ' + fmt(total)
            : '<i class="fa-solid fa-check"></i> Submit Free Request';
    }

    function fetchCart() {
        return fetch(root.dataset.cartUrl, { headers: { 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res.success) {
                    renderCart(res.cart);
                    if (cartDraft) cartDraft.fetched(res.cart);
                }
                return res;
            });
    }

    function addToCart(bookId, edition, quantity, openAfter) {
        fetch(root.dataset.cartAddUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'Accept': 'application/json',
            },
            body: JSON.stringify({ book_id: bookId, edition: edition, quantity: quantity || 1 }),
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (!res.success) {
                alert(res.message || 'Could not add item to cart.');
                return;
            }
            renderCart(res.cart);
            if (cartDraft) cartDraft.changed(res.cart);
            if (openAfter) {
                const currentOpen = root.querySelector('.library__modal.is-open');
                if (currentOpen && currentOpen !== cartModal) closeModal(currentOpen);
                openModal(cartModal);
            }
        });
    }

    if (cartOpenBtn) {
        cartOpenBtn.addEventListener('click', function() {
            fetchCart().then(function() { openModal(cartModal); });
        });
    }

    if (cartRegionSelect) {
        cartRegionSelect.addEventListener('change', function() {
            syncCountryForRegion(cartRegionSelect, cartCountryInput);
            renderCart(currentCart);
        });
    }

    if (cartListEl) {
        cartListEl.addEventListener('click', function(e) {
            const qtyBtn = e.target.closest('[data-cart-qty]');
            if (qtyBtn) {
                const key = qtyBtn.dataset.cartQty;
                const delta = parseInt(qtyBtn.dataset.delta, 10);
                const item = (currentCart.items || []).find(function(i) { return i.key === key; });
                const nextQty = (item ? item.quantity : 1) + delta;
                fetch(root.dataset.cartUpdateUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), 'Accept': 'application/json' },
                    body: JSON.stringify({ key: key, quantity: nextQty }),
                }).then(function(r) { return r.json(); }).then(function(res) {
                    if (res.success) {
                        renderCart(res.cart);
                        if (cartDraft) cartDraft.changed(res.cart, key);
                    } else if (res.message) {
                        showFormError(cartMessageEl, res.message);
                    }
                });
                return;
            }
            const remBtn = e.target.closest('[data-cart-remove]');
            if (remBtn) {
                const key = remBtn.dataset.cartRemove;
                fetch(root.dataset.cartRemoveUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), 'Accept': 'application/json' },
                    body: JSON.stringify({ key: key }),
                }).then(function(r) { return r.json(); }).then(function(res) {
                    if (res.success) {
                        renderCart(res.cart);
                        if (cartDraft) cartDraft.changed(res.cart, key);
                    }
                });
            }
        });
    }

    document.getElementById('libraryBookAddCart')?.addEventListener('click', function() {
        if (!book.id) return;
        addToCart(book.id, book.edition === 'hard' ? 'hardcopy' : 'digital',
            book.edition === 'hard' ? parseInt(hardcopyQuantity.value, 10) || 1 : 1, true);
    });

    resAddHardcopy?.addEventListener('click', function() {
        if (!activeResourceId) return;
        addToCart(activeResourceId, 'hardcopy', 1, true);
    });

    resAddDigital?.addEventListener('click', function() {
        if (!activeResourceId) return;
        addToCart(activeResourceId, 'digital', 1, true);
    });

    root.querySelectorAll('[data-quick-cart]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            addToCart(btn.dataset.quickCart, btn.dataset.edition || 'hardcopy', 1, true);
        });
    });

    let cartCheckoutInFlight = false;
    if (cartForm) {
        cartForm.addEventListener('submit', function(e) {
            e.preventDefault();
            if (cartCheckoutInFlight || !verificationReady(cartForm, cartMessageEl)) return;
            cartCheckoutInFlight = true;
            let redirecting = false;
            cartMessageEl.textContent = '';
            cartSubmitBtn.disabled = true;
            cartBtnText.hidden = true;
            cartBtnLoader.hidden = false;

            fetch(cartForm.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken(),
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(cartForm),
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.access_resent && data.cart) {
                    renderCart(data.cart);
                    if (cartDraft) {
                        (data.removed_keys || []).forEach(function(key) {
                            cartDraft.changed(data.cart, key);
                        });
                    }
                    if (cartAccessNotice) {
                        cartAccessNotice.hidden = false;
                        cartAccessNotice.textContent = data.message;
                    }
                    return;
                }
                if (data.success && data.redirect_url) {
                    if (cartDraft) cartDraft.checkout(data);
                    redirecting = true;
                    window.location.href = data.redirect_url;
                    return;
                }
                showFormError(cartMessageEl,
                    data.message || 'Could not complete checkout. Please check your details.');
            })
            .catch(function() {
                showFormError(cartMessageEl,
                    'We could not confirm your request. Check whether an order was created before submitting again, to avoid a duplicate.');
            })
            .finally(function() {
                if (redirecting) return;
                // Never reuse a token already sent to the server.
                refreshVerification(cartForm);
                cartCheckoutInFlight = false;
                cartBtnText.hidden = false;
                cartBtnLoader.hidden = true;
                renderCart(currentCart);
            });
        });
    }

    fetchCart().then(function(result) {
        if (result && result.success && new URLSearchParams(window.location.search).get('cart') === 'open') {
            openModal(cartModal);
        }
    });

    // ─── OPEN FROM ?open=SLUG (OLD DETAIL PAGE LINKS) ───
    const openSlug = new URLSearchParams(window.location.search).get('open');
    if (openSlug) {
        const target = Array.from(root.querySelectorAll('[data-slug]')).find(function(el) {
            return el.dataset.slug === openSlug;
        });
        if (target) {
            const trigger = target.querySelector('.library__res-open, .library__book-open');
            if (trigger) {
                const pane = target.closest('.library__pane');
                if (pane) showTab(pane.id.replace('libraryPane-', ''));
                trigger.click();
            }
        }
    }
    // ─── REVEAL CLEANUP ───
    root.querySelectorAll('.library__reveal').forEach(function(el) {
        el.addEventListener('animationend', function(ev) {
            if (ev.animationName === 'libraryFadeUp') {
                el.style.opacity = 1;
                el.classList.remove('library__reveal');
            }
        });
    });
    cards.forEach(function(card) {
        card.addEventListener('animationend', function(ev) {
            if (ev.animationName === 'libraryPopIn') card.classList.remove('is-pop');
        });
    });
});