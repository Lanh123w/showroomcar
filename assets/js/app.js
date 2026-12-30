(() => {
    document.addEventListener('error', (event) => {
        const image = event.target;
        if (!(image instanceof HTMLImageElement) || image.dataset.fallbackApplied) return;
        const galleryButton = image.closest('#car-gallery button');
        if (galleryButton) {
            const gallery = galleryButton.parentElement;
            galleryButton.hidden = true;
            const count = document.querySelector('[data-gallery-count]');
            if (gallery && count) {
                const items = [...gallery.querySelectorAll('button:not([hidden])')];
                const numberOf = (kind) => items.filter((item) => item.dataset.kind === kind).length;
                count.textContent = `${numberOf('EXTERIOR')} ngoại thất · ${numberOf('INTERIOR')} nội thất · ${numberOf('DETAIL')} chi tiết`;
            }
            return;
        }
        image.dataset.fallbackApplied = '1';
        const base = document.querySelector('meta[name="app-base"]')?.content || '';
        image.src = `${base}/assets/images/image-unavailable.svg`;
        image.alt = image.alt || 'Ảnh tạm thời chưa tải được';
    }, true);

    document.documentElement.classList.add('js-enabled');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const showOrderToast = (title, message, href) => {
        let toast = document.querySelector('.live-order-toast');
        if (!toast) {
            toast = document.createElement('section');
            toast.className = 'live-order-toast';
            toast.setAttribute('role', 'status');
            toast.setAttribute('aria-live', 'polite');
            toast.innerHTML = '<div class="live-order-toast-copy"><strong data-live-order-title></strong><span data-live-order-message></span></div><a class="btn btn-sm btn-primary" data-live-order-link></a><button type="button" class="live-order-toast-close" aria-label="Đóng thông báo">×</button>';
            document.body.append(toast);
            toast.querySelector('.live-order-toast-close').addEventListener('click', () => { toast.hidden = true; });
        }
        toast.querySelector('[data-live-order-title]').textContent = title;
        toast.querySelector('[data-live-order-message]').textContent = message;
        const link = toast.querySelector('[data-live-order-link]');
        link.href = href;
        link.textContent = 'Xem đơn hàng';
        toast.hidden = false;
        window.clearTimeout(Number(toast.dataset.dismissTimer));
        toast.dataset.dismissTimer = String(window.setTimeout(() => { toast.hidden = true; }, 9000));
    };

    document.querySelectorAll('.site-alert[data-auto-dismiss]').forEach((alert) => {
        const delay = Number(alert.dataset.autoDismiss) || 3000;
        window.setTimeout(() => {
            if (window.bootstrap?.Alert) {
                window.bootstrap.Alert.getOrCreateInstance(alert).close();
                return;
            }
            alert.classList.remove('show');
            window.setTimeout(() => alert.remove(), 180);
        }, delay);
    });

    document.querySelectorAll('.site-nav').forEach((navigation) => {
        navigation.addEventListener('click', (event) => {
            const item = event.target.closest('a, summary');
            if (!item || !navigation.contains(item)) return;
            item.classList.remove('is-clicked');
            void item.offsetWidth;
            item.classList.add('is-clicked');
            window.setTimeout(() => item.classList.remove('is-clicked'), 260);
        });
    });

    const animatePartIntoCart = (form) => {
        if (reducedMotion) return;
        const source = form.closest('.part-card')?.querySelector('.part-image img')
            || form.closest('.part-detail')?.querySelector('.part-detail-image img');
        const count = document.querySelector('.parts-cart-link');
        const headerCart = document.querySelector('.header-cart');
        const countRect = count?.getBoundingClientRect();
        const countVisible = countRect && countRect.bottom > 0 && countRect.top < window.innerHeight;
        const target = countVisible ? count : headerCart;
        if (!source || !target || typeof source.animate !== 'function') return;

        const from = source.getBoundingClientRect();
        const to = target.getBoundingClientRect();
        const flyer = source.cloneNode(false);
        Object.assign(flyer.style, {
            position: 'fixed', left: `${from.left}px`, top: `${from.top}px`,
            width: `${from.width}px`, height: `${from.height}px`, maxWidth: 'none',
            margin: '0', objectFit: 'cover', borderRadius: '12px',
            zIndex: '2000', pointerEvents: 'none', transformOrigin: 'center center',
            boxShadow: '0 12px 30px rgba(16,39,58,.28)',
        });
        document.body.append(flyer);
        const dx = to.left + to.width / 2 - (from.left + from.width / 2);
        const dy = to.top + to.height / 2 - (from.top + from.height / 2);
        const animation = flyer.animate([
            { transform: 'translate(0, 0) scale(1)', opacity: 1 },
            { transform: `translate(${dx * .45}px, ${dy * .45}px) scale(.52)`, opacity: .9, offset: .62 },
            { transform: `translate(${dx}px, ${dy}px) scale(.08)`, opacity: .15 },
        ], { duration: 640, easing: 'cubic-bezier(.2,.72,.25,1)', fill: 'forwards' });
        animation.onfinish = () => flyer.remove();
        animation.oncancel = () => flyer.remove();
        target.classList.add('cart-arrival');
        window.setTimeout(() => target.classList.remove('cart-arrival'), 520);
    };

    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-cart-add]');
        if (!form) return;
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        const status = form.querySelector('.cart-add-status');
        if (button?.disabled) return;
        const originalText = button?.textContent || '';
        if (button) button.disabled = true;
        if (status) status.textContent = 'Đang thêm vào giỏ hàng…';
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Không thể thêm sản phẩm vào giỏ.');
            document.querySelectorAll('[data-cart-count]').forEach((badge) => { badge.textContent = String(data.cart_count); });
            const headerCart = document.querySelector('.header-cart');
            if (headerCart) headerCart.setAttribute('aria-label', `Giỏ hàng, ${data.cart_count} sản phẩm`);
            animatePartIntoCart(form);
            if (button) {
                button.textContent = 'Đã thêm ✓';
                button.classList.add('is-added');
                window.setTimeout(() => { button.textContent = originalText; button.classList.remove('is-added'); }, 1300);
            }
            if (status) status.textContent = `${data.part_name} đã được thêm vào giỏ. Tổng số lượng: ${data.cart_count}.`;
        } catch (error) {
            if (status) status.textContent = error.message || 'Không thể thêm sản phẩm vào giỏ.';
            else window.alert(error.message || 'Không thể thêm sản phẩm vào giỏ.');
        } finally {
            if (button) button.disabled = false;
        }
    });

    document.querySelectorAll('[data-banner-carousel]').forEach((carousel) => {
        const slides = [...carousel.querySelectorAll('[data-banner-slide]')];
        if (slides.length < 2) return;
        const dots = [...carousel.querySelectorAll('[data-banner-dot]')];
        const indexLabel = carousel.querySelector('[data-banner-index]');
        let active = 0;
        let timer;
        let pointerStart = null;
        let preventSwipeClick = false;
        const renderSlide = (next) => {
            active = (next + slides.length) % slides.length;
            slides.forEach((slide, index) => {
                const selected = index === active;
                slide.classList.toggle('is-active', selected);
                slide.setAttribute('aria-hidden', selected ? 'false' : 'true');
                slide.querySelectorAll('a').forEach((link) => link.tabIndex = selected ? 0 : -1);
            });
            dots.forEach((dot, index) => {
                const selected = index === active;
                dot.classList.toggle('is-active', selected);
                dot.setAttribute('aria-current', selected ? 'true' : 'false');
            });
            if (indexLabel) indexLabel.textContent = `${String(active + 1).padStart(2, '0')} / ${String(slides.length).padStart(2, '0')}`;
        };
        const stop = () => window.clearInterval(timer);
        const start = () => {
            stop();
            if (!document.hidden) timer = window.setInterval(() => renderSlide(active + 1), Number(carousel.dataset.interval) || 3000);
        };
        const move = (step) => { renderSlide(active + step); start(); };
        carousel.querySelector('[data-banner-prev]')?.addEventListener('click', () => move(-1));
        carousel.querySelector('[data-banner-next]')?.addEventListener('click', () => move(1));
        dots.forEach((dot) => dot.addEventListener('click', () => { renderSlide(Number(dot.dataset.bannerDot)); start(); }));
        carousel.addEventListener('pointerdown', (event) => {
            // Capture the pointer so releasing the mouse outside the banner still ends the drag.
            if (event.pointerType === 'mouse' && event.button !== 0) return;
            if (event.target.closest('button, a:not(.hero-banner-link)')) return;
            pointerStart = { x: event.clientX, y: event.clientY, id: event.pointerId };
            const captureTarget = event.target.closest('.hero-banner-link, [data-banner-slide]') || carousel;
            try { captureTarget.setPointerCapture(event.pointerId); } catch (_) { /* Capture may be unavailable in older browsers. */ }
        });
        carousel.addEventListener('pointerup', (event) => {
            if (!pointerStart || pointerStart.id !== event.pointerId) return;
            const dx = event.clientX - pointerStart.x;
            const dy = event.clientY - pointerStart.y;
            pointerStart = null;
            if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) {
                preventSwipeClick = true;
                move(dx < 0 ? 1 : -1);
                window.setTimeout(() => { preventSwipeClick = false; }, 500);
            }
        }, { passive: true });
        carousel.addEventListener('click', (event) => {
            if (!preventSwipeClick) return;
            event.preventDefault();
            event.stopPropagation();
            preventSwipeClick = false;
        }, true);
        carousel.addEventListener('pointercancel', (event) => { if (pointerStart?.id === event.pointerId) pointerStart = null; });
        document.addEventListener('visibilitychange', () => document.hidden ? stop() : start());
        start();
    });

    // Give every page section and repeated content card the same scroll zoom.
    // Keeping this in the shared layout script also covers admin and account pages.
    document.querySelectorAll('main.site-main > *:not(.site-alert), main.site-main .car-card, main.site-main .part-card, main.site-main .service-card, main.site-main .dealer-tool-card, main.site-main .orders-card, main.site-main .summary-card, main.site-main .account-profile-card, main.site-main .detail-visual, main.site-main .detail-info, main.site-main .admin-card, main.site-main .admin-panel').forEach((item) => {
        item.setAttribute('data-scroll-zoom', '');
    });

    const revealItems = document.querySelectorAll('[data-reveal], [data-scroll-zoom]');
    if (reducedMotion || !('IntersectionObserver' in window)) {
        revealItems.forEach((item) => item.classList.add('is-visible'));
    } else {
        const revealObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                entry.target.classList.toggle('is-visible', entry.isIntersecting);
            });
        }, { threshold: 0.08 });

        revealItems.forEach((item) => revealObserver.observe(item));
    }

    const progress = document.querySelector('.scroll-progress span');
    const backToTop = document.querySelector('.back-to-top');
    const updateScrollControls = () => {
        if (backToTop) backToTop.hidden = window.scrollY < 320;
        if (!progress) return;
        const scrollable = document.documentElement.scrollHeight - window.innerHeight;
        const percentage = scrollable > 0 ? (window.scrollY / scrollable) * 100 : 0;
        progress.style.width = `${Math.min(100, percentage)}%`;
    };
    if (backToTop) {
        backToTop.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: reducedMotion ? 'auto' : 'smooth' });
        });
    }
    if (progress) {
        let progressFrame = 0;
        const updateProgress = () => {
            if (progressFrame) return;
            progressFrame = window.requestAnimationFrame(() => {
                updateScrollControls();
                progressFrame = 0;
            });
        };
        window.addEventListener('scroll', updateProgress, { passive: true });
        updateProgress();
    } else if (backToTop) {
        window.addEventListener('scroll', updateScrollControls, { passive: true });
        updateScrollControls();
    }

    document.querySelectorAll('.car-card').forEach((card) => {
        card.addEventListener('pointermove', (event) => {
            const bounds = card.getBoundingClientRect();
            card.style.setProperty('--pointer-x', `${event.clientX - bounds.left}px`);
            card.style.setProperty('--pointer-y', `${event.clientY - bounds.top}px`);
        });
    });

    const partBrandFilter = document.getElementById('parts-brand');
    const partModelFilter = document.getElementById('parts-model');
    if (partBrandFilter && partModelFilter) {
        const syncPartModels = (clearInvalid = false) => {
            const brand = partBrandFilter.value;
            const selected = partModelFilter.selectedOptions[0];
            if (clearInvalid && selected?.value && brand && selected.dataset.brand !== brand) partModelFilter.value = '';
            [...partModelFilter.options].forEach((option) => {
                if (!option.value) return;
                option.hidden = Boolean(brand && option.dataset.brand !== brand);
                option.disabled = option.hidden;
            });
        };
        syncPartModels();
        partBrandFilter.addEventListener('change', () => syncPartModels(true));
    }

    document.querySelectorAll('[data-live-search]').forEach((form) => {
        const count = document.querySelector('.catalog-count');
        if (!count) return;
        let timer;
        let controller;
        const syncCategoryPills = (selectedBody = '', selectedFuel = '') => {
            document.querySelectorAll('.category-pill').forEach((pill) => {
                const key = pill.dataset.filterKey || 'body_type';
                const value = pill.dataset.filterValue ?? new URL(pill.href, location.href).searchParams.get('body_type') ?? '';
                const selected = key === 'all' ? !selectedBody && !selectedFuel : key === 'fuel_type' ? value === selectedFuel && !selectedBody : value === selectedBody && !selectedFuel;
                pill.classList.toggle('active', selected);
                if (selected) pill.setAttribute('aria-current', 'page');
                else pill.removeAttribute('aria-current');
            });
        };
        syncCategoryPills(form.elements.body_type?.value || '', form.elements.fuel_type?.value || '');
        const updateResults = async (updateAddress = true) => {
            const params = new URLSearchParams(new FormData(form));
            for (const [key, value] of [...params.entries()]) if (!value.trim()) params.delete(key);
            syncCategoryPills(params.get('body_type') || '', params.get('fuel_type') || '');
            controller?.abort();
            controller = new AbortController();
            const oldResults = document.querySelector('.car-grid, .empty-state');
            oldResults?.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(`${form.dataset.liveSearch}?${params}`, {
                    headers: { Accept: 'application/json' }, signal: controller.signal
                });
                if (!response.ok) throw new Error('Không thể tải danh sách xe.');
                const data = await response.json();
                document.querySelectorAll('.live-search-hint').forEach((hint) => hint.remove());
                const current = document.querySelector('.car-grid, .empty-state');
                if (current) current.outerHTML = data.html;
                document.querySelectorAll('.car-grid [data-reveal]').forEach((item) => item.classList.add('is-visible'));
                document.querySelector('.catalog-pagination')?.remove();
                if (data.pagination) document.querySelector('.car-grid, .empty-state')?.insertAdjacentHTML('afterend', data.pagination);
                count.textContent = data.label || `${data.count} lựa chọn`;
                document.querySelectorAll('.car-card').forEach((card) => {
                    card.addEventListener('pointermove', (event) => {
                        const bounds = card.getBoundingClientRect();
                        card.style.setProperty('--pointer-x', `${event.clientX - bounds.left}px`);
                        card.style.setProperty('--pointer-y', `${event.clientY - bounds.top}px`);
                    });
                });
                if (updateAddress) history.replaceState({}, '', `${form.action}${params.size ? `?${params}` : ''}`);
            } catch (error) {
                if (error.name !== 'AbortError') console.error(error);
            } finally {
                document.querySelector('.car-grid, .empty-state')?.removeAttribute('aria-busy');
            }
        };
        form.addEventListener('submit', (event) => { event.preventDefault(); clearTimeout(timer); updateResults(); });
        form.querySelector('[name="q"]')?.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => updateResults(), 220);
        });
        form.querySelectorAll('select, input[name="min_price"], input[name="max_price"], input[name="availability"]').forEach((control) => control.addEventListener('change', () => updateResults()));
        document.querySelectorAll('.category-pill').forEach((pill) => pill.addEventListener('click', (event) => {
            const link = new URL(pill.href, location.href);
            if (link.pathname !== location.pathname && !link.pathname.endsWith('/cars')) return;
            event.preventDefault();
            const body = form.elements.body_type;
            const key = pill.dataset.filterKey || (link.searchParams.has('fuel_type') ? 'fuel_type' : 'body_type');
            const fuel = form.elements.fuel_type;
            if (key === 'all') { if (body) body.value = ''; if (fuel) fuel.value = ''; }
            else if (key === 'fuel_type') { if (body) body.value = ''; if (fuel) fuel.value = link.searchParams.get('fuel_type') || ''; }
            else { if (body) body.value = link.searchParams.get('body_type') || ''; if (fuel) fuel.value = ''; }
            const brand = form.elements.brand;
            if (brand) brand.value = link.searchParams.get('brand') || '';
            syncCategoryPills(body?.value || '', fuel?.value || '');
            updateResults();
        }));
        window.addEventListener('popstate', () => {
            const params = new URLSearchParams(location.search);
            for (const field of form.elements) if (field.name) field.value = params.get(field.name) || '';
            updateResults(false);
        });
    });

    const mainImage = document.getElementById('car-main-image');
    const gallery = document.getElementById('car-gallery');
    const price = document.querySelector('[data-base-price]');
    const setCarImage = (imageUrl, altText = '') => {
        if (mainImage && imageUrl) {
            mainImage.src = imageUrl;
            if (altText) mainImage.alt = altText;
            const fullImage = document.getElementById('car-image-full');
            if (fullImage) fullImage.href = imageUrl;
        }
    };

    gallery?.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-image]');
        if (!button) return;
        setCarImage(button.dataset.image, button.dataset.alt || 'Ảnh chi tiết xe');
        gallery.querySelectorAll('button').forEach((item) => item.removeAttribute('aria-current'));
        button.setAttribute('aria-current', 'true');
    });

    document.querySelectorAll('.color-choice').forEach((button) => {
        button.addEventListener('click', () => {
            setCarImage(button.dataset.image);
            document.querySelectorAll('.color-choice').forEach((item) => item.setAttribute('aria-pressed', 'false'));
            button.setAttribute('aria-pressed', 'true');

            if (price) {
                const total = Number(price.dataset.basePrice) + Number(button.dataset.price || 0);
                price.textContent = `${new Intl.NumberFormat('vi-VN').format(total)} ₫`;
            }
        });
    });

    const chat = document.getElementById('chat');
    const chatForm = document.getElementById('chatform');
    const chatLog = document.getElementById('chatlog');
    const chatToggle = document.getElementById('chat-toggle');

    if (chat && chatForm && chatLog && chatToggle) {
        const storageKey = 'showroomxe-chat-hidden';
        const petSprite = document.getElementById('pixel-pet-sprite');
        const petPicker = document.getElementById('pixel-pet-switcher');
        const petNames = ['panda', 'mushroom', 'chick', 'fox', 'bunny'];
        const petStorageKey = 'showroomxe-pet-character';
        const renderChatPet = (type) => {
            const pet = petNames.includes(type) ? type : 'panda';
            if (petSprite) {
                petSprite.innerHTML = pet === 'bunny'
                    ? window.PIXEL_PET_BUNNY
                    : (window.PIXEL_PET_CHIBI?.[pet] || window.PIXEL_PET_CHIBI?.panda || '');
                petSprite.className = `is-${pet}-pet`;
            }
            if (petPicker) petPicker.value = pet;
            try { localStorage.setItem(petStorageKey, pet); } catch (error) { /* Keep the default pet. */ }
        };
        let savedPet = 'panda';
        try { savedPet = localStorage.getItem(petStorageKey) || savedPet; } catch (error) { /* Keep the default pet. */ }
        renderChatPet(savedPet);
        petPicker?.addEventListener('change', () => renderChatPet(petPicker.value));
        const toggleLabel = chatToggle.querySelector('.chat-toggle-label');
        const setChatCollapsed = (collapsed) => {
            chat.classList.toggle('collapsed', collapsed);
            if (toggleLabel) toggleLabel.textContent = collapsed ? '' : 'Ẩn';
            chatToggle.setAttribute('aria-label', collapsed ? 'Mở tư vấn' : 'Ẩn tư vấn');
            chatToggle.setAttribute('aria-expanded', String(!collapsed));
            chatToggle.title = collapsed ? 'Mở tư vấn' : 'Ẩn tư vấn';
        };

        let savedState = false;
        try {
            savedState = localStorage.getItem(storageKey) !== '0';
        } catch (error) {
            savedState = false;
        }
        setChatCollapsed(savedState);

        chatToggle.addEventListener('click', () => {
            const collapsed = !chat.classList.contains('collapsed');
            setChatCollapsed(collapsed);
            try {
                localStorage.setItem(storageKey, collapsed ? '1' : '0');
            } catch (error) {
                // The widget still works when browser storage is unavailable.
            }
            if (!collapsed) renderHistory();
        });
        chat.addEventListener('click', (event) => {
            if (event.target.closest('#chat-toggle')) return;
            if (chat.classList.contains('collapsed')) {
                setChatCollapsed(false);
                renderHistory();
            }
        });

        const appendMessage = (message, kind, senderName = '') => {
            const bubble = document.createElement('div');
            bubble.className = `chat-message ${kind}`;
            if (kind === 'staff' && senderName) {
                const sender = document.createElement('small');
                sender.className = 'chat-sender-name';
                sender.textContent = senderName;
                bubble.appendChild(sender);
            }
            const content = document.createElement('span');
            content.textContent = message;
            bubble.appendChild(content);
            chatLog.appendChild(bubble);
            chatLog.scrollTop = chatLog.scrollHeight;
            return bubble;
        };

        const appendCars = (cars) => {
            if (!Array.isArray(cars) || !cars.length) return;
            const results = document.createElement('div');
            results.className = 'chat-car-results';
            cars.forEach((car) => {
                const link = document.createElement('a');
                link.className = 'chat-car-card';
                link.href = car.url;
                const image = document.createElement('img');
                image.src = car.image;
                image.alt = car.name;
                const details = document.createElement('span');
                details.textContent = `${car.name} · ${car.body_type} · ${car.price}`;
                link.append(image, details);
                results.appendChild(link);
            });
            chatLog.appendChild(results);
            chatLog.scrollTop = chatLog.scrollHeight;
        };
        const appendParts = (parts) => {
            if (!Array.isArray(parts) || !parts.length) return;
            const results = document.createElement('div');
            results.className = 'chat-car-results chat-part-results';
            parts.forEach((part) => {
                const link = document.createElement('a');
                link.className = 'chat-car-card';
                link.href = part.url;
                const image = document.createElement('img');
                image.src = part.image;
                image.alt = part.name;
                const details = document.createElement('span');
                details.textContent = `${part.name} · ${part.fitment} · ${part.price}`;
                link.append(image, details);
                results.appendChild(link);
            });
            chatLog.appendChild(results);
            chatLog.scrollTop = chatLog.scrollHeight;
        };

        const humanButton = document.getElementById('chat-human-connect');
        const humanStatus = document.getElementById('chat-human-status');
        const historyUrl = chat.dataset.chatHistoryUrl;
        let humanMode = false;
        let historyLoading = false;
        let historyInitialized = false;
        let historyNeedsReconcile = false;
        let lastRenderedMessageId = 0;
        const updateHumanStatus = (state = {}) => {
            humanMode = ['waiting', 'active'].includes(state.status);
            if (humanStatus) humanStatus.textContent = state.status === 'active'
                ? `Đang chat với ${state.staff_name || 'nhân viên tư vấn'}`
                : (state.status === 'waiting' ? 'Đang kết nối với nhân viên...' : (state.status === 'closed' ? 'Nhân viên đã kết thúc tư vấn' : 'Đang tư vấn tự động'));
            if (humanButton) humanButton.textContent = humanMode ? 'Đang chat với nhân viên' : 'Chat với nhân viên';
            if (humanButton) humanButton.disabled = humanMode;
        };
        const renderHistory = async (reconcile = false) => {
            if (historyLoading) {
                if (reconcile) historyNeedsReconcile = true;
                return;
            }
            historyLoading = true;
            try {
                const response = await fetch(historyUrl, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('Chat history unavailable.');
                const data = await response.json();
                const messages = Array.isArray(data.messages) ? data.messages : [];
                if (reconcile || !historyInitialized) {
                    chatLog.replaceChildren();
                    lastRenderedMessageId = 0;
                    historyInitialized = true;
                }
                messages.filter((message) => Number(message.id) > lastRenderedMessageId).forEach((message) => {
                    const kind = message.sender_type === 'customer' ? 'user' : (message.sender_type === 'staff' ? 'staff' : 'assistant');
                    appendMessage(message.content, kind, message.sender_name || '');
                    if (message.payload) {
                        appendCars(message.payload.cars);
                        appendParts(message.payload.parts);
                    }
                    lastRenderedMessageId = Math.max(lastRenderedMessageId, Number(message.id) || 0);
                });
                if (!messages.length && lastRenderedMessageId === 0 && !chatLog.children.length) appendMessage('Xin chào! Bạn đang tìm xe hoặc phụ tùng nào? Mình chỉ tư vấn theo dữ liệu đang có trên website.', 'assistant');
                updateHumanStatus(data.conversation || {});
                chatLog.scrollTop = chatLog.scrollHeight;
            } catch (error) { /* Keep the chat usable if history is temporarily unavailable. */ }
            finally {
                historyLoading = false;
                if (historyNeedsReconcile) {
                    historyNeedsReconcile = false;
                    window.setTimeout(() => renderHistory(true), 0);
                }
            }
        };
        if (!chat.classList.contains('collapsed')) renderHistory();
        humanButton?.addEventListener('click', async () => {
            humanButton.disabled = true;
            if (humanStatus) humanStatus.textContent = 'Đang kết nối với nhân viên...';
            try {
                const response = await fetch(chat.dataset.chatConnectUrl, { method: 'POST', body: new FormData(chatForm) });
                const data = await response.json().catch(() => ({ error: 'Không nhận được phản hồi từ máy chủ. Vui lòng thử lại.' }));
                if (!response.ok) throw new Error(data.error || 'Chưa kết nối được với nhân viên.');
                updateHumanStatus(data);
                await renderHistory();
            } catch (error) {
                humanButton.disabled = false;
                if (humanStatus) humanStatus.textContent = error.message;
            }
        });
        window.setInterval(() => {
            if (humanMode && !chat.classList.contains('collapsed') && !document.hidden) renderHistory();
        }, 4000);

        chatForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const input = chatForm.elements.message;
            const message = input.value.trim();
            const submit = chatForm.querySelector('button[type="submit"]');
            if (!message) return;

            const formData = new FormData(chatForm);
            formData.set('message', message);
            appendMessage(message, 'user');
            input.value = '';
            submit.disabled = true;

            try {
                const response = await fetch(chat.dataset.chatUrl, { method: 'POST', body: formData });
                const data = await response.json().catch(() => ({ reply: 'Không kết nối được dịch vụ tư vấn lúc này. Tin nhắn của bạn chưa được gửi; hãy thử lại sau.' }));
                if (!response.ok) throw new Error(data.reply || 'Chưa gửi được câu hỏi. Vui lòng thử lại.');

                if (data.mode === 'human') {
                    await renderHistory(true);
                } else {
                    const reply = appendMessage(data.reply, 'assistant');
                    if (data.mode !== 'ai') reply.dataset.mode = data.mode;
                    appendCars(data.cars);
                    appendParts(data.parts);
                    if (data.conversation) updateHumanStatus(data.conversation);
                }
            } catch (error) {
                input.value = message;
                appendMessage(error.message || 'Không thể kết nối tư vấn. Vui lòng thử lại.', 'error');
            } finally {
                submit.disabled = false;
                input.focus();
                chatLog.scrollTop = chatLog.scrollHeight;
            }
        });
    }
    document.querySelectorAll('[data-parts-live-search]').forEach((form) => {
        let timer;
        let controller;
        const results = document.querySelector('.parts-live-results');
        if (!results) return;
        const update = async () => {
            const params = new URLSearchParams(new FormData(form));
            for (const [key, value] of [...params.entries()]) if (!String(value).trim()) params.delete(key);
            controller?.abort(); controller = new AbortController(); results.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(`${form.dataset.partsLiveSearch}?${params}`, { headers: { Accept: 'application/json' }, signal: controller.signal });
                if (!response.ok) throw new Error('Could not load parts.');
                const data = await response.json();
                results.innerHTML = `<div class="parts-results-head"><h2 class="parts-results-count">${data.label || `${data.count} products`}</h2><span>Live catalog results</span></div>${data.html}${data.pagination || ''}`;
                // These cards are inserted after the page's IntersectionObserver is set up.
                // Reveal them now so the scroll-zoom styles don't leave filtered results invisible.
                results.querySelectorAll('[data-reveal], [data-scroll-zoom]').forEach((item) => item.classList.add('is-visible'));
                history.replaceState({}, '', `${form.action}${params.size ? `?${params}` : ''}`);
            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.error(error);
                    results.innerHTML = '<p class="alert alert-warning" role="status">Tạm thời chưa tải được danh mục. Kiểm tra kết nối rồi thử lại.</p>';
                }
            }
            finally { results.removeAttribute('aria-busy'); }
        };
        form.addEventListener('submit', (event) => { event.preventDefault(); clearTimeout(timer); update(); });
        form.querySelector('[name="q"]')?.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(update, 240); });
        form.querySelectorAll('select, input[type="number"]').forEach((control) => control.addEventListener('change', update));
    });

    const cartQuantityForms = [...document.querySelectorAll('.cart-quantity-form')];
    if (cartQuantityForms.length) {
        const formatCurrency = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 0 });
        const refreshCartTotals = () => {
            let total = 0;
            cartQuantityForms.forEach((form) => {
                const input = form.querySelector('.cart-quantity');
                const lineCell = form.closest('tr')?.querySelector('.cart-line-total');
                if (!input || !lineCell) return;
                const maximum = Number(input.max) || 10;
                const quantity = Math.max(1, Math.min(maximum, Number(input.value) || 1));
                input.value = String(quantity);
                const lineTotal = Number(lineCell.dataset.unitPrice || 0) * quantity;
                lineCell.textContent = `${formatCurrency.format(lineTotal)} ₫`;
                total += lineTotal;
            });
            const totalElement = document.querySelector('[data-cart-total]');
            if (totalElement) totalElement.textContent = `${formatCurrency.format(total)} ₫`;
        };

        cartQuantityForms.forEach((form) => {
            const input = form.querySelector('.cart-quantity');
            const button = form.querySelector('button[type="submit"]');
            const status = form.parentElement.querySelector('.cart-quantity-status');
            let lastSavedQuantity = input.value;
            let saveQueue = Promise.resolve();

            const saveQuantity = async () => {
                const quantity = input.value;
                if (quantity === lastSavedQuantity) return;
                status.textContent = '';
                const payload = new FormData(form);
                button.disabled = true;
                input.disabled = true;
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: payload,
                        headers: { Accept: 'application/json' }
                    });
                    if (!response.headers.get('content-type')?.includes('application/json')) {
                        throw new Error('Không nhận được phản hồi cập nhật hợp lệ. Vui lòng tải lại trang và thử lại.');
                    }
                    const data = await response.json();
                    if (!response.ok) throw new Error(data.error || 'Không thể cập nhật số lượng.');
                    input.value = String(data.quantity);
                    input.max = String(data.max_quantity);
                    form.closest('tr').querySelector('.cart-line-total').dataset.unitPrice = String(data.unit_price);
                    lastSavedQuantity = input.value;
                    refreshCartTotals();
                } catch (error) {
                    input.value = lastSavedQuantity;
                    refreshCartTotals();
                    status.textContent = error.message || 'Không thể cập nhật số lượng. Vui lòng thử lại.';
                    console.error(error);
                } finally {
                    button.disabled = false;
                    input.disabled = false;
                }
            };
            const queueSave = () => {
                saveQueue = saveQueue.catch(() => {}).then(saveQuantity);
                return saveQueue;
            };

            input.addEventListener('input', refreshCartTotals);
            input.addEventListener('change', queueSave);
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                refreshCartTotals();
                queueSave();
            });
        });
    }

    document.querySelectorAll('[data-order-status-feed]').forEach((feed) => {
        const feedUrl = feed.dataset.orderStatusFeed;
        if (!feedUrl) return;

        const paintStatus = (element, status, label, kind) => {
            if (!element) return;
            element.textContent = kind === 'payment' && !element.classList.contains('admin-badge') ? `Thanh toán: ${label}` : label;
            if (element.classList.contains('admin-badge')) {
                element.classList.remove('is-good', 'is-muted');
                const isGood = kind === 'payment' ? status === 'PAID' : ['CONFIRMED', 'PROCESSING', 'COMPLETED'].includes(status);
                if (isGood) element.classList.add('is-good');
                if (kind === 'order' && status === 'CANCELLED') element.classList.add('is-muted');
            } else {
                element.classList.toggle('is-pending', kind === 'order' ? status.includes('PENDING') : status !== 'PAID');
                if (kind === 'order') element.classList.toggle('is-muted', status === 'CANCELLED');
            }
        };

        const updateFeed = async () => {
            if (document.visibilityState !== 'visible') return;
            try {
                const response = await fetch(feedUrl, {
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: { Accept: 'application/json' }
                });
                if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) return;
                const data = await response.json();
                const byId = new Map((data.orders || []).map((order) => [String(order.id), order]));
                const notifyCustomer = !feed.hasAttribute('data-order-search-query');

                const orderRows = [...feed.querySelectorAll('[data-order-id]')];
                if (feed.matches('[data-order-id]')) orderRows.unshift(feed);
                orderRows.forEach((row) => {
                    const order = byId.get(row.dataset.orderId);
                    if (!order) return;
                    const oldOrderStatus = row.dataset.orderStatusValue;
                    const oldPaymentStatus = row.dataset.paymentStatusValue;
                    const orderCode = row.dataset.orderCode || row.querySelector('.order-code')?.textContent?.trim() || 'Đơn hàng';
                    const notificationHref = row.dataset.ordersUrl || window.location.href;
                    if (notifyCustomer && oldPaymentStatus && oldPaymentStatus !== order.payment_status && order.payment_status === 'PAID') {
                        showOrderToast('Thanh toán đã được xác nhận', `${orderCode} đã thanh toán thành công.`, notificationHref);
                    } else if (notifyCustomer && oldPaymentStatus && oldPaymentStatus !== order.payment_status && order.payment_status === 'PARTIAL') {
                        showOrderToast('Đã nhận tiền chuyển khoản', `${orderCode}: showroom đã nhận khoản tiền QR cố định.`, notificationHref);
                    } else if (notifyCustomer && oldOrderStatus && oldOrderStatus !== order.order_status) {
                        showOrderToast('Đơn hàng vừa cập nhật', `${orderCode}: ${order.order_status_label}.`, notificationHref);
                    }
                    row.dataset.orderStatusValue = order.order_status;
                    row.dataset.paymentStatusValue = order.payment_status;
                    paintStatus(row.querySelector('[data-order-status]'), order.order_status, order.order_status_label, 'order');
                    paintStatus(row.querySelector('[data-payment-status]'), order.payment_status, order.payment_status_label, 'payment');

                    if (row.hasAttribute('data-bank-transfer-live')) {
                        const transferAmount = Number(order.bank_transfer_amount ?? row.dataset.bankTransferAmount ?? 0);
                        if (transferAmount > 0) row.dataset.bankTransferAmount = String(transferAmount);
                        const received = ['PARTIAL', 'PAID'].includes(order.payment_status);
                        const qrPanel = row.querySelector('[data-bank-transfer-qr]');
                        const receivedPanel = row.querySelector('[data-bank-transfer-received]');
                        const pendingPanel = row.querySelector('[data-bank-transfer-pending-status]');
                        if (qrPanel) qrPanel.hidden = received;
                        if (receivedPanel) {
                            receivedPanel.hidden = !received;
                            receivedPanel.classList.toggle('alert-success', order.payment_status === 'PAID');
                            receivedPanel.classList.toggle('alert-info', order.payment_status !== 'PAID');
                            const title = receivedPanel.querySelector('[data-bank-transfer-received-title]');
                            const message = receivedPanel.querySelector('[data-bank-transfer-received-message]');
                            const formatMoney = (amount) => `${new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 0 }).format(Math.max(0, amount))} ₫`;
                            if (title) title.textContent = order.payment_status === 'PAID' ? 'Đã nhận đủ tiền chuyển khoản' : 'Đã nhận khoản chuyển theo QR';
                            if (message && received) {
                                message.textContent = order.payment_status === 'PAID'
                                    ? `Showroom đã nhận ${formatMoney(transferAmount)}. Đơn hàng đã được xác nhận.`
                                    : `Showroom đã nhận ${formatMoney(transferAmount)} theo mã QR. Đơn hàng đang chờ showroom xử lý.`;
                            }
                        }
                        row.querySelectorAll('[data-bank-transfer-amount]').forEach((amountNode) => {
                            if (transferAmount > 0) amountNode.textContent = `${new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 0 }).format(transferAmount)} ₫`;
                        });
                        if (pendingPanel) pendingPanel.hidden = !(order.order_status === 'PENDING_CONFIRMATION' && order.payment_status === 'PENDING');
                        if (received || (order.order_status === 'PENDING_CONFIRMATION' && order.payment_status === 'PENDING')) row.querySelector('form[action*="bank-transfer/confirm"]')?.remove();
                    }

                    if (feed.dataset.orderStatusFilter && order.order_status !== feed.dataset.orderStatusFilter) row.hidden = true;
                    if (order.payment_status === 'PAID') row.querySelector('.order-details .btn')?.remove();
                });

                const transferBadge = document.querySelector('[data-pending-bank-transfers]');
                if (transferBadge && Number.isFinite(Number(data.pending_bank_transfers))) {
                    const count = Number(data.pending_bank_transfers);
                    transferBadge.textContent = String(count);
                    transferBadge.hidden = count < 1;
                    transferBadge.setAttribute('aria-label', `${count} yêu cầu chuyển khoản cần kiểm tra`);
                }
            } catch (error) {
                // Keep showing the last known state and try again on the next poll.
            }
        };

        let pollTimer;
        const scheduleUpdate = () => {
            window.clearTimeout(pollTimer);
            if (document.visibilityState !== 'visible') return;
            pollTimer = window.setTimeout(async () => {
                await updateFeed();
                scheduleUpdate();
            }, 4000);
        };
        document.addEventListener('visibilitychange', scheduleUpdate);
        scheduleUpdate();
    });

    const notificationsUrl = document.body.dataset.adminOrderNotificationsUrl;
    if (notificationsUrl) {
        let lastEventId = Number(document.body.dataset.adminOrderNotificationAfter) || 0;
        const notifiedOrderIds = new Set();
        const notificationBadge = document.querySelector('[data-order-notification-count]');
        const addNewOrderRow = (order) => {
            const feed = document.querySelector('[data-order-status-feed]');
            if (!feed || feed.dataset.orderStatusFilter || feed.dataset.orderSearchQuery || !order.is_new_order) return;
            const body = feed.querySelector('tbody');
            if (!body || body.querySelector(`[data-order-id="${Number(order.order_id)}"]`)) return;

            const row = document.createElement('tr');
            row.dataset.orderId = String(order.order_id);
            const codeCell = document.createElement('td');
            const codeLink = document.createElement('a');
            codeLink.className = 'fw-semibold';
            codeLink.href = order.detail_url;
            codeLink.textContent = order.order_code;
            codeCell.append(codeLink);
            row.append(codeCell);

            const buyerCell = document.createElement('td');
            buyerCell.append(document.createTextNode(order.buyer_name || ''));
            const phone = document.createElement('div');
            phone.className = 'small text-secondary';
            phone.textContent = order.buyer_phone || '';
            buyerCell.append(phone);
            row.append(buyerCell);

            const dateCell = document.createElement('td');
            dateCell.textContent = order.date_label;
            row.append(dateCell);
            const totalCell = document.createElement('td');
            totalCell.textContent = order.total_label;
            row.append(totalCell);

            const paymentCell = document.createElement('td');
            const paymentBadge = document.createElement('span');
            paymentBadge.className = `admin-badge${order.payment_status === 'PAID' ? ' is-good' : ''}`;
            paymentBadge.dataset.paymentStatus = '';
            paymentBadge.textContent = order.payment_status_label;
            paymentCell.append(paymentBadge);
            const method = document.createElement('div');
            method.className = 'small text-secondary';
            method.textContent = order.payment_method_label;
            paymentCell.append(method);
            row.append(paymentCell);

            const statusCell = document.createElement('td');
            const statusBadge = document.createElement('span');
            const isGood = ['CONFIRMED', 'PROCESSING', 'COMPLETED'].includes(order.order_status);
            statusBadge.className = `admin-badge${isGood ? ' is-good' : (order.order_status === 'CANCELLED' ? ' is-muted' : '')}`;
            statusBadge.dataset.orderStatus = '';
            statusBadge.textContent = order.order_status_label;
            statusCell.append(statusBadge);
            row.append(statusCell);

            const actionCell = document.createElement('td');
            const actionLink = document.createElement('a');
            actionLink.className = 'btn btn-sm btn-outline-primary';
            actionLink.href = order.detail_url;
            actionLink.textContent = 'Chi tiết';
            actionCell.append(actionLink);
            row.append(actionCell);
            body.prepend(row);
            feed.querySelector('p.text-secondary')?.remove();
        };

        const pollOrderNotifications = async () => {
            if (document.visibilityState !== 'visible') return;
            try {
                const requestUrl = new URL(notificationsUrl, window.location.href);
                requestUrl.searchParams.set('after_id', String(lastEventId));
                const response = await fetch(requestUrl, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } });
                if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) return;
                const data = await response.json();
                const events = data.events || [];
                let newlyNotifiedOrders = 0;
                events.forEach((event) => {
                    lastEventId = Math.max(lastEventId, Number(event.event_id) || 0);
                    addNewOrderRow(event);
                    const orderId = String(event.order_id);
                    if (!notifiedOrderIds.has(orderId)) {
                        notifiedOrderIds.add(orderId);
                        newlyNotifiedOrders++;
                    }
                });
                if (events.length) {
                    if (notificationBadge && newlyNotifiedOrders) {
                        const count = (Number(notificationBadge.textContent) || 0) + newlyNotifiedOrders;
                        notificationBadge.textContent = String(count);
                        notificationBadge.setAttribute('aria-label', `${count} cập nhật đơn hàng mới`);
                        notificationBadge.hidden = false;
                    }
                    const event = events[events.length - 1];
                    const title = event.is_new_order ? 'Có đơn hàng mới' : 'Đơn hàng vừa cập nhật';
                    const detail = event.payment_status === 'PAID'
                        ? 'Đã thanh toán'
                        : (event.payment_status === 'PARTIAL' ? 'Đã nhận khoản tiền QR cố định' : event.event_status_label);
                    const message = event.is_new_order
                        ? `${event.order_code} · ${event.buyer_name} · ${event.total_label}`
                        : `${event.order_code} · ${event.buyer_name}: ${detail}`;
                    showOrderToast(title, message, event.detail_url);
                }
            } catch (error) {
                // Keep the page responsive and retry on the next poll.
            }
        };

        let notificationTimer;
        const scheduleNotifications = () => {
            window.clearTimeout(notificationTimer);
            if (document.visibilityState !== 'visible') return;
            notificationTimer = window.setTimeout(async () => {
                await pollOrderNotifications();
                scheduleNotifications();
            }, 4000);
        };
        document.addEventListener('visibilitychange', scheduleNotifications);
        scheduleNotifications();
    }
})();
