<?php
/*
 * The school website's slider, made like the platform's homepage slider (themes/platform/_hero_slider.php):
 * slides with a picture, a title, a line of text and up to two buttons; slide or fade; plays on its own,
 * with arrows, dots, a pause button and swiping. Used by the page builder's Slider block
 * (front_widgets/widget.php) and the homepage banner of the school themes (themes/modern/home_slider.php).
 *
 * $slides  list of: image (address or ''), title, text, btn1_text, btn1_href, btn2_text, btn2_href (ready to use);
 *          or a designed slide (the page builder's Slider block): image, body (its blocks as HTML) and design
 *          (Page_widgets::SLIDE_FIELDS: background, darkening, text colour and size, position, spacing, box, movement)
 * $o       effect slide|fade, speed (seconds, 0: only by the arrows), height s|m|l|screen,
 *          align left|center, overlay none|light|medium|strong, frame full|box|plain
 * $uid     a unique id on the page; $h1: the first slide's title is the page's h1
 *
 * Colours come from the school's theme (--c-primary, --c-accent), with defaults for other pages. The
 * styles and the script come with every slider (the page builder shows blocks one at a time); the
 * script is defined once.
 */
$e = function ($v) { return html_escape((string) $v); };
$slides = isset($slides) && is_array($slides) ? array_values($slides) : array();
if (!$slides) {
    return;
}
$o = array_merge(array('effect' => 'slide', 'speed' => 6, 'height' => 'm', 'align' => 'left', 'overlay' => 'medium', 'frame' => 'full'), isset($o) && is_array($o) ? $o : array());
$count = count($slides);
$speed = max(0, min(30, (int) $o['speed']));
$uid = isset($uid) ? preg_replace('/[^a-z0-9_-]/i', '', (string) $uid) : 'es' . mt_rand(1000, 99999);
$h1 = !empty($h1);
$classes = 'es-slider es-' . ($o['effect'] === 'fade' ? 'fade' : 'move')
    . ' es-h-' . (in_array($o['height'], array('s', 'm', 'l', 'screen'), true) ? $o['height'] : 'm')
    . ' es-align-' . ($o['align'] === 'center' ? 'center' : 'left')
    . ' es-ov-' . (in_array($o['overlay'], array('none', 'light', 'medium', 'strong'), true) ? $o['overlay'] : 'medium')
    . ' es-frame-' . (in_array($o['frame'], array('full', 'box', 'plain'), true) ? $o['frame'] : 'full');
$arrow = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
?>
<style>
body{overflow-x:clip}
.es-slider{position:relative;overflow:hidden;color:#fff;background:var(--c-primary,#1f4e8c);--es-accent:var(--c-accent,#f5b400)}
.es-frame-full{width:100vw;margin-left:calc(50% - 50vw)}
/* an edge-to-edge slider opening a page sits right under the menu bar */
.pw-section:has(> .pw-inner > .pw-w-banner:first-child .es-frame-full){padding-top:0}
.st-main:has(.pw-page > .pw-section:first-child > .pw-inner > .pw-w-banner:first-child .es-frame-full){padding-top:0}
.es-frame-box{border-radius:16px;box-shadow:0 18px 40px -18px rgba(15,23,42,.45)}
.es-slider .es-slides{display:grid}
.es-slide{grid-area:1/1;position:relative;display:flex;align-items:center;opacity:0;visibility:hidden;transition:opacity .8s ease,transform .8s ease,visibility 0s linear .8s}
.es-slide.on{opacity:1;visibility:visible;transition:opacity .8s ease,transform .8s ease,visibility 0s;z-index:1}
.es-move .es-slide{transform:translateX(6%)}
.es-move .es-slide.before{transform:translateX(-6%)}
.es-move .es-slide.on{transform:none}
.es-h-s .es-slide{min-height:clamp(260px,38vw,360px)}
.es-h-m .es-slide{min-height:clamp(320px,48vw,480px)}
.es-h-l .es-slide{min-height:clamp(380px,58vw,620px)}
.es-h-screen .es-slide{min-height:min(88vh,900px)}
.es-bg{position:absolute;inset:0;background-size:cover;background-position:center}
.es-bg img{width:100%;height:100%;object-fit:cover;display:block}.es-has-text .es-bg::after{content:"";position:absolute;inset:0;background:linear-gradient(100deg,rgba(10,16,24,var(--es-o1)) 0%,rgba(10,16,24,var(--es-o2)) 55%,rgba(10,16,24,var(--es-o3)) 100%)}
.es-align-center .es-has-text .es-bg::after{background:rgba(10,16,24,var(--es-o2))}
.es-ov-none{--es-o1:0;--es-o2:0;--es-o3:0}
.es-ov-light{--es-o1:.45;--es-o2:.25;--es-o3:.05}
.es-ov-medium{--es-o1:.7;--es-o2:.42;--es-o3:.12}
.es-ov-strong{--es-o1:.85;--es-o2:.66;--es-o3:.4}
.es-wrap{position:relative;z-index:1;width:100%;max-width:var(--container,1140px);margin:0 auto;padding:clamp(40px,7vw,88px) 24px clamp(84px,9vw,112px)}
.es-frame-box .es-wrap,.es-frame-plain .es-wrap{padding-left:clamp(22px,5vw,56px);padding-right:clamp(22px,5vw,56px)}
.es-copy{max-width:44rem}
.es-align-center .es-copy{margin:0 auto;text-align:center}
.es-title{color:#fff;font-size:clamp(1.9rem,4.6vw,3.5rem);font-weight:800;line-height:1.08;letter-spacing:-.02em;margin:0 0 .35em;text-wrap:balance}
.es-text{font-size:clamp(1rem,1.6vw,1.2rem);opacity:.94;margin:0;max-width:36em;white-space:pre-line}
.es-align-center .es-text{margin:0 auto}
.es-actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:24px}
.es-align-center .es-actions{justify-content:center}
.es-btn{display:inline-flex;align-items:center;gap:8px;padding:12px 22px;border-radius:999px;font-weight:700;text-decoration:none!important;border:2px solid transparent;line-height:1.2}
.es-btn-1{background:var(--c-primary,#1f4e8c);color:var(--c-primary-ink,#fff)!important;border-color:var(--c-primary,#1f4e8c)}
.es-btn-1:hover{filter:brightness(1.1)}
.es-btn-2{background:transparent;color:#fff!important;border-color:rgba(255,255,255,.7)}
.es-btn-2:hover{background:rgba(255,255,255,.14)}
.es-nav{position:absolute;left:0;right:0;bottom:clamp(18px,3vw,32px);z-index:3}
.es-nav-in{display:flex;align-items:center;gap:10px;width:100%;max-width:var(--container,1140px);margin:0 auto;padding:0 24px}
.es-align-center .es-nav-in{justify-content:center}
.es-nav button{display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;padding:0;border-radius:999px;cursor:pointer;background:rgba(10,16,24,.28);border:1px solid rgba(255,255,255,.45);color:#fff}
.es-nav button:hover{background:rgba(255,255,255,.22)}
.es-nav .es-prev svg{transform:rotate(180deg)}
.es-dots{display:flex;gap:2px;margin:0 4px}
.es-nav .es-dots button{width:26px;height:28px;border:0;background:none}
.es-dots button::before{content:"";display:block;width:10px;height:10px;border-radius:99px;background:rgba(255,255,255,.5);box-shadow:0 0 0 1px rgba(10,16,24,.15);transition:width .3s ease,background .3s ease}
.es-dots button[aria-current="true"]::before{width:24px;background:var(--es-accent)}
.es-nav .es-pause{margin-left:auto}
.es-align-center .es-nav .es-pause{margin-left:10px}
.es-pause .es-play-ic,.es-pause.paused .es-pause-ic{display:none}
.es-pause.paused .es-play-ic{display:block}
.es-nav button:focus-visible{outline:3px solid var(--es-accent);outline-offset:2px}
@media (max-width:600px){.es-wrap{padding-left:18px;padding-right:18px}.es-nav-in{padding:0 18px}.es-btn{padding:10px 18px}}
/* designed slides: a background (picture or colour), a darkening layer and blocks placed and spaced by the school */
.es-custom{align-items:stretch;--es-oc:#0a1018}
.es-oc-brand{--es-oc:var(--c-primary,#1f4e8c)}
.es-bgc-brand{background:linear-gradient(135deg,var(--c-primary-strong,#163b69),var(--c-primary,#1f4e8c))}
.es-bgc-dark{background:#141b26}
.es-bgc-light{background:#eef1f5}
.es-custom .es-bg::after{content:"";position:absolute;inset:0;--es-dir:100deg;background:linear-gradient(var(--es-dir),color-mix(in srgb,var(--es-oc) calc(var(--es-o1) * 100%),transparent) 0%,color-mix(in srgb,var(--es-oc) calc(var(--es-o2) * 100%),transparent) 55%,color-mix(in srgb,var(--es-oc) calc(var(--es-o3) * 100%),transparent) 100%)}
.es-custom.es-ovf-even{--es-o1:var(--es-o2);--es-o3:var(--es-o2)}
.es-custom.es-ovf-side-right .es-bg::after{--es-dir:260deg}
.es-custom.es-ovf-bottom .es-bg::after{--es-dir:0deg}
.es-custom .es-bg:not(:has(img))::after{display:none}
.es-custom .es-wrap{display:flex;flex-direction:column;justify-content:center;align-items:flex-start;min-height:100%;padding:var(--es-pt) var(--es-px) var(--es-pb)}
.es-frame-box .es-custom .es-wrap,.es-frame-plain .es-custom .es-wrap{padding-left:var(--es-px);padding-right:var(--es-px)}
.es-x-center .es-wrap{align-items:center}
.es-x-right .es-wrap{align-items:flex-end}
.es-y-top .es-wrap{justify-content:flex-start}
.es-y-bottom .es-wrap{justify-content:flex-end}
.es-box{display:flex;flex-direction:column;gap:var(--es-gap);width:100%;max-width:min(100%,var(--es-w));background:transparent}
.es-box > .pw-widget,.es-box .pw-columns .pw-widget{margin:0}
.es-box > .pw-w-title + .pw-widget{margin-top:0}
.es-box .pw-title,.es-box .pw-title-xl{max-width:none;padding:0;margin:0}
.es-ink-light{color:#fff}
.es-ink-dark{color:var(--c-ink,#1b2430)}
.es-ink-dark h2,.es-ink-dark h3,.es-ink-dark h4{color:inherit}
.es-box .pw-h,.es-box .pw-title h2{font-weight:800;line-height:1.1;letter-spacing:-.02em;text-wrap:balance}
.es-scale-s h2{font-size:clamp(1.4rem,2.6vw,1.8rem)}.es-scale-s h3{font-size:1.25rem}.es-scale-s p,.es-scale-s li{font-size:1rem}
.es-scale-m h2{font-size:clamp(1.7rem,3.6vw,2.5rem)}.es-scale-m h3{font-size:clamp(1.3rem,2.4vw,1.7rem)}.es-scale-m p,.es-scale-m li{font-size:1.08rem}
.es-scale-l h2{font-size:clamp(1.9rem,4.6vw,3.4rem)}.es-scale-l h3{font-size:clamp(1.4rem,2.8vw,2rem)}.es-scale-l p,.es-scale-l li{font-size:clamp(1.02rem,1.6vw,1.2rem)}
.es-scale-xl h2{font-size:clamp(2.2rem,6.4vw,4.6rem)}.es-scale-xl h3{font-size:clamp(1.6rem,3.4vw,2.5rem)}.es-scale-xl p,.es-scale-xl li{font-size:clamp(1.08rem,2vw,1.4rem)}
.es-box p{margin:0}
.es-panel-glass,.es-panel-solid{padding:var(--es-pp);border-radius:calc(var(--radius,8px) + 8px)}
.es-panel-glass.es-ink-light{background:rgba(10,16,24,.32);border:1px solid rgba(255,255,255,.22);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px)}
.es-panel-glass.es-ink-dark{background:rgba(255,255,255,.72);border:1px solid rgba(255,255,255,.8);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px)}
.es-panel-solid.es-ink-light{background:var(--c-primary,#1f4e8c);box-shadow:0 24px 48px -24px rgba(10,16,24,.6)}
.es-panel-solid.es-ink-dark{background:#fff;box-shadow:0 24px 48px -24px rgba(10,16,24,.45)}
.es-zoom.on .es-bg img{animation:es-zoom 14s ease-out both}
@keyframes es-zoom{from{transform:scale(1)}to{transform:scale(1.12)}}
.es-anim-rise.on .es-box{animation:es-rise .9s .15s cubic-bezier(.2,.7,.2,1) both}
.es-anim-fade.on .es-box{animation:es-fade 1s .15s ease both}
@keyframes es-rise{from{opacity:0;transform:translateY(28px)}to{opacity:1;transform:none}}
@keyframes es-fade{from{opacity:0}to{opacity:1}}
@media (max-width:600px){
.es-custom .es-wrap,.es-frame-box .es-custom .es-wrap,.es-frame-plain .es-custom .es-wrap{padding:min(var(--es-pt),48px) min(var(--es-px),18px) min(var(--es-pb),88px)}
.es-panel-glass,.es-panel-solid{padding:min(var(--es-pp),20px)}
}
@media (prefers-reduced-motion:reduce){.es-slide,.es-slide.on{transition:none;transform:none}.es-dots button::before{transition:none}.es-zoom.on .es-bg img,.es-slide.on .es-box{animation:none}}
</style>
<section class="<?php echo $classes; ?>" id="<?php echo $uid; ?>" aria-roledescription="carousel" aria-label="Highlights" data-speed="<?php echo $speed; ?>">
    <div class="es-slides" aria-live="<?php echo $speed && $count > 1 ? 'off' : 'polite'; ?>">
        <?php foreach ($slides as $i => $s) {
            if (isset($s['body'])) { // a designed slide (the page builder's Slider): blocks on a background
                $d = $s['design'];
                $focus = array('center' => '50% 50%', 'top' => '50% 0%', 'bottom' => '50% 100%', 'left' => '0% 50%', 'right' => '100% 50%');
                $from = $d['overlay_from'] === 'side' && $d['x'] === 'center' ? 'even' : $d['overlay_from'];
                $vars = '--es-w:' . (int) $d['width'] . 'px;--es-pt:' . (int) $d['pad_top'] . 'px;--es-pb:' . (int) $d['pad_bottom'] . 'px;--es-px:' . (int) $d['pad_side'] . 'px;--es-gap:' . (int) $d['gap'] . 'px;--es-pp:' . (int) $d['panel_pad'] . 'px';
                $slide_classes = 'es-slide es-custom es-ov-' . $d['overlay'] . ' es-ovf-' . $from . ($from === 'side' ? '-' . $d['x'] : '') . ' es-oc-' . $d['overlay_colour']
                    . ' es-x-' . $d['x'] . ' es-y-' . $d['y'] . ' es-anim-' . $d['animate'] . ($d['motion'] === 'zoom' && $s['image'] !== '' ? ' es-zoom' : '') . ($i === 0 ? ' on' : '');
                $box_classes = 'es-box es-ink-' . $d['ink'] . ' es-scale-' . $d['scale'] . ' es-panel-' . $d['panel'] . ' ' . ($d['ink'] === 'light' ? 'pw-bg-dark' : 'pw-bg-none'); ?>
                <div class="<?php echo $e($slide_classes); ?>" style="<?php echo $vars; ?>" role="group" aria-roledescription="slide" aria-label="<?php echo ($i + 1) . ' of ' . $count; ?>"<?php echo $i === 0 ? '' : ' aria-hidden="true" inert'; ?>>
                    <div class="es-bg es-bgc-<?php echo $e($d['bg']); ?>">
                        <?php if ($s['image'] !== '') { ?><img src="<?php echo $e($s['image']); ?>" alt="" style="object-position:<?php echo $focus[$d['focus']]; ?>"<?php echo $i ? ' loading="lazy"' : ''; ?>><?php } ?>
                    </div>
                    <div class="es-wrap">
                        <div class="<?php echo $e($box_classes); ?>" style="text-align:<?php echo $e($d['text_align']); ?>"><?php echo $s['body']; ?></div>
                    </div>
                </div>
                <?php continue;
            }
            $s = array_merge(array('image' => '', 'title' => '', 'text' => '', 'btn1_text' => '', 'btn1_href' => '', 'btn2_text' => '', 'btn2_href' => ''), $s);
            $has_text = $s['title'] !== '' || $s['text'] !== '' || ($s['btn1_text'] !== '' && $s['btn1_href'] !== '') || ($s['btn2_text'] !== '' && $s['btn2_href'] !== '');
            $tag = $h1 && $i === 0 ? 'h1' : 'h2'; ?>
            <div class="es-slide<?php echo $i === 0 ? ' on' : ''; ?><?php echo $has_text ? ' es-has-text' : ''; ?>" role="group" aria-roledescription="slide" aria-label="<?php echo ($i + 1) . ' of ' . $count; ?>"<?php echo $i === 0 ? '' : ' aria-hidden="true" inert'; ?>>
                <?php if ($s['image'] !== '') { ?>
                    <div class="es-bg"><img src="<?php echo $e($s['image']); ?>" alt=""<?php echo $i ? ' loading="lazy"' : ''; ?>></div>
                <?php } ?>
                <?php if ($has_text) { ?>
                    <div class="es-wrap">
                        <div class="es-copy">
                            <?php if ($s['title'] !== '') { ?><<?php echo $tag; ?> class="es-title"><?php echo $e($s['title']); ?></<?php echo $tag; ?>><?php } ?>
                            <?php if ($s['text'] !== '') { ?><p class="es-text"><?php echo $e($s['text']); ?></p><?php } ?>
                            <?php if (($s['btn1_text'] !== '' && $s['btn1_href'] !== '') || ($s['btn2_text'] !== '' && $s['btn2_href'] !== '')) { ?>
                                <div class="es-actions">
                                    <?php if ($s['btn1_text'] !== '' && $s['btn1_href'] !== '') { ?><a class="es-btn es-btn-1" href="<?php echo $e($s['btn1_href']); ?>"><?php echo $e($s['btn1_text']); ?> <?php echo $arrow; ?></a><?php } ?>
                                    <?php if ($s['btn2_text'] !== '' && $s['btn2_href'] !== '') { ?><a class="es-btn es-btn-2" href="<?php echo $e($s['btn2_href']); ?>"><?php echo $e($s['btn2_text']); ?></a><?php } ?>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
    <?php if ($count > 1) { ?>
        <div class="es-nav">
            <div class="es-nav-in">
                <button type="button" class="es-prev" aria-label="Previous slide"><?php echo $arrow; ?></button>
                <div class="es-dots">
                    <?php for ($i = 0; $i < $count; $i++) { ?><button type="button" aria-label="Slide <?php echo $i + 1; ?>"<?php echo $i === 0 ? ' aria-current="true"' : ''; ?>></button><?php } ?>
                </div>
                <button type="button" class="es-next" aria-label="Next slide"><?php echo $arrow; ?></button>
                <?php if ($speed) { ?>
                    <button type="button" class="es-pause" aria-label="Stop the slides">
                        <svg class="es-pause-ic" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M8 5v14M16 5v14" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                        <svg class="es-play-ic" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M7 4.5v15l13-7.5z" fill="currentColor"/></svg>
                    </button>
                <?php } ?>
            </div>
        </div>
    <?php } ?>
</section>
<?php if ($count > 1) { ?>
<script>
window.esSlider = window.esSlider || function (root) {
    if (!root || root.getAttribute('data-ready')) { return; }
    root.setAttribute('data-ready', '1');
    var slides = root.querySelectorAll('.es-slide'), dots = root.querySelectorAll('.es-dots button');
    var pauseBtn = root.querySelector('.es-pause'), speed = +root.getAttribute('data-speed') * 1000;
    // Plays on its own unless the visitor presses pause, waits while a keyboard user is inside it,
    // and when the tab is hidden; with reduced motion the slides change without the animation.
    var at = 0, timer = null, stopped = false, hold = false;
    function show(n) {
        n = (n + slides.length) % slides.length;
        for (var i = 0; i < slides.length; i++) {
            var on = i === n;
            slides[i].classList.toggle('on', on);
            slides[i].classList.toggle('before', i < n);
            if (on) { slides[i].removeAttribute('aria-hidden'); slides[i].removeAttribute('inert'); }
            else { slides[i].setAttribute('aria-hidden', 'true'); slides[i].setAttribute('inert', ''); }
            if (on) { dots[i].setAttribute('aria-current', 'true'); } else { dots[i].removeAttribute('aria-current'); }
        }
        at = n;
    }
    function tick() {
        clearTimeout(timer);
        if (!document.body.contains(root)) { return; } // removed (the page builder redraws blocks)
        if (speed && !stopped && !hold && !document.hidden) { timer = setTimeout(function () { show(at + 1); tick(); }, speed); }
    }
    root.querySelector('.es-prev').addEventListener('click', function () { show(at - 1); tick(); });
    root.querySelector('.es-next').addEventListener('click', function () { show(at + 1); tick(); });
    for (var i = 0; i < dots.length; i++) {
        dots[i].addEventListener('click', (function (n) { return function () { show(n); tick(); }; })(i));
    }
    if (pauseBtn) {
        pauseBtn.addEventListener('click', function () {
            stopped = !stopped;
            pauseBtn.classList.toggle('paused', stopped);
            pauseBtn.setAttribute('aria-label', stopped ? 'Play the slides' : 'Stop the slides');
            root.querySelector('.es-slides').setAttribute('aria-live', stopped ? 'polite' : 'off');
            tick();
        });
    }
    root.addEventListener('focusin', function (ev) {
        var kb = true;
        try { kb = ev.target.matches(':focus-visible'); } catch (e) {}
        hold = kb; tick();
    });
    root.addEventListener('focusout', function (ev) { if (!root.contains(ev.relatedTarget)) { hold = false; tick(); } });
    document.addEventListener('visibilitychange', tick);
    var x0 = null;
    root.addEventListener('touchstart', function (ev) { x0 = ev.touches[0].clientX; }, { passive: true });
    root.addEventListener('touchend', function (ev) {
        if (x0 === null) { return; }
        var dx = ev.changedTouches[0].clientX - x0;
        x0 = null;
        if (Math.abs(dx) > 50) { show(at + (dx < 0 ? 1 : -1)); tick(); }
    });
    tick();
};
window.esSlider(document.getElementById(<?php echo json_encode($uid); ?>));
</script>
<?php } ?>
