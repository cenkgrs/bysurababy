'use strict';

jQuery(function ($) {
    const routes = Store.routes;

    /* Kargodaki siparişin durumu sayfa açıkken tazelenir. */
    const cargo = document.querySelector('[data-cargo]');
    if (cargo) {
        const refresh = () => document.hidden || $.post(cargo.dataset.cargo).done(r => r.stamp !== cargo.dataset.stamp && location.reload());
        setTimeout(refresh);
        setInterval(refresh, 60000);
    }

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json' } });

    let alertTimer;
    function notify(text) {
        if (!text) return;
        $('.alert-bar span').text(text);
        $('.alert-bar').addClass('alert-bar-fade');
        clearTimeout(alertTimer);
        alertTimer = setTimeout(() => $('.alert-bar').removeClass('alert-bar-fade'), 3000);
    }

    function failed(xhr) {
        if (xhr.status === 401) {
            window.location.href = routes.login;
            return;
        }
        notify(xhr.status === 419 ? 'Oturumunuz yenilendi, sayfayı tazeleyin' : (xhr.responseJSON && xhr.responseJSON.message) || 'İşlem tamamlanamadı, tekrar deneyin');
    }

    function updateCount(count) {
        $('.cart-count').text(count).prop('hidden', !count);
        // Sınıfı yeniden eklemek animasyonu baştan oynatır.
        const button = $('.cart-button').removeClass('bump')[0];
        if (button && button.offsetWidth) $(button).addClass('bump');
    }

    const format = n => Number(n).toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    /* Sayfa geneli */

    $(window).on('scroll', () => $('.alert-bar').toggleClass('alert-bar-scrolled', $(window).scrollTop() > 50));

    $('#message-modal, .modal[data-open]').each(function () { new bootstrap.Modal(this).show(); });

    $(document).on('submit', 'form[data-confirm]', function () { return window.confirm($(this).data('confirm')); });

    // Çift tıklamada formun iki kez gönderilmesini engeller; geri tuşuyla dönülünce düğme yeniden açılır.
    $(document).on('submit', 'form', function (e) {
        if (this.method === 'post' && !e.isDefaultPrevented()) setTimeout(() => $(this).find('button[type="submit"]').prop('disabled', true));
    });
    $(window).on('pageshow', e => { if (e.originalEvent.persisted) $('button[type="submit"]').prop('disabled', false); });

    $('.filter-toggle').on('click', function () { $(this).attr('aria-expanded', $('.filter').toggleClass('open').hasClass('open')); });

    // Telefonda yana kayan menüde açık sayfa görünür kalsın.
    $('.side-nav').each(function () {
        const active = this.querySelector('.active');
        if (active) this.scrollLeft = active.offsetLeft - this.offsetLeft - 40;
    });

    /* Hareketler: işletim sisteminde "hareketi azalt" açıksa hiçbiri çalışmaz. */

    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (still) $('.home-carousel').removeAttr('data-bs-ride');

    // Yalnızca ekranın altında kalan parçalar gizlenip kaydırınca belirir; JavaScript kapalıysa hepsi görünür.
    if (!still && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => entries.filter(e => e.isIntersecting).forEach((entry, i) => {
            observer.unobserve(entry.target);
            entry.target.style.transitionDelay = Math.min(i, 5) * 70 + 'ms';
            entry.target.classList.add('reveal-in');
            // Bitince temizlenir ki üzerine gelme efektleri gecikmesin.
            setTimeout(() => {
                entry.target.classList.remove('reveal', 'reveal-in');
                entry.target.style.transitionDelay = '';
            }, 1000);
        }), { rootMargin: '0px 0px -40px' });
        $('.products > div, .slider-track > div, .banner-grid .banner, .section-head, .info-strip > div, .category-stickers > a, .category-tile, .blog, .cart-product, .split > *, .order-card, .order-row').each(function () {
            const box = this.getBoundingClientRect();
            if (box.top > window.innerHeight && box.left < window.innerWidth) {
                this.classList.add('reveal');
                observer.observe(this);
            }
        });
    }

    $('.product-slider').each(function () {
        const track = $(this).find('.slider-track')[0];
        const $arrows = $(this).find('.slider-arrows');
        const update = () => {
            $arrows.prop('hidden', track.scrollWidth <= track.clientWidth + 2);
            $arrows.find('[data-slide="-1"]').prop('disabled', track.scrollLeft < 2);
            $arrows.find('[data-slide="1"]').prop('disabled', track.scrollLeft + track.clientWidth > track.scrollWidth - 2);
        };
        $arrows.on('click', 'button', function () {
            track.scrollBy({ left: $(this).data('slide') * track.clientWidth * .8, behavior: still ? 'auto' : 'smooth' });
        });
        $(track).on('scroll', update);
        $(window).on('resize', update);
        update();
    });

    // Sıkça sorulan sorular: her başlık, altındaki yanıtı açıp kapatır.
    $('.faq').children('h2, h3, h4, h5, h6').each(function (i) {
        const $answer = $(this).nextUntil('h2, h3, h4, h5, h6').wrapAll('<div class="faq-answer"><div></div></div>').closest('.faq-answer');
        const $button = $('<button type="button">').text($(this).text()).attr('aria-expanded', i === 0);
        $(this).empty().append($button);
        $answer.toggleClass('open', i === 0);
        $button.on('click', () => $button.attr('aria-expanded', $answer.toggleClass('open').hasClass('open')));
    });

    /* Arama önerileri */

    const $results = $('.search-results');
    let searchTimer, lastSearch = 0;
    $('.dynamic-search').on('input', function () {
        const text = this.value.trim();
        clearTimeout(searchTimer);
        if (text.length < 2) {
            $results.prop('hidden', true);
            return;
        }
        searchTimer = setTimeout(() => {
            const id = ++lastSearch;
            $.get(routes.search, { text }).done(response => {
                if (id !== lastSearch) return;
                $results.empty().prop('hidden', !response.results.length);
                response.results.forEach(r => $('<li>').append($('<a>').attr('href', r.route).append($('<span>').text(r.name), $('<small>').text(r.type))).appendTo($results));
            });
        }, 250);
    });
    $(document).on('click', e => { if (!$(e.target).closest('.nav-bar-search').length) $results.prop('hidden', true); });

    /* Ürün */

    $(document).on('click', '.product', function (e) {
        if (!$(e.target).closest('.add-product-button-card, .remove-favorite, a').length) window.location.href = $(this).data('href');
    });

    // Ürün kartı: fare görselin üzerinde soldan sağa gezdikçe ya da renk yuvarlağına gelince o rengin görseli ve bağlantısı.
    function showPhoto(card, index) {
        const photos = $('.product-image a img', card).get();
        const photo = photos[index];
        if (!photo || card.photoIndex === index) return;
        card.photoIndex = index;
        const paint = () => {
            if (card.photoIndex !== index) return;
            photos.forEach(img => img.classList.toggle('shown', img === photo));
            $('.photo-steps i', card).each((i, el) => { el.classList.toggle('on', i === index); });
            $('.product-colors .color-circle', card).each((i, el) => { el.classList.toggle('active', el.dataset.color === photo.dataset.color); });
            $(card).data('href', photo.dataset.url).find('.product-image a').attr('href', photo.dataset.url);
        };
        if (photo.complete && photo.naturalWidth) paint();
        else $(photo).one('load', paint);
    }

    $(document).on('pointerover', '.product', function () {
        $('.product-image img[data-src]', this).each(function () { this.src = this.dataset.src; this.removeAttribute('data-src'); });
        this.classList.add('browsing');
    }).on('pointermove', '.product .product-image', function (e) {
        const count = $('a img', this).length;
        if (count < 2 || e.originalEvent.pointerType !== 'mouse') return;
        const box = this.getBoundingClientRect();
        showPhoto(this.closest('.product'), Math.max(0, Math.min(count - 1, Math.floor((e.clientX - box.left) / box.width * count))));
    }).on('pointerover', '.product .color-circle', function () {
        const card = this.closest('.product');
        const index = $('.product-image a img', card).get().findIndex(img => img.dataset.color === this.dataset.color);
        if (index >= 0) showPhoto(card, index);
    }).on('pointerleave', '.product', function (e) {
        this.classList.remove('browsing');
        if (e.originalEvent.pointerType === 'mouse') showPhoto(this, 0);
    });

    $('.show-reviews').on('click', function () { $('.review-item').prop('hidden', false); this.remove(); });

    $('.auto-submit').on('change', function () { this.form.requestSubmit(); });

    $('.product-thumbs button').on('click', function () {
        $('#product-photo').attr('src', $(this).data('photo'));
        $(this).addClass('active').siblings().removeClass('active');
    });

    function setCount(value) {
        const $input = $('#product_count');
        $input.val(Math.min(Math.max(parseInt(value, 10) || 1, 1), $input.data('max')));
    }
    $('.minus').on('click', () => setCount(+$('#product_count').val() - 1));
    $('.plus').on('click', () => setCount(+$('#product_count').val() + 1));
    $('#product_count').on('change', function () { setCount(this.value); });

    $(document).on('click', '.add-product-button, .add-product-button-card', function () {
        const id = $(this).data('id');
        const quantity = $(this).hasClass('add-product-button') ? $('#product_count').val() : 1;
        $.post(routes.add, { id, quantity }).done(response => {
            notify(response.message);
            updateCount(response.quantity);
            if (response.status) track('add_to_cart', { items: [{ item_id: String(id), quantity: Number(quantity) }] });
        }).fail(failed);
    });

    $(document).on('click', '.add-favorite', function () {
        const $icon = $(this);
        $.post(routes.favAdd, { id: $icon.data('id') }).done(response => {
            $icon.removeClass('add-favorite mdi-heart-outline').addClass('remove-favorite mdi-heart').data('id', response.id);
            notify('Ürün Favorilere Eklendi');
        }).fail(failed);
    });

    $(document).on('click', '.remove-favorite', function () {
        const $icon = $(this);
        $.post(routes.favRemove, { id: $icon.data('id') }).done(response => {
            if ($icon.data('card')) $icon.closest('[class*="col-lg-4"]').remove();
            else $icon.removeClass('remove-favorite mdi-heart').addClass('add-favorite mdi-heart-outline').data('id', response.product_id);
            notify('Ürün Favorilerden Kaldırıldı');
        }).fail(failed);
    });

    /* Sepet */

    function refreshCart(response) {
        updateCount(response.quantity);
        $('#cart-total-payment').text(response.total_price);
        $('#cart-grand-total').text(response.grand_total);
        $('#cart-cargo').text(response.cargo);
        $('#cart-free-hint').prop('hidden', response.cargo === 'Bedava');
        const limit = +$('#cart-free-hint').data('limit');
        if (limit) {
            const total = Number(response.total_price.replace(/\./g, '').replace(',', '.'));
            $('#cart-free-hint b').text(format(Math.max(limit - total, 0)) + ' ₺');
            $('#cart-free-hint i').css('width', Math.min(100, total / limit * 100) + '%');
        }
        notify(response.message);
    }

    $('.cart-counter-button').on('click', function () {
        const id = $(this).data('product-id');
        const $input = $('.product_count[data-product-id="' + id + '"]');
        const quantity = +$input.val() + ($(this).data('type') === 'plus' ? 1 : -1);

        if (quantity < 1) {
            $('.removeProduct[data-product-id="' + id + '"]').trigger('click');
            return;
        }
        $.post(routes.change, { id, quantity }).done(response => {
            $input.val(response.line_quantity);
            refreshCart(response);
        }).fail(failed);
    });

    $('.removeProduct').on('click', function () {
        const $line = $(this).closest('.cart-product');
        $.post(routes.remove, { id: $(this).data('product-id') }).done(response => {
            if (!response.quantity) {
                window.location.reload();
                return;
            }
            $line.remove();
            refreshCart(response);
        }).fail(failed);
    });

    /* Ödeme formu: gizli bölümlerin alanları zorunlu olmaktan çıkar ve gönderilmez. */

    function toggle(selector, visible) {
        $(selector).prop('hidden', !visible).find('input, textarea').prop('disabled', !visible);
    }
    function refreshBooking() {
        toggle('#new-address', !$('#address').length || !$('#address').val());
        toggle('#billing-address', $('#billing-different').is(':checked'));
        toggle('#firm-informations', $('input[name="is_company"]:checked').val() === 'firm');
        const fee = Number($('input[name="payment_method"]:checked').data('fee')) || 0;
        $('#fee-line').prop('hidden', !fee).find('span').text(format(fee) + ' ₺');
        $('#grand-total').text(format(Number($('#grand-total').data('base')) + fee));
    }
    if ($('#booking-form').length) {
        $('#booking-form').on('change', refreshBooking);
        refreshBooking();

        // Teslimat adındaki boş alanlar iletişim bilgilerinden doldurulur.
        ['name', 'surname', 'phone'].forEach(field => $('input[name="contact[' + field + ']"]').on('change', function () {
            const $target = $('#new-address input[name="' + field + '"]');
            if (!$target.val()) $target.val(this.value);
        }).trigger('change'));
    }

    /* Ölçüm: GA4, Tag Manager ve Meta Pixel yalnızca çerez onayıyla yüklenir. */

    const tracking = Store.tracking;
    const CONSENT = 'cookie_consent';
    let consent = null;
    try { consent = localStorage.getItem(CONSENT); } catch (e) { /* gizli sekme */ }
    const pixelNames = { view_item: 'ViewContent', add_to_cart: 'AddToCart', begin_checkout: 'InitiateCheckout', purchase: 'Purchase' };

    function script(src) {
        document.head.appendChild(Object.assign(document.createElement('script'), { src, async: true }));
    }

    function track(name, data) {
        if (consent !== 'yes') return;
        data = Object.assign({ currency: 'TRY' }, data);
        if (tracking.gtm) window.dataLayer.push({ event: name, ecommerce: data });
        if (tracking.ga4) window.gtag('event', name, data);
        if (tracking.pixel) {
            window.fbq('track', pixelNames[name], { currency: 'TRY', value: data.value || 0, content_type: 'product', content_ids: (data.items || []).map(i => i.item_id) });
        }
    }

    function loadTracking() {
        window.dataLayer = window.dataLayer || [];
        window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
        if (tracking.gtm) {
            window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
            script('https://www.googletagmanager.com/gtm.js?id=' + tracking.gtm);
        }
        if (tracking.ga4) {
            script('https://www.googletagmanager.com/gtag/js?id=' + tracking.ga4);
            window.gtag('js', new Date());
            window.gtag('config', tracking.ga4);
        }
        if (tracking.pixel) {
            const fbq = window.fbq = function () { fbq.callMethod ? fbq.callMethod.apply(fbq, arguments) : fbq.queue.push(arguments); };
            window._fbq = fbq;
            Object.assign(fbq, { push: fbq, loaded: true, version: '2.0', queue: [] });
            script('https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', tracking.pixel);
            fbq('track', 'PageView');
        }
        Store.events.forEach(event => track(event[0], event[1]));
    }

    if (tracking.ga4 || tracking.gtm || tracking.pixel) {
        if (consent === 'yes') loadTracking();
        else if (consent !== 'no') $('.cookie-bar').prop('hidden', false);

        $('[data-consent]').on('click', function () {
            consent = $(this).data('consent');
            try { localStorage.setItem(CONSENT, consent); } catch (e) { /* gizli sekme */ }
            $('.cookie-bar').prop('hidden', true);
            if (consent === 'yes') loadTracking();
        });
    }
});
