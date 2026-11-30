<?php
/*
 * Styles of the student ID card (views/idcard/_card.php). 1em = 1mm on the normal card: set the card's
 * font-size to 1mm to print it at 85.6 x 54 mm, to 2.22mm to fill an A4 page width, or to pixels for a
 * preview on screen. Colours come from the card design's header colour (--idc-c).
 */
?>
<style>
.idc{--idc-c:#1e3a8a;font-size:1mm;position:relative;overflow:hidden;background:#fff;color:#0f172a;font-family:'Montserrat','Inter',Arial,sans-serif;line-height:1.2;
    border-radius:3em;box-shadow:0 0 0 .25em rgba(15,23,42,.12);display:flex;flex-direction:column;-webkit-print-color-adjust:exact;print-color-adjust:exact;flex:0 0 auto}
.idc *{box-sizing:border-box;margin:0;padding:0}
.idc-h{width:85.6em;height:54em}
.idc-v{width:54em;height:85.6em}
.idc-bg{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.12;pointer-events:none}
.idc > *:not(.idc-bg){position:relative}
.idc-head{display:flex;align-items:center;gap:2.2em;padding:2em 3em;background:var(--idc-c);color:#fff;min-height:11em}
.idc-logo{width:7.5em;height:7.5em;object-fit:contain;background:#fff;border-radius:50%;padding:.5em;flex:0 0 7.5em}
.idc-school{min-width:0}
.idc-school-name{font-size:3.3em;font-weight:800;letter-spacing:.01em;text-transform:uppercase;line-height:1.1;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.idc-school-addr{font-size:1.8em;opacity:.9;margin-top:.3em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.idc-ribbon{font-size:1.75em;font-weight:700;letter-spacing:.14em;text-transform:uppercase;text-align:center;padding:.45em 1em;color:var(--idc-c);background:#f1f5f9;border-bottom:.12em solid var(--idc-c)}
.idc-body{flex:1;display:flex;gap:2.4em;padding:2.4em 3em 1.4em;min-height:0}
.idc-photo{flex:0 0 18em;height:22.5em;border-radius:1.6em;overflow:hidden;border:.5em solid var(--idc-c);background:#e2e8f0}
.idc-photo img{width:100%;height:100%;object-fit:cover;display:block}
.idc-info{flex:1;min-width:0;overflow:hidden}
.idc-name{font-size:3em;font-weight:800;color:var(--idc-c);line-height:1.12;margin-bottom:.5em;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.idc-rows{border-collapse:collapse;width:100%;table-layout:fixed}
.idc-rows th,.idc-rows td{font-size:1.85em;text-align:left;vertical-align:top;padding:.18em 0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.idc-rows th{width:42%;font-weight:600;color:#64748b;padding-right:.5em}
.idc-rows td{font-weight:700;color:#0f172a}
.idc-qr{flex:0 0 19.5em;display:flex;flex-direction:column;align-items:center;gap:.6em}
.idc-qr-img{width:19.5em;height:19.5em;background:#fff;border-radius:1em;padding:.8em;box-shadow:0 0 0 .2em #e2e8f0}
.idc-qr-img img{width:100%;height:100%;display:block;image-rendering:pixelated;image-rendering:crisp-edges}
.idc-qr-text{font-size:1.7em;font-weight:700;letter-spacing:.04em;max-width:11.5em;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.idc-barcode{padding:0 3em .8em;text-align:center}
.idc-barcode img{height:8em;max-width:100%;image-rendering:pixelated;background:#fff}
.idc-foot{display:flex;align-items:flex-end;justify-content:space-between;gap:2em;padding:.9em 3em 1.4em;border-top:.15em solid #e2e8f0;background:rgba(248,250,252,.9)}
.idc-foot-note{font-size:1.45em;color:#64748b}
.idc-sign{display:flex;flex-direction:column;align-items:center}
.idc-sign img{height:4.5em;max-width:18em;object-fit:contain}
.idc-sign b{font-size:1.45em;color:#334155;border-top:.1em solid #94a3b8;padding-top:.2em;min-width:10em;text-align:center}
/* vertical card: everything stacked, the QR code at the bottom */
.idc-v .idc-head{flex-direction:column;text-align:center;gap:1.2em;padding:2.2em 2.5em 1.8em;min-height:0}
.idc-v .idc-school-name{font-size:3em}
.idc-v .idc-school-addr{white-space:normal;-webkit-line-clamp:1}
.idc-v .idc-body{flex-direction:column;align-items:center;gap:1.4em;padding:2em 2.6em 1em;text-align:center}
.idc-v .idc-photo{flex:0 0 auto;width:18em;height:21em}
.idc-v .idc-info{width:100%;flex:0 1 auto}
.idc-v .idc-name{font-size:2.8em;-webkit-line-clamp:1}
.idc-v .idc-rows th{width:46%}
.idc-v .idc-qr{flex:0 0 auto;margin-top:auto;flex-direction:row;gap:1.4em}
.idc-v .idc-qr-img{width:17em;height:17em}
.idc-v .idc-qr-text{font-size:1.6em;max-width:14em}
.idc-v .idc-foot{padding:.8em 2.6em 1.2em}
.idc-v .idc-foot-note{font-size:1.3em}
@media print{.idc{box-shadow:0 0 0 .15em #cbd5e1;break-inside:avoid;page-break-inside:avoid}}
</style>
