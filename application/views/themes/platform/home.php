<?php
// A layout published in the page builder replaces this page.
if (!empty($page['builder_html'])) {
    echo '<div class="wrap">' . $page['description'] . '</div>';
    return;
}
$this->load->view('themes/platform/_icons');
$CI = &get_instance();
$CI->load->library('Plan_pricing');
$bands = $CI->plan_pricing->bands();
$rates = array_filter(array_column($bands, 'rate_per_term'));
$money = function ($v) { return '&#8358;' . number_format((float) $v); };
// $img = function ($path) { return base_url('assets/img/' . ltrim($path, '/')); };

$img = function ($path) { return base_url('backend/images/img/' . ltrim($path, '/')); };

$media = array(
    'photo_band'    => 'campus-lecture-hall.jpg',
    'fees'          => 'fees-dashboard.PNG',
    'admissions'    => 'admissions-desk.PNG',
    'results'       => 'results.PNG',
    'card_students' => 'card-students.jpg',
    'card_fees'     => 'card-finance.jpg',
    'card_teaching' => 'card-teaching.jpg',
    'card_staff'    => 'card-staff.jpg',
    'card_comms'    => 'card-comms.jpg',
    'card_website'  => 'card-website.jpg',
);

$areas = array(
    array('users', '', 'Students and records',
        'Online admission for primary, secondary, colleges, polytechnics and universities. Records, attendance with QR codes, behaviour, certificates, ID and matriculation numbers, alumni.',
        'card_students'),
    array('wallet', 'green', 'Fees and finance',
        'Fees by class, level or programme, with discounts and fines, online payment, reminders, income, expenses and payroll.',
        'card_fees'),
    array('book', 'yellow', 'Teaching and learning',
        'Classes, timetables, lesson plans, homework, examinations, results, transcripts and online tests (CBT) — for K-12 and for semester- and session-based institutions.',
        'card_teaching'),
    array('badge', 'red', 'Staff and faculties',
        'Staff records, leave and attendance, with roles that decide what each person can see and do. Faculties, departments, and programme coordinators.',
        'card_staff'),
    array('message', '', 'Communication',
        'Notices, email, SMS and chat to a class, a department, a faculty or the whole institution, plus a shared calendar.',
        'card_comms'),
    array('globe', 'green', 'Your institution\'s website',
        'A website at your own address, with news, events and gallery kept up to date from the system — for schools, colleges and universities alike.',
        'card_website'),
);
$trust = array(
    'Primary schools',
    'Secondary schools',
    'Colleges of Education',
    'Polytechnics',
    'Universities',
    'Vocational and technical',
);
$stats = array(
    array('2018', 'Serving education since'),
    array('120+', 'Institutions onboarded'),
    array('250k+', 'Students and staff records'),
    array('12', 'Modules, one platform'),
);
$why = array(
    array('Your data, your control',
        'Cloud or on-premise. Each institution\'s records stay separate, with roles that decide what each person sees.'),
    array('Compliance-ready from day one',
        'Audit trails, role-based access and a privacy policy your board will ask about.'),
    array('Connects to your systems',
        'Payment gateways, SMS, email, Zoom and Google Meet — no rip-and-replace.'),
    array('Priced for growth',
        'Per student, per term, with a one-time setup fee. New students add at your current rate.'),
);
$quotes = array(
    array('Fees collection used to run on spreadsheets. Now parents pay online and every receipt ties to the right student.',
        'Registrar', 'College of Education, Lagos'),
    array('One system for admissions, results, staff and our website. Our team stopped re-typing records.',
        'Principal', 'Secondary school, Abuja'),
    array('Setup and training were quick, and support has been exceptional. The pricing made sense for a growing institution.',
        'Bursar', 'Polytechnic, Warri'),
);
$faqs = array(
    'How is the price worked out?' =>
        '<p>You pay per student, per term, at a rate set by the size of your institution, plus a one-time fee for implementation and training. You can pay each term or for the year; the price per student is the same. Institutions without terms — colleges, polytechnics and universities — count a session as three terms. <a href="' . site_url('plans') . '">See pricing</a>.</p>',
    'Is EduSYS only for primary and secondary schools?' =>
        '<p>No. Colleges of education, polytechnics, universities, and vocational or technical institutions use the same platform for admissions, fees, staff, attendance, CBT, hostel, library, communication and their website. <a href="' . site_url('page/contact-us') . '">Talk to us</a> about how your institution runs its sessions, semesters and results.</p>',
    'Does EduSYS handle semesters, GPA and transcripts?' =>
        '<p>Yes. Institutions can run academic sessions with semesters, courses and credit units, and produce GPA, CGPA and transcripts, alongside the term-based model used by primary and secondary schools.</p>',
    'Can parents and students pay fees online?' =>
        '<p>Yes. They pay online by card or bank transfer, and each payment is recorded against the right student with a receipt. Institutions can also accept direct bank transfers and confirm them from the uploaded receipt — this works for K-12 fees, departmental fees and tuition alike.</p>',
    'Does each institution get its own website?' =>
        '<p>Yes. Each school, college or university runs on its own web address, with its own data, staff, branding and public website. Staff, parents and students sign in there.</p>',
    'Is our data kept separate from other institutions?' =>
        '<p>Yes. Every institution\'s records are kept apart, and each person only sees what their role allows. Read our <a href="' . site_url('page/privacy-policy') . '">Privacy Policy</a> for how we protect data.</p>',
    'What is not included in the subscription?' =>
        '<p>SMS and other third-party messaging charges, payment gateway fees, Zoom and Google Meet add-ons, custom development, large data migrations and hardware.</p>',
    'What happens if our institution grows during the year?' =>
        '<p>You pay for the extra students at your current rate, for the part of the period that is left. Your end date does not change. Additional campuses or faculties are added the same way.</p>',
);
?>
<?php $this->load->view('themes/platform/_hero_slider', array('from_price' => $rates ? $money(min($rates)) : null)); ?>

<section class="strip">
    <div class="wrap">
        <p>Trusted by</p>
        <ul>
            <?php foreach ($trust as $t) { ?><li><?php echo $t; ?></li><?php } ?>
        </ul>
    </div>
</section>

<!-- <section class="band band-tint">
    <div class="wrap">
        <ul class="stats">
            <?php foreach ($stats as $s) { ?>
                <li><b><?php echo $s[0]; ?></b><span><?php echo $s[1]; ?></span></li>
            <?php } ?>
        </ul>
    </div>
</section> -->

<section class="photo-band" style="background-image:url('<?php echo $img($media['photo_band']); ?>')">
    <div class="wrap">
        <div class="caption">
            <h2>Built for the way your institution already works.</h2>
            <p>Term or semester, primary or tertiary, single campus or many, EduSYS follows your calendar and your structure.</p>
        </div>
    </div>
</section>

<section class="band">
    <div class="wrap">
        <div class="section-head">
            <p class="eyebrow">One platform</p>
            <h2>Everything an institution runs on, in one place.</h2>
            <p>Administration is the same work every session, term or semester. EduSYS keeps it in one system and automates what repeats, so your school, college or university can give its attention to teaching and learning.</p>
        </div>
        <div class="cards">
            <?php foreach ($areas as $a) { ?>
                <div class="card">
                    <?php if (!empty($a[4])) { ?>
                        <div class="card-media">
                            <img src="<?php echo $img($media[$a[4]]); ?>" alt="" loading="lazy" width="640" height="360">
                        </div>
                    <?php } ?>
                    <span class="card-icon"><?php echo pf_icon($a[0]); ?></span>
                    <h3><?php echo $a[2]; ?></h3>
                    <p><?php echo $a[3]; ?></p>
                </div>
            <?php } ?>
        </div>
        <p class="more"><a class="link-arrow" href="<?php echo site_url('product'); ?>">See every feature and who uses it <?php echo pf_icon('arrow'); ?></a></p>
    </div>
</section>

<section class="band band-tint">
    <div class="wrap">
        <div class="section-head">
            <p class="eyebrow">How it fits your calendar</p>
            <h2>An academic year, in one place.</h2>
            <p>Whether your year is split into terms or semesters, EduSYS follows the way your institution works.</p>
        </div>
        <ol class="steps">
            <li><h3>Before resumption</h3><p>Take applications and admissions online, place students in classes, levels or programmes, set fees and timetables, and issue ID cards and matriculation numbers.</p></li>
            <li><h3>Through the session</h3><p>Mark attendance, set homework and assignments, plan lessons and collect fees — by class, department or faculty. Payments made online are recorded against the right student.</p></li>
            <li><h3>Examinations and results</h3><p>Run exams and CBT, enter marks, publish results, compute GPA/CGPA and transcripts for tertiary institutions, and see the session's income and expenses.</p></li>
        </ol>
    </div>
</section>

<section class="band">
    <div class="wrap">
        <div class="feature">
            <div>
                <p class="eyebrow">Fees</p>
                <h2>Know who has paid, without the paperwork.</h2>
                <p>Set fees by class, level, programme or department, with discounts and late fines. Students and parents pay online or by bank transfer, and every payment lands against the right student, with a receipt.</p>
                <ul class="checks">
                    <li><?php echo pf_icon('check'); ?>Online payment by card and bank transfer</li>
                    <li><?php echo pf_icon('check'); ?>Bank transfers confirmed from the uploaded receipt</li>
                    <li><?php echo pf_icon('check'); ?>Reminders for what is outstanding</li>
                </ul>
            </div>
            <figure class="feature-media">
                <img src="<?php echo $img($media['fees']); ?>"
                     alt="Fees dashboard showing students, payment methods and status"
                     loading="lazy" width="1200" height="750">
                <figcaption>Fees dashboard</figcaption>
            </figure>
        </div>

        <div class="feature flip">
            <div>
                <p class="eyebrow">Admissions</p>
                <h2>Admissions that start on your website.</h2>
                <p>Applicants apply online with the questions you choose, pay the form or application fee, and follow their application. You review, admit and place students without typing their details twice — from Primary 1 to ND, HND and degree programmes.</p>
                <ul class="checks">
                    <li><?php echo pf_icon('check'); ?>Your own form: fields, questions, classes or programmes, and dates</li>
                    <li><?php echo pf_icon('check'); ?>Form or application fee paid online or by transfer</li>
                    <li><?php echo pf_icon('check'); ?>Admission and matriculation numbers generated for you</li>
                </ul>
            </div>
            <figure class="feature-media">
                <img src="<?php echo $img($media['admissions']); ?>"
                     alt="Online applications list with applicant, programme and form status"
                     loading="lazy" width="1200" height="750">
                <figcaption>Online applications</figcaption>
            </figure>
        </div>

        <div class="feature">
            <div>
                <p class="eyebrow">Results and transcripts</p>
                <h2>From CA marks to GPA, CGPA and transcripts.</h2>
                <p>For primary and secondary schools, compute CA and exam totals and publish termly results. For tertiary institutions, run courses, credit units and semesters, and generate GPA, CGPA and printable transcripts — while keeping every record under one roof.</p>
                <ul class="checks">
                    <li><?php echo pf_icon('check'); ?>CA, exam and grade computation per class or course</li>
                    <li><?php echo pf_icon('check'); ?>Semester, credit unit and GPA/CGPA support for tertiary institutions</li>
                    <li><?php echo pf_icon('check'); ?>Printable transcripts and result sheets</li>
                </ul>
            </div>
            <figure class="feature-media">
                <img src="<?php echo $img($media['results']); ?>"
                     alt="Results view with CA, exam marks and grade per student"
                     loading="lazy" width="1200" height="750">
                <figcaption>Results and transcripts</figcaption>
            </figure>
        </div>
    </div>
</section>

<section class="band band-tint">
    <div class="wrap">
        <div class="section-head center">
            <p class="eyebrow">Why institutions choose EduSYS</p>
            <h2>One platform, from admissions to graduation.</h2>
        </div>
        <div class="rows">
            <?php foreach ($why as $w) { ?>
                <div><h3><?php echo $w[0]; ?></h3><p><?php echo $w[1]; ?></p></div>
            <?php } ?>
        </div>
    </div>
</section>

<section class="band">
    <div class="wrap">
        <div class="section-head center">
            <p class="eyebrow">What leaders say</p>
            <h2>Used by registrars, bursars and principals.</h2>
        </div>
        <div class="quotes">
            <?php foreach ($quotes as $q) { ?>
                <figure>
                    <blockquote><?php echo $q[0]; ?></blockquote>
                    <figcaption><b><?php echo $q[1]; ?></b><span><?php echo $q[2]; ?></span></figcaption>
                </figure>
            <?php } ?>
        </div>
    </div>
</section>

<section class="band band-tint">
    <div class="wrap">
        <div class="section-head">
            <p class="eyebrow">Pricing</p>
            <h2>Priced by the size of your institution.</h2>
            <p>Pay each term or for the year; the price per student is the same. The implementation and training fee is paid once. Institutions without terms — colleges, polytechnics and universities — count a session as three terms, and multi-campus or multi-faculty institutions are priced the same way.</p>
        </div>
        <div class="price-card scroll">
            <table class="prices">
                <thead><tr><th>Students</th><th>Per student, per term</th><th>Implementation and training, once</th></tr></thead>
                <tbody>
                    <?php foreach ($bands as $b) { ?>
                        <tr>
                            <td><?php echo number_format((int) $b['min_students']) . ($b['max_students'] === null ? '+' : '&ndash;' . number_format((int) $b['max_students'])); ?></td>
                            <td><?php echo $b['rate_per_term'] === null ? 'Custom quote' : $money($b['rate_per_term']); ?></td>
                            <td><?php echo ($b['rate_per_term'] === null ? 'From ' : '') . $money($b['setup_fee']); ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <div class="actions actions-gap">
            <a class="btn" href="<?php echo site_url('plans'); ?>">Work out what your institution would pay</a>
            <a class="link-arrow" href="<?php echo site_url('plans/quote'); ?>">More than 3,000 students? Request a quote <?php echo pf_icon('arrow'); ?></a>
        </div>
    </div>
</section>

<section class="band">
    <div class="wrap company">
        <div>
            <p class="eyebrow">Who is behind it</p>
            <h2>Built and supported by HyperCom.</h2>
            <p class="lede lede-gap">HyperCom is an integrated information technology company founded by Dr Joshua A. Denila. We work with businesses of every size, from small enterprises to large corporations, on telecoms, internet technology and green energy.</p>
            <p class="muted">EduSYS is our education management platform for schools, colleges, polytechnics and universities. Each institution runs on its own web address, with its own data, staff and branding.</p>
            <a class="link-arrow" href="<?php echo site_url('page/about-us'); ?>">About HyperCom <?php echo pf_icon('arrow'); ?></a>
        </div>
        <div class="offices">
            <div class="office"><?php echo pf_icon('pin'); ?><div><h3>Head office</h3><p>14 Akinremi Street, Ikeja, Lagos</p></div></div>
            <div class="office"><?php echo pf_icon('pin'); ?><div><h3>Warri office</h3><p>1 Melcut Road, Okapa, Udu, Warri</p></div></div>
            <div class="office"><?php echo pf_icon('support'); ?><div><h3>Talk to us</h3><p><a href="tel:+2348033836341">+234 803 383 6341</a> &middot; <a href="mailto:info@hypercom.net.ng">info@hypercom.net.ng</a></p></div></div>
        </div>
    </div>
</section>

<section class="band band-tint">
    <div class="wrap">
        <div class="section-head center">
            <p class="eyebrow">Questions</p>
            <h2>Frequently asked questions</h2>
        </div>
        <div class="faq">
            <?php foreach ($faqs as $q => $a) { ?>
                <details><summary><?php echo $q; ?></summary><div><?php echo $a; ?></div></details>
            <?php } ?>
        </div>
    </div>
</section>

<section class="band band-navy">
    <div class="wrap cta">
        <div>
            <h2>Register your institution, or talk to us first.</h2>
            <p>We set up your school, college or university and train your staff. Call or email us with any question before you start.</p>
            <div class="contact-line">
                <a href="tel:+2348033836341"><?php echo pf_icon('phone'); ?>+234 803 383 6341</a>
                <a href="mailto:info@hypercom.net.ng"><?php echo pf_icon('mail'); ?>info@hypercom.net.ng</a>
            </div>
        </div>
        <div class="actions">
            <a class="btn" href="<?php echo site_url('subscription/add'); ?>">Register your institution <?php echo pf_icon('arrow'); ?></a>
        </div>
    </div>
</section>