<?php $contact = trim(($email !== '' ? '<a href="mailto:' . html_escape($email) . '">' . html_escape($email) . '</a>' : '') . ($phone !== '' ? ($email !== '' ? ' or ' : '') . html_escape($phone) : '')); ?>
<h1>EduSYS app: privacy policy</h1>
<p class="muted">The EduSYS app (Android and iPhone) by <?php echo html_escape($platform); ?>.</p>

<p>The EduSYS app lets parents, students, teachers and lecturers use their school's EduSYS records on a phone. Your
school chooses EduSYS and creates your account; the school decides what is recorded about you and is responsible for
it. <?php echo html_escape($platform); ?> runs the system for the school and keeps the information only to provide it.</p>

<h2>What the app shows and sends</h2>
<p>The app has no records of its own. When you sign in it asks your school's EduSYS for what you may see, and shows it:</p>
<ul>
    <li><strong>Parents and students:</strong> the student's name, photo, class or programme, admission or matric number,
        fees and payments, results, attendance, timetable, exams and the school's notices.</li>
    <li><strong>Teachers and lecturers:</strong> their classes or courses, the students in them, attendance they take,
        and messages they send to a class or course.</li>
</ul>
<p>What you enter (attendance, messages) is sent to the school's EduSYS and kept there with the school's other records.</p>

<h2>What the app keeps on your phone</h2>
<ul>
    <li>Your sign-in key, in the phone's secure storage (the Android Keystore or the iPhone Keychain). Your password is not kept.</li>
    <li>The last answers it received, so you can see them without a connection, and attendance saved while offline until it is sent.</li>
</ul>
<p>Signing out removes all of this from the phone.</p>

<h2>Notifications</h2>
<p>If you allow notifications, the phone gets a notification address from Google Firebase Cloud Messaging (and, on
iPhone, Apple's notification service). It is kept with your account so the school can tell you about absences,
payments, results, notices and messages. Signing out removes it. The text of a notification passes through Google
(and Apple) to reach your phone.</p>

<h2>Camera</h2>
<p>Teachers and lecturers can scan students' ID cards. The camera is used only while the scanner is open to read the
card's code; no picture is kept or sent.</p>

<h2>What we do not do</h2>
<ul>
    <li>No advertising, no tracking across apps or websites, no analytics that identify you.</li>
    <li>We do not sell or share your information with anyone other than your school and the services above that deliver notifications.</li>
</ul>

<h2>Security</h2>
<p>Everything the app sends and receives travels encrypted (HTTPS). Each school's records are kept apart from every
other school's. You can sign out of every phone at once from the app's account screen.</p>

<h2>Children</h2>
<p>Students' accounts are created by their school, with the school's and parents' agreement. The app has no
advertising and nothing for sale.</p>

<h2>Your rights</h2>
<p>To see, correct or delete what is recorded about you, ask your school: it holds the records. See
<a href="<?php echo html_escape(site_url('app/delete-account')); ?>">deleting your account and data</a>.<?php if ($contact !== '') { ?>
You can also contact <?php echo html_escape($platform); ?> at <?php echo $contact; ?>.<?php } ?></p>
