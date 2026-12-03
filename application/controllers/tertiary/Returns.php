<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Accreditation and returns (NUC, NBTE, NCCE visits and returns): students per programme and level by sex,
 * academic staff by department and rank (designation) and their highest qualification, the staff to student
 * ratio, and graduates by class of degree. On screen, printable, and each table as a CSV.
 */
class Returns extends Tx_Controller
{
    public function index()
    {
        $this->need('tx_returns');
        $data = $this->figures();
        if (($csv = (string) $this->input->get('csv')) !== '') {
            $this->csv($csv, $data);
        }
        $this->page('tertiary/returns/index', $data + array('title' => 'Accreditation & Returns'), 'tertiary/returns');
    }

    private function figures()
    {
        $db = $this->db;
        $session = (int) $this->input->get('session') ?: (int) $this->setting_model->getCurrentSession();
        // students: active programme records, by programme, level and sex
        $students = array();
        $levels = array();
        foreach ($db->select('p.name AS programme, l.name AS level, l.rank, st.gender, COUNT(*) AS n', false)->from('tx_student_programmes sp')
            ->join('tx_programmes p', 'p.id = sp.programme_id')->join('tx_levels l', 'l.id = sp.current_level_id', 'left')->join('students st', 'st.id = sp.student_id')
            ->where_in('sp.status', array('active', 'deferred', 'suspended'))->group_by(array('p.name', 'l.name', 'l.rank', 'st.gender'))->order_by('p.name')->order_by('l.rank')->get()->result_array() as $r) {
            $sex = strtolower((string) $r['gender']) === 'female' ? 'F' : 'M';
            $students[$r['programme']][$r['level'] ?: '—'][$sex] = ($students[$r['programme']][$r['level'] ?: '—'][$sex] ?? 0) + (int) $r['n'];
            $levels[$r['level'] ?: '—'] = (int) $r['rank'];
        }
        asort($levels);
        // academic staff: the Teacher role (lecturers), active, by department and designation
        $staff = array();
        $quals = array();
        foreach ($db->select('d.department_name AS department, ds.designation, s.qualification', false)->from('staff s')
            ->join('staff_roles sr', 'sr.staff_id = s.id')->join('department d', 'd.id = s.department', 'left')->join('staff_designation ds', 'ds.id = s.designation', 'left')
            ->where(array('s.is_active' => 1, 'sr.role_id' => Institution::TEACHER_ROLE))->get()->result_array() as $r) {
            $dep = $r['department'] ?: 'No department';
            $rank = $r['designation'] ?: 'No designation';
            $staff[$dep][$rank] = ($staff[$dep][$rank] ?? 0) + 1;
            $q = $this->qualification((string) $r['qualification']);
            $quals[$q] = ($quals[$q] ?? 0) + 1;
        }
        ksort($staff);
        $total_students = 0;
        foreach ($students as $by) {
            foreach ($by as $mf) {
                $total_students += array_sum($mf);
            }
        }
        $total_staff = array_sum(array_map('array_sum', $staff));
        // graduates of the session by class
        $grads = array();
        foreach ($db->select('p.name AS programme, g.class_of_degree, COUNT(*) AS n', false)->from('tx_graduands g')->join('tx_programmes p', 'p.id = g.programme_id')
            ->where(array('g.session_id' => $session, 'g.status' => 'approved'))->group_by(array('p.name', 'g.class_of_degree'))->order_by('p.name')->get()->result_array() as $r) {
            $grads[$r['programme']][$r['class_of_degree'] ?: 'Pass'] = (int) $r['n'];
        }
        return array('session' => $session, 'students' => $students, 'levels' => array_keys($levels), 'staff' => $staff, 'quals' => $quals,
            'total_students' => $total_students, 'total_staff' => $total_staff, 'grads' => $grads,
            'sessions' => $db->select('id, session')->order_by('session', 'desc')->get('sessions')->result_array(),
            'school' => $db->select('name')->get('sch_settings')->row('name'));
    }

    /** The highest qualification named in the free text: PhD, Masters, Bachelor's / HND, other. */
    private function qualification($text)
    {
        $t = strtolower($text);
        if (preg_match('/ph\.?\s?d|doctor/', $t)) {
            return 'PhD';
        }
        if (preg_match('/m\.?\s?sc|m\.?\s?a\b|m\.?\s?ed|m\.?\s?eng|mba|master|m\.?\s?phil|m\.?\s?tech/', $t)) {
            return 'Masters';
        }
        if (preg_match('/b\.?\s?sc|b\.?\s?a\b|b\.?\s?ed|b\.?\s?eng|b\.?\s?tech|bachelor|hnd|llb/', $t)) {
            return "Bachelor's / HND";
        }
        return $text === '' ? 'Not given' : 'Other';
    }

    private function csv($which, array $d)
    {
        $rows = array();
        if ($which === 'students') {
            $rows[] = array('Programme', 'Level', 'Male', 'Female', 'Total');
            foreach ($d['students'] as $p => $by) {
                foreach ($by as $l => $mf) {
                    $rows[] = array($p, $l, $mf['M'] ?? 0, $mf['F'] ?? 0, array_sum($mf));
                }
            }
        } elseif ($which === 'staff') {
            $rows[] = array('Department', 'Rank', 'Number');
            foreach ($d['staff'] as $dep => $by) {
                foreach ($by as $rank => $n) {
                    $rows[] = array($dep, $rank, $n);
                }
            }
        } else {
            $rows[] = array('Programme', 'Class', 'Graduates');
            foreach ($d['grads'] as $p => $by) {
                foreach ($by as $c => $n) {
                    $rows[] = array($p, $c, $n);
                }
            }
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="returns-' . preg_replace('/[^a-z]/', '', $which) . '-' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');
        foreach ($rows as $r) {
            fputcsv($out, $r);
        }
        fclose($out);
        exit;
    }
}
