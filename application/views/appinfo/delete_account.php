<?php $contact = trim(($email !== '' ? '<a href="mailto:' . html_escape($email) . '?subject=Delete%20my%20EduSYS%20account">' . html_escape($email) . '</a>' : '') . ($phone !== '' ? ($email !== '' ? ' or ' : '') . html_escape($phone) : '')); ?>
<h1>Deleting your EduSYS account and data</h1>
<p class="muted">For the EduSYS app (Android and iPhone) by <?php echo html_escape($platform); ?>.</p>

<p>Your EduSYS account is created and managed by your school, and your records (fees, results, attendance) are the
school's records. So the school deletes accounts.</p>

<h2>To delete your account</h2>
<ol>
    <li>Ask your school's office to delete your account (parents: your parent account; students: your student account;
        staff: your staff account). They do it in EduSYS.</li>
    <?php if ($contact !== '') { ?>
    <li>If your school cannot help, write to <?php echo html_escape($platform); ?> at <?php echo $contact; ?> with your
        school's name, your name and the phone number or email on your account. We confirm with the school, then
        delete the account within 30 days.</li>
    <?php } ?>
</ol>

<h2>What is deleted</h2>
<table>
    <tr><th>Deleted</th><td>Your sign-in, every phone signed in to it, its notification addresses, and its notifications inbox.</td></tr>
    <tr><th>Kept by the school</th><td>Records the school must keep about a student or member of staff (such as results,
        transcripts and payments), for as long as the law and the school's rules require.</td></tr>
</table>

<h2>Only the data on your phone</h2>
<p>Sign out in the app (the account button at the top right, then Sign Out), or remove the app: everything it kept on
the phone is removed. To sign out of every phone at once, choose Sign Out of All Phones.</p>
