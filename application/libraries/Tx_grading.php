<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Grading scales of a higher institution (tx_grading_scales, tx_grade_bands, tx_class_bands): the score
 * bands with their letter and grade point, which grades pass, the CGPA below which a student is on
 * probation, and the classes of degree. A new institution gets the usual scale for its type (each can be
 * changed): 5-point university (FUNAAB's A 5 … E 1, F 0), 4-point polytechnic (NBTE), NCE, pre-degree (JUPEB).
 */
class Tx_grading
{
    /** type => [name, max point, probation CGPA, bands [min, max, letter, point], classes [min, max, name]] */
    const DEFAULTS = array(
        'university' => array('University 5-point', 5, 1.00,
            array(array(70, 100, 'A', 5), array(60, 69.99, 'B', 4), array(50, 59.99, 'C', 3), array(45, 49.99, 'D', 2), array(40, 44.99, 'E', 1), array(0, 39.99, 'F', 0)),
            array(array(4.50, 5.00, 'First Class'), array(3.50, 4.49, 'Second Class Upper Division'), array(2.40, 3.49, 'Second Class Lower Division'),
                array(1.50, 2.39, 'Third Class'), array(1.00, 1.49, 'Pass'))),
        'polytechnic' => array('Polytechnic 4-point (NBTE)', 4, 2.00,
            array(array(75, 100, 'AA', 4), array(70, 74.99, 'A', 3.5), array(65, 69.99, 'AB', 3.25), array(60, 64.99, 'B', 3), array(55, 59.99, 'BC', 2.75),
                array(50, 54.99, 'C', 2.5), array(45, 49.99, 'CD', 2.25), array(40, 44.99, 'D', 2), array(0, 39.99, 'F', 0)),
            array(array(3.50, 4.00, 'Distinction'), array(3.00, 3.49, 'Upper Credit'), array(2.50, 2.99, 'Lower Credit'), array(2.00, 2.49, 'Pass'))),
        'college_education' => array('NCE 5-point', 5, 1.00,
            array(array(70, 100, 'A', 5), array(60, 69.99, 'B', 4), array(50, 59.99, 'C', 3), array(45, 49.99, 'D', 2), array(40, 44.99, 'E', 1), array(0, 39.99, 'F', 0)),
            array(array(4.50, 5.00, 'Distinction'), array(3.50, 4.49, 'Credit'), array(2.40, 3.49, 'Merit'), array(1.50, 2.39, 'Pass'))),
        'pre_degree' => array('Pre-degree (JUPEB style)', 5, 0.00,
            array(array(70, 100, 'A', 5), array(60, 69.99, 'B', 4), array(50, 59.99, 'C', 3), array(45, 49.99, 'D', 2), array(40, 44.99, 'E', 1), array(0, 39.99, 'F', 0)),
            array()),
        'vocational' => array('Pass / fail', 1, 0.00, array(array(50, 100, 'P', 1), array(0, 49.99, 'F', 0)), array()),
    );

    /** @var CI_Controller */
    private $CI;
    private $cache = array();

    public function __construct()
    {
        $this->CI = &get_instance();
    }

    /** The school's usual scale, created for its type if it has none (inside without_tenant or as the tenant). */
    public function ensure_defaults($school_id, $type)
    {
        $db = $this->CI->db;
        if ($db->where('school_id', (int) $school_id)->count_all_results('tx_grading_scales')) {
            return;
        }
        $key = $type === 'monotechnic' ? 'polytechnic' : $type;
        $d = isset(self::DEFAULTS[$key]) ? self::DEFAULTS[$key] : self::DEFAULTS['university'];
        $now = date('Y-m-d H:i:s');
        $db->insert('tx_grading_scales', array('school_id' => (int) $school_id, 'name' => $d[0], 'max_point' => $d[1], 'probation_cgpa' => $d[2], 'is_default' => 1, 'created_at' => $now));
        $scale = (int) $db->insert_id();
        foreach ($d[3] as $b) {
            $db->insert('tx_grade_bands', array('school_id' => (int) $school_id, 'scale_id' => $scale, 'min_score' => $b[0], 'max_score' => $b[1], 'letter' => $b[2],
                'point' => $b[3], 'passed' => $b[3] > 0 ? 1 : 0, 'created_at' => $now));
        }
        foreach ($d[4] as $c) {
            $db->insert('tx_class_bands', array('school_id' => (int) $school_id, 'scale_id' => $scale, 'min_cgpa' => $c[0], 'max_cgpa' => $c[1], 'name' => $c[2], 'created_at' => $now));
        }
    }

    /** A scale with its bands and classes: the programme's, else the school's default. */
    public function scale_for_programme($programme_id)
    {
        $db = $this->CI->db;
        $id = (int) $db->select('grading_scale_id')->where('id', (int) $programme_id)->get('tx_programmes')->row('grading_scale_id');
        if (!$id) {
            $id = (int) $db->select('id')->order_by('is_default', 'desc')->order_by('id')->limit(1)->get('tx_grading_scales')->row('id');
        }
        return $id ? $this->scale($id) : null;
    }

    public function scale($id)
    {
        $id = (int) $id;
        if (!isset($this->cache[$id])) {
            $db = $this->CI->db;
            $s = $db->where('id', $id)->get('tx_grading_scales')->row_array();
            if ($s) {
                $s['bands'] = $db->where('scale_id', $id)->order_by('min_score', 'desc')->get('tx_grade_bands')->result_array();
                $s['classes'] = $db->where('scale_id', $id)->order_by('min_cgpa', 'desc')->get('tx_class_bands')->result_array();
            }
            $this->cache[$id] = $s ?: null;
        }
        return $this->cache[$id];
    }

    /** The band a total falls in: [letter, point, passed] (F, 0, 0 when none fits). */
    public static function grade(array $scale, $total)
    {
        $total = round((float) $total, 2);
        foreach ($scale['bands'] as $b) {
            if ($total >= (float) $b['min_score'] && $total <= (float) $b['max_score'] + 0.009) {
                return array($b['letter'], (float) $b['point'], (int) $b['passed']);
            }
        }
        return array('F', 0.0, 0);
    }

    /** The class of degree for a CGPA ('' when none fits or the scale has no classes). */
    public static function class_for(array $scale, $cgpa)
    {
        foreach ($scale['classes'] as $c) {
            if ((float) $cgpa >= (float) $c['min_cgpa'] - 0.0001 && (float) $cgpa <= (float) $c['max_cgpa'] + 0.0001) {
                return $c['name'];
            }
        }
        return '';
    }
}
