<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Industrial training (SIWES / IT, apprenticeship) and projects of a higher institution (TERTIARY_PLAN.md phase 6).
 *
 * Placement: the student gives the company and the industry supervisor; the school approves it and names a
 * school supervisor. Logbook by week: the student writes, the industry supervisor signs through a private link
 * (no account needed), the school supervisor signs in the staff screens. Projects: title and supervisors,
 * stages (proposal, chapters, seminars and defence for postgraduates, final copy) each uploaded by the student
 * and approved or returned by the supervisor. The assessment of either becomes the ordinary scores (CA and exam)
 * of its course in the current semester, through the results' score entry (logged, only while a draft).
 */
class Tx_training
{
    const PLACEMENT_STATUSES = array('pending' => 'Waiting for approval', 'active' => 'In progress', 'completed' => 'Completed', 'rejected' => 'Not approved');
    const KINDS = array('siwes' => 'SIWES / Industrial Training', 'it' => 'Industrial attachment', 'apprenticeship' => 'Apprenticeship', 'teaching_practice' => 'Teaching practice');
    const PROJECT_STATUSES = array('proposed' => 'Proposed', 'approved' => 'In progress', 'completed' => 'Completed');
    const UG_STAGES = array('proposal' => 'Proposal', 'chapter_1' => 'Chapter 1', 'chapter_2' => 'Chapter 2', 'chapter_3' => 'Chapter 3', 'chapter_4' => 'Chapter 4', 'chapter_5' => 'Chapter 5', 'final' => 'Final copy');
    const PG_STAGES = array('proposal' => 'Proposal', 'seminar_1' => 'Proposal seminar', 'chapter_1' => 'Chapter 1', 'chapter_2' => 'Chapter 2', 'chapter_3' => 'Chapter 3',
        'chapter_4' => 'Chapter 4', 'chapter_5' => 'Chapter 5', 'seminar_2' => 'Post-field seminar', 'defence' => 'Defence (oral examination)', 'final' => 'Final copy');
    const FILE_TYPES = array('pdf', 'doc', 'docx', 'odt', 'ppt', 'pptx', 'zip', 'jpg', 'jpeg', 'png');
    const MAX_MB = 20;

    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->library('Course_registration');
    }

    public static function stages($kind)
    {
        return $kind === 'pg' ? self::PG_STAGES : self::UG_STAGES;
    }

    public static function token()
    {
        return bin2hex(random_bytes(16));
    }

    // ------------------------------------------------------------------ placements and the logbook

    public function placement($id)
    {
        return $this->CI->db->select('pl.*, st.admission_no, st.firstname, st.middlename, st.lastname, c.code AS course_code, s.name AS staff_name, s.surname AS staff_surname, ss.session')
            ->from('tx_placements pl')->join('students st', 'st.id = pl.student_id')->join('tx_courses c', 'c.id = pl.course_id', 'left')
            ->join('staff s', 's.id = pl.staff_id', 'left')->join('sessions ss', 'ss.id = pl.session_id', 'left')->where('pl.id', (int) $id)->get()->row_array();
    }

    public function logbook($placement_id)
    {
        return $this->CI->db->where('placement_id', (int) $placement_id)->order_by('week_no')->get('tx_logbook')->result_array();
    }

    /** Placement details from a form: [row, error]. */
    public function placement_from_post(array $p)
    {
        $t = function ($k, $max) use ($p) { return mb_substr(trim(strip_tags((string) ($p[$k] ?? ''))), 0, $max); };
        $row = array('company' => $t('company', 150), 'address' => $t('address', 255), 'state' => $t('state', 60), 'industry_supervisor' => $t('industry_supervisor', 120),
            'industry_phone' => $t('industry_phone', 30), 'industry_email' => $t('industry_email', 120),
            'kind' => isset(self::KINDS[$p['kind'] ?? '']) ? $p['kind'] : 'siwes');
        foreach (array('starts', 'ends') as $d) {
            $row[$d] = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($p[$d] ?? '')) ? $p[$d] : null;
        }
        if ($row['company'] === '' || $row['address'] === '' || $row['industry_supervisor'] === '') {
            return array($row, 'Give the company, its address and your industry supervisor\'s name.');
        }
        if ($row['industry_email'] !== '' && !filter_var($row['industry_email'], FILTER_VALIDATE_EMAIL)) {
            return array($row, 'The industry supervisor\'s email address is not valid.');
        }
        if ($row['starts'] && $row['ends'] && $row['ends'] < $row['starts']) {
            return array($row, 'The end date is before the start date.');
        }
        return array($row, null);
    }

    /** Saves a week of the logbook (new or a change while neither supervisor has signed it). */
    public function save_week(array $pl, array $p)
    {
        if ($pl['status'] !== 'active') {
            return 'The logbook opens once the school approves the placement.';
        }
        $db = $this->CI->db;
        $activities = mb_substr(trim(strip_tags((string) ($p['activities'] ?? ''))), 0, 5000);
        if ($activities === '') {
            return 'Write what you did this week.';
        }
        $week = (int) ($p['week_no'] ?? 0);
        $have = $week ? $db->where(array('placement_id' => (int) $pl['id'], 'week_no' => $week))->get('tx_logbook')->row_array() : null;
        if ($have && ($have['industry_ok_at'] || $have['school_ok_at'])) {
            return 'Week ' . $week . ' has been signed: it can\'t change now.';
        }
        $row = array('activities' => $activities, 'skills' => mb_substr(trim(strip_tags((string) ($p['skills'] ?? ''))), 0, 255) ?: null,
            'week_start' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($p['week_start'] ?? '')) ? $p['week_start'] : null, 'submitted_at' => date('Y-m-d H:i:s'));
        if ($have) {
            $db->where('id', (int) $have['id'])->update('tx_logbook', $row);
        } else {
            $next = (int) $db->select_max('week_no')->where('placement_id', (int) $pl['id'])->get('tx_logbook')->row('week_no') + 1;
            $db->insert('tx_logbook', $row + array('placement_id' => (int) $pl['id'], 'week_no' => $next));
        }
        return null;
    }

    /** A supervisor signs a week: $who industry|school. */
    public function sign_week(array $pl, $week_id, $who, $comment, $staff_id = null)
    {
        $db = $this->CI->db;
        $w = $db->where(array('id' => (int) $week_id, 'placement_id' => (int) $pl['id']))->get('tx_logbook')->row_array();
        if (!$w) {
            return 'Week not found.';
        }
        $row = $who === 'industry' ? array('industry_ok_at' => date('Y-m-d H:i:s'), 'industry_comment' => mb_substr(trim(strip_tags((string) $comment)), 0, 255) ?: null)
            : array('school_ok_at' => date('Y-m-d H:i:s'), 'school_comment' => mb_substr(trim(strip_tags((string) $comment)), 0, 255) ?: null, 'school_by' => (int) $staff_id ?: null);
        $db->where('id', (int) $w['id'])->update('tx_logbook', $row);
        return null;
    }

    // ------------------------------------------------------------------ projects

    public function project($id)
    {
        return $this->CI->db->select('pr.*, st.admission_no, st.firstname, st.middlename, st.lastname, c.code AS course_code, s.name AS sup_name, s.surname AS sup_surname,
                s2.name AS co_name, s2.surname AS co_surname, ss.session')
            ->from('tx_projects pr')->join('students st', 'st.id = pr.student_id')->join('tx_courses c', 'c.id = pr.course_id', 'left')
            ->join('staff s', 's.id = pr.supervisor_id', 'left')->join('staff s2', 's2.id = pr.co_supervisor_id', 'left')->join('sessions ss', 'ss.id = pr.session_id', 'left')
            ->where('pr.id', (int) $id)->get()->row_array();
    }

    /** stage key => row (or none yet). */
    public function project_stages($project_id)
    {
        $out = array();
        foreach ($this->CI->db->where('project_id', (int) $project_id)->get('tx_project_stages')->result_array() as $s) {
            $out[$s['stage']] = $s;
        }
        return $out;
    }

    public static function upload_dir()
    {
        $dir = upload_root() . 'tertiary/projects/';
        $fs = upload_fs_path($dir);
        if (!is_dir($fs)) {
            @mkdir($fs, 0755, true);
        }
        return $dir;
    }

    /** The student uploads a stage (input "file"): a new file while it isn't approved. */
    public function submit_stage(array $pr, $stage, $note)
    {
        $stages = self::stages($pr['kind']);
        if (!isset($stages[$stage])) {
            return 'Unknown stage.';
        }
        if ($pr['status'] === 'proposed' && $stage !== 'proposal') {
            return 'Start with the proposal: the other stages open once your supervisor is named and the topic approved.';
        }
        $db = $this->CI->db;
        $have = $db->where(array('project_id' => (int) $pr['id'], 'stage' => $stage))->get('tx_project_stages')->row_array();
        if ($have && $have['status'] === 'approved') {
            return $stages[$stage] . ' is approved already.';
        }
        if (empty($_FILES['file']['name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
            return 'Choose the file to upload.';
        }
        $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, self::FILE_TYPES, true)) {
            return 'Upload a PDF, Word, PowerPoint, ZIP or picture file.';
        }
        if ($_FILES['file']['size'] > self::MAX_MB * 1048576) {
            return 'The file is larger than ' . self::MAX_MB . ' MB.';
        }
        $this->CI->load->library('media_storage');
        $name = $this->CI->media_storage->fileupload('file', self::upload_dir());
        if (!$name) {
            return 'The file could not be saved: try again.';
        }
        $row = array('file' => $name, 'note' => mb_substr(trim(strip_tags((string) $note)), 0, 255) ?: null, 'status' => 'submitted', 'comment' => null,
            'submitted_at' => date('Y-m-d H:i:s'), 'reviewed_by' => null, 'reviewed_at' => null);
        if ($have) {
            $db->where('id', (int) $have['id'])->update('tx_project_stages', $row);
        } else {
            $db->insert('tx_project_stages', $row + array('project_id' => (int) $pr['id'], 'stage' => $stage));
        }
        return null;
    }

    /** The supervisor approves or returns a stage. */
    public function review_stage(array $pr, $stage, $approve, $comment, $staff_id)
    {
        $db = $this->CI->db;
        $have = $db->where(array('project_id' => (int) $pr['id'], 'stage' => $stage))->get('tx_project_stages')->row_array();
        if (!$have) {
            return 'Nothing has been submitted for this stage.';
        }
        $comment = mb_substr(trim(strip_tags((string) $comment)), 0, 255);
        if (!$approve && $comment === '') {
            return 'Say what to change when returning it.';
        }
        $db->where('id', (int) $have['id'])->update('tx_project_stages', array('status' => $approve ? 'approved' : 'returned', 'comment' => $comment ?: null,
            'reviewed_by' => (int) $staff_id, 'reviewed_at' => date('Y-m-d H:i:s')));
        if ($approve && $stage === 'proposal' && $pr['status'] === 'proposed' && $pr['supervisor_id']) {
            $db->where('id', (int) $pr['id'])->update('tx_projects', array('status' => 'approved', 'updated_at' => date('Y-m-d H:i:s')));
        }
        if ($approve && $stage === 'final') {
            $db->where('id', (int) $pr['id'])->update('tx_projects', array('status' => 'completed', 'updated_at' => date('Y-m-d H:i:s')));
        }
        return null;
    }

    // ------------------------------------------------------------------ the course's scores

    /**
     * Writes an assessment (CA, exam) as the student's scores in the course this semester (the student must be
     * registered for it, and its results still a draft). @return string|null an error
     */
    public function send_scores($student_id, $course_id, $ca, $exam, $staff_id, $source)
    {
        $db = $this->CI->db;
        $sem = $this->CI->course_registration->current_semester();
        $course = $course_id ? $db->where('id', (int) $course_id)->get('tx_courses')->row_array() : null;
        if (!$sem || !$course) {
            return 'Choose the course the scores belong to (and set the current semester).';
        }
        $this->CI->load->library(array('Tertiary_results', 'Tx_grading'));
        $rc = null;
        foreach ($this->CI->tertiary_results->course_students((int) $course['id'], (int) $sem['id']) as $s) {
            if ((int) $s['student_id'] === (int) $student_id) {
                $rc = (int) $s['rc_id'];
            }
        }
        if (!$rc) {
            return 'The student is not registered for ' . $course['code'] . ' this semester.';
        }
        list($n, $errors) = $this->CI->tertiary_results->save_scores($course, (int) $sem['id'], array($rc => array('ca' => (string) $ca, 'exam' => (string) $exam, 'status' => 'normal')), $staff_id, $source);
        return $errors ? implode(' ', $errors) : ($n ? null : 'No score was saved.');
    }
}
