/*
 * Student ID cards (views/idcard/_card.php): draws each card's QR code (the admission number, what
 * QR Code Attendance scans) sharp at any size, and saves a card as PNG, JPEG or PDF at a chosen size.
 * Needs qrcode-generator; saving needs html2canvas and jsPDF (backend/js/vendor).
 *
 * IdCard.drawQr(root)                         QR codes inside root
 * IdCard.save(cardEl, format, widthMm, page)  format png|jpeg|pdf; widthMm: the card's printed width;
 *                                             page: 'card' (a page the size of the card) or 'a4'
 */
(function () {
    'use strict';

    function drawQr(root) {
        (root || document).querySelectorAll('.idc-qr-img[data-qr]').forEach(function (box) {
            if (box.querySelector('img') || typeof qrcode !== 'function') { return; }
            var qr = qrcode(0, 'M'); // error correction M: fewer, larger squares than H, easier for cameras
            qr.addData(box.getAttribute('data-qr'));
            qr.make();
            var img = document.createElement('img');
            img.alt = '';
            img.src = qr.createDataURL(16, 0); // 16 px per square: sharp at A4 size; the white frame is the box's padding
            box.appendChild(img);
        });
    }

    // the card as a picture: a copy at 300 dpi for the printed width, away from the page
    function render(cardEl, widthMm) {
        var vertical = cardEl.getAttribute('data-vertical') === '1';
        var baseMm = vertical ? 54 : 85.6;
        var pxPerMm = 300 / 25.4;
        var holder = document.createElement('div');
        holder.style.cssText = 'position:fixed;left:-10000px;top:0;padding:0;margin:0;background:transparent';
        var copy = cardEl.cloneNode(true);
        copy.style.fontSize = (widthMm / baseMm * pxPerMm) + 'px';
        copy.style.boxShadow = 'none';
        copy.style.transform = 'none';
        holder.appendChild(copy);
        document.body.appendChild(holder);
        var imgs = Array.prototype.slice.call(copy.querySelectorAll('img'));
        return Promise.all(imgs.map(function (i) {
            return i.complete ? Promise.resolve() : new Promise(function (r) { i.onload = i.onerror = r; });
        })).then(function () {
            return html2canvas(copy, { scale: 1, backgroundColor: null, useCORS: true, logging: false });
        }).then(function (canvas) {
            document.body.removeChild(holder);
            return { canvas: canvas, vertical: vertical, widthMm: widthMm, heightMm: widthMm * (vertical ? 85.6 / 54 : 54 / 85.6) };
        }, function (err) {
            document.body.removeChild(holder);
            throw err;
        });
    }

    function download(url, name) {
        var a = document.createElement('a');
        a.href = url;
        a.download = name;
        document.body.appendChild(a);
        a.click();
        setTimeout(function () { document.body.removeChild(a); }, 100);
    }

    // JPEG has no see-through corners: the card on white
    function onWhite(canvas) {
        var c = document.createElement('canvas');
        c.width = canvas.width; c.height = canvas.height;
        var ctx = c.getContext('2d');
        ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, c.width, c.height);
        ctx.drawImage(canvas, 0, 0);
        return c;
    }

    function save(cardEl, format, widthMm, page, fileName) {
        fileName = fileName || 'id-card';
        return render(cardEl, widthMm).then(function (r) {
            if (format === 'png') {
                download(r.canvas.toDataURL('image/png'), fileName + '.png');
            } else if (format === 'jpeg') {
                download(onWhite(r.canvas).toDataURL('image/jpeg', 0.95), fileName + '.jpg');
            } else {
                // JPEG inside the PDF: a few hundred KB instead of megabytes, still 300 dpi
                var jpg = onWhite(r.canvas).toDataURL('image/jpeg', 0.92);
                var jsPDF = window.jspdf.jsPDF;
                var pdf;
                if (page === 'card') {
                    pdf = new jsPDF({ unit: 'mm', format: [r.widthMm, r.heightMm], orientation: r.vertical ? 'portrait' : 'landscape' });
                    pdf.addImage(jpg, 'JPEG', 0, 0, r.widthMm, r.heightMm);
                } else {
                    // A4 portrait, centred across, 10 mm from the top: print at 100% (not "fit to page") for the exact size
                    pdf = new jsPDF({ unit: 'mm', format: 'a4', orientation: 'portrait' });
                    var x = (210 - r.widthMm) / 2, y = Math.max(10, (297 - r.heightMm) / 2 > 10 && r.heightMm > 200 ? (297 - r.heightMm) / 2 : 10);
                    pdf.addImage(jpg, 'JPEG', x, y, r.widthMm, r.heightMm);
                }
                var url = URL.createObjectURL(pdf.output('blob'));
                download(url, fileName + '.pdf');
                setTimeout(function () { URL.revokeObjectURL(url); }, 60000);
            }
        });
    }

    window.IdCard = { drawQr: drawQr, save: save, render: render };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { drawQr(document); });
    } else {
        drawQr(document);
    }
}());
