<?php
/**
 * CLI: purge all recruitment candidates (does not touch tblstaff).
 *
 * Usage (from project root):
 *   php modules/recruitment/scripts/purge_all_candidates_cli.php
 */

define('BASEPATH', true);

$root = dirname(__DIR__, 3);
chdir($root);

$_SERVER['CI_ENV'] = $_SERVER['CI_ENV'] ?? 'development';
$_SERVER['REQUEST_URI'] = '/cli/recruitment/purge';
$_SERVER['HTTP_HOST'] = 'localhost';

require_once $root . '/index.php';

$CI = &get_instance();
$CI->load->model('recruitment/recruitment_model');

$before = (int) $CI->db->count_all(db_prefix() . 'rec_candidate');
$interviews_before = (int) $CI->db->count_all(db_prefix() . 'rec_interview');

$summary = $CI->recruitment_model->purge_all_recruitment_candidates(true);

$after = (int) $CI->db->count_all(db_prefix() . 'rec_candidate');
$interviews_after = (int) $CI->db->count_all(db_prefix() . 'rec_interview');

echo "Candidates before: {$before}, after: {$after}\n";
echo "Interviews before: {$interviews_before}, after: {$interviews_after}\n";
echo "Staff before/after: {$summary['staff_before']} / {$summary['staff_after']}\n";
echo json_encode($summary, JSON_PRETTY_PRINT) . "\n";