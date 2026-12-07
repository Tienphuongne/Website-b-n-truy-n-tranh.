document.addEventListener('DOMContentLoaded', function () {
    function showSiteToast(message, type) {
        var container = document.querySelector('[data-site-toast-container]');
        if (!container) {
            container = document.createElement('div');
            container.className = 'site-toast-container';
            container.setAttribute('aria-live', 'polite');
            container.dataset.siteToastContainer = '1';
            document.body.appendChild(container);
        }

        var toast = document.createElement('div');
        var safeType = ['success', 'warning', 'danger', 'info'].indexOf(type) !== -1 ? type : 'info';
        toast.className = 'site-toast is-' + safeType;
        toast.setAttribute('role', safeType === 'danger' ? 'alert' : 'status');
        toast.textContent = message;
        container.appendChild(toast);

        window.requestAnimationFrame(function () {
            toast.classList.add('is-visible');
        });
        window.setTimeout(function () {
            toast.classList.remove('is-visible');
            toast.classList.add('is-hiding');
            window.setTimeout(function () {
                toast.remove();
            }, 220);
        }, 3000);
    }

    if (Array.isArray(window.__siteToasts)) {
        window.__siteToasts.forEach(function (notice) {
            showSiteToast(notice.message, notice.type);
        });
    }

    document.querySelectorAll('[data-review-list]').forEach(function (list) {
        var moreButton = list.parentElement.querySelector('[data-review-more]');
        var reviews = Array.prototype.slice.call(list.querySelectorAll('[data-review-item]'));
        var visibleCount = 5;
        var batchSize = 5;

        if (!moreButton || reviews.length <= visibleCount) return;

        reviews.slice(visibleCount).forEach(function (review) {
            review.hidden = true;
        });
        moreButton.hidden = false;
        moreButton.textContent = 'Xem thêm đánh giá (' + (reviews.length - visibleCount) + ')';
        moreButton.addEventListener('click', function () {
            var hiddenReviews = reviews.filter(function (review) {
                return review.hidden;
            });
            hiddenReviews.slice(0, batchSize).forEach(function (review) {
                review.hidden = false;
            });

            var remainingCount = reviews.filter(function (review) {
                return review.hidden;
            }).length;
            if (remainingCount === 0) {
                moreButton.hidden = true;
            } else {
                moreButton.textContent = 'Xem thêm đánh giá (' + remainingCount + ')';
            }
        });
    });

    var scrollStateKey = '_truyenthvi_scroll_state';
    window.addEventListener('pageshow', function () {
        try {
            var saved = JSON.parse(sessionStorage.getItem(scrollStateKey) || 'null');
            if (saved && saved.url === window.location.pathname + window.location.search) {
                window.requestAnimationFrame(function () {
                    window.scrollTo({ top: saved.scrollY, left: 0, behavior: 'auto' });
                });
            }
            sessionStorage.removeItem(scrollStateKey);
        } catch (error) {
            sessionStorage.removeItem(scrollStateKey);
        }
    });

    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function () {
            try {
                sessionStorage.setItem(scrollStateKey, JSON.stringify({
                    url: window.location.pathname + window.location.search,
                    scrollY: window.scrollY
                }));
            } catch (error) {}
        });
    });

    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.getAttribute('data-toggle-password'));
            if (!input) return;
            var visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            button.textContent = visible ? 'Ẩn' : 'Hiện';
        });
    });

    document.querySelectorAll('form[data-confirm], form button[data-confirm], form input[data-confirm]').forEach(function (el) {
        var form = el.tagName === 'FORM' ? el : el.form;
        if (!form || form.dataset.confirmBound === '1') return;
        form.dataset.confirmBound = '1';
        form.addEventListener('submit', function (event) {
            var submitter = event.submitter;
            var message = submitter && submitter.getAttribute('data-confirm');
            if (!message) {
                message = form.getAttribute('data-confirm');
            }
            if (message && !window.confirm(message)) event.preventDefault();
        });
    });

    function showCartNotification(message, isError) {
        showSiteToast(message, isError ? 'danger' : 'success');
    }

    document.querySelectorAll('form[data-cart-add-form]').forEach(function (form) {
        form.addEventListener('submit', async function (event) {
            var submitter = event.submitter;
            if (submitter && submitter.name === 'buy_now') return;

            event.preventDefault();
            if (form.dataset.submitting === '1') return;

            var button = submitter || form.querySelector('button[type="submit"]');
            var originalText = button ? button.textContent : '';
            form.dataset.submitting = '1';
            if (button) button.disabled = true;

            try {
                var response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                var result = null;
                try {
                    result = await response.json();
                } catch (parseError) {
                    result = null;
                }

                if (!response.ok || !result || !result.success) {
                    throw new Error(result && result.message ? result.message : 'Không thể thêm sản phẩm vào giỏ. Vui lòng thử lại.');
                }

                document.querySelectorAll('.cart-count').forEach(function (count) {
                    count.textContent = String(result.cart_count);
                    window.clearTimeout(count.bumpTimer);
                    count.classList.remove('is-bumped');
                    void count.offsetWidth;
                    count.classList.add('is-bumped');
                    count.bumpTimer = window.setTimeout(function () {
                        count.classList.remove('is-bumped');
                    }, 520);
                });
                showCartNotification(result.message, false);
            } catch (error) {
                showCartNotification(error.message || 'Không thể thêm sản phẩm vào giỏ. Vui lòng thử lại.', true);
            } finally {
                delete form.dataset.submitting;
                if (button) {
                    button.disabled = false;
                    button.textContent = originalText;
                }
            }
        });
    });

    document.querySelectorAll('.product-card').forEach(function (card) {
        card.addEventListener('click', function (event) {
            if (event.button !== 0 || event.target.closest('a, button, input, select, textarea, label')) return;

            var link = card.querySelector('.product-card-link');
            if (link) window.location.assign(link.href);
        });
    });

    document.querySelectorAll('[data-cart-quantity]').forEach(function (input) {
        input.addEventListener('change', function () {
            if (!input.form) return;
            if (typeof input.form.requestSubmit === 'function') {
                input.form.requestSubmit();
            } else {
                input.form.submit();
            }
        });
    });

    document.querySelectorAll('[data-quantity-step]').forEach(function (button) {
        button.addEventListener('click', function () {
            var inputId = button.getAttribute('aria-controls');
            var input = inputId
                ? document.getElementById(inputId)
                : button.form && button.form.querySelector('[data-cart-quantity]');
            if (!input) return;

            var min = Number(input.min) || 1;
            var max = input.max ? Number(input.max) : Infinity;
            var step = Number(input.step) || 1;
            var current = Number(input.value);
            if (!Number.isFinite(current)) current = min;

            var next = Math.min(max, Math.max(min, current + Number(button.dataset.quantityStep) * step));
            if (next === current) return;

            input.value = String(next);
            if (input.hasAttribute('data-cart-quantity')) {
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    });

    function isWishlistForm(form) {
        return form.classList.contains('wishlist-form') || form.classList.contains('wishlist-detail-form');
    }

    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (event.defaultPrevented || isWishlistForm(form)) return;
            // Tránh gửi trùng nhưng không vô hiệu hóa nút submit: nút có name/value
            // (ví dụ "Mua ngay" hoặc "Áp dụng mã") vẫn phải được gửi kèm form.
            if (form.dataset.submitting === '1') {
                event.preventDefault();
                return;
            }
            var button = event.submitter || form.querySelector('button[type="submit"]');
            if (!button || (!button.formNoValidate && !form.checkValidity())) return;
            form.dataset.submitting = '1';
            button.dataset.originalText = button.textContent;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Đang xử lý';
        });
    });

    // Tim yêu thích: đổi ♡/♥ ngay lập tức, không chèn chữ "Đang xử lý" vào nút tròn.
    document.querySelectorAll('.wishlist-form, .wishlist-detail-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (event.defaultPrevented) return;
            if (form.dataset.wishlistPending === '1') {
                event.preventDefault();
                return;
            }

            var cardButton = form.querySelector('.wishlist-btn');
            var detailButton = form.querySelector('.btn-outline-danger');
            var willBeWished = cardButton
                ? !cardButton.classList.contains('is-active')
                : (detailButton ? detailButton.textContent.indexOf('♥') !== 0 : false);

            form.dataset.wishlistPending = '1';

            if (cardButton) {
                cardButton.classList.toggle('is-active', willBeWished);
                cardButton.textContent = willBeWished ? '♥' : '♡';
                var label = willBeWished ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích';
                cardButton.setAttribute('aria-label', label);
                cardButton.setAttribute('title', label);
            }
            if (detailButton) {
                detailButton.textContent = willBeWished
                    ? '♥ Đã lưu yêu thích — bỏ lưu'
                    : '♡ Lưu vào yêu thích';
            }

            var counter = document.querySelector('.wishlist-count');
            if (counter) {
                var total = (parseInt(counter.textContent, 10) || 0) + (willBeWished ? 1 : -1);
                counter.textContent = String(Math.max(0, total));
            }
        });
    });

    window.addEventListener('pageshow', function () {
        document.querySelectorAll('form[data-submitting]').forEach(function (form) {
            delete form.dataset.submitting;
        });
        document.querySelectorAll('form[data-wishlist-pending]').forEach(function (form) {
            delete form.dataset.wishlistPending;
        });
    });

    document.querySelectorAll('[data-admin-search]').forEach(function (input) {
        input.addEventListener('input', function () {
            var query = input.value.toLocaleLowerCase();
            document.querySelectorAll('.admin-panel tbody tr').forEach(function (row) {
                row.hidden = row.textContent.toLocaleLowerCase().indexOf(query) === -1;
            });
        });
    });

    document.querySelectorAll('[data-admin-currency-input]').forEach(function (input) {
        var condition = input.getAttribute('data-admin-currency-when');
        var unit = input.parentElement.querySelector('[data-admin-currency-unit]');

        function parseCurrency(value) {
            value = String(value).trim();
            if (value.indexOf(',') !== -1) return value.replace(/\./g, '').replace(',', '.');
            if (/^-?\d{1,3}(?:\.\d{3})+$/.test(value)) return value.replace(/\./g, '');
            return value;
        }

        function formatCurrency(value) {
            var parsed = parseCurrency(value);
            if (parsed === '' || !/^-?\d+(?:\.\d{1,2})?$/.test(parsed)) return value;
            return new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 2 }).format(Number(parsed));
        }

        function currencyIsActive() {
            if (!condition) return true;
            var parts = condition.split('=');
            var controller = input.form.elements.namedItem(parts[0]);
            return controller && controller.value === parts[1];
        }

        function updateInputType() {
            var active = currencyIsActive();
            var value = input.value;
            if (active) {
                input.type = 'text';
                input.setAttribute('inputmode', 'decimal');
                input.value = formatCurrency(value);
                if (unit) unit.textContent = '₫';
            } else {
                input.value = parseCurrency(value);
                input.type = 'number';
                input.setAttribute('step', 'any');
                input.setAttribute('min', '0');
                input.removeAttribute('inputmode');
                if (unit) unit.textContent = '%';
            }
        }

        input.addEventListener('focus', function () {
            if (currencyIsActive()) input.value = parseCurrency(input.value);
        });
        input.addEventListener('blur', function () {
            if (currencyIsActive()) input.value = formatCurrency(input.value);
        });

        if (condition) {
            var controller = input.form.elements.namedItem(condition.split('=')[0]);
            if (controller) controller.addEventListener('change', updateInputType);
        }
        updateInputType();
    });
});


document.addEventListener('DOMContentLoaded', function () {
    var form = document.querySelector('[data-search-form]');
    if (!form) return;
    var input = form.querySelector('[data-search-input]');
    var box = form.querySelector('[data-search-suggest]');
    var suggestUrl = form.getAttribute('data-suggest-url');
    if (!input || !box || !suggestUrl) return;

    var timer = null;
    var controller = null;

    function hide() {
        box.hidden = true;
        box.innerHTML = '';
    }

    function formatPrice(value) {
        var number = Number(value || 0);
        return number.toLocaleString('vi-VN') + '₫';
    }

    function escapeHtml(text) {
        return String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function render(items) {
        if (!items.length) {
            box.innerHTML = '<div class="search-suggest-empty">Không tìm thấy truyện phù hợp.</div>';
            box.hidden = false;
            return;
        }
        box.innerHTML = items.map(function (item) {
            var cover = item.cover
                ? '<img class="search-suggest-cover" src="' + escapeHtml(item.cover) + '" alt="" loading="lazy">'
                : '<span class="search-suggest-cover search-suggest-cover-fallback" aria-hidden="true">✦</span>';
            var oldPrice = item.original_price && item.original_price > item.price
                ? '<del>' + formatPrice(item.original_price) + '</del>'
                : '';
            var author = item.author ? '<small>' + escapeHtml(item.author) + '</small>' : '';
            return '<a class="search-suggest-item" href="' + escapeHtml(item.url) + '">' +
                cover +
                '<span class="search-suggest-info"><strong>' + escapeHtml(item.name) + '</strong>' + author + '</span>' +
                '<span class="search-suggest-price"><b>' + formatPrice(item.price) + '</b>' + oldPrice + '</span>' +
            '</a>';
        }).join('');
        box.hidden = false;
    }

    input.addEventListener('input', function () {
        var q = input.value.trim();
        clearTimeout(timer);
        if (controller) controller.abort();
        if (q.length < 2) {
            hide();
            return;
        }
        timer = setTimeout(function () {
            controller = new AbortController();
            fetch(suggestUrl + '?q=' + encodeURIComponent(q), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal
            })
                .then(function (res) { return res.ok ? res.json() : { items: [] }; })
                .then(function (data) { render((data && data.items) || []); })
                .catch(function (err) {
                    if (err.name !== 'AbortError') hide();
                });
        }, 220);
    });

    input.addEventListener('focus', function () {
        if (input.value.trim().length >= 2 && box.innerHTML) box.hidden = false;
    });

    document.addEventListener('click', function (event) {
        if (!form.contains(event.target)) hide();
    });

    input.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') hide();
    });
});

