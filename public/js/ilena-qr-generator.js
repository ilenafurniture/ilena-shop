(function () {
    'use strict';
    var form = document.getElementById('ilenaQrForm');
    if (!form || typeof qrcode !== 'function') return;
    var input = document.getElementById('ilenaQrUrl');
    var foreground = document.getElementById('ilenaQrForeground');
    var background = document.getElementById('ilenaQrBackground');
    var foregroundText = document.getElementById('ilenaQrForegroundText');
    var backgroundText = document.getElementById('ilenaQrBackgroundText');
    var logoInput = document.getElementById('ilenaQrLogo');
    var logoPreview = document.getElementById('ilenaQrLogoPreview');
    var logoImage = logoPreview.querySelector('img');
    var message = document.getElementById('ilenaQrMessage');
    var canvasHost = document.getElementById('ilenaQrCanvas');
    var destination = document.getElementById('ilenaQrDestination');
    var pngButton = document.getElementById('ilenaQrPng');
    var svgButton = document.getElementById('ilenaQrSvg');
    var state = null;

    function safeUrl(raw) {
        var value = String(raw || '').trim();
        if (!value) throw new Error('Masukkan tautan halaman ILENA terlebih dahulu.');
        var url;
        try { url = new URL(value, window.location.origin); } catch (e) { throw new Error('Format tautan belum benar.'); }
        if (!/^https?:$/.test(url.protocol) || url.username || url.password) throw new Error('Gunakan tautan web tanpa kredensial.');
        if (url.origin !== window.location.origin) throw new Error('Tautan harus berasal dari domain website ILENA ini.');
        url.hash = url.hash || '';
        return url.href;
    }
    function validColor(value) { return /^#[0-9a-f]{6}$/i.test(value) ? value : null; }
    function syncColor(picker, text) {
        picker.addEventListener('input', function () { text.value = picker.value; renderIfReady(); });
        text.addEventListener('change', function () {
            var color = validColor(text.value.trim());
            if (!color) { text.value = picker.value; return; }
            picker.value = color; text.value = color; renderIfReady();
        });
    }
    function showError(text) { message.textContent = text || ''; }
    function draw() {
        var qr = qrcode(0, 'H');
        qr.addData(state.url, 'Byte');
        qr.make();
        var modules = qr.getModuleCount();
        var scale = 8;
        var quiet = 4;
        var size = (modules + quiet * 2) * scale;
        var canvas = document.createElement('canvas');
        canvas.width = size; canvas.height = size;
        var ctx = canvas.getContext('2d', { alpha: false });
        ctx.fillStyle = state.bg; ctx.fillRect(0, 0, size, size);
        ctx.fillStyle = state.fg;
        for (var row = 0; row < modules; row++) for (var col = 0; col < modules; col++) {
            if (qr.isDark(row, col)) ctx.fillRect((col + quiet) * scale, (row + quiet) * scale, scale, scale);
        }
        var commit = function () {
            if (state.logo) {
                var logoSize = Math.floor(size * 0.19);
                var x = Math.floor((size - logoSize) / 2);
                var pad = Math.floor(scale * 1.4);
                ctx.fillStyle = '#ffffff';
                ctx.beginPath();
                if (ctx.roundRect) ctx.roundRect(x - pad, x - pad, logoSize + pad * 2, logoSize + pad * 2, scale * 1.5);
                else ctx.rect(x - pad, x - pad, logoSize + pad * 2, logoSize + pad * 2);
                ctx.fill();
                ctx.drawImage(state.logo, x, x, logoSize, logoSize);
            }
            canvasHost.replaceChildren(canvas);
            destination.textContent = state.url;
            pngButton.disabled = false; svgButton.disabled = false;
        };
        if (state.logo && !state.logo.complete) state.logo.onload = commit;
        else commit();
        state.qr = qr;
    }
    function renderIfReady() {
        if (!state || !state.url) return;
        try { state.fg = validColor(foreground.value) || '#202020'; state.bg = validColor(background.value) || '#ffffff'; draw(); }
        catch (e) { showError('Tautan terlalu panjang untuk dibuat menjadi QR. Gunakan tautan ILENA yang lebih ringkas.'); }
    }
    function download(blob, name) {
        var url = URL.createObjectURL(blob);
        var anchor = document.createElement('a'); anchor.href = url; anchor.download = name; anchor.click();
        window.setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    }
    form.addEventListener('submit', function (event) {
        event.preventDefault(); showError('');
        try {
            var url = safeUrl(input.value);
            state = { url: url, fg: foreground.value, bg: background.value, logo: state && state.logo ? state.logo : null };
            input.value = url;
            renderIfReady();
        } catch (error) { state = null; showError(error.message || 'QR belum dapat dibuat.'); }
    });
    syncColor(foreground, foregroundText); syncColor(background, backgroundText);
    logoInput.addEventListener('change', function () {
        var file = logoInput.files && logoInput.files[0];
        if (!file) return;
        if (!/^image\/(png|jpeg|webp)$/.test(file.type) || file.size > 3 * 1024 * 1024) {
            logoInput.value = ''; showError('Pilih PNG, JPG, atau WebP dengan ukuran maksimal 3 MB.'); return;
        }
        var reader = new FileReader();
        reader.onload = function () {
            var image = new Image();
            image.onload = function () { state = state || {}; state.logo = image; logoImage.src = String(reader.result); logoPreview.hidden = false; renderIfReady(); };
            image.onerror = function () { showError('File logo tidak dapat dibaca.'); };
            image.src = String(reader.result);
        };
        reader.readAsDataURL(file);
    });
    document.getElementById('ilenaQrLogoRemove').addEventListener('click', function () {
        logoInput.value = ''; logoPreview.hidden = true;
        if (state) { state.logo = null; renderIfReady(); }
    });
    pngButton.addEventListener('click', function () {
        var canvas = canvasHost.querySelector('canvas'); if (!canvas) return;
        canvas.toBlob(function (blob) { if (blob) download(blob, 'ilena-qr-link.png'); }, 'image/png');
    });
    svgButton.addEventListener('click', function () {
        if (!state || !state.qr) return;
        var qr = state.qr, modules = qr.getModuleCount(), scale = 8, quiet = 4, size = (modules + quiet * 2) * scale;
        var commands = [];
        for (var row = 0; row < modules; row++) for (var col = 0; col < modules; col++) if (qr.isDark(row, col)) commands.push('M' + ((col + quiet) * scale) + ' ' + ((row + quiet) * scale) + 'h' + scale + 'v' + scale + 'h-' + scale + 'z');
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + size + ' ' + size + '" width="' + size + '" height="' + size + '"><rect width="100%" height="100%" fill="' + state.bg + '"/><path fill="' + state.fg + '" d="' + commands.join('') + '"/>';
        if (state.logo && logoImage.src) {
            var logoSize = Math.floor(size * .19), x = (size - logoSize) / 2, pad = scale * 1.4;
            svg += '<rect x="' + (x-pad) + '" y="' + (x-pad) + '" width="' + (logoSize+pad*2) + '" height="' + (logoSize+pad*2) + '" rx="' + (scale*1.5) + '" fill="#fff"/><image x="' + x + '" y="' + x + '" width="' + logoSize + '" height="' + logoSize + '" href="' + logoImage.src + '" preserveAspectRatio="xMidYMid meet"/>';
        }
        svg += '</svg>';
        download(new Blob([svg], { type: 'image/svg+xml;charset=utf-8' }), 'ilena-qr-link.svg');
    });
})();
