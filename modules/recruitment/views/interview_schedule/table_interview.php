<?php

defined('BASEPATH') or exit('No direct script access allowed');

if (!function_exists('recruitment_user_can_view_module')) {
    $CI = &get_instance();
    $CI->load->helper('recruitment/recruitment');
}

if (!recruitment_user_can_view_module()) {
    $output = [
        'draw'                 => (int) (get_instance()->input->post('draw') ?? 0),
        'iTotalRecords'        => 0,
        'iTotalDisplayRecords' => 0,
        'aaData'               => [],
    ];

    return;
}

$aColumns = [
    'tblrec_interview.id as schedule_id',
    'candidate',
    'interviewer',
    'round',
    'from_time',
    'interview_day',
    'campaign',
    'tblrec_interview.added_date',
    'tblrec_candidate.added_from as recruiter_staff_id',
    'tblrec_interview.added_from as scheduled_by_staff_id',
];
$sIndexColumn = 'id';
$sTable = db_prefix() . 'rec_interview';
$join = [' LEFT JOIN tblrec_candidate ON tblrec_candidate.id = tblrec_interview.candidate'];
$where = [];

if (!function_exists('recruitment_interview_schedule_without_feedback_sql')) {
    $CI = &get_instance();
    $CI->load->helper('recruitment/recruitment');
}

if (empty($where)) {
    $where = [' WHERE 1=1' . recruitment_interview_schedule_without_feedback_sql()];
} else {
    $where[0] .= recruitment_interview_schedule_without_feedback_sql();
}

$CI = &get_instance();
if (!$CI->input->post('order')) {
    $_POST['order'] = [
        ['column' => 0, 'dir' => 'desc'],
    ];
}

$result = data_tables_init($aColumns, $sIndexColumn, $sTable, $join, $where, ['to_time', 'position', 'from_hours', 'to_hours']);

$output = $result['output'];
$rResult = $result['rResult'];

foreach ($rResult as $aRow) {
    $row = [];
    $scheduleId = (int) recruitment_interview_datatable_row_value($aRow, 'tblrec_interview.id as schedule_id');
    if ($scheduleId <= 0) {
        $scheduleId = (int) ($aRow['schedule_id'] ?? $aRow['id'] ?? 0);
    }

    for ($i = 0; $i < count($aColumns); $i++) {
        $column = $aColumns[$i];
        $_data = recruitment_interview_datatable_row_value($aRow, $column);

        if (stripos($column, 'schedule_id') !== false || $column === 'tblrec_interview.id') {
            $_data = '<a href="#" onclick="' . 'edit_interview(' . (int) $aRow['round'] . ',' . (int) $aRow['candidate'] . '); return false;"' . ' ><i class="fa-solid fa-pen-to-square"></i></a>';
        } elseif ($column === 'is_name') {
            $name = '<a href="' . admin_url('recruitment/interview_schedule/' . $scheduleId) . '" onclick="init_recruitment_interview_schedules(' . $scheduleId . '); return false;">' . $aRow['is_name'] . '</a>';

            $name .= '<div class="row-options">';

            $name .= '<a href="' . admin_url('recruitment/interview_schedule/' . $scheduleId) . '" onclick="init_recruitment_interview_schedules(' . $scheduleId . '); return false;">' . _l('view') . '</a>';

            if (has_permission('recruitment', '', 'edit') || is_admin()) {
                $name .= ' | <a href="#" onclick=' . '"' . 'edit_interview_schedule(this,' . $scheduleId . '); return false;' . '"' . ' data-is_name="' . $aRow['is_name'] . '" data-campaign="' . $aRow['campaign'] . '" data-interview_day="' . _d($aRow['interview_day']) . '" data-from_time="' . $aRow['from_time'] . '" data-to_time="' . $aRow['to_time'] . '" data-interviewer="' . $aRow['interviewer'] . '" data-position="' . $aRow['position'] . '" >' . _l('edit') . '</a>';
            }

            if (has_permission('recruitment', '', 'delete') || is_admin()) {
                $name .= ' | <a href="' . admin_url('recruitment/delete_interview_schedule/' . $scheduleId) . '" class="text-danger _delete">' . _l('delete') . '</a>';
            }

            $name .= '</div>';

            $_data = $name;
        } elseif ($column === 'from_time') {
            $from_hours_format = '';
            $to_hours_format = '';

            $from_hours = _dt($aRow['from_hours']);
            $from_hours = explode(' ', $from_hours);

            foreach ($from_hours as $key => $value) {
                if ($key != 0) {
                    $from_hours_format .= $value;
                }
            }

            $to_hours = _dt($aRow['to_hours']);
            $to_hours = explode(' ', $to_hours);
            foreach ($to_hours as $key => $value) {
                if ($key != 0) {
                    $to_hours_format .= $value;
                }
            }

            $_data = $from_hours_format . ' - ' . $to_hours_format;
        } elseif ($column === 'interview_day') {
            $_data = _d($aRow['interview_day']);
        } elseif ($column === 'campaign') {
            $cp = get_rec_campaign_hp($aRow['campaign']);
            if (isset($cp)) {
                $_data = $cp->campaign_code . ' - ' . $cp->campaign_name;
            } else {
                $_data = '';
            }
        } elseif ($column === 'candidate') {
            $_data = '<a href="#" onclick="' . 'edit_interview(' . (int) $aRow['round'] . ',' . (int) $aRow['candidate'] . '); return false;">' . get_candidate_name($aRow['candidate']) . '</a>';
        } elseif ($column === 'interviewer') {
            $inv = explode(',', $aRow['interviewer']);
            $ata = '';
            foreach ($inv as $iv) {
                $ata .= '<a href="' . admin_url('staff/profile/' . $iv) . '">' . staff_profile_image($iv, [
                    'staff-profile-image-small mright5',
                ], 'small', [
                    'data-toggle' => 'tooltip',
                    'data-title' => get_staff_full_name($iv),
                ]) . '</a>';
            }
            $_data = $ata;
        } elseif ($column === 'tblrec_interview.added_date') {
            $_data = _d($_data);
        } elseif ($column === 'round') {
            $_data = 'Round ' . $aRow['round'];
        } elseif (stripos($column, 'recruiter_staff_id') !== false) {
            $_data = get_staff_full_name((int) $_data);
        } elseif (stripos($column, 'scheduled_by_staff_id') !== false) {
            $staffId = (int) $_data;
            $_data = '<a href="' . admin_url('staff/profile/' . $staffId) . '">' . staff_profile_image($staffId, [
                'staff-profile-image-small',
            ]) . '</a>';
            $_data .= ' <a href="' . admin_url('staff/profile/' . $staffId) . '">' . get_staff_full_name($staffId) . '</a>';
        }
        $row[] = $_data;
    }
    $output['aaData'][] = $row;
}