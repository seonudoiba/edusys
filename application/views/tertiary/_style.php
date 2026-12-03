<?php /* Shared look of the higher-institution screens (views/tertiary). */ ?>
<style>
.tx-head{display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:12px;margin:4px 0 16px}
.tx-head h1{font-size:22px;font-weight:700;margin:0 0 4px;color:#0f172a}
.tx-head h1 .fa{color:#2563eb;margin-right:4px}
.tx-head p{margin:0;color:#64748b}
.tx-actions{display:flex;flex-wrap:wrap;gap:8px}
.tx-cards{display:grid;gap:16px}
.tx-card{background:#fff;border:1px solid #e5e9f0;border-radius:12px;box-shadow:0 1px 2px rgba(15,23,42,.04);overflow:hidden}
.tx-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;padding:14px 16px;border-bottom:1px solid #eef1f5;background:#f8fafc}
.tx-card-head h3{margin:0 0 3px;font-size:16px;font-weight:700}
.tx-card-body{padding:14px 16px}
.tx-muted{color:#64748b;font-size:12.5px}
.tx-pad{padding:12px 16px;margin:0}
.tx-code{display:inline-block;white-space:nowrap;font-family:ui-monospace,Menlo,Consolas,monospace;font-size:12px;font-weight:700;background:#eef2ff;color:#3730a3;border-radius:6px;padding:1px 7px;vertical-align:middle}
.tx-table{margin:0}
.tx-table th{font-size:11.5px;text-transform:uppercase;letter-spacing:.04em;color:#64748b;font-weight:700;background:#fff}
.tx-table td,.tx-table th{vertical-align:middle!important;padding:9px 16px!important}
.tx-row-actions{display:flex;gap:4px;align-items:center;white-space:nowrap}
.tx-inline{display:inline}
.tx-empty{background:#fff;border:1px dashed #cbd5e1;border-radius:12px;padding:36px 20px;text-align:center;color:#64748b;display:flex;flex-direction:column;align-items:center;gap:6px;margin-bottom:16px}
.tx-empty .fa{font-size:30px;color:#94a3b8}
.tx-empty b{color:#0f172a;font-size:15px}
.tx-pill{display:inline-block;border-radius:99px;padding:1px 9px;font-size:11.5px;font-weight:700;background:#f1f5f9;color:#475569}
.tx-pill.on{background:#dcfce7;color:#166534}
.tx-pill.off{background:#fee2e2;color:#991b1b}
.tx-filter{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:12px}
.tx-filter .form-control{width:auto;min-width:160px}
.tx-grid-2{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:16px}
@media (max-width:600px){.tx-table td,.tx-table th{padding:8px 10px!important}.tx-head h1{font-size:19px}}
</style>
