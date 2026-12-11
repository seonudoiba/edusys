<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Placeholder for migration number 345.
 *
 * CodeIgniter's migration runner requires contiguous numbers. Phase 2 jumped
 * from 340 to 350, leaving 341-349 empty. This no-op keeps the sequence
 * contiguous without changing any schema or data.
 */
class Migration_Gap_noop_345 extends CI_Migration
{
    public function up()   { /* no schema change */ }
    public function down() { /* nothing to reverse */ }
}
