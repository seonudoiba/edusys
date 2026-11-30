<?php
/*
 * The homepage banner: the school's banner images (School Website > Banner Images) in the website's slider
 * (front_widgets/slider.php), in one of the styles of School Website > Website Design: full width,
 * contained (rounded, within the page) or split (the text beside the pictures).
 * A homepage built with the page builder has its own Slider block, and this one is not shown.
 */
$e = function ($v) { return html_escape((string) $v); };
$images = isset($banner_images) && is_array($banner_images) ? $banner_images : array();
$style = isset($st['hero']) ? $st['hero'] : 'full';
if (!$images || $style === 'none') {
    return;
}
$CI = &get_instance();
$show_text = !empty($st['hero_text']);
$tagline = isset($st['tagline']) ? trim($st['tagline']) : '';
$admission = !empty($school_setting->online_admission);
$copy = array('title' => (string) $school_setting->name, 'text' => $tagline);
if ($admission) {
    $copy += array('btn1_text' => (string) $CI->lang->line('online_admission'), 'btn1_href' => site_url('online_admission'));
}
$copy += array('btn2_text' => (string) ($CI->lang->line('read_more') ?: 'Learn more'), 'btn2_href' => '#st-main');

$slides = array();
foreach ($images as $img) {
    $slide = array('image' => base_url($img->dir_path . $img->img_name));
    if ($show_text && $style !== 'split') {
        $slide += $copy; // the school's name and buttons over every picture
    }
    $slides[] = $slide;
}
$slider = function ($frame, $height) use ($CI, $slides) {
    return $CI->load->view('front_widgets/slider', array('slides' => $slides, 'uid' => 'st-hero-slider', 'h1' => true,
        'o' => array('effect' => 'slide', 'speed' => 6, 'height' => $height, 'align' => 'left', 'overlay' => 'medium', 'frame' => $frame)), true);
};
?>
<?php if ($style === 'split') { ?>
    <section class="st-hero st-hero-split">
        <div class="st-wrap st-hero-split-grid">
            <div class="st-hero-copy">
                <h1><?php echo $e($school_setting->name); ?></h1>
                <?php if ($show_text) { ?>
                    <?php if ($tagline !== '') { ?><p><?php echo $e($tagline); ?></p><?php } ?>
                    <div class="st-hero-actions">
                        <?php if ($admission) { ?><a class="st-btn st-btn-lg" href="<?php echo $e(site_url('online_admission')); ?>"><?php echo $e($CI->lang->line('online_admission')); ?></a><?php } ?>
                        <a class="st-btn st-btn-lg st-btn-ghost" href="#st-main"><?php echo $e($CI->lang->line('read_more') ?: 'Learn more'); ?></a>
                    </div>
                <?php } ?>
            </div>
            <div class="st-hero-media"><?php echo $slider('plain', 'm'); ?></div>
        </div>
    </section>
<?php } elseif ($style === 'contained') { ?>
    <section class="st-hero st-hero-contained">
        <div class="st-wrap"><?php echo $slider('box', 'l'); ?></div>
    </section>
<?php } else { ?>
    <section class="st-hero st-hero-full"><?php echo $slider('full', 'l'); ?></section>
<?php } ?>
