(function () {
    'use strict';
    var form = document.getElementById('ilenaQrForm');
    if (!form || typeof qrcode !== 'function') return;
    var input = document.getElementById('ilenaQrUrl');
    var foreground = document.getElementById('ilenaQrForeground');
    var background = document.getElementById('ilenaQrBackground');
    var foregroundText = document.getElementById('ilenaQrForegroundText');
    var backgroundText = document.getElementById('ilenaQrBackgroundText');
    var styleButtons = Array.prototype.slice.call(document.querySelectorAll('[data-qr-style]'));
    var selectedStyle = 'square';
    var foregroundOpacityInput = document.getElementById('ilenaQrForegroundOpacity');
    var foregroundOpacityValue = document.getElementById('ilenaQrForegroundOpacityValue');
    var backgroundOpacityInput = document.getElementById('ilenaQrBackgroundOpacity');
    var backgroundOpacityValue = document.getElementById('ilenaQrBackgroundOpacityValue');
    var useLogoInput = document.getElementById('ilenaQrUseLogo');
    var removeLogoBackground = document.getElementById('ilenaQrRemoveLogoBackground');
    var logoSizeInput = document.getElementById('ilenaQrLogoSize');
    var logoSizeValue = document.getElementById('ilenaQrLogoSizeValue');
    var logoShapeInput = document.getElementById('ilenaQrLogoShape');
    var logoBackingInput = document.getElementById('ilenaQrLogoBacking');
    var outputSizeInput = document.getElementById('ilenaQrOutputSize');
    var qualityBadge = document.getElementById('ilenaQrQuality');
    var logoInput = document.getElementById('ilenaQrLogo');
    var logoPreview = document.getElementById('ilenaQrLogoPreview');
    var logoImage = logoPreview.querySelector('img');
    var defaultLogoUrl = logoInput.getAttribute('data-default-logo') || '';
    var defaultLogo = new Image();
    var activeLogo = null;
    var message = document.getElementById('ilenaQrMessage');
    var canvasHost = document.getElementById('ilenaQrCanvas');
    var destination = document.getElementById('ilenaQrDestination');
    var pngButton = document.getElementById('ilenaQrPng');
    var svgButton = document.getElementById('ilenaQrSvg');
    var state = null;

    if (defaultLogoUrl) {
        defaultLogo.onload = function () {
            if (activeLogo) return;
            useLogo(defaultLogo);
        };
        defaultLogo.src = defaultLogoUrl;
    }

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
    function relativeLuminance(hex) {
        var channels = hex.slice(1).match(/.{2}/g).map(function (part) { return parseInt(part, 16) / 255; });
        channels = channels.map(function (value) { return value <= 0.04045 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4); });
        return channels[0] * 0.2126 + channels[1] * 0.7152 + channels[2] * 0.0722;
    }
    function contrastRatio(foregroundColor, backgroundColor) {
        var a = relativeLuminance(foregroundColor), b = relativeLuminance(backgroundColor);
        return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
    }
    function compositeColor(foregroundColor, backgroundColor, opacity) {
        var fg = foregroundColor.slice(1).match(/.{2}/g).map(function (part) { return parseInt(part, 16); });
        var bg = backgroundColor.slice(1).match(/.{2}/g).map(function (part) { return parseInt(part, 16); });
        return '#' + fg.map(function (channel, index) {
            return Math.round(channel * opacity + bg[index] * (1 - opacity)).toString(16).padStart(2, '0');
        }).join('');
    }
    function effectiveContrast(fg, bg, fgOpacity, bgOpacity) {
        var effectiveBg = compositeColor(bg, '#ffffff', bgOpacity);
        var effectiveFg = compositeColor(fg, effectiveBg, fgOpacity);
        return contrastRatio(effectiveFg, effectiveBg);
    }
    function syncColor(picker, text) {
        picker.addEventListener('input', function () { text.value = picker.value; renderIfReady(); });
        text.addEventListener('change', function () {
            var color = validColor(text.value.trim());
            if (!color) { text.value = picker.value; return; }
            picker.value = color; text.value = color; renderIfReady();
        });
    }
    function showError(text) { message.textContent = text || ''; }
    function isFixedModule(row, col, modules) {
        return row === 6 || col === 6
            || (row < 8 && col < 8)
            || (row < 8 && col >= modules - 8)
            || (row >= modules - 8 && col < 8);
    }
    function drawLogoShape(ctx, x, y, size, shape) {
        if (shape === 'circle') {
            ctx.arc(x + size / 2, y + size / 2, size / 2, 0, Math.PI * 2);
        } else if (shape === 'rounded' && ctx.roundRect) {
            ctx.roundRect(x, y, size, size, size * 0.16);
        } else {
            ctx.rect(x, y, size, size);
        }
    }
    function prepareLogo(image) {
        var sourceWidth = image.naturalWidth || image.width;
        var sourceHeight = image.naturalHeight || image.height;
        var resize = Math.min(1, 384 / Math.max(sourceWidth, sourceHeight));
        var canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(sourceWidth * resize));
        canvas.height = Math.max(1, Math.round(sourceHeight * resize));
        var ctx = canvas.getContext('2d', { willReadFrequently: true });
        ctx.drawImage(image, 0, 0, canvas.width, canvas.height);
        if (!removeLogoBackground.checked) return canvas;

        var width = canvas.width, height = canvas.height;
        var imageData = ctx.getImageData(0, 0, width, height), pixels = imageData.data;
        var bins = new Map();
        function addBorderPixel(index) {
            if (pixels[index + 3] < 16) return;
            var key = (pixels[index] >> 4) + ',' + (pixels[index + 1] >> 4) + ',' + (pixels[index + 2] >> 4);
            bins.set(key, (bins.get(key) || 0) + 1);
        }
        for (var x = 0; x < width; x++) { addBorderPixel(x * 4); addBorderPixel(((height - 1) * width + x) * 4); }
        for (var y = 1; y < height - 1; y++) { addBorderPixel((y * width) * 4); addBorderPixel((y * width + width - 1) * 4); }
        var backgroundKey = '', maxCount = 0;
        bins.forEach(function (count, key) { if (count > maxCount) { maxCount = count; backgroundKey = key; } });
        if (!backgroundKey) return canvas;
        var background = backgroundKey.split(',').map(function (channel) { return Number(channel) * 16 + 8; });
        var total = width * height, seen = new Uint8Array(total), queue = new Int32Array(total), head = 0, tail = 0;
        function matches(index) {
            if (pixels[index + 3] < 16) return true;
            var dr = pixels[index] - background[0], dg = pixels[index + 1] - background[1], db = pixels[index + 2] - background[2];
            return (dr * dr + dg * dg + db * db) <= 72 * 72 * 3;
        }
        function seed(pixel) {
            if (!seen[pixel] && matches(pixel * 4)) { seen[pixel] = 1; queue[tail++] = pixel; }
        }
        for (var bx = 0; bx < width; bx++) { seed(bx); seed((height - 1) * width + bx); }
        for (var by = 1; by < height - 1; by++) { seed(by * width); seed(by * width + width - 1); }
        while (head < tail) {
            var pixel = queue[head++];
            pixels[pixel * 4 + 3] = 0;
            var px = pixel % width, py = Math.floor(pixel / width);
            if (px > 0) seed(pixel - 1);
            if (px + 1 < width) seed(pixel + 1);
            if (py > 0) seed(pixel - width);
            if (py + 1 < height) seed(pixel + width);
        }
        ctx.putImageData(imageData, 0, 0);
        return canvas;
    }
    function useLogo(image) {
        activeLogo = prepareLogo(image);
        logoImage.src = activeLogo.toDataURL('image/png');
        logoPreview.hidden = !useLogoInput.checked;
        if (state) { state.logo = activeLogo; renderIfReady(); }
    }
    function draw() {
        var qr = qrcode(0, 'H');
        qr.addData(state.url, 'Byte');
        qr.make();
        var modules = qr.getModuleCount();
        var quiet = 4;
        var targetSize = Math.max(512, Math.min(1024, Number(outputSizeInput.value) || 768));
        var scale = Math.max(4, Math.floor(targetSize / (modules + quiet * 2)));
        var size = (modules + quiet * 2) * scale;
        state.scale = scale;
        state.canvasSize = size;
        var canvas = document.createElement('canvas');
        canvas.width = size; canvas.height = size;
        var ctx = canvas.getContext('2d', { alpha: true });
        ctx.clearRect(0, 0, size, size);
        ctx.globalAlpha = state.backgroundOpacity;
        ctx.fillStyle = state.bg; ctx.fillRect(0, 0, size, size);
        ctx.globalAlpha = state.foregroundOpacity;
        ctx.fillStyle = state.fg;
        for (var row = 0; row < modules; row++) for (var col = 0; col < modules; col++) {
            if (qr.isDark(row, col)) {
                var cellX = (col + quiet) * scale, cellY = (row + quiet) * scale;
                var fixed = isFixedModule(row, col, modules);
                if (!fixed && state.style === 'dots') {
                    ctx.beginPath(); ctx.arc(cellX + scale / 2, cellY + scale / 2, scale * 0.43, 0, Math.PI * 2); ctx.fill();
                } else if (!fixed && state.style === 'rounded' && ctx.roundRect) {
                    ctx.beginPath(); ctx.roundRect(cellX, cellY, scale, scale, scale * 0.28); ctx.fill();
                } else {
                    ctx.fillRect(cellX, cellY, scale, scale);
                }
            }
        }
        var commit = function () {
            ctx.globalAlpha = 1;
            if (state.logo && state.useLogo) {
                var logoSize = Math.floor(size * state.logoSizePercent / 100);
                var x = Math.floor((size - logoSize) / 2);
                var center = x + logoSize / 2;
                var pad = Math.max(2, Math.floor(scale * 0.65));
                ctx.save();
                if (state.logoBacking === 'background') {
                    ctx.fillStyle = state.bg;
                    ctx.beginPath();
                    drawLogoShape(ctx, x - pad, x - pad, logoSize + pad * 2, state.logoShape);
                    ctx.fill();
                }
                ctx.beginPath();
                drawLogoShape(ctx, x, x, logoSize, state.logoShape);
                ctx.clip();
                ctx.drawImage(state.logo, x, x, logoSize, logoSize);
                ctx.restore();
            }
            canvasHost.replaceChildren(canvas);
            destination.textContent = state.url;
            qualityBadge.textContent = 'Koreksi tinggi - H - ' + size + ' px';
            pngButton.disabled = false; svgButton.disabled = false;
        };
        if (state.logo && state.logo.complete === false) state.logo.onload = commit;
        else commit();
        state.qr = qr;
    }
    function renderIfReady() {
        if (!state || !state.url) return;
        try {
            var fg = validColor(foreground.value) || '#242120';
            var bg = validColor(background.value) || '#F7F5F2';
            var fgOpacity = Number(foregroundOpacityInput.value) / 100;
            var bgOpacity = Number(backgroundOpacityInput.value) / 100;
            if (effectiveContrast(fg, bg, fgOpacity, bgOpacity) < 4.5) {
                showError('Kontras warna terlalu rendah. Pilih warna QR dan latar yang lebih berbeda (minimal 4,5:1).');
                pngButton.disabled = true; svgButton.disabled = true;
                return;
            }
            state.fg = fg; state.bg = bg;
            state.foregroundOpacity = fgOpacity; state.backgroundOpacity = bgOpacity;
            showError(''); draw();
        } catch (e) {
            showError('QR belum dapat dibuat. Periksa panjang tautan dan kombinasi warnanya.');
            pngButton.disabled = true; svgButton.disabled = true;
        }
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
            state = {
                url: url,
                fg: foreground.value,
                bg: background.value,
                logo: activeLogo,
                style: selectedStyle,
                logoSizePercent: Number(logoSizeInput.value) || 14,
                logoShape: logoShapeInput.value || 'circle',
                logoBacking: logoBackingInput.value || 'transparent',
                useLogo: useLogoInput.checked,
                foregroundOpacity: (Number(foregroundOpacityInput.value) || 100) / 100,
                backgroundOpacity: Number(backgroundOpacityInput.value) / 100
            };
            input.value = url;
            renderIfReady();
        } catch (error) { state = null; showError(error.message || 'QR belum dapat dibuat.'); }
    });
    syncColor(foreground, foregroundText); syncColor(background, backgroundText);
    function syncOpacity(inputElement, outputElement) {
        inputElement.addEventListener('input', function () {
            outputElement.value = inputElement.value + '%';
            outputElement.textContent = inputElement.value + '%';
            if (state) renderIfReady();
        });
    }
    syncOpacity(foregroundOpacityInput, foregroundOpacityValue);
    syncOpacity(backgroundOpacityInput, backgroundOpacityValue);
    useLogoInput.addEventListener('change', function () {
        logoInput.disabled = !useLogoInput.checked;
        logoSizeInput.disabled = !useLogoInput.checked;
        logoShapeInput.disabled = !useLogoInput.checked;
        logoBackingInput.disabled = !useLogoInput.checked;
        removeLogoBackground.disabled = !useLogoInput.checked;
        logoPreview.hidden = !useLogoInput.checked || !activeLogo;
        if (state) { state.useLogo = useLogoInput.checked; renderIfReady(); }
    });
    logoImage.style.borderRadius = '50%';
    styleButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            selectedStyle = button.getAttribute('data-qr-style') || 'square';
            if (state) state.style = selectedStyle;
            styleButtons.forEach(function (other) { other.setAttribute('aria-pressed', other === button ? 'true' : 'false'); });
            renderIfReady();
        });
    });
    logoSizeInput.addEventListener('input', function () {
        logoSizeValue.value = logoSizeInput.value + '%';
        logoSizeValue.textContent = logoSizeInput.value + '%';
        if (state) { state.logoSizePercent = Number(logoSizeInput.value); renderIfReady(); }
    });
    logoShapeInput.addEventListener('change', function () {
        logoImage.style.borderRadius = logoShapeInput.value === 'circle' ? '50%' : (logoShapeInput.value === 'rounded' ? '16%' : '0');
        if (state) { state.logoShape = logoShapeInput.value; renderIfReady(); }
    });
    logoBackingInput.addEventListener('change', function () {
        if (state) { state.logoBacking = logoBackingInput.value; renderIfReady(); }
    });
    outputSizeInput.addEventListener('change', function () {
        if (state) renderIfReady();
    });
    logoInput.addEventListener('change', function () {
        var file = logoInput.files && logoInput.files[0];
        if (!file) return;
        if (!/^image\/(png|jpeg|webp|avif)$/.test(file.type) || file.size > 3 * 1024 * 1024) {
            logoInput.value = ''; showError('Pilih PNG, JPG, WebP, atau AVIF dengan ukuran maksimal 3 MB.'); return;
        }
        var reader = new FileReader();
        reader.onload = function () {
            var image = new Image();
            image.onload = function () { useLogo(image); };
            image.onerror = function () { showError('File logo tidak dapat dibaca.'); };
            image.src = String(reader.result);
        };
        reader.readAsDataURL(file);
    });
    removeLogoBackground.addEventListener('change', function () {
        if (logoInput.files && logoInput.files[0]) {
            var reader = new FileReader();
            reader.onload = function () {
                var image = new Image();
                image.onload = function () { useLogo(image); };
                image.src = String(reader.result);
            };
            reader.readAsDataURL(logoInput.files[0]);
        } else if (defaultLogo.complete && defaultLogo.naturalWidth) {
            useLogo(defaultLogo);
        }
    });
    document.getElementById('ilenaQrLogoRemove').addEventListener('click', function () {
        logoInput.value = '';
        activeLogo = defaultLogo.complete && defaultLogo.naturalWidth ? defaultLogo : null;
        logoPreview.hidden = !activeLogo;
        if (activeLogo) useLogo(defaultLogo);
        else if (state) { state.logo = null; renderIfReady(); }
    });
    pngButton.addEventListener('click', function () {
        var canvas = canvasHost.querySelector('canvas'); if (!canvas) return;
        canvas.toBlob(function (blob) { if (blob) download(blob, 'ilena-qr-link.png'); }, 'image/png');
    });
    svgButton.addEventListener('click', function () {
        if (!state || !state.qr) return;
        var qr = state.qr, modules = qr.getModuleCount(), scale = state.scale || 8, quiet = 4, size = (modules + quiet * 2) * scale;
        var shapes = [];
        for (var row = 0; row < modules; row++) for (var col = 0; col < modules; col++) if (qr.isDark(row, col)) {
            var cellX = (col + quiet) * scale, cellY = (row + quiet) * scale;
            var fixed = isFixedModule(row, col, modules);
            if (!fixed && state.style === 'dots') shapes.push('<circle cx="' + (cellX + scale / 2) + '" cy="' + (cellY + scale / 2) + '" r="' + (scale * 0.43) + '"/>');
            else if (!fixed && state.style === 'rounded') shapes.push('<rect x="' + cellX + '" y="' + cellY + '" width="' + scale + '" height="' + scale + '" rx="' + (scale * 0.28) + '"/>');
            else shapes.push('<rect x="' + cellX + '" y="' + cellY + '" width="' + scale + '" height="' + scale + '"/>');
        }
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + size + ' ' + size + '" width="' + size + '" height="' + size + '"><rect width="100%" height="100%" fill="' + state.bg + '" fill-opacity="' + state.backgroundOpacity + '"/><g fill="' + state.fg + '" opacity="' + state.foregroundOpacity + '">' + shapes.join('') + '</g>';
        if (state.logo && state.useLogo && logoImage.src) {
            var logoSize = Math.floor(size * state.logoSizePercent / 100), x = (size - logoSize) / 2;
            var pad = Math.max(2, Math.floor(scale * 0.65));
            var logoCanvas = document.createElement('canvas');
            logoCanvas.width = state.logo.naturalWidth || logoSize;
            logoCanvas.height = state.logo.naturalHeight || logoSize;
            logoCanvas.getContext('2d').drawImage(state.logo, 0, 0, logoCanvas.width, logoCanvas.height);
            var embeddedLogo = logoCanvas.toDataURL('image/png');
            var center = x + logoSize / 2;
            var clipShape = state.logoShape === 'circle'
                ? '<circle cx="' + center + '" cy="' + center + '" r="' + (logoSize / 2) + '"/>'
                : '<rect x="' + x + '" y="' + x + '" width="' + logoSize + '" height="' + logoSize + '"' + (state.logoShape === 'rounded' ? ' rx="' + (logoSize * 0.16) + '"' : '') + '/>';
            var backingShape = state.logoShape === 'circle'
                ? '<circle cx="' + center + '" cy="' + center + '" r="' + (logoSize / 2 + pad) + '" fill="' + state.bg + '"/>'
                : '<rect x="' + (x - pad) + '" y="' + (x - pad) + '" width="' + (logoSize + pad * 2) + '" height="' + (logoSize + pad * 2) + '"' + (state.logoShape === 'rounded' ? ' rx="' + ((logoSize + pad * 2) * 0.16) + '"' : '') + ' fill="' + state.bg + '"/>';
            svg += (state.logoBacking === 'background' ? backingShape : '') + '<defs><clipPath id="ilenaLogoClip">' + clipShape + '</clipPath></defs><image x="' + x + '" y="' + x + '" width="' + logoSize + '" height="' + logoSize + '" href="' + embeddedLogo + '" preserveAspectRatio="xMidYMid meet" clip-path="url(#ilenaLogoClip)"/>';
        }
        svg += '</svg>';
        download(new Blob([svg], { type: 'image/svg+xml;charset=utf-8' }), 'ilena-qr-link.svg');
    });
})();
