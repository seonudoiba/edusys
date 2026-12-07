<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Admissions (Screening): applicants of the session from the online admission form, ranked by aggregate
 * (UTME and post-UTME) with the O'Level check; each programme's cut-off and places; offers (one by one, or the
 * best above the cut-off up to the places: first choices, then second choices); acceptance fee, clearance and
 * enrolment on each applicant's page; post-UTME scores by hand or CSV; the CAPS-style list and the
 * matriculation list.
 */
class Admissions extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(array('Tx_admissions', 'Course_registration'));
    }

    private function session_id()
    {
        return (int) $this->input->get('session') ?: (int) $this->setting_model->getCurrentSession();
    }

    public function index()
    {
        $this->need('tx_admissions');
        $session = $this->session_id();
        $f = array('session' => $session, 'programme' => (int) $this->input->get('programme'), 'status' => (string) $this->input->get('status'), 'q' => trim((string) $this->input->get('q')));
        $rows = $this->tx_admissions->applicants($f);
        $stats = array();
        foreach ($this->db->select('first_choice_id, status, COUNT(*) AS n')->where('session_id', $session)->group_by(array('first_choice_id', 'status'))->get('tx_applications')->result_array() as $r) {
            $stats[(int) $r['first_choice_id']][$r['status']] = (int) $r['n'];
        }
        $offered = array();
        foreach ($this->db->select('offered_programme_id, COUNT(*) AS n')->where('session_id', $session)->where_in('status', array('offered', 'accepted', 'cleared', 'enrolled'))
            ->group_by('offered_programme_id')->get('tx_applications')->result_array() as $r) {
            $offered[(int) $r['offered_programme_id']] = (int) $r['n'];
        }
        $this->page('tertiary/admissions/index', array(
            'title' => 'Admissions',
            'f' => $f,
            'rows' => $rows,
            'stats' => $stats,
            'offered' => $offered,
            'programmes' => $this->db->select('id, name, code, admission_cutoff, admission_places')->where('active', 1)->order_by('name')->get('tx_programmes')->result_array(),
            'sessions' => $this->db->select('id, session')->order_by('session', 'desc')->get('sessions')->result_array(),
            'statuses' => Tx_admissions::STATUSES,
            'settings' => $this->course_registration->settings(),
            'can_edit' => $this->can('tx_admissions', 'can_edit'),
        ), 'tertiary/admissions');
    }

    public function view($id = 0)
    {
        $this->need('tx_admissions');
        $app = $this->load_app($id);
        $oa = $this->db->where('id', (int) $app['online_admission_id'])->get('online_admissions')->row_array();
        $this->page('tertiary/admissions/view', array(
            'title' => 'Applicant',
            'app' => $app,
            'oa' => $oa,
            'programmes' => $this->db->select('id, name, admission_cutoff')->where('active', 1)->order_by('name')->get('tx_programmes')->result_array(),
            'items' => $this->tx_admissions->clearance_items(),
            'cleared' => json_decode((string) $app['clearance'], true) ?: array(),
            'fee' => (float) $this->course_registration->setting('adm_acceptance_fee'),
            'statuses' => Tx_admissions::STATUSES,
            'can_edit' => $this->can('tx_admissions', 'can_edit'),
            'can_add' => $this->can('tx_admissions', 'can_add'),
        ), 'tertiary/admissions');
    }

    /** offer (programme), reject, decline, reopen, acceptance (amount, reference), clearance (items), enrol. */
    public function act($id = 0)
    {
        $this->need('tx_admissions', 'can_edit');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $app = $this->load_app($id);
        $back = 'tertiary/admissions/view/' . (int) $app['id'];
        $staff = (int) $this->customlib->getStaffID();
        $note = $this->text('note', 255);
        $error = null;
        $msg = '';
        switch ((string) $this->input->post('action')) {
            case 'offer':
                $error = $this->tx_admissions->offer($app, (int) $this->input->post('programme_id'), $staff, $note);
                $msg = 'Admission offered. The applicant sees it and the letter on their application page.';
                break;
            case 'reject':
            case 'decline':
                if (in_array($app['status'], array('cleared', 'enrolled'), true)) {
                    $error = 'This applicant is already ' . strtolower(Tx_admissions::STATUSES[$app['status']]) . '.';
                    break;
                }
                $this->tx_admissions->set_status($app, $this->input->post('action') === 'reject' ? 'rejected' : 'declined', $note);
                $msg = 'Saved.';
                break;
            case 'reopen':
                if ($app['status'] === 'enrolled') {
                    $error = 'An enrolled applicant can\'t be reopened.';
                    break;
                }
                $this->tx_admissions->set_status($app, 'applied', $note);
                $msg = 'Back to applied.';
                break;
            case 'acceptance':
                $error = $this->tx_admissions->record_acceptance($app, $this->input->post('amount'), (string) $this->input->post('ref'));
                $msg = 'Acceptance fee recorded: the applicant can now be cleared.';
                break;
            case 'clearance':
                $error = $this->tx_admissions->clear($app, array_map('strval', (array) $this->input->post('items')), $staff);
                $msg = 'Clearance saved.';
                break;
            case 'enrol':
                $this->need('tx_admissions', 'can_add');
                list($sid, $error) = $this->tx_admissions->enrol($app, $staff);
                if (!$error) {
                    $matric = $this->db->select('admission_no')->where('id', $sid)->get('students')->row('admission_no');
                    $this->done($back, 'Enrolled. Matric number ' . $matric . '. The student\'s login details are on their profile (Students), and their Freshers Registration checklist is now open.');
                }
                break;
            default:
                $error = 'Unknown action.';
        }
        $this->done($back, $error ?: $msg, $error ? 'danger' : 'success');
    }

    /** Post-UTME scores: score[app id] => value. */
    public function scores()
    {
        $this->need('tx_admissions', 'can_edit');
        $n = 0;
        foreach ((array) $this->input->post('score') as $id => $v) {
            $v = trim((string) $v);
            if ($v !== '' && !is_numeric($v)) {
                continue;
            }
            $n += $this->tx_admissions->set_post_utme((int) $id, $v) ? 1 : 0;
        }
        $this->done('tertiary/admissions?' . http_build_query(array_filter(array('programme' => $this->input->post('programme'), 'status' => $this->input->post('status')))), $n . ' score' . ($n === 1 ? '' : 's') . ' saved; aggregates worked out.');
    }

    /** CSV of post-UTME scores: JAMB registration number, score. */
    public function import()
    {
        $this->need('tx_admissions', 'can_edit');
        if (empty($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
            $this->done('tertiary/admissions', 'Choose a CSV file.', 'danger');
        }
        $by_jamb = array();
        foreach ($this->db->select('id, jamb_no')->where('session_id', (int) $this->setting_model->getCurrentSession())->get('tx_applications')->result_array() as $a) {
            $by_jamb[strtoupper($a['jamb_no'])] = (int) $a['id'];
        }
        $fh = fopen($_FILES['file']['tmp_name'], 'r');
        $n = 0;
        $unknown = array();
        while (($cols = fgetcsv($fh)) !== false) {
            $j = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($cols[0] ?? '')));
            $s = trim((string) ($cols[1] ?? ''));
            if ($j === '' || !is_numeric($s)) {
                continue;
            }
            if (!isset($by_jamb[$j])) {
                $unknown[] = $j;
                continue;
            }
            $n += $this->tx_admissions->set_post_utme($by_jamb[$j], $s) ? 1 : 0;
        }
        fclose($fh);
        $this->done('tertiary/admissions', $n . ' post-UTME score' . ($n === 1 ? '' : 's') . ' imported.' . ($unknown ? ' Not found: ' . implode(', ', array_slice($unknown, 0, 10)) . '.' : ''), $unknown ? 'warning' : 'success');
    }

    /** A programme's cut-off and places. */
    public function programme()
    {
        $this->need('tx_admissions', 'can_edit');
        $this->db->where('id', (int) $this->input->post('programme_id'))->update('tx_programmes', array('admission_cutoff' => max(0, min(400, (float) $this->input->post('cutoff'))),
            'admission_places' => max(0, (int) $this->input->post('places'))));
        $this->done('tertiary/admissions', 'Cut-off and places saved.');
    }

    /**
     * Offers places by merit: applicants with the O'Level requirement and an aggregate at or above the cut-off,
     * best first, until the places (0 = no limit) are filled. Choice first: by first choice; second: those not
     * offered their first choice, by second choice.
     */
    public function offer_merit()
    {
        $this->need('tx_admissions', 'can_edit');
        $p = $this->db->where('id', (int) $this->input->post('programme_id'))->get('tx_programmes')->row_array();
        if (!$p) {
            $this->done('tertiary/admissions', 'Choose a programme.', 'danger');
        }
        $session = (int) $this->setting_model->getCurrentSession();
        $col = $this->input->post('choice') === 'second' ? 'second_choice_id' : 'first_choice_id';
        $taken = (int) $this->db->where(array('session_id' => $session, 'offered_programme_id' => (int) $p['id']))->where_in('status', array('offered', 'accepted', 'cleared', 'enrolled'))->count_all_results('tx_applications');
        $left = (int) $p['admission_places'] ? max(0, (int) $p['admission_places'] - $taken) : PHP_INT_MAX;
        $cands = $this->db->where(array('session_id' => $session, $col => (int) $p['id'], 'status' => 'applied', 'olevel_ok' => 1))
            ->where('aggregate IS NOT NULL', null, false)->where('aggregate >=', (float) $p['admission_cutoff'])
            ->order_by('aggregate', 'desc')->order_by('utme_score', 'desc')->get('tx_applications')->result_array();
        $n = 0;
        foreach ($cands as $a) {
            if ($n >= $left) {
                break;
            }
            if (!$this->tx_admissions->offer($a, (int) $p['id'], (int) $this->customlib->getStaffID(), 'Merit list (' . ($col === 'second_choice_id' ? 'second' : 'first') . ' choice)')) {
                $n++;
            }
        }
        $this->done('tertiary/admissions?programme=' . (int) $p['id'], $n . ' offer' . ($n === 1 ? '' : 's') . ' made for ' . $p['name'] . '.' . ($left !== PHP_INT_MAX && $n >= $left ? ' The places are now full.' : ''));
    }

    public function settings()
    {
        $this->need('tx_admissions', 'can_edit');
        $this->course_registration->save_setting('adm_utme_weight', (string) max(0, (float) $this->input->post('adm_utme_weight')));
        $this->course_registration->save_setting('adm_post_weight', (string) max(0, (float) $this->input->post('adm_post_weight')));
        $this->course_registration->save_setting('adm_min_credits', (string) max(0, min(9, (int) $this->input->post('adm_min_credits'))));
        $this->course_registration->save_setting('adm_acceptance_fee', (string) max(0, (float) $this->input->post('adm_acceptance_fee')));
        foreach (array('adm_required_subjects', 'adm_clearance_items') as $k) {
            $lines = array_filter(array_map(function ($l) { return mb_substr(trim(strip_tags($l)), 0, 80); }, preg_split('/[\r\n|]+/', (string) $this->input->post($k))), 'strlen');
            $this->course_registration->save_setting($k, implode('|', $lines));
        }
        // the weights and the O'Level rule changed: every application of the session is checked again
        foreach ($this->db->where('session_id', (int) $this->setting_model->getCurrentSession())->get('tx_applications')->result_array() as $a) {
            list($ok, $note) = $this->tx_admissions->olevel_check(json_decode((string) $a['olevel'], true) ?: array());
            $row = array('olevel_ok' => $ok, 'olevel_note' => $note, 'aggregate' => $this->tx_admissions->aggregate($a));
            $this->db->where('id', (int) $a['id'])->update('tx_applications', $row);
        }
        $this->done('tertiary/admissions', 'Admission settings saved; every application was checked again.');
    }

    /** The admission list in CAPS-friendly columns (CSV). */
    public function caps()
    {
        $this->need('tx_admissions');
        $rows = $this->tx_admissions->applicants(array('session' => $this->session_id()));
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="admission-list-' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, array('RegNumber', 'Surname', 'FirstName', 'MiddleName', 'Gender', 'StateOfOrigin', 'UTMEScore', 'PostUTMEScore', 'Aggregate', 'EntryMode', 'Course', 'Status'));
        foreach ($rows as $r) {
            if (!in_array($r['status'], array('offered', 'accepted', 'cleared', 'enrolled'), true)) {
                continue;
            }
            fputcsv($out, array($r['jamb_no'], strtoupper($r['lastname']), $r['firstname'], $r['middlename'], $r['gender'], $r['state'], $r['utme_score'], $r['post_utme_score'],
                $r['aggregate'], $r['entry_mode'] === 'direct_entry' ? 'DE' : 'UTME', $r['offered_programme'], Tx_admissions::STATUSES[$r['status']]));
        }
        fclose($out);
        exit;
    }

    /** Students enrolled through admissions this session, by programme, with their matric numbers. */
    public function matriculation()
    {
        $this->need('tx_admissions');
        $session = $this->session_id();
        $rows = $this->db->select('st.admission_no, st.firstname, st.middlename, st.lastname, st.gender, p.name AS programme, l.name AS level, a.entry_mode, a.jamb_no')
            ->from('tx_applications a')->join('students st', 'st.id = a.student_id')->join('tx_programmes p', 'p.id = a.offered_programme_id', 'left')
            ->join('tx_levels l', 'l.id = a.offered_level_id', 'left')->where(array('a.session_id' => $session, 'a.status' => 'enrolled'))
            ->order_by('p.name')->order_by('st.admission_no')->get()->result_array();
        $this->load->view('tertiary/admissions/matriculation', array('rows' => $rows, 'session' => $this->db->select('session')->where('id', $session)->get('sessions')->row('session'),
            'school' => $this->db->select('name, address, image')->get('sch_settings')->row_array()));
    }

    private function load_app($id)
    {
        $app = $this->db->select('a.*, oa.firstname, oa.middlename, oa.lastname, oa.reference_no, oa.gender, oa.dob, oa.mobileno, oa.email, oa.state, oa.image,
                p1.name AS first_choice, p2.name AS second_choice, po.name AS offered_programme, l.name AS offered_level, st.admission_no AS matric', false)
            ->from('tx_applications a')->join('online_admissions oa', 'oa.id = a.online_admission_id')
            ->join('tx_programmes p1', 'p1.id = a.first_choice_id', 'left')->join('tx_programmes p2', 'p2.id = a.second_choice_id', 'left')
            ->join('tx_programmes po', 'po.id = a.offered_programme_id', 'left')->join('tx_levels l', 'l.id = a.offered_level_id', 'left')
            ->join('students st', 'st.id = a.student_id', 'left')->where('a.id', (int) $id)->get()->row_array();
        if (!$app) {
            show_404();
        }
        return $app;
    }
}
