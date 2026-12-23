'use strict';

jQuery(function ($) {
    const token = $('meta[name="csrf-token"]').attr('content');

    $('.menu-toggle').on('click', e => { e.stopPropagation(); $('body').toggleClass('menu-open'); });
    $(document).on('click', e => {
        if (!$(e.target).closest('.aside').length) $('body').removeClass('menu-open');
        if (!$(e.target).closest('.user-menu').length) $('.user-menu').prop('open', false);
    });

    // Onay isteyen form ve düğmeler; çift tıklama aynı işlemi iki kez göndermez.
    $(document).on('submit', 'form', function (e) {
        const button = e.originalEvent && e.originalEvent.submitter;
        const text = $(button).data('confirm') || $(this).data('confirm');
        if (text && !window.confirm(text)) return false;
        // Yeni sekmede açılan önizlemede bu sayfa yerinde kalır.
        if (this.method === 'post' && !(button && button.formTarget === '_blank')) setTimeout(() => $(this).find('button').prop('disabled', true));
    });
    $(window).on('pageshow', e => { if (e.originalEvent.persisted) $('button').prop('disabled', false); });

    /* Ürün: alt kategoriler seçili kategoriye göre süzülür. */
    const $sub = $('#sub_category');
    if ($sub.find('[data-category]').length) {
        const options = $sub.find('option').clone();
        $('#category').on('change', function () {
            const current = $sub.val(), category = $(this).val();
            $sub.empty().append(options.clone().filter((i, o) => !o.dataset.category || o.dataset.category === category));
            $sub.val($sub.find('option[value="' + current + '"]').length ? current : '');
        }).trigger('change');
    }

    /* Metin düzenleyici */
    if (window.Jodit) {
        $('textarea.editor').each(function () {
            Jodit.make(this, {
                language: 'tr', height: 420, toolbarAdaptive: false, askBeforePasteHTML: false, spellcheck: true, showCharsCounter: false, showWordsCounter: false, showXPathInStatusbar: false, statusbar: false,
                buttons: 'bold,italic,underline,|,paragraph,align,ul,ol,|,link,image,video,table,hr,|,undo,redo,eraser,source',
                uploader: {
                    url: window.uploadUrl, format: 'json', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
                    filesVariableName: i => 'files[' + i + ']',
                    isSuccess: r => r.success,
                    getMessage: r => r.message || 'Görsel yüklenemedi',
                    process: r => ({ files: r.files || [], path: '', baseurl: '', error: r.success ? 0 : 1, msg: r.message || '' }),
                    defaultHandlerSuccess: function (data) { data.files.forEach(f => this.s.insertImage(f, null, 600)); },
                },
            });
        });
    }

    /* Kargo firması: seçilen servisin alanları görünür. */
    $('.carrier select').on('change', function () {
        $(this).closest('.carrier').find('fieldset').each((i, el) => { el.hidden = el.disabled = el.dataset.driver !== this.value; });
    }).trigger('change');

    /* Excel dosyası parça parça işlenir. */
    $('.sheet-run').each(function () {
        const $box = $(this), $bar = $box.find('progress'), $result = $box.find('.sheet-result'), errors = [];
        let done = 0;
        const finish = (cls, text) => {
            $(window).off('beforeunload.sheet');
            $box.find('.sheet-start').remove();
            $bar.prop('hidden', true);
            $result.empty().append($('<div>').addClass('alert ' + cls).text(text));
            errors.slice(0, 100).forEach(e => $result.append($('<div class="text-danger">').text(e)));
            $result.append($('<a class="btn btn-light">').attr('href', $box.data('done')).text('Ürünlere Dön'));
        };
        const step = offset => $.post({ url: $box.data('url'), data: { _token: token, offset }, dataType: 'json' }).done(r => {
            done += r.done;
            errors.push(...r.errors);
            $bar.val(r.next);
            if (!r.finished) return step(r.next);
            finish(errors.length ? 'alert-warning' : 'alert-success', done + ' satır kaydedildi' + (errors.length ? ', ' + errors.length + ' uyarı var:' : '.'));
        }).fail(x => finish('alert-danger', ((x.responseJSON && x.responseJSON.message) || 'Bağlantı koptu.') + ' ' + done + ' satır kaydedildi; dosyayı yeniden yüklerseniz kalanlar işlenir.'));
        $box.find('button').on('click', function () {
            this.disabled = true;
            this.textContent = 'Kaydediliyor...';
            $bar.prop('hidden', false);
            $(window).on('beforeunload.sheet', () => 'x');
            step(0);
        });
    });

    /* Pazaryeri: toplu seçim ve özellik kaynağı */
    $('[data-check-all]').on('change', function () { $(this).closest('form').find('tbody input[type="checkbox"]').prop('checked', this.checked); });
    $('[data-attribute] select').on('change', function () {
        $(this).closest('[data-attribute]').find('[data-source]').each((i, el) => { el.hidden = el.dataset.source !== this.value; });
    });

    /* Renk paletleri */
    const $colors = $('input[type="color"]');
    const textOn = hex => {
        const c = [1, 3, 5].map(i => parseInt(hex.substr(i, 2), 16) / 255).map(v => v <= .03928 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4);
        return .2126 * c[0] + .7152 * c[1] + .0722 * c[2] > .55 ? '#1c1c1c' : '#ffffff';
    };
    function preview() {
        const values = $colors.map((i, el) => el.value).get();
        $('.theme-preview [data-c]').each(function () {
            const color = values[this.dataset.c];
            $(this).css('text' in this.dataset ? { color } : { background: color, color: textOn(color) });
        });
        $('.palettes button').each(function () { $(this).toggleClass('active', this.dataset.colors === values.join(',')); });
    }
    if ($colors.length) {
        $('.palettes button').on('click', function () {
            this.dataset.colors.split(',').forEach((color, i) => { $colors[i].value = color; });
            preview();
        });
        $colors.on('input', preview);
        preview();
    }

    /* Grafikler */
    if (window.Chart) {
        const INK = '#52514e', GRID = '#e8e7e4', SERIES = '#2456d3';
        const shortDay = d => d.slice(8) + '.' + d.slice(5, 7);
        $('canvas[data-chart]').each(function () {
            const $c = $(this), type = $c.data('chart'), days = $c.data('days'), isMoney = !!$c.data('money');
            const format = v => Number(v).toLocaleString('tr-TR', isMoney ? { minimumFractionDigits: 2, maximumFractionDigits: 2 } : {}) + (isMoney ? ' ₺' : '');
            new Chart(this, {
                type,
                data: { labels: days, datasets: [{
                    label: $c.data('label'), data: $c.data('values'), borderColor: SERIES, borderWidth: type === 'line' ? 2 : 0,
                    backgroundColor: type === 'line' ? 'rgba(36,86,211,.1)' : SERIES, fill: true, borderJoinStyle: 'round', borderCapStyle: 'round',
                    maxBarThickness: 24, borderRadius: { topLeft: 4, topRight: 4 }, categoryPercentage: .9, barPercentage: .85,
                    pointRadius: days.length > 1 ? 0 : 4, pointHoverRadius: 5, pointHoverBorderWidth: 2, pointHoverBorderColor: '#fff', pointHoverBackgroundColor: SERIES, pointBackgroundColor: SERIES,
                }] },
                options: {
                    maintainAspectRatio: false, animation: false, interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { display: false }, tooltip: { displayColors: false, callbacks: { title: i => shortDay(i[0].label) + '.' + i[0].label.slice(0, 4), label: i => format(i.parsed.y) } } },
                    scales: {
                        x: { grid: { display: false }, border: { color: GRID }, ticks: { color: INK, maxRotation: 0, autoSkipPadding: 14, callback: function (v) { return shortDay(this.getLabelForValue(v)); } } },
                        y: { beginAtZero: true, suggestedMax: isMoney ? 100 : 5, grid: { color: GRID }, border: { display: false }, ticks: { color: INK, maxTicksLimit: 5, precision: 0, callback: v => Number(v).toLocaleString('tr-TR') } },
                    },
                },
            });
        });
    }
});
