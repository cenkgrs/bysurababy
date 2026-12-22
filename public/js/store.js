'use strict';

jQuery(function ($) {
    const routes = Store.routes;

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
    }

    const format = n => Number(n).toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    /* Sayfa geneli */

    $(window).on('scroll', function () {
        const scrolled = $(window).scrollTop() > 50;
        $('.nav-bar .nav').toggleClass('fixed-navigation', scrolled);
        $('.alert-bar').toggleClass('alert-bar-scrolled', scrolled);
    });

    $('#message-modal, .modal[data-open]').each(function () { new bootstrap.Modal(this).show(); });

    $(document).on('submit', 'form[data-confirm]', function () { return window.confirm($(this).data('confirm')); });

    // Çift tıklamada formun iki kez gönderilmesini engeller; geri tuşuyla dönülünce düğme yeniden açılır.
    $(document).on('submit', 'form', function (e) {
        if (this.method === 'post' && !e.isDefaultPrevented()) setTimeout(() => $(this).find('button[type="submit"]').prop('disabled', true));
    });
    $(window).on('pageshow', e => { if (e.originalEvent.persisted) $('button[type="submit"]').prop('disabled', false); });

    $('.filter-toggle').on('click', () => $('.filter-body').toggleClass('open'));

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

    $('.category-checkbox, .sub-category-checkbox, .gender-checkbox').on('change', function () {
        if (this.checked) $('input[name="' + this.name + '"]').not(this).prop('checked', false);
    });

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
