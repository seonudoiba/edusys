<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Timetables, exams and lecture attendance of a higher institution (TERTIARY_PLAN.md phase 5).
 *
 * Clash checks: a venue or a lecturer in two places at once stops a lecture or an exam being saved; students
 * who take both courses (their registrations, or before registration the programme curriculum at the same
 * level and semester) are a warning. Attendance: lectures held, present or late counts as attended, excused
 * takes the lecture out of the count; below the minimum percentage the student may not sit the exam unless
 * allowed (tx_exam_overrides). Seats: eligible students in matric number order, venue by venue.
 */
class Tx_timetable
{
    const DAYS = array(1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday');
    const KINDS = array('lecture' => 'Lecture', 'tutorial' => 'Tutorial', 'practical' => 'Practical / lab');
    const VENUE_TYPES = array('lecture_hall' => 'Lecture hall / theatre', 'classroom' => 'Classroom', 'lab' => 'Laboratory', 'workshop' => 'Workshop', 'studio' => 'Studio', 'exam_hall' => 'Exam hall', 'other' => 'Other');
    const MARKS = array('present' => 'Present', 'late' => 'Late', 'absent' => 'Absent', 'excused' => 'Excused');

    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->library('Course_registration');
    }

    public static function overlaps($s1, $e1, $s2, $e2)
    {
        return strcmp($s1, $e2) < 0 && strcmp($s2, $e1) < 0;
    }

    public static function hm($time)
    {
        return $time ? date('g:ia', strtotime($time)) : '';
    }

    /** Registered students of a course in a semester (submitted or approved, not dropped). */
    public function class_students($course_id, $semester_id)
    {
        return $this->CI->db->select('st.id, st.admission_no, st.firstname, st.middlename, st.lastname, st.gender, st.image, p.name AS programme, l.name AS level, r.status')
            ->from('tx_registration_courses rc')->join('tx_registrations r', 'r.id = rc.registration_id')->join('students st', 'st.id = r.student_id')
            ->join('tx_programmes p', 'p.id = r.programme_id', 'left')->join('tx_levels l', 'l.id = r.level_id', 'left')
            ->where(array('rc.course_id' => (int) $course_id, 'r.semester_id' => (int) $semester_id))->where('r.status <>', 'draft')
            ->where('rc.dropped_at IS NULL', null, false)->order_by('st.admission_no')->get()->result_array();
    }

    /** How many students are registered for both courses this semester. */
    public function shared_students($a, $b, $semester_id)
    {
        return (int) $this->CI->db->select('COUNT(DISTINCT x.registration_id) AS n', false)->from('tx_registration_courses x')
            ->join('tx_registration_courses y', 'y.registration_id = x.registration_id')->join('tx_registrations r', 'r.id = x.registration_id')
            ->where(array('x.course_id' => (int) $a, 'y.course_id' => (int) $b, 'r.semester_id' => (int) $semester_id))->where('r.status <>', 'draft')
            ->where('x.dropped_at IS NULL', null, false)->where('y.dropped_at IS NULL', null, false)->get()->row('n');
    }

    /** Programmes where both courses are in the curriculum at the same level and semester ("BSC-CSC 100 Level"). */
    public function curriculum_together($a, $b)
    {
        $rows = $this->CI->db->select('p.code, l.name AS level')->from('tx_programme_courses x')
            ->join('tx_programme_courses y', 'y.programme_id = x.programme_id AND y.level_id = x.level_id AND y.semester_number = x.semester_number AND y.curriculum_version = x.curriculum_version')
            ->join('tx_programmes p', 'p.id = x.programme_id')->join('tx_levels l', 'l.id = x.level_id', 'left')
            ->where(array('x.course_id' => (int) $a, 'y.course_id' => (int) $b, 'x.kind' => 'compulsory', 'y.kind' => 'compulsory'))->group_by(array('p.code', 'l.name'))->get()->result_array();
        return array_map(function ($r) { return $r['code'] . ' ' . $r['level']; }, $rows);
    }

    /** Students clash between two courses: words, or '' when none. */
    private function student_clash($a, $b, $semester_id, $code)
    {
        $n = $this->shared_students($a, $b, $semester_id);
        if ($n) {
            return $n . ' student' . ($n === 1 ? '' : 's') . ' take both this course and ' . $code . '.';
        }
        $together = $this->curriculum_together($a, $b);
        return $together ? $code . ' is compulsory with this course for ' . implode(', ', array_slice($together, 0, 3)) . '.' : '';
    }

    /**
     * Clashes of a lecture slot with the semester's other slots: [errors (venue, lecturer), warnings (students)].
     */
    public function slot_clashes(array $slot, $ignore_id = 0)
    {
        $errors = $warnings = array();
        $others = $this->CI->db->select('t.*, c.code, v.name AS venue')->from('tx_timetable t')->join('tx_courses c', 'c.id = t.course_id')->join('tx_venues v', 'v.id = t.venue_id', 'left')
            ->where(array('t.semester_id' => (int) $slot['semester_id'], 't.day' => (int) $slot['day']))->where('t.id <>', (int) $ignore_id)->get()->result_array();
        foreach ($others as $o) {
            if (!self::overlaps($slot['start_time'], $slot['end_time'], $o['start_time'], $o['end_time'])) {
                continue;
            }
            $when = self::DAYS[(int) $o['day']] . ' ' . self::hm($o['start_time']) . '–' . self::hm($o['end_time']);
            if ($slot['venue_id'] && (int) $o['venue_id'] === (int) $slot['venue_id']) {
                $errors[] = $o['venue'] . ' is taken by ' . $o['code'] . ' on ' . $when . '.';
            }
            if ($slot['staff_id'] && (int) $o['staff_id'] === (int) $slot['staff_id']) {
                $errors[] = 'The lecturer teaches ' . $o['code'] . ' on ' . $when . '.';
            }
            if ((int) $o['course_id'] !== (int) $slot['course_id'] && ($w = $this->student_clash($slot['course_id'], $o['course_id'], $slot['semester_id'], $o['code']))) {
                $warnings[] = $w . ' (' . $when . ')';
            }
        }
        return array(array_values(array_unique($errors)), array_values(array_unique($warnings)));
    }

    /** Clashes of an exam with the other exams that day: [errors (venue, invigilator), warnings (students)]. */
    public function exam_clashes(array $exam, $ignore_id = 0)
    {
        $errors = $warnings = array();
        $end = date('H:i:s', strtotime($exam['start_time']) + 60 * (int) $exam['duration_min']);
        $venues = self::ids($exam['venue_ids']);
        $invig = self::ids($exam['invigilator_ids']);
        $others = $this->CI->db->select('e.*, c.code')->from('tx_exams e')->join('tx_courses c', 'c.id = e.course_id')
            ->where(array('e.semester_id' => (int) $exam['semester_id'], 'e.exam_date' => $exam['exam_date']))->where('e.id <>', (int) $ignore_id)->get()->result_array();
        $names = $this->venue_names();
        foreach ($others as $o) {
            $oend = date('H:i:s', strtotime($o['start_time']) + 60 * (int) $o['duration_min']);
            if (!self::overlaps($exam['start_time'], $end, $o['start_time'], $oend)) {
                continue;
            }
            $shared = array_intersect($venues, self::ids($o['venue_ids']));
            if ($shared) {
                // two exams may share a big hall when the seats are enough: checked when seats are given
                $warnings[] = 'Shares ' . implode(', ', array_map(function ($v) use ($names) { return $names[$v] ?? '#' . $v; }, $shared)) . ' with ' . $o['code'] . ' at the same time.';
            }
            if (array_intersect($invig, self::ids($o['invigilator_ids']))) {
                $errors[] = 'An invigilator is also at ' . $o['code'] . ' at the same time.';
            }
            if (($n = $this->shared_students($exam['course_id'], $o['course_id'], $exam['semester_id']))) {
                $errors[] = $n . ' student' . ($n === 1 ? '' : 's') . ' also write ' . $o['code'] . ' at the same time.';
            }
        }
        return array($errors, $warnings);
    }

    public static function ids($csv)
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $csv))));
    }

    public function venue_names()
    {
        $out = array();
        foreach ($this->CI->db->select('id, name')->get('tx_venues')->result_array() as $v) {
            $out[(int) $v['id']] = $v['name'];
        }
        return $out;
    }

    // ------------------------------------------------------------------ attendance and eligibility

    /**
     * Attendance of a course's students this semester: student id => [attended, counted, percent, barred, allowed].
     * percent is null before any lecture is recorded (no one is barred then).
     */
    public function attendance($course_id, $semester_id, ?array $student_ids = null)
    {
        $db = $this->CI->db;
        $min = (float) $this->CI->course_registration->setting('att_min_percent');
        $lectures = array_map('intval', array_column($db->select('id')->where(array('course_id' => (int) $course_id, 'semester_id' => (int) $semester_id))->get('tx_lectures')->result_array(), 'id'));
        if ($student_ids === null) {
            $student_ids = array_map('intval', array_column($this->class_students($course_id, $semester_id), 'id'));
        }
        $marks = array();
        if ($lectures && $student_ids) {
            foreach ($db->select('student_id, status')->where_in('lecture_id', $lectures)->where_in('student_id', $student_ids)->get('tx_lecture_attendance')->result_array() as $m) {
                $marks[(int) $m['student_id']][] = $m['status'];
            }
        }
        $allowed = array();
        if ($student_ids) {
            foreach ($db->select('student_id, reason')->where(array('course_id' => (int) $course_id, 'semester_id' => (int) $semester_id))->where_in('student_id', $student_ids)->get('tx_exam_overrides')->result_array() as $o) {
                $allowed[(int) $o['student_id']] = $o['reason'];
            }
        }
        $out = array();
        foreach ($student_ids as $sid) {
            $m = $marks[$sid] ?? array();
            $attended = count(array_filter($m, function ($s) { return $s === 'present' || $s === 'late'; }));
            $excused = count(array_filter($m, function ($s) { return $s === 'excused'; }));
            $counted = max(0, count($lectures) - $excused); // a lecture with no mark for this student counts as missed
            $pct = $counted ? round(100 * $attended / $counted, 1) : null;
            $out[$sid] = array('attended' => $attended, 'counted' => $counted, 'percent' => $pct,
                'barred' => $min > 0 && $pct !== null && $pct < $min, 'allowed' => $allowed[$sid] ?? null);
        }
        return $out;
    }

    public function may_sit(array $a)
    {
        return !$a['barred'] || $a['allowed'] !== null;
    }

    // ------------------------------------------------------------------ seats

    /** Gives seats in the exam's venues to the students who may sit it. @return string|null an error */
    public function allocate_seats(array $exam)
    {
        $db = $this->CI->db;
        $students = $this->class_students((int) $exam['course_id'], (int) $exam['semester_id']);
        $att = $this->attendance((int) $exam['course_id'], (int) $exam['semester_id'], array_map('intval', array_column($students, 'id')));
        $sitting = array_values(array_filter($students, function ($s) use ($att) { return $this->may_sit($att[(int) $s['id']]); }));
        $venues = self::ids($exam['venue_ids']);
        if (!$venues) {
            return 'Choose the exam\'s venues first.';
        }
        // seats taken in the same venues by other exams at the same time
        $end = date('H:i:s', strtotime($exam['start_time']) + 60 * (int) $exam['duration_min']);
        $used = array();
        foreach ($db->where(array('semester_id' => (int) $exam['semester_id'], 'exam_date' => $exam['exam_date']))->where('id <>', (int) $exam['id'])->get('tx_exams')->result_array() as $o) {
            if (self::overlaps($exam['start_time'], $end, $o['start_time'], date('H:i:s', strtotime($o['start_time']) + 60 * (int) $o['duration_min']))) {
                foreach ($db->select('venue_id, COUNT(*) AS n')->where('exam_id', (int) $o['id'])->group_by('venue_id')->get('tx_exam_seats')->result_array() as $u) {
                    $used[(int) $u['venue_id']] = ($used[(int) $u['venue_id']] ?? 0) + (int) $u['n'];
                }
            }
        }
        $rows = array();
        $i = 0;
        foreach ($db->where_in('id', $venues)->get('tx_venues')->result_array() as $v) {
            $cap = (int) ($v['exam_capacity'] ?: $v['capacity']);
            $first = ($used[(int) $v['id']] ?? 0) + 1;
            for ($seat = $first; $seat <= $cap && $i < count($sitting); $seat++, $i++) {
                $rows[] = array('exam_id' => (int) $exam['id'], 'student_id' => (int) $sitting[$i]['id'], 'venue_id' => (int) $v['id'], 'seat_no' => $seat);
            }
        }
        if ($i < count($sitting)) {
            return 'Not enough seats: ' . count($sitting) . ' students may sit the exam and the venues have ' . $i . ' free exam seats. Add a venue or set its exam capacity.';
        }
        $db->where('exam_id', (int) $exam['id'])->delete('tx_exam_seats');
        if ($rows) {
            $db->insert_batch('tx_exam_seats', $rows);
        }
        $db->where('id', (int) $exam['id'])->update('tx_exams', array('seats_at' => date('Y-m-d H:i:s')));
        return null;
    }

    // ------------------------------------------------------------------ a student's own

    /** A student's courses this semester (registered, not draft), with their lectures and exam. */
    public function student_week($student_id, $semester_id)
    {
        $db = $this->CI->db;
        $courses = $db->select('c.id, c.code, c.title, c.credit_units')->from('tx_registration_courses rc')->join('tx_registrations r', 'r.id = rc.registration_id')
            ->join('tx_courses c', 'c.id = rc.course_id')->where(array('r.student_id' => (int) $student_id, 'r.semester_id' => (int) $semester_id))
            ->where('r.status <>', 'draft')->where('rc.dropped_at IS NULL', null, false)->order_by('c.code')->get()->result_array();
        $ids = array_map('intval', array_column($courses, 'id'));
        $slots = $exams = array();
        if ($ids) {
            $slots = $db->select('t.*, c.code, c.title, v.name AS venue, s.name AS staff_name, s.surname AS staff_surname')->from('tx_timetable t')->join('tx_courses c', 'c.id = t.course_id')
                ->join('tx_venues v', 'v.id = t.venue_id', 'left')->join('staff s', 's.id = t.staff_id', 'left')
                ->where('t.semester_id', (int) $semester_id)->where_in('t.course_id', $ids)->order_by('t.day')->order_by('t.start_time')->get()->result_array();
            $exams = $db->select('e.*, c.code, c.title, es.seat_no, v.name AS seat_venue')->from('tx_exams e')->join('tx_courses c', 'c.id = e.course_id')
                ->join('tx_exam_seats es', 'es.exam_id = e.id AND es.student_id = ' . (int) $student_id, 'left')->join('tx_venues v', 'v.id = es.venue_id', 'left')
                ->where('e.semester_id', (int) $semester_id)->where_in('e.course_id', $ids)->order_by('e.exam_date')->order_by('e.start_time')->get()->result_array();
        }
        $att = array();
        foreach ($ids as $cid) {
            $a = $this->attendance($cid, (int) $semester_id, array((int) $student_id));
            $att[$cid] = $a[(int) $student_id];
        }
        return array('courses' => $courses, 'slots' => $slots, 'exams' => $exams, 'attendance' => $att);
    }
}
