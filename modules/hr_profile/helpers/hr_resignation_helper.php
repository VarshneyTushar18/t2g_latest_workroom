<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Extend quitting-work table for employee self-service + notice choices.
 */
function hr_resignation_ensure_schema()
{
    $CI = &get_instance();
    $table = db_prefix() . 'hr_list_staff_quitting_work';
    if (!$CI->db->table_exists($table)) {
        return;
    }

    $cols = [
        'resignation_source' => "VARCHAR(20) NULL DEFAULT 'hr'",
        'resignation_reason' => 'TEXT NULL',
        'notice_type' => "VARCHAR(30) NULL DEFAULT 'pending'",
        'custom_notice_days' => 'INT(11) NULL',
        'decision_token' => 'VARCHAR(64) NULL',
        'decided_by' => 'INT(11) NULL',
        'decided_at' => 'DATETIME NULL',
    ];

    foreach ($cols as $col => $def) {
        if (!$CI->db->field_exists($col, $table)) {
            $CI->db->query('ALTER TABLE `' . $table . '` ADD `' . $col . '` ' . $def);
        }
    }
}

function hr_resignation_full_notice_days()
{
    $days = (int) get_option('hr_resignation_full_notice_days');
    return $days > 0 ? $days : 30;
}

function hr_resignation_decision_token($resignation_id, $choice)
{
    $key = get_option('encryption_key');
    if (!$key) {
        $key = (string) (defined('APP_ENC_KEY') ? APP_ENC_KEY : 'resignation');
    }

    return hash_hmac('sha256', (int) $resignation_id . '|' . $choice, $key);
}

function hr_resignation_progress_percent($staffid)
{
    $CI = &get_instance();
    $staffid = (int) $staffid;
    $total = (int) $CI->db->where('staffid', $staffid)->count_all_results(db_prefix() . 'hr_procedure_retire_of_staff');
    $done = (int) $CI->db->where('staffid', $staffid)->where('status', 1)->count_all_results(db_prefix() . 'hr_procedure_retire_of_staff');

    if ($total === 0 && $done === 0) {
        return 0.0;
    }
    if ($total === 0) {
        return 100.0;
    }

    return round(($done * 100) / $total, 2);
}

function hr_resignation_staff_departments_label($staffid)
{
    $CI = &get_instance();
    $CI->load->model('departments_model');
    $names = [];
    foreach ($CI->departments_model->get_staff_departments($staffid) as $d) {
        $names[] = $d['name'];
    }

    return implode(', ', $names);
}

function hr_resignation_hr_recipient_emails()
{
    $emails = [];
    if (function_exists('in_the_department')) {
        $CI = &get_instance();
        $rows = $CI->db->select('s.email')
            ->from(db_prefix() . 'staff as s')
            ->join(db_prefix() . 'staff_departments as sd', 'sd.staffid = s.staffid')
            ->join(db_prefix() . 'departments as d', 'd.departmentid = sd.departmentid')
            ->where('s.active', 1)
            ->group_start()
            ->where('d.name', 'HR')
            ->or_like('d.name', 'HR', 'after')
            ->group_end()
            ->get()
            ->result_array();
        foreach ($rows as $row) {
            if (!empty($row['email'])) {
                $emails[] = $row['email'];
            }
        }
    }

    if (empty($emails) && function_exists('is_HR')) {
        $CI = &get_instance();
        $admins = $CI->db->select('email')->where('active', 1)->where('admin', 1)->get(db_prefix() . 'staff')->result_array();
        foreach ($admins as $row) {
            if (!empty($row['email'])) {
                $emails[] = $row['email'];
            }
        }
    }

    return array_unique(array_filter($emails));
}

function hr_resignation_send_decision_email($resignation_row, $recipients, $label)
{
    if (empty($recipients)) {
        return false;
    }

    $CI = &get_instance();
    $CI->load->library('email');

  $choices = [
        'immediate' => 'Immediate release',
        'custom' => 'Custom notice period',
        'full' => 'Full notice period (' . hr_resignation_full_notice_days() . ' days)',
    ];

    $links = '';
    foreach ($choices as $choice => $title) {
        $token = hr_resignation_decision_token($resignation_row->id, $choice);
        $url = admin_url('hr_profile/resignation_notice_decision/' . (int) $resignation_row->id . '/' . $choice . '?token=' . $token);
        $links .= '<p><a href="' . htmlspecialchars($url) . '" style="display:inline-block;padding:10px 16px;background:#141e46;color:#fff;text-decoration:none;border-radius:4px;margin:4px 0;">' . htmlspecialchars($title) . '</a></p>';
    }

    $customUrl = admin_url('hr_profile/resignation_notice_decision/' . (int) $resignation_row->id . '/custom_form?token=' . hr_resignation_decision_token($resignation_row->id, 'custom'));

    $message = '<p>Hello,</p>';
    $message .= '<p><strong>' . htmlspecialchars($resignation_row->staff_name) . '</strong> has applied for resignation via the employee portal.</p>';
    $message .= '<p><strong>Reason:</strong> ' . nl2br(htmlspecialchars((string) $resignation_row->resignation_reason)) . '</p>';
    $message .= '<p>Please select how the notice period should be handled (' . htmlspecialchars($label) . '):</p>';
    $message .= $links;
    $message .= '<p>For a specific number of days, use <strong>Custom notice period</strong> or <a href="' . htmlspecialchars($customUrl) . '">set custom days here</a>.</p>';

    $CI->email->set_mailtype('html');
    $from = get_option('smtp_email') ?: 'noreply@tech2globe.com';
    $CI->email->from($from, get_option('companyname'));
    $CI->email->to($recipients);
    $CI->email->subject('Resignation request – ' . $resignation_row->staff_name);
    $CI->email->message($message);

    if (defined('APP_DISABLE_EMAIL') && APP_DISABLE_EMAIL) {
        log_message('error', 'Resignation decision email not sent (APP_DISABLE_EMAIL).');

        return false;
    }

    return (bool) $CI->email->send();
}

/**
 * @return array{success:bool,message:string,id?:int}
 */
function hr_resignation_submit_employee_request($staffid, $reason)
{
    $CI = &get_instance();
    hr_resignation_ensure_schema();
    $staffid = (int) $staffid;
    $reason = trim((string) $reason);

    if ($staffid <= 0 || $reason === '') {
        return ['success' => false, 'message' => 'Please enter a reason for resignation.'];
    }

    $CI->load->model('staff_model');
    if ($CI->staff_model->staff_has_submitted_resignation($staffid)) {
        return ['success' => false, 'message' => 'You already have a resignation request in progress.'];
    }

    $staff = $CI->staff_model->get($staffid);
    if (!$staff) {
        return ['success' => false, 'message' => 'Staff record not found.'];
    }

    $departments = hr_resignation_staff_departments_label($staffid);
    $role = '';
    if (!empty($staff->role)) {
        $roleRow = $CI->db->where('roleid', (int) $staff->role)->get(db_prefix() . 'roles')->row();
        $role = $roleRow ? $roleRow->name : '';
    }

    $insert = [
        'staffid' => $staffid,
        'staff_name' => get_staff_full_name($staffid),
        'department_name' => $departments,
        'role_name' => $role,
        'email' => $staff->email,
        'dateoff' => date('Y-m-d H:i:s'),
        'approval' => null,
        'resignation_source' => 'employee',
        'resignation_reason' => $reason,
        'notice_type' => 'pending',
        'decision_token' => bin2hex(random_bytes(16)),
    ];

    $CI->db->insert(db_prefix() . 'hr_list_staff_quitting_work', $insert);
    $resignation_id = (int) $CI->db->insert_id();
    if ($resignation_id <= 0) {
        return ['success' => false, 'message' => 'Could not save resignation request.'];
    }

    $CI->load->model('hr_profile/hr_profile_model');
    $CI->hr_profile_model->bootstrap_resignation_checklist_for_staff($staffid);

    $row = $CI->db->where('id', $resignation_id)->get(db_prefix() . 'hr_list_staff_quitting_work')->row();

    $manager = timesheets_get_reporting_manager_info($staffid);
    $sentAny = false;
    if (!empty($manager['email'])) {
        $sentAny = hr_resignation_send_decision_email($row, [$manager['email']], 'Reporting manager') || $sentAny;
    }
    $hrEmails = hr_resignation_hr_recipient_emails();
    if (!empty($hrEmails)) {
        $sentAny = hr_resignation_send_decision_email($row, $hrEmails, 'HR') || $sentAny;
    }

    $msg = 'Your resignation request has been submitted.';
    if (!$sentAny && defined('APP_DISABLE_EMAIL') && APP_DISABLE_EMAIL) {
        $msg .= ' Email alerts are disabled on this server; HR and your manager will be notified in the system.';
    }

    return ['success' => true, 'message' => $msg, 'id' => $resignation_id];
}

function hr_resignation_compute_last_day($choice, $custom_days = null)
{
    if ($choice === 'immediate') {
        return date('Y-m-d 17:00:00');
    }
    if ($choice === 'full') {
        $days = hr_resignation_full_notice_days();

        return date('Y-m-d 17:00:00', strtotime('+' . $days . ' days'));
    }
    if ($choice === 'custom') {
        $days = max(0, (int) $custom_days);

        return date('Y-m-d 17:00:00', strtotime('+' . $days . ' days'));
    }

    return date('Y-m-d 17:00:00', strtotime('+' . hr_resignation_full_notice_days() . ' days'));
}

/**
 * @return array{success:bool,message:string}
 */
function hr_resignation_apply_notice_decision($resignation_id, $choice, $token, $custom_days = null)
{
    $CI = &get_instance();
    hr_resignation_ensure_schema();
    $resignation_id = (int) $resignation_id;
    $choice = strtolower(trim((string) $choice));
    $allowed = ['immediate', 'custom', 'full'];
    if (!in_array($choice, $allowed, true)) {
        return ['success' => false, 'message' => 'Invalid notice option.'];
    }

    if (!hash_equals(hr_resignation_decision_token($resignation_id, $choice), (string) $token)) {
        return ['success' => false, 'message' => 'Invalid or expired link.'];
    }

    $row = $CI->db->where('id', $resignation_id)->get(db_prefix() . 'hr_list_staff_quitting_work')->row();
    if (!$row) {
        return ['success' => false, 'message' => 'Resignation request not found.'];
    }

    if (!empty($row->notice_type) && $row->notice_type !== 'pending') {
        return ['success' => false, 'message' => 'This resignation has already been processed.'];
    }

    if ($choice === 'custom' && ($custom_days === null || (int) $custom_days < 0)) {
        return ['success' => false, 'message' => 'Please provide valid notice days.'];
    }

    $lastDay = hr_resignation_compute_last_day($choice, $custom_days);

    $CI->db->where('id', $resignation_id);
    $CI->db->update(db_prefix() . 'hr_list_staff_quitting_work', [
        'notice_type' => $choice,
        'custom_notice_days' => $choice === 'custom' ? (int) $custom_days : null,
        'dateoff' => $lastDay,
        'decided_by' => get_staff_user_id(),
        'decided_at' => date('Y-m-d H:i:s'),
    ]);

    $CI->load->model('staff_model');
    $CI->staff_model->zero_leave_balance_on_resignation((int) $row->staffid);

    $employee = $CI->staff_model->get((int) $row->staffid);
    if ($employee && !empty($employee->email)) {
        $CI->load->library('email');
        $CI->email->set_mailtype('html');
        $from = get_option('smtp_email') ?: 'noreply@tech2globe.com';
        $CI->email->from($from, get_option('companyname'));
        $CI->email->to($employee->email);
        $CI->email->subject('Resignation notice confirmed');
        $CI->email->message('<p>Hello ' . htmlspecialchars($employee->firstname) . ',</p><p>Your resignation notice has been set. Last working day: <strong>' . htmlspecialchars(_dt($lastDay)) . '</strong> (' . htmlspecialchars($choice) . ').</p>');
        if (!defined('APP_DISABLE_EMAIL') || !APP_DISABLE_EMAIL) {
            $CI->email->send();
        }
    }

    return ['success' => true, 'message' => 'Notice period recorded. Last working day: ' . _dt($lastDay)];
}

/**
 * Create a new active staff record from a former employee (new employee ID).
 *
 * @return array{success:bool,message:string,new_staffid?:int}
 */
function hr_resignation_rejoin_staff($old_staffid)
{
    $CI = &get_instance();
    $CI->load->model('hr_profile/hr_profile_model');
    $CI->load->model('staff_model');

    $old_staffid = (int) $old_staffid;
    $old = $CI->staff_model->get($old_staffid);
    if (!$old) {
        return ['success' => false, 'message' => 'Employee not found.'];
    }

    $archiveEmail = 'former.' . $old_staffid . '.' . preg_replace('/[^a-zA-Z0-9@._+-]/', '', $old->email);
    $CI->db->where('staffid', $old_staffid)->update(db_prefix() . 'staff', [
        'email' => $archiveEmail,
        'active' => 0,
        'status_work' => 'inactivity',
    ]);

    $newIdent = $CI->hr_profile_model->create_code('staff_code');
    $passwordPlain = substr(bin2hex(random_bytes(8)), 0, 10);

    $data = [
        'firstname' => $old->firstname,
        'lastname' => $old->lastname,
        'email' => $old->email,
        'phonenumber' => $old->phonenumber,
        'staff_identifi' => $newIdent,
        'password' => $passwordPlain,
        'send_welcome_email' => 'on',
        'role_v' => $old->role,
        'team_manage' => $old->team_manage,
        'sex' => $old->sex,
        'birthday' => $old->birthday,
        'doj' => date('Y-m-d'),
        'personal_email' => $old->personal_email,
        'hourly_rate' => $old->hourly_rate,
        'default_language' => $old->default_language,
    ];

    $CI->db->where('staffid', $old_staffid);
    $depts = $CI->db->get(db_prefix() . 'staff_departments')->result_array();
    if ($depts) {
        $data['departments'] = array_column($depts, 'departmentid');
    }

    $info = $CI->db->where('staffid', $old_staffid)->get(db_prefix() . 'staff_info')->row();
    if ($info && isset($info->employment_category)) {
        $data['employment_category'] = $info->employment_category;
    }

    $newId = $CI->hr_profile_model->add_staff($data);
    if (!$newId) {
        return ['success' => false, 'message' => 'Could not create rejoined employee. Check that email and phone are unique.'];
    }

    return [
        'success' => true,
        'message' => 'Rejoined successfully. New employee ID: ' . $newIdent . '. Temporary password was set; use Reset Password if needed.',
        'new_staffid' => (int) $newId,
    ];
}