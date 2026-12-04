<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Higher institutions: transcript requests from the student portal.
 *
 *   tx_transcript_requests   a student copy or an official transcript to an institution: recipient, address, email,
 *                            delivery (pickup, courier, email), copies, fee and its payment reference, status
 *                            (awaiting payment → submitted → processing → ready → sent / collected, or rejected),
 *                            the transcript issued for it, the registry's note
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Tertiary_transcript_requests extends CI_Migration
{
    public function up()
    {
        if (!$this->db->table_exists('tx_transcript_requests')) {
            $this->db->query("CREATE TABLE `tx_transcript_requests` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `student_id` int NOT NULL,
                `kind` varchar(12) NOT NULL DEFAULT 'official', `recipient` varchar(150) DEFAULT NULL, `address` varchar(255) DEFAULT NULL, `email` varchar(120) DEFAULT NULL,
                `delivery` varchar(10) NOT NULL DEFAULT 'pickup', `purpose` varchar(150) DEFAULT NULL, `copies` int NOT NULL DEFAULT 1, `fee` decimal(12,2) NOT NULL DEFAULT 0,
                `payment_ref` varchar(60) DEFAULT NULL, `paid_at` datetime DEFAULT NULL, `status` varchar(16) NOT NULL DEFAULT 'submitted', `transcript_id` int DEFAULT NULL,
                `note` varchar(255) DEFAULT NULL, `staff_id` int DEFAULT NULL, `created_at` datetime DEFAULT NULL, `updated_at` datetime DEFAULT NULL, PRIMARY KEY (`id`),
                KEY `school_status` (`school_id`, `status`), KEY `school_student` (`school_id`, `student_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); // tenancy-lint: ok schema change
        }
    }

    public function down()
    {
        if ($this->db->table_exists('tx_transcript_requests')) {
            $this->db->query('DROP TABLE `tx_transcript_requests`'); // tenancy-lint: ok schema change
        }
    }
}
