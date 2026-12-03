<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Courses: the course catalogue (CSC101 Introduction to Computer Science, 2 units, 100 Level, first
 * semester), owned by a department, with prerequisites and co-requisites. Programmes take courses into
 * their curriculum (tertiary/Curriculum); a course shared by many programmes (GNS101) is listed once.
 * Import: a CSV with code, title, units, department code, level, semester, kind.
 */
class Courses extends Tx_Controller
{
    const KINDS = array('core' => 'Core (compulsory)', 'elective' => 'Elective', 'required' => 'Required (must pass)', 'general' => 'General studies');

    public function index()
    {
        $this->need('tx_courses');
        $f = array('department' => (int) $this->input->get('department'), 'level' => (int) $this->input->get('level'),
            'semester' => (int) $this->input->get('semester'), 'q' => trim((string) $this->input->get('q')));
        $this->db->select('c.*, d.code AS dept_code, l.name AS level_name')->from('tx_courses c')
            ->join('tx_departments d', 'd.id = c.department_id', 'left')->join('tx_levels l', 'l.id = c.level_id', 'left');
        if ($f['department']) {
            $this->db->where('c.department_id', $f['department']);
        }
        if ($f['level']) {
            $this->db->where('c.level_id', $f['level']);
        }
        if ($f['semester']) {
            $this->db->where('c.semester_number', $f['semester']);
        }
        if ($f['q'] !== '') {
            $this->db->group_start()->like('c.code', $f['q'])->or_like('c.title', $f['q'])->group_end();
        }
        $courses = $this->db->order_by('c.code')->limit(1000)->get()->result_array();
        $this->page('tertiary/courses/index', array(
            'title' => Institution::term('courses'),
            'courses' => $courses,
            'f' => $f,
            'departments' => $this->department_options(),
            'levels' => $this->levels(),
            'kinds' => self::KINDS,
            'can_add' => $this->can('tx_courses', 'can_add'),
            'can_edit' => $this->can('tx_courses', 'can_edit'),
            'can_delete' => $this->can('tx_courses', 'can_delete'),
        ), 'tertiary/courses');
    }

    public function edit($id = 0)
    {
        $id = (int) $id;
        $this->need('tx_courses', $id ? 'can_edit' : 'can_add');
        $c = $id ? $this->db->where('id', $id)->get('tx_courses')->row_array() : null;
        if ($id && !$c) {
            show_404();
        }
        $departments = $this->department_options();
        if (!$departments) {
            $this->done('tertiary/structure', 'Add a department first: every course belongs to one.', 'warning');
        }
        $error = null;
        if ($this->input->method() === 'post') {
            list($row, $error) = $this->row_from(array(
                'department_id' => (int) $this->input->post('department_id'), 'code' => (string) $this->input->post('code'), 'title' => $this->text('title', 200),
                'credit_units' => (int) $this->input->post('credit_units'), 'hours' => (int) $this->input->post('hours'),
                'level_id' => (int) $this->input->post('level_id'), 'semester_number' => (int) $this->input->post('semester_number'),
                'kind' => (string) $this->input->post('kind'), 'has_practical' => $this->input->post('has_practical') ? 1 : 0,
                'description' => mb_substr(trim(strip_tags((string) $this->input->post('description'))), 0, 2000), 'active' => $this->input->post('active') ? 1 : 0,
            ), $id, $departments);
            if ($this->db->field_exists('ca_max', 'tx_courses')) {
                $row['ca_max'] = max(0, min(100, (int) $this->input->post('ca_max')));
                $row['exam_max'] = 100 - $row['ca_max'];
            }
            if ($error === null) {
                if ($id) {
                    $this->db->where('id', $id)->update('tx_courses', $row);
                } else {
                    $row['created_at'] = date('Y-m-d H:i:s');
                    $this->db->insert('tx_courses', $row);
                    $id = (int) $this->db->insert_id();
                }
                // prerequisites and co-requisites: replaced by what was ticked
                $this->db->where('course_id', $id)->delete('tx_course_prereqs');
                foreach (array('prerequisite' => 'prereq_ids', 'corequisite' => 'coreq_ids') as $kind => $field) {
                    foreach (array_unique(array_map('intval', (array) $this->input->post($field))) as $req) {
                        if ($req && $req !== $id && $this->db->where('id', $req)->count_all_results('tx_courses')) {
                            $this->db->insert('tx_course_prereqs', array('course_id' => $id, 'requires_course_id' => $req, 'kind' => $kind, 'created_at' => date('Y-m-d H:i:s')));
                        }
                    }
                }
                $this->done('tertiary/courses', 'Course saved: ' . $row['code'] . ' ' . $row['title'] . '.');
            }
            $c = array_merge((array) $c, $row);
        }
        $reqs = array('prerequisite' => array(), 'corequisite' => array());
        if ($id) {
            foreach ($this->db->where('course_id', $id)->get('tx_course_prereqs')->result_array() as $r) {
                $reqs[$r['kind']][] = (int) $r['requires_course_id'];
            }
        }
        $this->page('tertiary/courses/edit', array(
            'title' => $id ? 'Edit course' : 'Add course',
            'tx_msg' => $error !== null ? array('danger', $error) : null,
            'c' => $c ?: array('department_id' => (int) $this->input->get('department'), 'code' => '', 'title' => '', 'credit_units' => 2, 'hours' => 0,
                'level_id' => null, 'semester_number' => 1, 'kind' => 'core', 'has_practical' => 0, 'description' => '', 'active' => 1),
            'id' => $id,
            'reqs' => $reqs,
            'all_courses' => $this->db->select('id, code, title')->where('id <>', $id)->order_by('code')->get('tx_courses')->result_array(),
            'departments' => $departments,
            'levels' => $this->levels(),
            'kinds' => self::KINDS,
        ), 'tertiary/courses');
    }

    public function delete($id = 0)
    {
        $this->need('tx_courses', 'can_delete');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $id = (int) $id;
        if ($this->db->where('course_id', $id)->count_all_results('tx_programme_courses')) {
            $this->done('tertiary/courses', 'This course is in a programme\'s curriculum: take it out there first, or untick Active.', 'warning');
        }
        $this->db->where('course_id', $id)->delete('tx_course_prereqs');
        $this->db->where('requires_course_id', $id)->delete('tx_course_prereqs');
        $this->db->where('id', $id)->delete('tx_courses');
        $this->done('tertiary/courses', 'Course deleted.');
    }

    /**
     * CSV import: code, title, units, department code, level, semester (1/2/3), kind (core/elective/
     * required/general). A header row is skipped. Existing codes are updated, new ones added.
     */
    public function import()
    {
        $this->need('tx_courses', 'can_add');
        if ($this->input->method() !== 'post' || empty($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
            $this->done('tertiary/courses', 'Choose a CSV file to import.', 'danger');
        }
        $depts = array();
        foreach ($this->db->select('id, code')->get('tx_departments')->result_array() as $d) {
            $depts[strtoupper($d['code'])] = (int) $d['id'];
        }
        $levels = array();
        foreach ($this->levels() as $l) {
            $levels[strtolower(trim($l['name']))] = (int) $l['id'];
            $levels[(string) (int) $l['rank']] = (int) $l['id'];
            if (preg_match('/^(\d+)/', $l['name'], $m)) {
                $levels[$m[1]] = (int) $l['id']; // "100" for "100 Level"
            }
        }
        $kinds = array('c' => 'core', 'core' => 'core', 'compulsory' => 'core', 'e' => 'elective', 'elective' => 'elective', 'r' => 'required', 'required' => 'required', 'g' => 'general', 'general' => 'general');
        $fh = fopen($_FILES['file']['tmp_name'], 'r');
        $added = $updated = 0;
        $problems = array();
        $line = 0;
        while (($cols = fgetcsv($fh)) !== false && $line < 5000) {
            $line++;
            $cols = array_map(function ($v) { return trim((string) $v); }, $cols);
            if ($line === 1 && preg_match('/code/i', $cols[0] ?? '')) {
                continue;
            }
            if (count(array_filter($cols, 'strlen')) === 0) {
                continue;
            }
            $dept = strtoupper($cols[3] ?? '');
            $level = strtolower($cols[4] ?? '');
            $data = array('department_id' => $depts[$dept] ?? 0, 'code' => $cols[0] ?? '', 'title' => mb_substr(strip_tags($cols[1] ?? ''), 0, 200),
                'credit_units' => (int) ($cols[2] ?? 0), 'hours' => 0, 'level_id' => $levels[$level] ?? ($levels[preg_replace('/\D/', '', $level)] ?? null),
                'semester_number' => (int) preg_replace('/\D/', '', $cols[5] ?? '1') ?: 1, 'kind' => $kinds[strtolower($cols[6] ?? 'core')] ?? 'core',
                'has_practical' => 0, 'description' => '', 'active' => 1);
            if (!$data['department_id']) {
                $problems[] = 'line ' . $line . ': no department with the code "' . $dept . '"';
                continue;
            }
            $existing = $this->db->select('id')->where('code', $this->code($data['code']))->get('tx_courses')->row_array();
            list($row, $error) = $this->row_from($data, $existing ? (int) $existing['id'] : 0, null);
            if ($error !== null) {
                $problems[] = 'line ' . $line . ': ' . $error;
                continue;
            }
            unset($row['description'], $row['has_practical']);
            if ($existing) {
                $this->db->where('id', (int) $existing['id'])->update('tx_courses', $row);
                $updated++;
            } else {
                $row['created_at'] = date('Y-m-d H:i:s');
                $this->db->insert('tx_courses', $row);
                $added++;
            }
        }
        fclose($fh);
        $msg = $added . ' course' . ($added === 1 ? '' : 's') . ' added, ' . $updated . ' updated.';
        if ($problems) {
            $msg .= ' Not imported: ' . implode('; ', array_slice($problems, 0, 8)) . (count($problems) > 8 ? '; and ' . (count($problems) - 8) . ' more.' : '.');
        }
        $this->done('tertiary/courses', $msg, $problems ? 'warning' : 'success');
    }

    /** A course code without spaces, in capitals (CSC 101 → CSC101, as on result sheets). */
    private function code($code)
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
    }

    /** Checks and cleans a course: [row, error or null]. */
    private function row_from(array $in, $id, $departments)
    {
        $row = $in;
        $row['code'] = $this->code($in['code']);
        $row['credit_units'] = max(0, min(30, (int) $in['credit_units']));
        $row['hours'] = max(0, min(2000, (int) $in['hours']));
        $row['semester_number'] = max(1, min(3, (int) $in['semester_number']));
        $row['kind'] = isset(self::KINDS[$in['kind']]) ? $in['kind'] : 'core';
        $row['level_id'] = $in['level_id'] ? (int) $in['level_id'] : null;
        if ($row['code'] === '' || $row['title'] === '') {
            return array($row, 'a course needs a code and a title');
        }
        if ($departments !== null && !isset($departments[$row['department_id']])) {
            return array($row, 'choose the department that owns the course');
        }
        $this->db->where('code', $row['code']);
        if ($id) {
            $this->db->where('id <>', (int) $id);
        }
        if ($this->db->count_all_results('tx_courses')) {
            return array($row, 'another course already has the code ' . $row['code']);
        }
        return array($row, null);
    }
}
