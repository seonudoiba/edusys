<style>
    /* Page builder widgets: neutral styles, colours and fonts come from the school's theme. */
    body { overflow-x: clip; }
    .pw-page { margin-bottom: 30px; }
    .pw-section { padding: 26px 0; }
    .pw-inner { position: relative; }
    .pw-full { width: 100vw; margin-left: calc(50% - 50vw); padding-left: 15px; padding-right: 15px; }
    .pw-full > .pw-inner { max-width: 1140px; margin: 0 auto; }
    .pw-bg-light { background: #f5f7fa; }
    .pw-bg-dark { background: #1f2d3d; color: #fff; }
    .pw-bg-dark h2, .pw-bg-dark h3, .pw-bg-dark h4, .pw-bg-dark a:not(.btn) { color: #fff; }
    .pw-widget { margin-bottom: 18px; }
    .pw-widget > h2 { margin: 0 0 16px; font-size: 26px; }
    .pw-center { text-align: center; }
    .pw-img { max-width: 100%; height: auto; border-radius: 4px; }
    .pw-grid { display: grid; gap: 16px; grid-template-columns: repeat(var(--pw-cols, 3), minmax(0, 1fr)); }
    @media (max-width: 767px) { .pw-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 480px) { .pw-grid { grid-template-columns: minmax(0, 1fr); } }
    .pw-card { display: block; background: #fff; color: inherit; border: 1px solid #e6e9ee; border-radius: 6px; overflow: hidden; height: 100%; }
    .pw-card:hover { box-shadow: 0 2px 10px rgba(0, 0, 0, .08); text-decoration: none; }
    .pw-card img { width: 100%; height: 170px; object-fit: cover; display: block; }
    .pw-card-body { padding: 12px 14px; color: #333; }
    .pw-card-body h4 { margin: 0 0 6px; font-size: 16px; color: #333; }
    .pw-muted { color: #777; font-size: 13px; }
    .pw-bg-dark .pw-muted { color: #c5ccd6; }
    .pw-list { list-style: none; margin: 0; padding: 0; }
    .pw-list li { display: flex; gap: 12px; padding: 10px 0; border-bottom: 1px solid rgba(0, 0, 0, .08); }
    .pw-date { flex: 0 0 52px; text-align: center; background: rgba(0, 0, 0, .05); border-radius: 4px; padding: 5px 0; font-size: 11px; text-transform: uppercase; line-height: 1.2; }
    .pw-date b { display: block; font-size: 19px; }
    .pw-stats { display: flex; flex-wrap: wrap; justify-content: center; gap: 16px; }
    .pw-stat { flex: 1 1 150px; max-width: 260px; text-align: center; padding: 14px; }
    .pw-stat b { display: block; font-size: 38px; line-height: 1.1; }
    .pw-person { text-align: center; padding: 12px; }
    .pw-person img { width: 110px; height: 110px; object-fit: cover; border-radius: 50%; margin: 0 auto 8px; display: block; }
    .pw-tags { display: flex; flex-wrap: wrap; gap: 8px; }
    .pw-tag { padding: 6px 14px; background: rgba(0, 0, 0, .05); border-radius: 16px; }
    .pw-cta { text-align: center; padding: 16px 10px; }
    .pw-cta h2 { margin-top: 0; }
    .pw-it { display: flex; flex-wrap: wrap; gap: 24px; align-items: center; }
    .pw-it.pw-right { flex-direction: row-reverse; }
    .pw-it > div { flex: 1 1 280px; min-width: 0; }
    .pw-embed { position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: 4px; }
    .pw-embed iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
    .pw-map iframe { width: 100%; height: 340px; border: 0; border-radius: 4px; }
    .pw-quote { margin: 0; padding: 16px; background: #fff; color: #333; border: 1px solid #e6e9ee; border-left: 3px solid rgba(0, 0, 0, .25); border-radius: 4px; font-size: 15px; }
    .pw-quote-by { margin-top: 8px; color: #777; font-size: 13px; }
    .pw-faq details { border-bottom: 1px solid rgba(0, 0, 0, .1); padding: 10px 0; }
    .pw-faq summary { cursor: pointer; font-weight: 600; }
    .pw-faq details p { margin: 8px 0 0; }
    .pw-plan { padding: 18px; text-align: center; display: flex; flex-direction: column; height: 100%; background: #fff; color: #333; border: 1px solid #e6e9ee; border-radius: 6px; }
    .pw-plan h3 { margin: 0 0 8px; font-size: 18px; color: #333; }
    .pw-price { font-size: 26px; font-weight: 700; margin-bottom: 10px; }
    .pw-price del { font-size: 14px; font-weight: 400; color: #999; display: block; }
    .pw-plan ul { list-style: none; padding: 0; margin: 0 0 14px; flex: 1; font-size: 14px; }
    .pw-plan li { padding: 5px 0; border-top: 1px solid #f0f0f0; }
    .pw-carousel .item img { width: 100%; max-height: 520px; object-fit: cover; }
    .pw-pad-s { padding: 12px 0; }
    .pw-pad-m { padding: 26px 0; }
    .pw-pad-l { padding: 56px 0; }
    .pw-section > .pw-inner > .pw-widget:last-child, .pw-columns .pw-widget:last-child { margin-bottom: 0; }
    .pw-columns { row-gap: 18px; }
    .pw-widget > p { margin: 0; }
    .pw-h { margin: 0; }
    .pw-ul { margin: 0; padding-left: 1.4em; }
    .pw-ul li { margin-bottom: 4px; }
    .pw-blockquote { margin: 0; padding: 4px 0 4px 18px; border-left: 3px solid currentColor; font-size: 1.15em; }
    .pw-blockquote p { margin: 0; }
    .pw-blockquote cite { display: block; margin-top: 8px; font-size: .8em; font-style: normal; opacity: .75; }
    .pw-table { margin: 0; background: transparent; }
    .pw-hr { margin: 6px 0; border: 0; border-top: 1px solid rgba(0, 0, 0, .15); }
    .pw-bg-dark .pw-hr { border-top-color: rgba(255, 255, 255, .25); }
    .pw-gallery-img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; }
    /* ---- designed sections: colours from the school's theme (--c-*), with defaults elsewhere */
    .pw-page { --pw-p: var(--c-primary, #1e4f8c); --pw-ps: var(--c-primary-strong, #163b69); --pw-pt: var(--c-primary-tint, #eef3f9); --pw-psoft: var(--c-primary-soft, #d2dceb);
        --pw-a: var(--c-accent, #d9a21b); --pw-ink: var(--c-ink, #1b2430); --pw-muted: var(--c-muted, #5b6673); --pw-line: var(--c-line, #e4e8ee);
        --pw-r: var(--radius, 8px); --pw-head: var(--font-head, inherit); }
    .pw-bg-soft { background: #f5f6f8; }
    .pw-bg-brand { background: linear-gradient(135deg, var(--pw-ps), var(--pw-p)); color: var(--c-primary-ink, #fff); }
    .pw-bg-brand h2, .pw-bg-brand h3, .pw-bg-brand h4, .pw-bg-brand a:not(.btn):not(.pw-band-btn) { color: inherit; }
    .pw-bg-brand .pw-muted, .pw-bg-dark .pw-title p, .pw-bg-brand .pw-title p { color: inherit; opacity: .85; }
    .st .pw-bg-brand .pw-stat { background: rgba(255, 255, 255, .08); border-color: rgba(255, 255, 255, .18); box-shadow: none; }
    .st .pw-bg-brand .pw-stat b { background: none; color: #fff; }
    .st .pw-bg-brand .pw-stat .pw-muted { color: #fff; }
    .pw-eyebrow { display: inline-block; margin-bottom: 10px; font-size: 12.5px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: var(--pw-a); }
    .pw-bg-light .pw-eyebrow, .pw-bg-soft .pw-eyebrow, .pw-bg-none .pw-eyebrow { color: var(--pw-p); }
    /* on dark or coloured backgrounds the label is a light version of the second colour (dark accents stay readable) */
    .pw-bg-brand .pw-eyebrow, .pw-bg-dark .pw-eyebrow, .pw-band-brand .pw-eyebrow, .pw-band-dark .pw-eyebrow { color: color-mix(in srgb, var(--pw-a) 55%, #fff); }
    /* a coloured section opening the page sits right under the menu bar */
    .st-main:has(.pw-page > .pw-section.pw-full:not(.pw-bg-none):first-child) { padding-top: 0; }
    .pw-title { max-width: 720px; margin-bottom: 8px; }
    .pw-title-center { margin-left: auto; margin-right: auto; text-align: center; }
    .pw-title h2 { margin: 0; font-family: var(--pw-head); font-size: clamp(1.6rem, 3vw, 2.35rem); font-weight: 800; line-height: 1.15; letter-spacing: -.01em; text-wrap: balance; }
    .pw-title p { margin: 12px 0 0; font-size: 1.08rem; color: var(--pw-muted); }
    .pw-title-center h2::after { content: ""; display: block; width: 56px; height: 3px; margin: 14px auto 0; border-radius: 3px; background: linear-gradient(90deg, var(--pw-p), var(--pw-a)); }
    .pw-bg-brand .pw-title-center h2::after, .pw-bg-dark .pw-title-center h2::after { background: var(--pw-a); }
    .pw-w-title + .pw-widget { margin-top: 18px; }
    .pw-title-xl { max-width: 860px; padding: clamp(20px, 5vw, 56px) 0; }
    .pw-title-xl h2 { font-size: clamp(2.1rem, 5vw, 3.6rem); line-height: 1.08; letter-spacing: -.02em; }
    .pw-title-xl h2::after { display: none; }
    .pw-title-xl p { font-size: clamp(1.05rem, 1.7vw, 1.3rem); }
    .pw-title-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 28px; }
    .pw-title-center .pw-title-actions { justify-content: center; }
    .pw-title .pw-band-btn-1 { background: var(--pw-p); color: #fff !important; }
    .pw-title .pw-band-btn-2 { border-color: var(--pw-p); color: var(--pw-p) !important; }
    .pw-bg-brand .pw-title .pw-band-btn-1, .pw-bg-dark .pw-title .pw-band-btn-1 { background: #fff; color: var(--pw-p) !important; }
    .pw-bg-dark .pw-title .pw-band-btn-1 { color: #141b26 !important; }
    .pw-bg-brand .pw-title .pw-band-btn-2, .pw-bg-dark .pw-title .pw-band-btn-2 { border-color: rgba(255, 255, 255, .75); color: #fff !important; }
    /* feature cards */
    .pw-cards { display: grid; gap: 20px; grid-template-columns: repeat(var(--pw-cols, 3), minmax(0, 1fr)); }
    @media (max-width: 991px) { .pw-cards { grid-template-columns: repeat(min(var(--pw-cols, 3), 2), minmax(0, 1fr)); } }
    @media (max-width: 560px) { .pw-cards { grid-template-columns: minmax(0, 1fr); } }
    .pw-fcard { position: relative; display: flex; flex-direction: column; gap: 14px; padding: 26px 22px; border-radius: calc(var(--pw-r) + 6px); height: 100%; }
    .pw-fcard h3 { margin: 0 0 6px; font-family: var(--pw-head); font-size: 1.15rem; font-weight: 700; }
    .pw-fcard p { margin: 0; color: var(--pw-muted); line-height: 1.6; }
    .pw-fcard-link { display: inline-flex; align-items: center; gap: 6px; margin-top: 12px; font-weight: 700; color: var(--pw-p); }
    .pw-fcard-link .fa { transition: transform .2s; }
    .pw-fcard-link:hover .fa { transform: translateX(3px); }
    .pw-card-mark { display: inline-flex; align-items: center; justify-content: center; width: 54px; height: 54px; flex: 0 0 54px; border-radius: 14px; font-size: 22px; background: var(--pw-pt); color: var(--pw-p); }
    .pw-cards-boxed .pw-fcard { background: #fff; color: var(--pw-ink); border: 1px solid var(--pw-line); box-shadow: 0 10px 30px -18px rgba(15, 23, 42, .35); transition: transform .25s, box-shadow .25s; }
    .pw-cards-boxed .pw-fcard:hover { transform: translateY(-4px); box-shadow: 0 22px 40px -22px rgba(15, 23, 42, .45); }
    .pw-cards-boxed .pw-fcard::before { content: ""; position: absolute; left: 22px; right: 22px; top: 0; height: 3px; border-radius: 0 0 3px 3px; background: linear-gradient(90deg, var(--pw-p), var(--pw-a)); opacity: 0; transition: opacity .25s; }
    .pw-cards-boxed .pw-fcard:hover::before { opacity: 1; }
    .pw-cards-tinted .pw-fcard { background: var(--pw-pt); color: var(--pw-ink); }
    .pw-cards-tinted .pw-card-mark { background: var(--pw-p); color: #fff; border-radius: 50%; }
    .pw-cards-plain .pw-fcard { flex-direction: row; align-items: flex-start; padding: 6px 0; }
    .pw-cards-numbered .pw-fcard { background: #fff; color: var(--pw-ink); border: 1px solid var(--pw-line); padding-top: 30px; }
    .pw-card-num { width: 46px; height: 46px; flex-basis: 46px; border-radius: 50%; font-family: var(--pw-head); font-size: 20px; font-weight: 800; background: var(--pw-p); color: #fff; box-shadow: 0 0 0 6px var(--pw-pt); }
    .pw-cards-center .pw-fcard { align-items: center; text-align: center; }
    .pw-cards-center.pw-cards-plain .pw-fcard { flex-direction: column; }
    .pw-bg-light .pw-cards-tinted .pw-fcard { background: #fff; }
    .pw-bg-brand .pw-fcard, .pw-bg-dark .pw-fcard { background: rgba(255, 255, 255, .08); border-color: rgba(255, 255, 255, .16); color: inherit; box-shadow: none; }
    .pw-bg-brand .pw-fcard p, .pw-bg-dark .pw-fcard p { color: inherit; opacity: .85; }
    .pw-bg-brand .pw-card-mark, .pw-bg-dark .pw-card-mark { background: rgba(255, 255, 255, .14); color: #fff; box-shadow: none; }
    .pw-bg-brand .pw-fcard-link, .pw-bg-dark .pw-fcard-link { color: #fff; }
    /* image with text */
    .pw-it { gap: clamp(24px, 4vw, 56px); }
    .pw-it-copy h2 { margin: 0 0 14px; font-family: var(--pw-head); font-size: clamp(1.5rem, 2.8vw, 2.2rem); font-weight: 800; line-height: 1.15; }
    .pw-it-copy p { line-height: 1.7; }
    .pw-it-btn { margin-top: 20px !important; }
    .pw-it-img { width: 100%; border-radius: calc(var(--pw-r) + 8px); box-shadow: 0 24px 50px -28px rgba(15, 23, 42, .5); }
    .pw-art { position: relative; aspect-ratio: 4 / 3; border-radius: calc(var(--pw-r) + 8px); overflow: hidden; display: flex; align-items: center; justify-content: center;
        background: radial-gradient(circle at 18% 20%, rgba(255, 255, 255, .18) 0 14%, transparent 15%), radial-gradient(circle at 85% 85%, rgba(255, 255, 255, .12) 0 22%, transparent 23%), linear-gradient(135deg, var(--pw-p), var(--pw-ps));
        box-shadow: 0 24px 50px -28px rgba(15, 23, 42, .5); }
    .pw-art::after { content: ""; position: absolute; left: 10%; right: 10%; bottom: 12%; height: 4px; border-radius: 4px; background: var(--pw-a); opacity: .9; }
    .pw-art .fa { font-size: clamp(64px, 9vw, 110px); color: rgba(255, 255, 255, .92); }
    /* call to action band */
    .pw-band { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 24px; padding: clamp(28px, 4vw, 48px); border-radius: calc(var(--pw-r) + 10px); position: relative; overflow: hidden; }
    .pw-band::before { content: ""; position: absolute; width: 320px; height: 320px; right: -100px; top: -170px; border-radius: 50%; background: rgba(255, 255, 255, .1); }
    .pw-band > * { position: relative; }
    .pw-band-copy { flex: 1 1 380px; }
    .pw-band h2 { margin: 0; font-family: var(--pw-head); font-size: clamp(1.4rem, 2.6vw, 2rem); font-weight: 800; color: inherit; }
    .pw-band p { margin: 10px 0 0; opacity: .9; font-size: 1.05rem; }
    .pw-band-actions { display: flex; flex-wrap: wrap; gap: 12px; }
    .pw-band-btn { display: inline-flex; align-items: center; padding: 13px 24px; border-radius: 999px; font-weight: 700; text-decoration: none !important; border: 2px solid transparent; transition: transform .2s, background .2s; }
    .pw-band-btn:hover { transform: translateY(-2px); }
    .pw-band-brand { background: linear-gradient(120deg, var(--pw-ps), var(--pw-p)); color: #fff; }
    .pw-band-accent { background: var(--pw-a); color: #1b1b1b; }
    .pw-band-dark { background: #141b26; color: #fff; }
    .pw-band-light { background: var(--pw-pt); color: var(--pw-ink); }
    .pw-band-light::before { background: rgba(0, 0, 0, .04); }
    .pw-band-brand .pw-band-btn-1, .pw-band-dark .pw-band-btn-1 { background: #fff; color: var(--pw-p) !important; }
    .pw-band-brand .pw-band-btn-2, .pw-band-dark .pw-band-btn-2 { border-color: rgba(255, 255, 255, .7); color: #fff !important; }
    .pw-band-accent .pw-band-btn-1 { background: #1b1b1b; color: #fff !important; }
    .pw-band-accent .pw-band-btn-2 { border-color: #1b1b1b; color: #1b1b1b !important; }
    .pw-band-light .pw-band-btn-1 { background: var(--pw-p); color: #fff !important; }
    .pw-band-light .pw-band-btn-2 { border-color: var(--pw-p); color: var(--pw-p) !important; }
    .pw-band-accent .pw-eyebrow { color: inherit; opacity: .75; }
    .pw-bg-brand .pw-band-brand { background: rgba(255, 255, 255, .1); }
    .pw-bg-brand .pw-quote, .pw-bg-dark .pw-quote { color: #333; }
    @media (prefers-reduced-motion: reduce) { .pw-fcard, .pw-band-btn, .pw-fcard-link .fa { transition: none; } }
    .pw-empty { border: 1px dashed #d9a400; background: #fff8e1; color: #6b5500; padding: 12px; border-radius: 4px; font-size: 13px; }
</style>
