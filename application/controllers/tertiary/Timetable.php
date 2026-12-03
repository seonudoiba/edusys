<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Lecture Timetable of a semester: course, day, start and end, venue, lecturer, kind. A venue or a lecturer in
 * two places at once is refused; students who take both courses are a warning (saved anyway). The week by day,
 * filtered by level, programme, lecturer or venue, and a printable version. Students see their own in the
 * portal (user/Mytimetable).
 */
class Timetable extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(array('Tx_timetable', 'Course_registration'));
    }

    private function semester()
    {
        $id = (int) $this->input->get_post('semester');
        $sem = $id ? $this->db->select('s.*, ss.session')->from('tx_semesters s')->join('sessions ss', 'ss.id = s.session_id', 'left')->where('s.id', $id)->get()->row_array() : null;
        return $sem ?: $this->course_registration->current_semester();
    }

    /** The slots of a semester with the filters (level, programme: courses in their curriculum; staff; venue). */
    private function slots(array $sem, array $f)
    {
        $ids = null;
        if ($f['level'] || $f['programme']) { // worked out before the main query is built (one query builder)
            $q = $this->db->select('course_id')->where('semester_number', (int) $sem['number']);
            if ($f['level']) {
                $q->where('level_id', $f['level']);
            }
            if ($f['programme']) {
                $q->where('programme_id', $f['programme']);
            }
            $ids = array_map('intval', array_column($q->get('tx_programme_courses')->result_array(), 'course_id'));
        }
        $db = $this->db;
        $db->select('t.*, c.code, c.title, c.credit_units, v.name AS venue, s.name AS staff_name, s.surname AS staff_surname')->from('tx_timetable t')
            ->join('tx_courses c', 'c.id = t.course_id')->join('tx_venues v', 'v.id = t.venue_id', 'left')->join('staff s', 's.id = t.staff_id', 'left')
            ->where('t.semester_id', (int) $sem['id']);
        if ($f['staff']) {
            $db->where('t.staff_id', $f['staff']);
        }
        if ($f['venue']) {
            $db->where('t.venue_id', $f['venue']);
        }
        if ($ids !== null) {
            $db->where_in('t.course_id', $ids ?: array(0));
        }
        return $db->order_by('t.day')->order_by('t.start_time')->get()->result_array();
    }

    private function filters()
    {
        $staff = (string) $this->input->get('staff') === 'me' ? (int) $this->customlib->getStaffID() : (int) $this->input->get('staff');
        return array('level' => (int) $this->input->get('level'), 'programme' => (int) $this->input->get('programme'), 'staff' => $staff, 'venue' => (int) $this->input->get('venue'));
    }

    public function index()
    {
        $this->need('tx_timetable');
        $sem = $this->semester();
        $f = $this->filters();
        $edit = (int) $this->input->get('edit');
        $this->page('tertiary/timetable/index', array(
            'title' => 'Lecture Timetable',
            'sem' => $sem,
            'f' => $f,
            'slots' => $sem ? $this->slots($sem, $f) : array(),
            'edit' => $edit ? $this->db->where('id', $edit)->get('tx_timetable')->row_array() : null,
            'semesters' => $this->db->select('s.id, s.name, ss.session')->from('tx_semesters s')->join('sessions ss', 'ss.id = s.session_id', 'left')->order_by('ss.session', 'desc')->order_by('s.number')->get()->result_array(),
            'courses' => $sem ? $this->db->select('id, code, title, credit_units')->where('active', 1)->where('semester_number', (int) $sem['number'])->order_by('code')->get('tx_courses')->result_array() : array(),
            'all_courses' => $this->db->select('id, code, title')->where('active', 1)->order_by('code')->get('tx_courses')->result_array(),
            'venues' => $this->db->where('active', 1)->order_by('name')->get('tx_venues')->result_array(),
            'staff' => $this->staff_options(),
            'levels' => $this->levels(),
            'programmes' => $this->db->select('id, name')->where('active', 1)->order_by('name')->get('tx_programmes')->result_array(),
            'leads' => $sem ? $this->leads((int) $sem['id']) : array(),
            'warnings' => $this->session->flashdata('tx_warnings') ?: array(),
            'can_add' => $this->can('tx_timetable', 'can_add'),
            'can_edit' => $this->can('tx_timetable', 'can_edit'),
            'can_delete' => $this->can('tx_timetable', 'can_delete'),
        ), 'tertiary/timetable');
    }

    /** Course id => its lead lecturer this semester (Course Allocation), to fill in the lecturer. */
    private function leads($semester_id)
    {
        $out = array();
        foreach ($this->db->select('course_id, staff_id')->where('semester_id', (int) $semester_id)->order_by("role = 'lead'", 'desc', false)->get('tx_course_allocations')->result_array() as $a) {
            $out[(int) $a['course_id']] = $out[(int) $a['course_id']] ?? (int) $a['staff_id'];
        }
        return $out;
    }

    public function save()
    {
        $id = (int) $this->input->post('id');
        $this->need('tx_timetable', $id ? 'can_edit' : 'can_add');
        $sem = $this->semester();
        $back = 'tertiary/timetable?semester=' . (int) ($sem['id'] ?? 0);
        $day = (int) $this->input->post('day');
        $start = (string) $this->input->post('start_time');
        $end = (string) $this->input->post('end_time');
        $course = (int) $this->input->post('course_id');
        if (!$sem || !$course || !isset(Tx_timetable::DAYS[$day]) || !preg_match('/^\d{2}:\d{2}/', $start) || !preg_match('/^\d{2}:\d{2}/', $end) || strcmp($start, $end) >= 0) {
            $this->done($back, 'Choose the course, the day, and a start before the end.', 'danger');
        }
        $kind = (string) $this->input->post('kind');
        $slot = array('semester_id' => (int) $sem['id'], 'course_id' => $course, 'day' => $day, 'start_time' => substr($start, 0, 5) . ':00', 'end_time' => substr($end, 0, 5) . ':00',
            'venue_id' => (int) $this->input->post('venue_id') ?: null, 'staff_id' => (int) $this->input->post('staff_id') ?: null,
            'kind' => isset(Tx_timetable::KINDS[$kind]) ? $kind : 'lecture', 'note' => $this->text('note', 150) ?: null);
        list($errors, $warnings) = $this->tx_timetable->slot_clashes($slot, $id);
        if ($errors) {
            $this->done($back . ($id ? '&edit=' . $id : ''), 'Not saved: ' . implode(' ', $errors), 'danger');
        }
        if ($slot['venue_id']) {
            $cap = (int) $this->db->select('capacity')->where('id', $slot['venue_id'])->get('tx_venues')->row('capacity');
            $n = count($this->tx_timetable->class_students($course, (int) $sem['id']));
            if ($cap && $n > $cap) {
                $warnings[] = $n . ' students are registered and the venue seats ' . $cap . '.';
            }
        }
        if ($id) {
            $this->db->where('id', $id)->update('tx_timetable', $slot);
        } else {
            $this->db->insert('tx_timetable', $slot + array('created_at' => date('Y-m-d H:i:s')));
        }
        $this->session->set_flashdata('tx_warnings', $warnings);
        $this->done($back, $warnings ? 'Saved, with warnings below.' : 'Saved.', $warnings ? 'warning' : 'success');
    }

    public function delete($id = 0)
    {
        $this->need('tx_timetable', 'can_delete');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $slot = $this->db->where('id', (int) $id)->get('tx_timetable')->row_array();
        if ($slot) {
            $this->db->where('id', (int) $id)->delete('tx_timetable');
        }
        $this->done('tertiary/timetable?semester=' . (int) ($slot['semester_id'] ?? 0), 'Removed from the timetable.');
    }

    /** The week on one page to print (with the filters). */
    public function printable()
    {
        $this->need('tx_timetable');
        $sem = $this->semester();
        if (!$sem) {
            show_404();
        }
        $f = $this->filters();
        $title = array();
        if ($f['level']) {
            $title[] = $this->db->select('name')->where('id', $f['level'])->get('tx_levels')->row('name');
        }
        if ($f['programme']) {
            $title[] = $this->db->select('name')->where('id', $f['programme'])->get('tx_programmes')->row('name');
        }
        if ($f['staff']) {
            $s = $this->db->select('name, surname')->where('id', $f['staff'])->get('staff')->row_array();
            $title[] = $s ? trim($s['name'] . ' ' . $s['surname']) : '';
        }
        if ($f['venue']) {
            $title[] = $this->db->select('name')->where('id', $f['venue'])->get('tx_venues')->row('name');
        }
        $this->load->view('tertiary/timetable/print', array('sem' => $sem, 'slots' => $this->slots($sem, $f), 'for' => implode(' · ', array_filter($title)),
            'school' => $this->db->select('name, address, image')->get('sch_settings')->row_array()));
    }
}
