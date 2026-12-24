/**
 * Driyum Print & PDF Helper
 * - Mobile-safe print trigger with WebView / blocked-print detection
 * - Fast direct jsPDF vector/canvas builder (sub-second batch PDFs, zero DOM-clone lag)
 * - True mid-process cancellation (AbortController + Escape key + Cancel button)
 * - Web Share API Level 2 file sharing + Close/Back fallback
 */
(function (global) {
    if (global.DriyumPrint) return;

    const CDN_SOURCES = {
        jsbarcode: [
            'https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js',
            'https://cdnjs.cloudflare.com/ajax/libs/jsbarcode/3.11.5/JsBarcode.all.min.js'
        ],
        jspdf: [
            'https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js',
            'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js'
        ]
    };

    const loadedScripts = new Map();
    const logoCache = new Map();
    let activeAbortController = null;
    let reusableBarcodeCanvas = null;

    function createAbortError() {
        const err = new Error('PDF generation cancelled');
        err.name = 'AbortError';
        return err;
    }

    function throwIfAborted(signal) {
        if (signal && signal.aborted) throw createAbortError();
    }

    function yieldToMain() {
        return new Promise((resolve) => setTimeout(resolve, 0));
    }

    function loadScriptWithFallback(urls, checkFn, signal) {
        throwIfAborted(signal);
        if (checkFn && checkFn()) return Promise.resolve();
        const key = urls[0];
        let promise = loadedScripts.get(key);

        if (!promise) {
            promise = (async () => {
                for (const url of urls) {
                    try {
                        await new Promise((resolve, reject) => {
                            const s = document.createElement('script');
                            s.src = url;
                            s.async = true;
                            s.onload = () => resolve();
                            s.onerror = () => reject(new Error('Failed to load ' + url));
                            document.head.appendChild(s);
                        });
                        if (!checkFn || checkFn()) return;
                    } catch (e) {
                        // Try next CDN mirror
                    }
                }
                loadedScripts.delete(key);
                throw new Error('Could not load required library from CDN.');
            })();
            loadedScripts.set(key, promise);
        }

        if (!signal) return promise;

        return new Promise((resolve, reject) => {
            if (signal.aborted) return reject(createAbortError());
            const onAbort = () => reject(createAbortError());
            signal.addEventListener('abort', onAbort, { once: true });
            promise.then(
                (res) => {
                    signal.removeEventListener('abort', onAbort);
                    if (signal.aborted) reject(createAbortError());
                    else resolve(res);
                },
                (err) => {
                    signal.removeEventListener('abort', onAbort);
                    reject(err);
                }
            );
        });
    }

    function isLikelyInAppWebView() {
        const ua = navigator.userAgent || '';
        return /\bwv\b|FBAN|FBAV|Instagram|WhatsApp|Line\/|MicroMessenger|UCBrowser|Opera Mini|MiuiBrowser|VivoBrowser|HeyTapBrowser|Snapchat|TikTok|BytedanceWebview/i.test(ua);
    }

    function canShareFiles() {
        return typeof navigator !== 'undefined' && typeof navigator.share === 'function' && typeof navigator.canShare === 'function';
    }

    async function initBarcodes(selector, options) {
        const els = document.querySelectorAll(selector);
        if (!els.length) return;

        try {
            await loadScriptWithFallback(CDN_SOURCES.jsbarcode, () => typeof global.JsBarcode === 'function');
            els.forEach((el) => {
                const val = el.getAttribute('data-value') || el.dataset.value;
                if (!val) return;
                global.JsBarcode(el, val, Object.assign({
                    format: 'CODE128',
                    width: 2,
                    height: 50,
                    displayValue: false
                }, options || {}));
            });
        } catch (err) {
            console.warn('Barcode library load failed:', err);
        }
    }

    function ensureStyles() {
        if (document.getElementById('driyum-print-helper-styles')) return;
        const style = document.createElement('style');
        style.id = 'driyum-print-helper-styles';
        style.textContent = `
            @keyframes dpSpin {
                to { transform: rotate(360deg); }
            }
            .dp-spinner {
                display: inline-block;
                width: 12px;
                height: 12px;
                border: 2px solid currentColor;
                border-right-color: transparent;
                border-radius: 50%;
                animation: dpSpin 0.7s linear infinite;
                vertical-align: -2px;
            }
            .driyum-print-notice {
                background: #fffbeb;
                border: 1px solid #fcd34d;
                color: #78350f;
                border-radius: 10px;
                padding: 10px 12px;
                font-size: 12px;
                line-height: 1.45;
                margin-top: 10px;
                text-align: left;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            }
            .driyum-print-notice.info-cancelled {
                background: #f1f5f9;
                border-color: #cbd5e1;
                color: #334155;
            }
            .driyum-print-notice strong { color: #451a03; }
            .driyum-print-notice-actions {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
                margin-top: 8px;
            }
            .driyum-print-notice-btn {
                background: #004f42;
                color: #ffffff;
                border: none;
                border-radius: 7px;
                padding: 7px 11px;
                font-size: 11px;
                font-weight: 700;
                cursor: pointer;
                display: inline-flex;
                align-items: center;
                gap: 5px;
            }
            .driyum-print-notice-btn.secondary {
                background: #ffffff;
                color: #334155;
                border: 1px solid #cbd5e1;
            }
            .driyum-pdf-progress {
                margin-top: 10px;
                background: #f8fafc;
                border: 1px solid #cbd5e1;
                border-radius: 10px;
                padding: 10px 12px;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            }
            .dp-prog-head {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                margin-bottom: 7px;
            }
            .dp-prog-label {
                font-size: 11.5px;
                font-weight: 700;
                color: #0f172a;
                display: flex;
                align-items: center;
                gap: 6px;
            }
            .dp-cancel-btn {
                background: #fef2f2;
                color: #b91c1c;
                border: 1px solid #fca5a5;
                border-radius: 7px;
                padding: 5px 10px;
                font-size: 11px;
                font-weight: 700;
                cursor: pointer;
                flex-shrink: 0;
            }
            .dp-cancel-btn:hover {
                background: #fee2e2;
                color: #991b1b;
            }
            .dp-prog-track {
                width: 100%;
                height: 6px;
                background: #e2e8f0;
                border-radius: 999px;
                overflow: hidden;
            }
            .dp-prog-fill {
                height: 100%;
                width: 0%;
                background: #004f42;
                border-radius: 999px;
                transition: width 0.12s ease;
            }
            @media print {
                .driyum-print-notice, .driyum-pdf-progress, .no-print { display: none !important; }
            }
        `;
        document.head.appendChild(style);
    }

    function getNoticeHost(config) {
        if (config && config.noticeContainer) {
            return typeof config.noticeContainer === 'string'
                ? document.querySelector(config.noticeContainer)
                : config.noticeContainer;
        }
        return document.querySelector('.no-print');
    }

    function showNotice(host, html, extraClass, autoHideMs) {
        if (!host) return null;
        ensureStyles();
        let banner = host.querySelector('.driyum-print-notice');
        if (!banner) {
            banner = document.createElement('div');
            host.appendChild(banner);
        }
        banner.className = 'driyum-print-notice no-print' + (extraClass ? ' ' + extraClass : '');
        banner.innerHTML = html;
        if (autoHideMs) {
            setTimeout(() => {
                if (banner && banner.parentNode && banner.classList.contains(extraClass || 'info-cancelled')) {
                    banner.remove();
                }
            }, autoHideMs);
        }
        return banner;
    }

    function showPrintFallbackNotice(config) {
        const host = getNoticeHost(config);
        if (!host) return;

        const inAppMsg = isLikelyInAppWebView()
            ? 'Direct printing is blocked inside this phone\'s in-app/OEM browser.'
            : 'Your phone browser did not open the print dialog.';

        const banner = showNotice(host, `
            <div><strong>Print didn't open?</strong> ${inAppMsg} Use <strong>Download PDF</strong> below or open this page in <strong>Chrome</strong> / <strong>Safari</strong>.</div>
            <div class="driyum-print-notice-actions">
                <button type="button" class="driyum-print-notice-btn" data-dp-action="pdf">Download PDF</button>
                ${canShareFiles() ? '<button type="button" class="driyum-print-notice-btn secondary" data-dp-action="share">Share / Print App</button>' : ''}
            </div>
        `);
        if (!banner) return;

        const pdfBtn = banner.querySelector('[data-dp-action="pdf"]');
        if (pdfBtn && config && config.pdfConfig) {
            pdfBtn.addEventListener('click', () => downloadPdf(Object.assign({}, config.pdfConfig, { buttonEl: pdfBtn })));
        }
        const shareBtn = banner.querySelector('[data-dp-action="share"]');
        if (shareBtn && config && config.pdfConfig) {
            shareBtn.addEventListener('click', () => downloadPdf(Object.assign({}, config.pdfConfig, { share: true, buttonEl: shareBtn })));
        }
    }

    function print(config) {
        if (typeof global.print !== 'function') {
            showPrintFallbackNotice(config);
            return;
        }

        let printTriggered = false;
        const markTriggered = () => { printTriggered = true; };

        const onVis = () => {
            if (document.visibilityState === 'hidden') markTriggered();
        };

        global.addEventListener('beforeprint', markTriggered, { once: true });
        global.addEventListener('afterprint', markTriggered, { once: true });
        global.addEventListener('blur', markTriggered, { once: true });
        document.addEventListener('visibilitychange', onVis);

        const startedAt = Date.now();
        try {
            global.print();
        } catch (err) {
            cleanup();
            showPrintFallbackNotice(config);
            return;
        }

        if (Date.now() - startedAt > 350) {
            markTriggered();
        }

        function cleanup() {
            global.removeEventListener('beforeprint', markTriggered);
            global.removeEventListener('afterprint', markTriggered);
            global.removeEventListener('blur', markTriggered);
            document.removeEventListener('visibilitychange', onVis);
        }

        setTimeout(() => {
            cleanup();
            if (!printTriggered && document.visibilityState === 'visible') {
                showPrintFallbackNotice(config);
            }
        }, 750);
    }

    function loadImage(src) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => resolve(img);
            img.onerror = (err) => reject(err);
            img.src = src;
        });
    }

    async function getCachedLogoPng(signal) {
        throwIfAborted(signal);
        const logoImg = document.querySelector('img[src*="logo.svg"], .label-header img, .header img, .invoice-header img');
        if (!logoImg || !logoImg.src) return null;

        if (logoCache.has(logoImg.src)) return logoCache.get(logoImg.src);

        try {
            const loaded = await loadImage(logoImg.src);
            throwIfAborted(signal);
            const natW = loaded.naturalWidth || 716.7;
            const natH = loaded.naturalHeight || 242.1;
            const ratio = natH / natW;
            const targetW = 360;
            const targetH = Math.max(1, Math.round(targetW * ratio));

            const canvas = document.createElement('canvas');
            canvas.width = targetW;
            canvas.height = targetH;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(loaded, 0, 0, targetW, targetH);

            const info = { dataUrl: canvas.toDataURL('image/png'), ratio };
            logoCache.set(logoImg.src, info);
            return info;
        } catch (e) {
            if (e && e.name === 'AbortError') throw e;
            return null;
        }
    }

    function renderBarcodePng(value) {
        if (!value || typeof global.JsBarcode !== 'function') return null;
        try {
            if (!reusableBarcodeCanvas) {
                reusableBarcodeCanvas = document.createElement('canvas');
            }
            global.JsBarcode(reusableBarcodeCanvas, value, {
                format: 'CODE128',
                width: 2,
                height: 48,
                displayValue: false,
                margin: 0,
                background: '#ffffff',
                lineColor: '#000000'
            });
            return {
                dataUrl: reusableBarcodeCanvas.toDataURL('image/png'),
                w: reusableBarcodeCanvas.width,
                h: reusableBarcodeCanvas.height
            };
        } catch (e) {
            return null;
        }
    }

    function extractLines(el) {
        if (!el) return [];
        const parts = [];
        function walk(node) {
            if (node.nodeType === 3) {
                parts.push(node.nodeValue);
            } else if (node.nodeType === 1) {
                const tag = node.tagName;
                if (tag === 'BR') {
                    parts.push('\n');
                    return;
                }
                const isBlock = /^(P|DIV|LI|TR|H1|H2|H3|H4)$/.test(tag);
                if (isBlock && parts.length) parts.push('\n');
                node.childNodes.forEach(walk);
                if (isBlock) parts.push('\n');
            }
        }
        walk(el);
        return parts
            .join('')
            .split('\n')
            .map((line) => line.replace(/[ \t]+/g, ' ').trim())
            .filter(Boolean);
    }

    function normalizePdfText(str) {
        return String(str || '')
            .replace(/\u00a0/g, ' ')
            .replace(/[\u2018\u2019]/g, "'")
            .replace(/[\u201C\u201D]/g, '"')
            .replace(/[\u2013\u2014]/g, '-')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function hasNonLatin1OutsideRupee(str) {
        const withoutRupee = String(str || '').replace(/\u20B9/g, '');
        return /[^\u0020-\u007E\u00A0-\u00FF]/.test(withoutRupee);
    }

    function drawRupeeVector(pdf, x, yBaseline, fontSizePt, colorRgb, isBold) {
        const capH = fontSizePt * 0.352778 * 0.70;
        const w = capH * 0.62;
        const top = yBaseline - capH;
        const lw = Math.max(0.18, capH * (isBold ? 0.13 : 0.095));

        pdf.setDrawColor(colorRgb[0], colorRgb[1], colorRgb[2]);
        pdf.setLineWidth(lw);
        pdf.setLineCap('round');
        pdf.setLineJoin('round');

        pdf.line(x + w * 0.05, top + capH * 0.07, x + w * 0.95, top + capH * 0.07);
        pdf.line(x + w * 0.05, top + capH * 0.32, x + w * 0.95, top + capH * 0.32);

        pdf.line(x + w * 0.30, top + capH * 0.07, x + w * 0.56, top + capH * 0.15);
        pdf.line(x + w * 0.56, top + capH * 0.15, x + w * 0.62, top + capH * 0.32);
        pdf.line(x + w * 0.62, top + capH * 0.32, x + w * 0.53, top + capH * 0.49);
        pdf.line(x + w * 0.53, top + capH * 0.49, x + w * 0.14, top + capH * 0.57);
        pdf.line(x + w * 0.14, top + capH * 0.57, x + w * 0.76, yBaseline);

        return w + capH * 0.18;
    }

    function measureRupeeAdvance(fontSizePt) {
        const capH = fontSizePt * 0.352778 * 0.70;
        return capH * 0.62 + capH * 0.18;
    }

    function drawUnicodeCanvasText(pdf, text, x, yBaseline, opts) {
        const fontSizePt = opts.fontSize || 10;
        const isBold = Boolean(opts.bold);
        const color = opts.color || [30, 41, 59];
        const align = opts.align || 'left';
        const pxPerPt = 4; // 4x supersampling
        const fontPx = Math.round(fontSizePt * pxPerPt);

        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        const fontStr = `${isBold ? '700' : '400'} ${fontPx}px Arial, "Segoe UI", sans-serif`;
        ctx.font = fontStr;
        const metrics = ctx.measureText(text);
        const wPx = Math.max(4, Math.ceil(metrics.width + 6));
        const hPx = Math.max(8, Math.ceil(fontPx * 1.35));

        canvas.width = wPx;
        canvas.height = hPx;
        ctx.font = fontStr;
        ctx.fillStyle = `rgb(${color[0]},${color[1]},${color[2]})`;
        ctx.textBaseline = 'alphabetic';
        ctx.fillText(text, 2, Math.round(fontPx * 1.02));

        const pxToMm = 0.352778 / pxPerPt;
        const wMm = wPx * pxToMm;
        const hMm = hPx * pxToMm;
        const baselineMm = (fontPx * 1.02) * pxToMm;

        let drawX = x;
        if (align === 'right') drawX = x - wMm;
        else if (align === 'center') drawX = x - wMm / 2;

        pdf.addImage(canvas.toDataURL('image/png'), 'PNG', drawX, yBaseline - baselineMm, wMm, hMm);
    }

    function drawRichText(pdf, rawText, x, yBaseline, opts) {
        const o = opts || {};
        const text = normalizePdfText(rawText);
        if (!text) return;

        const fontSize = o.fontSize || 10;
        const bold = Boolean(o.bold);
        const color = o.color || [30, 41, 59];
        const align = o.align || 'left';

        pdf.setFont('helvetica', bold ? 'bold' : 'normal');
        pdf.setFontSize(fontSize);
        pdf.setTextColor(color[0], color[1], color[2]);

        if (hasNonLatin1OutsideRupee(text)) {
            drawUnicodeCanvasText(pdf, text, x, yBaseline, { fontSize, bold, color, align });
            return;
        }

        if (text.indexOf('\u20B9') === -1) {
            pdf.text(text, x, yBaseline, { align });
            return;
        }

        const segments = text.split('\u20B9');
        const rupeeAdv = measureRupeeAdvance(fontSize);
        let totalWidth = 0;
        segments.forEach((seg, idx) => {
            if (seg) totalWidth += pdf.getTextWidth(seg);
            if (idx < segments.length - 1) totalWidth += rupeeAdv;
        });

        let cursorX = x;
        if (align === 'right') cursorX = x - totalWidth;
        else if (align === 'center') cursorX = x - totalWidth / 2;

        segments.forEach((seg, idx) => {
            if (seg) {
                pdf.text(seg, cursorX, yBaseline);
                cursorX += pdf.getTextWidth(seg);
            }
            if (idx < segments.length - 1) {
                cursorX += drawRupeeVector(pdf, cursorX, yBaseline, fontSize, color, bold);
            }
        });
    }

    function extractLabelData(labelEl) {
        const container = labelEl.classList.contains('label-container')
            ? labelEl
            : (labelEl.querySelector('.label-container') || labelEl);

        const recBlock = container.querySelector('.label-recipient, .recipient');
        const nameEl = recBlock ? recBlock.querySelector('h1') : null;
        const addrEl = recBlock ? recBlock.querySelector('p') : null;

        let shipLines = ['DRIYUM', 'BAGHI MEHTAB SRINAGAR, J&K 190019', 'PHONE : 9419809801'];
        const sections = Array.from(container.querySelectorAll('.label-section, .section'));
        for (const sec of sections) {
            if (/ship\s*from/i.test(sec.textContent || '')) {
                const body = sec.querySelector('div:last-child');
                const lines = extractLines(body);
                if (lines.length) shipLines = lines;
                break;
            }
        }

        const codBox = container.querySelector('.cod-box');
        const prepaidBox = container.querySelector('.prepaid-box');
        const isCod = Boolean(codBox);
        const paymentText = normalizePdfText((codBox || prepaidBox)?.textContent || 'PREPAID');

        const barcodeSvg = container.querySelector('.barcode, #barcode');
        const orderNumber = barcodeSvg
            ? (barcodeSvg.getAttribute('data-value') || barcodeSvg.dataset.value || '')
            : normalizePdfText(container.querySelector('.order-num, .barcode-area div')?.textContent || '');

        return {
            recipientName: normalizePdfText(nameEl ? nameEl.textContent : 'N/A').toUpperCase(),
            recipientLines: extractLines(addrEl),
            shipLines,
            isCod,
            paymentText,
            orderNumber
        };
    }

    function drawLabelCard(pdf, labelEl, x, y, w, h, assets) {
        const data = extractLabelData(labelEl);
        const pad = 3.2;

        // Outer border
        pdf.setFillColor(255, 255, 255);
        pdf.setDrawColor(0, 0, 0);
        pdf.setLineWidth(0.5);
        pdf.rect(x, y, w, h, 'FD');

        // Header band
        const headerH = 14;
        pdf.setFillColor(248, 250, 252);
        pdf.rect(x, y, w, headerH, 'F');
        pdf.setLineWidth(0.45);
        pdf.line(x, y + headerH, x + w, y + headerH);

        if (assets.logo) {
            const logoW = 24;
            const logoH = logoW * assets.logo.ratio;
            pdf.addImage(assets.logo.dataUrl, 'PNG', x + pad, y + (headerH - logoH) / 2, logoW, logoH);
        } else {
            drawRichText(pdf, 'DRIYUM', x + pad, y + 9, { fontSize: 12, bold: true, color: [2, 80, 67] });
        }

        // Recipient block
        let curY = y + headerH + 5;
        drawRichText(pdf, 'DELIVER TO:', x + pad, curY, { fontSize: 7, bold: true, color: [100, 116, 139] });
        curY += 5.5;

        const maxTextW = w - pad * 2;
        pdf.setFont('helvetica', 'bold');
        pdf.setFontSize(11.5);
        const nameLines = hasNonLatin1OutsideRupee(data.recipientName)
            ? [data.recipientName]
            : pdf.splitTextToSize(data.recipientName, maxTextW);

        nameLines.slice(0, 2).forEach((line) => {
            drawRichText(pdf, line, x + pad, curY, { fontSize: 11.5, bold: true, color: [0, 0, 0] });
            curY += 5;
        });

        curY += 1;
        data.recipientLines.forEach((rawLine, idx) => {
            const isPhone = /^phone\s*:/i.test(rawLine) || idx === data.recipientLines.length - 1;
            pdf.setFont('helvetica', isPhone ? 'bold' : 'normal');
            pdf.setFontSize(9);
            const wrapped = hasNonLatin1OutsideRupee(rawLine)
                ? [rawLine]
                : pdf.splitTextToSize(rawLine, maxTextW);
            wrapped.forEach((wl) => {
                if (curY < y + h - 66) {
                    drawRichText(pdf, wl, x + pad, curY, { fontSize: 9, bold: isPhone, color: [15, 23, 42] });
                    curY += 4.2;
                }
            });
        });

        // Anchor bottom section upward so proportions always match 4x6 layout
        const barcodeSectionH = 27;
        const payBoxH = 10.5;
        const payAreaH = payBoxH + 6;
        const shipAreaH = 16;
        const bottomAnchor = y + h;
        const barcodeTop = bottomAnchor - barcodeSectionH;
        const payTop = barcodeTop - payAreaH;
        const shipTop = payTop - shipAreaH;

        // Ship From section
        pdf.setLineWidth(0.25);
        pdf.setDrawColor(0, 0, 0);
        pdf.line(x, shipTop, x + w, shipTop);
        drawRichText(pdf, 'SHIP FROM:', x + pad, shipTop + 4, { fontSize: 6.5, bold: true, color: [100, 116, 139] });
        let sy = shipTop + 7.8;
        data.shipLines.slice(0, 3).forEach((sLine) => {
            drawRichText(pdf, sLine, x + pad, sy, { fontSize: 7, bold: true, color: [0, 0, 0] });
            sy += 3.2;
        });

        // Payment status section
        pdf.line(x, payTop, x + w, payTop);
        const boxX = x + pad;
        const boxY = payTop + 3;
        const boxW = w - pad * 2;
        if (data.isCod) {
            pdf.setFillColor(0, 0, 0);
            pdf.rect(boxX, boxY, boxW, payBoxH, 'F');
            drawRichText(pdf, data.paymentText, x + w / 2, boxY + 7, {
                fontSize: 12,
                bold: true,
                color: [255, 255, 255],
                align: 'center'
            });
        } else {
            pdf.setFillColor(255, 255, 255);
            pdf.setDrawColor(0, 0, 0);
            pdf.setLineWidth(0.45);
            pdf.rect(boxX, boxY, boxW, payBoxH, 'FD');
            drawRichText(pdf, data.paymentText, x + w / 2, boxY + 7, {
                fontSize: 12,
                bold: true,
                color: [0, 0, 0],
                align: 'center'
            });
        }

        // Barcode area
        pdf.setLineWidth(0.45);
        pdf.line(x, barcodeTop, x + w, barcodeTop);
        const bc = renderBarcodePng(data.orderNumber);
        if (bc) {
            const maxBcW = w - pad * 4;
            const bcH = 14.5;
            const bcW = Math.min(maxBcW, (bc.w / bc.h) * bcH);
            pdf.addImage(bc.dataUrl, 'PNG', x + (w - bcW) / 2, barcodeTop + 3, bcW, bcH);
        }
        drawRichText(pdf, data.orderNumber, x + w / 2, bottomAnchor - 3.5, {
            fontSize: 9.5,
            bold: true,
            color: [0, 0, 0],
            align: 'center'
        });
    }

    function extractInvoiceData(invoiceEl) {
        const headerEl = invoiceEl.querySelector('.invoice-header, .header');
        const headerCols = headerEl ? Array.from(headerEl.children) : [];
        const storeSubLines = headerCols[0] ? extractLines(headerCols[0].querySelector('p')) : [];
        const rightLines = headerCols[1] ? extractLines(headerCols[1]) : ['TAX INVOICE'];

        const gridCols = Array.from(invoiceEl.querySelectorAll('.invoice-grid > div, .details-grid > div'));
        const parseParty = (col) => {
            if (!col) return { heading: '', lines: [] };
            const heading = normalizePdfText(col.querySelector('h3')?.textContent || '');
            const pLines = Array.from(col.querySelectorAll('p')).map((p) => normalizePdfText(p.textContent)).filter(Boolean);
            return { heading, lines: pLines };
        };

        const rows = Array.from(invoiceEl.querySelectorAll('table tbody tr')).map((tr) => {
            const tds = tr.querySelectorAll('td');
            const descLines = extractLines(tds[0]);
            return {
                name: descLines[0] || '',
                sku: descLines[1] || '',
                qty: normalizePdfText(tds[1]?.textContent || ''),
                unitPrice: normalizePdfText(tds[2]?.textContent || ''),
                amount: normalizePdfText(tds[3]?.textContent || '')
            };
        });

        const totals = Array.from(invoiceEl.querySelectorAll('.total-row')).map((row) => {
            const spans = row.querySelectorAll('span');
            return {
                label: normalizePdfText(spans[0]?.textContent || ''),
                value: normalizePdfText(spans[1]?.textContent || ''),
                isGrand: row.classList.contains('grand-total'),
                isDiscount: /discount/i.test(spans[0]?.textContent || '')
            };
        });

        const lastDiv = invoiceEl.lastElementChild;
        const footerLines = lastDiv ? extractLines(lastDiv) : ['THANK YOU FOR YOUR BUSINESS!'];

        return {
            storeSubLines,
            title: rightLines[0] || 'TAX INVOICE',
            orderRef: rightLines[1] || '',
            dateStr: rightLines[2] || '',
            billedTo: parseParty(gridCols[0]),
            shippedTo: parseParty(gridCols[1]),
            rows,
            totals,
            footerLines
        };
    }

    function drawInvoicePage(pdf, invoiceEl, assets, addPageBefore) {
        if (addPageBefore) pdf.addPage('a4', 'portrait');

        const data = extractInvoiceData(invoiceEl);
        const pageW = 210;
        const pageH = 297;
        const margin = 12;
        const contentW = pageW - margin * 2;
        let y = 14;

        // Top header
        if (assets.logo) {
            const logoW = 28;
            const logoH = logoW * assets.logo.ratio;
            pdf.addImage(assets.logo.dataUrl, 'PNG', margin, y, logoW, logoH);
        } else {
            drawRichText(pdf, 'DRIYUM', margin, y + 7, { fontSize: 18, bold: true, color: [2, 80, 67] });
        }

        let leftSubY = y + 13;
        data.storeSubLines.forEach((line) => {
            drawRichText(pdf, line, margin, leftSubY, { fontSize: 7.5, bold: true, color: [100, 116, 139] });
            leftSubY += 3.6;
        });

        drawRichText(pdf, data.title, pageW - margin, y + 5.5, { fontSize: 16, bold: true, color: [15, 23, 42], align: 'right' });
        if (data.orderRef) {
            drawRichText(pdf, data.orderRef, pageW - margin, y + 11.5, { fontSize: 10.5, bold: true, color: [30, 41, 59], align: 'right' });
        }
        if (data.dateStr) {
            drawRichText(pdf, data.dateStr, pageW - margin, y + 16.5, { fontSize: 8.5, bold: false, color: [100, 116, 139], align: 'right' });
        }

        y = Math.max(leftSubY, y + 20) + 3;
        pdf.setDrawColor(15, 23, 42);
        pdf.setLineWidth(0.6);
        pdf.line(margin, y, pageW - margin, y);
        y += 8;

        // Billed To / Shipped To 2-column grid
        const colW = (contentW - 10) / 2;
        const drawPartyCol = (party, colX) => {
            let cy = y;
            if (party.heading) {
                drawRichText(pdf, party.heading.toUpperCase(), colX, cy, { fontSize: 8, bold: true, color: [100, 116, 139] });
                cy += 5;
            }
            party.lines.forEach((line, idx) => {
                const isName = idx === 0;
                pdf.setFont('helvetica', isName ? 'bold' : 'normal');
                pdf.setFontSize(isName ? 11 : 9);
                const wrapped = hasNonLatin1OutsideRupee(line) ? [line] : pdf.splitTextToSize(line, colW);
                wrapped.forEach((wl) => {
                    drawRichText(pdf, wl, colX, cy, {
                        fontSize: isName ? 11 : 9,
                        bold: isName,
                        color: isName ? [15, 23, 42] : [71, 85, 105]
                    });
                    cy += isName ? 5 : 4.2;
                });
            });
            return cy;
        };

        const cy1 = drawPartyCol(data.billedTo, margin);
        const cy2 = drawPartyCol(data.shippedTo, margin + colW + 10);
        y = Math.max(cy1, cy2) + 6;

        // Items Table
        const colDescX = margin + 3;
        const colDescW = 95;
        const colQtyX = margin + 115;
        const colPriceX = margin + 150;
        const colAmtX = pageW - margin - 3;

        const drawTableHeader = () => {
            pdf.setFillColor(248, 250, 252);
            pdf.rect(margin, y, contentW, 8, 'F');
            pdf.setDrawColor(203, 213, 225);
            pdf.setLineWidth(0.4);
            pdf.line(margin, y + 8, pageW - margin, y + 8);
            drawRichText(pdf, 'DESCRIPTION', colDescX, y + 5.5, { fontSize: 8, bold: true, color: [100, 116, 139] });
            drawRichText(pdf, 'QTY', colQtyX, y + 5.5, { fontSize: 8, bold: true, color: [100, 116, 139], align: 'center' });
            drawRichText(pdf, 'UNIT PRICE', colPriceX, y + 5.5, { fontSize: 8, bold: true, color: [100, 116, 139], align: 'right' });
            drawRichText(pdf, 'AMOUNT', colAmtX, y + 5.5, { fontSize: 8, bold: true, color: [100, 116, 139], align: 'right' });
            y += 11;
        };

        drawTableHeader();

        data.rows.forEach((row) => {
            pdf.setFont('helvetica', 'bold');
            pdf.setFontSize(9.5);
            const nameWrapped = hasNonLatin1OutsideRupee(row.name) ? [row.name] : pdf.splitTextToSize(row.name, colDescW);
            const rowHeight = Math.max(10, nameWrapped.length * 4.4 + (row.sku ? 4.2 : 0) + 3.5);

            if (y + rowHeight > pageH - 48) {
                pdf.addPage('a4', 'portrait');
                y = 14;
                drawTableHeader();
            }

            let ry = y + 3.5;
            nameWrapped.forEach((nl) => {
                drawRichText(pdf, nl, colDescX, ry, { fontSize: 9.5, bold: true, color: [30, 41, 59] });
                ry += 4.3;
            });
            if (row.sku) {
                drawRichText(pdf, row.sku, colDescX, ry, { fontSize: 7.5, bold: true, color: [100, 116, 139] });
            }

            drawRichText(pdf, row.qty, colQtyX, y + 4, { fontSize: 9.5, bold: true, color: [30, 41, 59], align: 'center' });
            drawRichText(pdf, row.unitPrice, colPriceX, y + 4, { fontSize: 9.5, bold: false, color: [30, 41, 59], align: 'right' });
            drawRichText(pdf, row.amount, colAmtX, y + 4, { fontSize: 9.5, bold: true, color: [30, 41, 59], align: 'right' });

            y += rowHeight;
            pdf.setDrawColor(241, 245, 249);
            pdf.setLineWidth(0.25);
            pdf.line(margin, y - 1.5, pageW - margin, y - 1.5);
        });

        y += 5;

        // Totals block
        const totalsNeededH = data.totals.length * 7.5 + 18;
        if (y + totalsNeededH > pageH - 24) {
            pdf.addPage('a4', 'portrait');
            y = 18;
        }

        const totalsLeft = pageW - margin - 72;
        data.totals.forEach((t) => {
            if (t.isGrand) {
                y += 1.5;
                pdf.setDrawColor(15, 23, 42);
                pdf.setLineWidth(0.55);
                pdf.line(totalsLeft, y, pageW - margin, y);
                y += 6.5;
                drawRichText(pdf, t.label, totalsLeft, y, { fontSize: 12, bold: true, color: [15, 23, 42] });
                drawRichText(pdf, t.value, pageW - margin, y, { fontSize: 12, bold: true, color: [15, 23, 42], align: 'right' });
                y += 6;
            } else {
                const labelColor = t.isDiscount ? [220, 38, 38] : [100, 116, 139];
                const valColor = t.isDiscount ? [220, 38, 38] : [15, 23, 42];
                drawRichText(pdf, t.label, totalsLeft, y + 4, { fontSize: 9.5, bold: t.isDiscount, color: labelColor });
                drawRichText(pdf, t.value, pageW - margin, y + 4, { fontSize: 9.5, bold: true, color: valColor, align: 'right' });
                y += 6.5;
            }
        });

        // Footer
        const footerY = Math.max(y + 16, pageH - 22);
        pdf.setDrawColor(241, 245, 249);
        pdf.setLineWidth(0.3);
        pdf.line(margin, footerY - 6, pageW - margin, footerY - 6);
        data.footerLines.forEach((fl, idx) => {
            drawRichText(pdf, fl.toUpperCase(), pageW / 2, footerY + idx * 4.5, {
                fontSize: 8.5,
                bold: true,
                color: [148, 163, 184],
                align: 'center'
            });
        });
    }

    function showReadyToShareNotice(file, host) {
        const targetHost = host || document.querySelector('.no-print');
        if (!targetHost) return;
        const banner = showNotice(targetHost, `
            <div><strong>PDF Ready:</strong> Tap below to open the share/print sheet on your phone.</div>
            <div class="driyum-print-notice-actions">
                <button type="button" class="driyum-print-notice-btn" data-dp-action="instant-share">Open Share / Print Sheet</button>
            </div>
        `);
        if (!banner) return;
        const btn = banner.querySelector('[data-dp-action="instant-share"]');
        if (btn) {
            btn.addEventListener('click', () => {
                if (!file) return;
                navigator.share({ files: [file], title: file.name }).catch(() => {});
            });
        }
    }

    async function deliverPdf(pdf, filename, shareMode, signal, host) {
        throwIfAborted(signal);
        const pdfBlob = pdf.output('blob');
        throwIfAborted(signal);

        if (shareMode && canShareFiles()) {
            const file = new File([pdfBlob], filename, { type: 'application/pdf' });
            try {
                if (navigator.canShare({ files: [file] })) {
                    await navigator.share({
                        files: [file],
                        title: filename
                    });
                    return;
                }
            } catch (err) {
                if (err && err.name === 'AbortError') return;
                if (err && err.name === 'NotAllowedError') {
                    showReadyToShareNotice(file, host);
                }
            }
        }

        const blobUrl = URL.createObjectURL(pdfBlob);
        const link = document.createElement('a');
        link.href = blobUrl;
        link.download = filename;
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();

        setTimeout(() => {
            link.remove();
            URL.revokeObjectURL(blobUrl);
        }, 15000);
    }

    function createProgressWidget(host, onCancel) {
        if (!host) return null;
        ensureStyles();
        const existing = host.querySelector('.driyum-pdf-progress');
        if (existing) existing.remove();

        const box = document.createElement('div');
        box.className = 'driyum-pdf-progress no-print';
        box.innerHTML = `
            <div class="dp-prog-head">
                <span class="dp-prog-label"><span class="dp-spinner"></span><span class="dp-prog-text">Preparing PDF...</span></span>
                <button type="button" class="dp-cancel-btn">Cancel</button>
            </div>
            <div class="dp-prog-track"><div class="dp-prog-fill"></div></div>
        `;
        host.appendChild(box);

        const textEl = box.querySelector('.dp-prog-text');
        const fillEl = box.querySelector('.dp-prog-fill');
        const cancelBtn = box.querySelector('.dp-cancel-btn');

        cancelBtn.addEventListener('click', () => {
            cancelBtn.disabled = true;
            cancelBtn.textContent = 'Cancelling...';
            onCancel();
        });

        return {
            update(label, percent) {
                if (textEl) textEl.textContent = label;
                if (fillEl && typeof percent === 'number') {
                    fillEl.style.width = Math.max(0, Math.min(100, percent)) + '%';
                }
            },
            remove() {
                if (box.parentNode) box.remove();
            }
        };
    }

    async function downloadPdf(config) {
        if (activeAbortController) return;

        const btn = config && config.buttonEl ? config.buttonEl : null;
        const host = getNoticeHost(config) || (btn ? btn.parentElement : null);
        const abortController = new AbortController();
        activeAbortController = abortController;
        const { signal } = abortController;

        // Disable all PDF/share buttons while active to avoid duplicate triggers
        const actionButtons = Array.from(document.querySelectorAll('.action-btn-secondary, .action-btn-share, .no-print-btn-pdf, .no-print-btn-share, .btn-pdf, .btn-share'));
        if (btn && !actionButtons.includes(btn)) actionButtons.push(btn);
        actionButtons.forEach((b) => { b.disabled = true; });

        const onEsc = (e) => {
            if (e.key === 'Escape') abortController.abort();
        };
        document.addEventListener('keydown', onEsc);

        const progress = createProgressWidget(host, () => abortController.abort());
        if (progress) progress.update('Loading PDF engine...', 10);

        try {
            ensureStyles();

            await Promise.all([
                loadScriptWithFallback(CDN_SOURCES.jspdf, () => Boolean(global.jspdf && global.jspdf.jsPDF), signal),
                loadScriptWithFallback(CDN_SOURCES.jsbarcode, () => typeof global.JsBarcode === 'function', signal).catch((e) => {
                    if (e && e.name === 'AbortError') throw e;
                })
            ]);

            throwIfAborted(signal);
            if (progress) progress.update('Preparing assets...', 20);
            const logo = await getCachedLogoPng(signal);
            const assets = { logo };
            throwIfAborted(signal);

            const { jsPDF } = global.jspdf;
            const mode = config.mode || 'invoice';
            const filename = config.filename || ('Driyum_' + Date.now() + '.pdf');

            if (mode === 'label') {
                if (progress) progress.update('Building Label PDF...', 65);
                const labelEl = document.querySelector(config.selector || '.label-container');
                if (!labelEl) throw new Error('Label element not found');

                const pdf = new jsPDF({ orientation: 'portrait', unit: 'mm', format: [101.6, 152.4] });
                drawLabelCard(pdf, labelEl, 2.54, 2.54, 96.52, 147.32, assets);
                if (progress) progress.update('Saving PDF...', 95);
                await yieldToMain();
                await deliverPdf(pdf, filename, Boolean(config.share), signal, host);
                return;
            }

            if (mode === 'invoice') {
                if (progress) progress.update('Building Invoice PDF...', 65);
                const invoiceEl = document.querySelector(config.selector || '.invoice-box');
                if (!invoiceEl) throw new Error('Invoice element not found');

                const pdf = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
                drawInvoicePage(pdf, invoiceEl, assets, false);
                if (progress) progress.update('Saving PDF...', 95);
                await yieldToMain();
                await deliverPdf(pdf, filename, Boolean(config.share), signal, host);
                return;
            }

            if (mode === 'batch') {
                const items = Array.from(document.querySelectorAll('.print-area .label-page, .print-area .invoice-page'));
                if (!items.length) throw new Error('No documents found to export');

                const pdf = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
                const margin = 5;
                const cellW = 98;
                const cellH = 141;
                let pageHasContent = false;
                let labelSlot = 0;

                for (let i = 0; i < items.length; i++) {
                    throwIfAborted(signal);
                    const pct = 20 + Math.round(((i + 1) / items.length) * 70);
                    if (progress) progress.update(`Preparing PDF (${i + 1}/${items.length})...`, pct);
                    await yieldToMain();
                    throwIfAborted(signal);

                    const el = items[i];
                    if (el.classList.contains('label-page')) {
                        if (labelSlot === 4) {
                            pdf.addPage('a4', 'portrait');
                            labelSlot = 0;
                        } else if (labelSlot === 0 && pageHasContent) {
                            pdf.addPage('a4', 'portrait');
                        }

                        const col = labelSlot % 2;
                        const row = Math.floor(labelSlot / 2);
                        const x = margin + col * (cellW + 4);
                        const y = margin + row * (cellH + 5);

                        drawLabelCard(pdf, el, x, y, cellW, cellH, assets);
                        labelSlot++;
                        pageHasContent = true;
                    } else if (el.classList.contains('invoice-page')) {
                        labelSlot = 0;
                        drawInvoicePage(pdf, el, assets, pageHasContent);
                        pageHasContent = true;
                    }
                }

                if (progress) progress.update('Saving PDF...', 95);
                await yieldToMain();
                await deliverPdf(pdf, filename, Boolean(config.share), signal, host);
            }
        } catch (err) {
            if (err && err.name === 'AbortError') {
                showNotice(host, '<strong>Cancelled:</strong> PDF preparation was stopped.', 'info-cancelled', 2600);
            } else {
                console.error('PDF generation failed:', err);
                alert('Could not generate PDF on this device (' + (err.message || 'unknown error') + '). Please try opening in Chrome or Safari.');
            }
        } finally {
            document.removeEventListener('keydown', onEsc);
            if (progress) progress.remove();
            actionButtons.forEach((b) => { b.disabled = false; });
            activeAbortController = null;
        }
    }

    function cancelPdf() {
        if (activeAbortController) {
            activeAbortController.abort();
        }
    }

    function closeOrBack(fallbackUrl) {
        try {
            global.close();
        } catch (e) {}

        setTimeout(() => {
            if (!global.closed) {
                if (global.history && global.history.length > 1 && document.referrer && document.referrer.indexOf(global.location.origin) === 0) {
                    global.history.back();
                } else if (fallbackUrl) {
                    global.location.href = fallbackUrl;
                }
            }
        }, 180);
    }

    global.addEventListener('load', () => {
        setTimeout(() => {
            loadScriptWithFallback(CDN_SOURCES.jspdf, () => Boolean(global.jspdf && global.jspdf.jsPDF)).catch(() => {});
        }, 500);
    });

    global.DriyumPrint = {
        initBarcodes,
        print,
        downloadPdf,
        cancelPdf,
        closeOrBack,
        canShareFiles,
        isLikelyInAppWebView
    };
})(window);
