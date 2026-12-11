<?php
defined('BASEPATH') or exit('No direct script access allowed');


/**
 * Check whether column exists in a table
 * Custom function because Codeigniter is caching the tables and this is causing issues in migrations
 * @param  string $column column name to check
 * @param  string $table table name to check
 * @return boolean
 */
function handle_rec_proposal_file($id)
{

    if (isset($_FILES['file']['name']) && $_FILES['file']['name'] != '') {

        hooks()->do_action('before_upload_contract_attachment', $id);
        $path = RECRUITMENT_MODULE_UPLOAD_FOLDER . '/proposal/' . $id . '/';
        // Get the temp file path
        $tmpFilePath = $_FILES['file']['tmp_name'];
        // Make sure we have a filepath
        if (!empty($tmpFilePath) && $tmpFilePath != '') {
            _maybe_create_upload_path($path);
            $filename = unique_filename($path, $_FILES['file']['name']);
            $newFilePath = $path . $filename;
            // Upload the file into the company uploads dir
            if (move_uploaded_file($tmpFilePath, $newFilePath)) {
                $CI = &get_instance();
                $attachment = [];
                $attachment[] = [
                    'file_name' => $filename,
                    'filetype' => $_FILES['file']['type'],
                ];
                $CI->misc_model->add_attachment_to_database($id, 'rec_proposal', $attachment);

                return true;
            }
        }
    }

    return false;
}

/**
 * reformat currency rec
 * @param  string $value
 * @return string
 */
function reformat_currency_rec($value)
{
    return str_replace(',', '', $value);
}

/**
 * get rec dpm name
 * @param  int $id
 * @return string
 */
function get_rec_dpm_name($id)
{
    $CI = &get_instance();
    if ($id != 0) {
        $CI->db->where('departmentid', $id);
        $dpm = $CI->db->get(db_prefix() . 'departments')->row();
        if ($dpm->name) {
            return $dpm->name;
        } else {
            return '';
        }

    } else {
        return '';
    }
}

/**
 * get rec position name
 * @param  int $id
 * @return string
 */
function get_rec_position_name($id)
{
    $CI = &get_instance();
    if ($id != 0) {
        $CI->db->where('position_id', $id);
        $dpm = $CI->db->get(db_prefix() . 'rec_job_position')->row();
        if ($dpm->position_name) {
            return $dpm->position_name;
        } else {
            return '';
        }

    } else {
        return '';
    }
}

/**
 * handle rec campaign file
 * @param  int $id 
 * @return bool
 */
function handle_rec_campaign_file($id)
{
    if (isset($_FILES['file']['name']) && $_FILES['file']['name'] != '') {

        hooks()->do_action('before_upload_contract_attachment', $id);
        $path = RECRUITMENT_MODULE_UPLOAD_FOLDER . '/campaign/' . $id . '/';
        // Get the temp file path
        $tmpFilePath = $_FILES['file']['tmp_name'];
        // Make sure we have a filepath
        if (!empty($tmpFilePath) && $tmpFilePath != '') {
            _maybe_create_upload_path($path);
            $filename = unique_filename($path, $_FILES['file']['name']);
            $newFilePath = $path . $filename;
            // Upload the file into the company uploads dir
            if (move_uploaded_file($tmpFilePath, $newFilePath)) {
                $CI = &get_instance();
                $attachment = [];
                $attachment[] = [
                    'file_name' => $filename,
                    'filetype' => $_FILES['file']['type'],
                ];
                $CI->misc_model->add_attachment_to_database($id, 'rec_campaign', $attachment);

                return true;
            }
        }
    }

    return false;
}

/**
 * handle rec candidate file
 * @param  int $id
 * @return bool
 */
function handle_rec_candidate_file($id)
{
    if (isset($_FILES['file']['name']) && $_FILES['file']['name'] != '') {

        hooks()->do_action('before_upload_contract_attachment', $id);
        $path = RECRUITMENT_MODULE_UPLOAD_FOLDER . '/candidate/files/' . $id . '/';
        // Get the temp file path
        $tmpFilePath = $_FILES['file']['tmp_name'];
        // Make sure we have a filepath
        if (!empty($tmpFilePath) && $tmpFilePath != '') {
            _maybe_create_upload_path($path);
            $filename = unique_filename($path, $_FILES['file']['name']);
            $newFilePath = $path . $filename;
            // Upload the file into the company uploads dir
            if (move_uploaded_file($tmpFilePath, $newFilePath)) {
                $CI = &get_instance();
                $attachment = [];
                $attachment[] = [
                    'file_name' => $filename,
                    'filetype' => $_FILES['file']['type'],
                ];
                $CI->misc_model->add_attachment_to_database($id, 'rec_cadidate_file', $attachment);

                return true;
            }
        }
    }
    return false;
}

/**
 * handle rec candidate avar file
 * @param  int $id
 * @return bool   
 */
function handle_rec_candidate_avar_file($id)
{

    if (isset($_FILES['cd_avar']['name']) && $_FILES['cd_avar']['name'] != '') {

        hooks()->do_action('before_upload_contract_attachment', $id);
        $path = RECRUITMENT_MODULE_UPLOAD_FOLDER . '/candidate/avartar/' . $id . '/';
        // Get the temp file path
        $tmpFilePath = $_FILES['cd_avar']['tmp_name'];
        // Make sure we have a filepath
        if (!empty($tmpFilePath) && $tmpFilePath != '') {
            _maybe_create_upload_path($path);
            $filename = unique_filename($path, $_FILES['cd_avar']['name']);
            $newFilePath = $path . $filename;
            // Upload the file into the company uploads dir
            if (move_uploaded_file($tmpFilePath, $newFilePath)) {
                $CI = &get_instance();
                $attachment = [];
                $attachment[] = [
                    'file_name' => $filename,
                    'filetype' => $_FILES['cd_avar']['type'],
                ];
                $CI->misc_model->add_attachment_to_database($id, 'rec_cadidate_avar', $attachment);

                return true;
            }
        }
    }

    return false;
}

/**
 * get rec campaign hp
 * @param  string $id
 * @return string
 */
function get_rec_campaign_hp($id = '')
{
    $CI = &get_instance();
    if ($id != '') {
        $CI->db->where('cp_id', $id);
        return $CI->db->get(db_prefix() . 'rec_campaign')->row();
    } elseif ($id == '') {
        return $CI->db->get(db_prefix() . 'rec_campaign')->result_array();
    }
}

/**
 * get status candidate
 * @param  int $status
 * @return string
 */
function get_status_candidate($status)
{
    $result = '';
    if ($status == 1) {
        $result = '<span class="label label inline-block project-status-' . $status . ' application-style"> ' . _l('application') . ' </span>';
    } elseif ($status == 2) {
        $result = '<span class="label label inline-block project-status-' . $status . ' potential-style"> ' . _l('potential') . ' </span>';
    } elseif ($status == 3) {
        $result = '<span class="label label inline-block project-status-' . $status . ' interview-style"> ' . _l('interview') . ' </span>';
    } elseif ($status == 4) {
        $result = '<span class="label label inline-block project-status-' . $status . ' won_interview-style"> ' . _l('won_interview') . ' </span>';
    } elseif ($status == 5) {
        $result = '<span class="label label inline-block project-status-' . $status . ' send_offer-style"> ' . _l('send_offer') . ' </span>';
    } elseif ($status == 6) {
        $result = '<span class="label label inline-block project-status-' . $status . ' elect-style"> ' . _l('elect') . ' </span>';
    } elseif ($status == 7) {
        $result = '<span class="label label inline-block project-status-' . $status . ' non_elect-style"> ' . _l('non_elect') . ' </span>';
    } elseif ($status == 8) {
        $result = '<span class="label label inline-block project-status-' . $status . ' unanswer-style"> ' . _l('unanswer') . ' </span>';
    } elseif ($status == 9) {
        $result = '<span class="label label inline-block project-status-' . $status . ' transferred-style"> ' . _l('transferred') . ' </span>';
    } elseif ($status == 10) {
        $result = '<span class="label label inline-block project-status-' . $status . ' freedom-style"> ' . _l('freedom') . ' </span>';
    }

    return $result;
}

/**
 * candidate profile image
 * @param  int $id     
 * @param  array  $classes
 * @param  string $type   
 * @param  array  $img_attrs
 * @return string
 */
function candidate_profile_image($id, $classes = ['staff-profile-image'], $type = 'small', $img_attrs = [])
{
    $CI = &get_instance();
    $url = base_url('assets/images/user-placeholder.jpg');
    $_attributes = '';
    foreach ($img_attrs as $key => $val) {
        $_attributes .= $key . '=' . '"' . html_escape($val) . '" ';
    }

    $blankImageFormatted = '<img src="' . $url . '" ' . $_attributes . ' class="' . implode(' ', $classes) . '" />';

    $CI->db->where('rel_id', $id);
    $CI->db->where('rel_type', 'rec_cadidate_avar');
    $result = $CI->db->get(db_prefix() . 'files')->row();

    if (!$result) {
        return $blankImageFormatted;
    }

    if ($result && $result->file_name !== null) {
        $profileImagePath = RECRUITMENT_PATH . 'candidate/avartar/' . $id . '/' . $result->file_name;
        if (file_exists($profileImagePath)) {
            $profile_image = '<img ' . $_attributes . ' src="' . site_url($profileImagePath) . '" class="' . implode(' ', $classes) . '" />';
        } else {
            return $blankImageFormatted;
        }
    } else {
        $profile_image = '<img src="' . $url . '" ' . $_attributes . ' class="' . implode(' ', $classes) . '" />';
    }

    return $profile_image;
}

/**
 * get candidate name
 * @param  int $id
 * @return string
 */
function get_candidate_name($id)
{
    $CI = &get_instance();
    $CI->db->where('id', $id);
    $candidate = $CI->db->get(db_prefix() . 'rec_candidate')->row();
    if ($candidate && $candidate->candidate_name != '') {
        return $candidate->candidate_name . ' ' . $candidate->last_name;
    } else {
        return '';
    }
}

function get_candidate_email($id)
{
    $CI = &get_instance();
    $CI->db->where('id', $id);
    $candidate = $CI->db->get(db_prefix() . 'rec_candidate')->row();
    if ($candidate && $candidate->email != '') {
        return $candidate->email;
    } else {
        return '';
    }
}

/**
 * get candidate interview
 * @param  int $id
 * @return 
 */
function get_candidate_interview($id)
{
    $CI = &get_instance();
    $CI->db->where('interview', $id);
    $data_rs = array();
    $cdinterview = $CI->db->get(db_prefix() . 'cd_interview')->result_array();

    foreach ($cdinterview as $cd) {
        $data_rs[] = $cd['candidate'];
    }

    return $data_rs;
}

/**
 * count criteria
 * @param  int $id
 * @return int
 */
function count_criteria($id)
{
    $CI = &get_instance();
    $CI->db->where('evaluation_form', $id);
    $list = $CI->db->get(db_prefix() . 'rec_list_criteria')->result_array();

    return count($list);
}

/**
 * get criteria name
 * @param  int $id
 * @return string
 */
function get_criteria_name($id)
{
    $CI = &get_instance();
    $CI->db->where('criteria_id', $id);
    $CI->db->select('criteria_title');
    $list = $CI->db->get(db_prefix() . 'rec_criteria')->row();
    if ($list->criteria_title) {
        return $list->criteria_title;
    } else {
        return '';
    }

}

/**
 * handle rec set transfer record
 * @param  int $id
 * @return bool
 */
function handle_rec_set_transfer_record($id)
{

    if (isset($_FILES['attachment']['name']) && $_FILES['attachment']['name'] != '') {
        hooks()->do_action('before_upload_contract_attachment', $id);
        $path = RECRUITMENT_MODULE_UPLOAD_FOLDER . '/set_transfer/' . $id . '/';
        // Get the temp file path
        $tmpFilePath = $_FILES['attachment']['tmp_name'];
        // Make sure we have a filepath
        if (!empty($tmpFilePath) && $tmpFilePath != '') {
            _maybe_create_upload_path($path);
            $filename = unique_filename($path, $_FILES['attachment']['name']);
            $newFilePath = $path . $filename;
            // Upload the file into the company uploads dir
            if (move_uploaded_file($tmpFilePath, $newFilePath)) {
                $CI = &get_instance();
                $attachment = [];
                $attachment[] = [
                    'file_name' => $filename,
                    'filetype' => $_FILES['attachment']['type'],
                ];
                $CI->misc_model->add_attachment_to_database($id, 'rec_set_transfer', $attachment);

                return true;
            }
        }
    }

    return false;
}

/**
 * Gets the staff email by identifier.
 *
 * @param      int   $id     The identifier
 *
 * @return     String  The staff email by identifier.
 */
function get_staff_email_by_id_rec($id)
{
    $CI = &get_instance();
    $CI->db->where('staffid', $id);
    $staff = $CI->db->select('email')->from(db_prefix() . 'staff')->get()->row();

    return ($staff ? $staff->email : '');
}


/**
 * [handle rec candidate file form description]
 * @param  [type] $id [description]
 * @return [type]     [description]
 */
function handle_rec_candidate_file_form($id)
{
    if (isset($_FILES['file-input']['name']) && $_FILES['file-input']['name'] != '') {

        hooks()->do_action('before_upload_contract_attachment', $id);
        $path = RECRUITMENT_MODULE_UPLOAD_FOLDER . '/candidate/files/' . $id . '/';
        // Get the temp file path
        $tmpFilePath = $_FILES['file-input']['tmp_name'];
        // Make sure we have a filepath
        if (!empty($tmpFilePath) && $tmpFilePath != '') {
            _maybe_create_upload_path($path);
            $filename = unique_filename($path, $_FILES['file-input']['name']);
            $newFilePath = $path . $filename;
            // Upload the file into the company uploads dir
            if (move_uploaded_file($tmpFilePath, $newFilePath)) {
                $CI = &get_instance();
                $attachment = [];
                $attachment[] = [
                    'file_name' => $filename,
                    'filetype' => $_FILES['file-input']['type'],
                ];
                $CI->misc_model->add_attachment_to_database($id, 'rec_cadidate_file', $attachment);

                return true;
            }
        }
    }
    return false;
}

/**
 * Format html task assignees
 * This function is used to save up on query
 * @param  string $ids   string coma separated assignee staff id
 * @param  string $names compa separated in the same order like assignee ids
 * @return string
 */
function format_members_by_ids_and_names_recruitment($ids, $names, $hidden_export_table = true, $image_class = 'staff-profile-image-small')
{
    $outputAssignees = '';
    $exportAssignees = '';

    $assignees = explode(',', $names);
    $assigneeIds = explode(',', $ids);
    foreach ($assignees as $key => $assigned) {
        $assignee_id = $assigneeIds[$key];
        $assignee_id = trim($assignee_id);
        if ($assigned != '') {
            $outputAssignees .= '<a href="' . admin_url('profile/' . $assignee_id) . '">' .
                staff_profile_image($assignee_id, [
                    $image_class . ' mright5',
                ], 'small', [
                    'data-toggle' => 'tooltip',
                    'data-title' => $assigned,
                ]) . '</a>';
            $exportAssignees .= $assigned . ', ';
        }
    }

    if ($exportAssignees != '') {
        $outputAssignees .= '<span class="hide">' . mb_substr($exportAssignees, 0, -2) . '</span>';
    }

    return $outputAssignees;
}

/**
 * get_kan ban status candidate color
 * @param  integer  $status 
 * @param  boolean $name   
 * @return string         
 */
function get_kan_ban_status_candidate_color($status, $name = false)
{
    $result = '';
    if ($name == false) {
        if ($status == 1) {
            $result = 'application-style';
        } elseif ($status == 2) {
            $result = 'potential-style';
        } elseif ($status == 3) {
            $result = 'interview-style';
        } elseif ($status == 4) {
            $result = 'won_interview-style';
        } elseif ($status == 5) {
            $result = 'send_offer-style';
        } elseif ($status == 6) {
            $result = 'elect-style';
        } elseif ($status == 7) {
            $result = 'non_elect-style';
        } elseif ($status == 8) {
            $result = 'unanswer-style';
        } elseif ($status == 9) {
            $result = 'transferred-style';
        } elseif ($status == 10) {
            $result = 'freedom-style';
        }
    } else {
        if ($status == 1) {
            $result = _l('application');
        } elseif ($status == 2) {
            $result = _l('potential');
        } elseif ($status == 3) {
            $result = _l('interview');
        } elseif ($status == 4) {
            $result = _l('won_interview');
        } elseif ($status == 5) {
            $result = _l('send_offer');
        } elseif ($status == 6) {
            $result = _l('elect');
        } elseif ($status == 7) {
            $result = _l('non_elect');
        } elseif ($status == 8) {
            $result = _l('unanswer');
        } elseif ($status == 9) {
            $result = _l('transferred');
        } elseif ($status == 10) {
            $result = _l('freedom');
        }
    }

    return $result;
}

/**
 * Used for customer forms eq. leads form, builded from the form builder plugin
 * @param  object $field field from database
 * @return mixed
 */
function render_form_builder_field_recruitment($field)
{

    $type = $field->type;
    $classNameCol = 'col-md-12';
    if (isset($field->className)) {
        if (strpos($field->className, 'form-col') !== false) {
            $classNames = explode(' ', $field->className);
            if (is_array($classNames)) {
                $classNameColArray = array_filter($classNames, function ($class) {
                    return startsWith($class, 'form-col');
                });

                $classNameCol = implode(' ', $classNameColArray);
                $classNameCol = trim($classNameCol);

                $classNameCol = str_replace('form-col-xs', 'col-xs', $classNameCol);
                $classNameCol = str_replace('form-col-sm', 'col-sm', $classNameCol);
                $classNameCol = str_replace('form-col-md', 'col-md', $classNameCol);
                $classNameCol = str_replace('form-col-lg', 'col-lg', $classNameCol);

                // Default col-md-X
                $classNameCol = str_replace('form-col', 'col-md', $classNameCol);
            }
        }
    }

    echo '<div class="' . $classNameCol . '">';
    if ($type == 'header' || $type == 'paragraph') {
        echo '<' . $field->subtype . ' class="' . (isset($field->className) ? $field->className : '') . '">' . check_for_links(nl2br($field->label)) . '</' . $field->subtype . '>';
    } else {
        echo '<div class="form-group" data-type="' . $type . '" data-name="' . $field->name . '" data-required="' . (isset($field->required) ? true : 'false') . '">';
        echo '<label class="control-label" for="' . $field->name . '">' . (isset($field->required) ? ' <span class="text-danger">* </span> ' : '') . $field->label . '' . (isset($field->description) ? ' <i class="fa fa-question-circle" data-toggle="tooltip" data-title="' . $field->description . '" data-placement="' . (is_rtl(true) ? 'left' : 'right') . '"></i>' : '') . '</label>';
        if (isset($field->subtype) && $field->subtype == 'color') {
            echo '<div class="input-group colorpicker-input">
     <input' . (isset($field->required) ? ' required="true"' : '') . ' placeholder="' . (isset($field->placeholder) ? $field->placeholder : '') . '" type="text"' . (isset($field->value) ? ' value="' . $field->value . '"' : '') . ' name="' . $field->name . '" id="' . $field->name . '" class="' . (isset($field->className) ? $field->className : '') . '" />
         <span class="input-group-addon"><i></i></span>
     </div>';
        } elseif (($type == 'file' || $type == 'text' || $type == 'number') && ($field->name != 'skill')) {
            $ftype = isset($field->subtype) ? $field->subtype : $type;
            echo '<input' . (isset($field->required) ? ' required="true"' : '') . (isset($field->placeholder) ? ' placeholder="' . $field->placeholder . '"' : '') . ' type="' . $ftype . '" name="' . $field->name . '" id="' . $field->name . '" class="' . (isset($field->className) ? $field->className : '') . '" value="' . (isset($field->value) ? $field->value : '') . '"' . ($field->type == 'file' ? ' accept="' . get_form_accepted_mimes() . '" filesize="' . file_upload_max_size() . '"' : '') . '>';
        } elseif ($type == 'textarea') {
            echo '<textarea' . (isset($field->required) ? ' required="true"' : '') . ' id="' . $field->name . '" name="' . $field->name . '" rows="' . (isset($field->rows) ? $field->rows : '4') . '" class="' . (isset($field->className) ? $field->className : '') . '" placeholder="' . (isset($field->placeholder) ? $field->placeholder : '') . '">' . (isset($field->value) ? $field->value : '') . '</textarea>';
        } elseif ($type == 'date') {
            echo '<input' . (isset($field->required) ? ' required="true"' : '') . ' placeholder="' . (isset($field->placeholder) ? $field->placeholder : '') . '" type="text" class="' . (isset($field->className) ? $field->className : '') . ' datepicker" name="' . $field->name . '" id="' . $field->name . '" value="' . (isset($field->value) ? _d($field->value) : '') . '">';
        } elseif ($type == 'datetime-local') {
            echo '<input' . (isset($field->required) ? ' required="true"' : '') . ' placeholder="' . (isset($field->placeholder) ? $field->placeholder : '') . '" type="text" class="' . (isset($field->className) ? $field->className : '') . ' datetimepicker" name="' . $field->name . '" id="' . $field->name . '" value="' . (isset($field->value) ? _dt($field->value) : '') . '">';
        } elseif ($type == 'select') {
            echo '<select' . (isset($field->required) ? ' required="true"' : '') . '' . (isset($field->multiple) ? ' multiple="true"' : '') . ' class="' . (isset($field->className) ? $field->className : '') . '" name="' . $field->name . (isset($field->multiple) ? '[]' : '') . '" id="' . $field->name . '"' . (isset($field->values) && count($field->values) > 10 ? 'data-live-search="true"' : '') . 'data-none-selected-text="' . (isset($field->placeholder) ? $field->placeholder : '') . '">';
            $values = [];
            if (isset($field->values) && count($field->values) > 0) {
                foreach ($field->values as $option) {
                    echo '<option value="' . $option->value . '" ' . (isset($option->selected) ? ' selected' : '') . '>' . $option->label . '</option>';
                }
            }
            echo '</select>';
        } elseif ($type == 'checkbox-group') {
            $values = [];
            if (isset($field->values) && count($field->values) > 0) {
                $i = 0;
                echo '<div class="chk">';
                foreach ($field->values as $checkbox) {
                    echo '<div class="checkbox' . ((isset($field->inline) && $field->inline == 'true') || (isset($field->className) && strpos($field->className, 'form-inline-checkbox') !== false) ? ' checkbox-inline' : '') . '">';
                    echo '<input' . (isset($field->required) ? ' required="true"' : '') . ' class="' . (isset($field->className) ? $field->className : '') . '" type="checkbox" id="chk_' . $field->name . '_' . $i . '" value="' . $checkbox->value . '" name="' . $field->name . '[]"' . (isset($checkbox->selected) ? ' checked' : '') . '>';
                    echo '<label for="chk_' . $field->name . '_' . $i . '">';
                    echo html_entity_decode($checkbox->label);
                    echo '</label>';
                    echo '</div>';
                    $i++;
                }
                echo '</div>';
            }
        }
        echo '</div>';
    }
    echo '</div>';
}


/**
 * row options exist
 * @param  string $name 
 *        
 */
function recruitment_row_options_exist($name)
{
    $CI = &get_instance();
    $i = count($CI->db->query('Select * from ' . db_prefix() . 'options where name = ' . $name)->result_array());
    if ($i == 0) {
        return 0;
    }
    if ($i > 0) {
        return 1;
    }
}

/**
 * Gets the recruitment option.
 *
 * @param      <type>        $name   The name
 *
 * @return     array|string  The recruitment option.
 */
function get_recruitment_option($name)
{
    $CI = &get_instance();
    $options = [];
    $val = '';
    $name = trim($name);


    if (!isset($options[$name])) {
        // is not auto loaded
        $CI->db->select('value');
        $CI->db->where('name', $name);
        $row = $CI->db->get(db_prefix() . 'options')->row();
        if ($row) {
            $val = $row->value;
        }
    } else {
        $val = $options[$name];
    }

    return $val;
}

/**
 * handle company attchment
 * @param  integer $id
 * @return array or row
 */
function handle_company_attachments($id)
{

    if (isset($_FILES['file']) && _perfex_upload_error($_FILES['file']['error'])) {
        header('HTTP/1.0 400 Bad error');
        echo _perfex_upload_error($_FILES['file']['error']);
        die;
    }
    $path = RECRUITMENT_COMPANY_UPLOAD . $id . '/';
    $CI = &get_instance();

    if (isset($_FILES['file']['name'])) {

        // 
        // Get the temp file path
        $tmpFilePath = $_FILES['file']['tmp_name'];
        // Make sure we have a filepath
        if (!empty($tmpFilePath) && $tmpFilePath != '') {

            _maybe_create_upload_path($path);
            $filename = $_FILES['file']['name'];
            $newFilePath = $path . $filename;
            // Upload the file into the temp dir
            if (move_uploaded_file($tmpFilePath, $newFilePath)) {

                $attachment = [];
                $attachment[] = [
                    'file_name' => $filename,
                    'filetype' => $_FILES['file']['type'],
                ];

                $CI->misc_model->add_attachment_to_database($id, 'rec_company', $attachment);
            }
        }
    }

}

/**
 * get industry name
 * @param  integer $id 
 * @return string     
 */
function get_rec_industry_name($id)
{


    $CI = &get_instance();
    $CI->db->where('id', $id);
    $job_industry = $CI->db->get(db_prefix() . 'job_industry')->row();

    if ($job_industry) {
        return $job_industry->industry_name;
    } else {
        return '';
    }

}

/**
 * get company name
 * @param  integer $id 
 * @return string    
 */
function get_rec_company_name($id)
{
    $CI = &get_instance();
    $CI->db->where('id', $id);
    $rec_company = $CI->db->get(db_prefix() . 'rec_company')->row();

    if ($rec_company) {
        return $rec_company->company_name;
    } else {
        return '';
    }

}

/*separation portal v1.1.2*/

/**
 * app rec portal head
 * @param  [type] $language 
 * @return [type]           
 */
function app_rec_portal_head($language = null)
{
    // $language param is deprecated
    if (is_null($language)) {
        $language = $GLOBALS['language'];
    }

    if (file_exists(FCPATH . 'assets/css/custom.css')) {
        echo '<link href="' . base_url('assets/css/custom.css') . '" rel="stylesheet" type="text/css" id="custom-css">' . PHP_EOL;
    }

    hooks()->do_action('app_rec_portal_head');
}

/**
 * get template part rec portal
 * @param      string   $name    The name
 * @param      array    $data    The data
 * @param      boolean  $return  The return
 *
 * @return     string   The template part.
 */
function get_template_part_rec_portal($name, $data = [], $return = false)
{
    if ($name === '') {
        return '';
    }

    $CI = &get_instance();
    $path = 'recruitment_portal/template_parts/';

    if ($return == true) {
        return $CI->load->view($path . $name, $data, true);
    }

    $CI->load->view($path . $name, $data);
}

/**
 * init rec_portal area assets.
 */
function init_rec_portal_area_assets()
{
    // Used by themes to add assets
    hooks()->do_action('app_rec_portal_assets');

    hooks()->do_action('app_client_assets_added');
}

/**
 * { register theme rec_portal assets hook }
 *
 * @param      <type>   $function  The function
 *
 * @return     boolean  
 */
function register_theme_rec_portal_assets_hook($function)
{
    if (hooks()->has_action('app_rec_portal_assets', $function)) {
        return false;
    }

    return hooks()->add_action('app_rec_portal_assets', $function, 1);
}

/**
 * { app theme head hook }
 */
function app_theme_rec_portal_head_hook()
{
    $CI = &get_instance();
    ob_start();
    echo get_custom_fields_hyperlink_js_function();

    if (
        get_option('use_recaptcha_customers_area') == 1
        && get_option('recaptcha_secret_key') != ''
        && get_option('recaptcha_site_key') != ''
    ) {
        echo "<script src='https://www.google.com/recaptcha/api.js'></script>";
    }

    $isRTL = (is_rtl_rec(true) ? 'true' : 'false');

    $locale = get_locale_key($GLOBALS['language']);

    $maxUploadSize = file_upload_max_size();

    $date_format = get_option('dateformat');
    $date_format = explode('|', $date_format);
    $date_format = $date_format[0]; ?>
    <script>
        <?php if (is_staff_logged_in()) {
            ?>
            var admin_url = '<?php echo admin_url(); ?>';
            <?php
        } ?>

        var site_url = '<?php echo site_url(''); ?>',
            app = {},
            cfh_popover_templates = {};

        app.isRTL = '<?php echo html_entity_decode($isRTL); ?>';
        app.is_mobile = '<?php echo is_mobile(); ?>';
        app.months_json = '<?php echo json_encode([_l('January'), _l('February'), _l('March'), _l('April'), _l('May'), _l('June'), _l('July'), _l('August'), _l('September'), _l('October'), _l('November'), _l('December')]); ?>';

        app.browser = "<?php echo strtolower($CI->agent->browser()); ?>";
        app.max_php_ini_upload_size_bytes = "<?php echo html_entity_decode($maxUploadSize); ?>";
        app.locale = "<?php echo html_entity_decode($locale); ?>";

        app.options = {
            calendar_events_limit: "<?php echo get_option('calendar_events_limit'); ?>",
            calendar_first_day: "<?php echo get_option('calendar_first_day'); ?>",
            tables_pagination_limit: "<?php echo get_option('tables_pagination_limit'); ?>",
            enable_google_picker: "<?php echo get_option('enable_google_picker'); ?>",
            google_client_id: "<?php echo get_option('google_client_id'); ?>",
            google_api: "<?php echo get_option('google_api_key'); ?>",
            default_view_calendar: "<?php echo get_option('default_view_calendar'); ?>",
            timezone: "<?php echo get_option('default_timezone'); ?>",
            allowed_files: "<?php echo get_option('allowed_files'); ?>",
            date_format: "<?php echo html_entity_decode($date_format); ?>",
            time_format: "<?php echo get_option('time_format'); ?>",
        };

        app.lang = {
            file_exceeds_maxfile_size_in_form: "<?php echo _l('file_exceeds_maxfile_size_in_form'); ?>" + ' (<?php echo bytesToSize('', $maxUploadSize); ?>)',
            file_exceeds_max_filesize: "<?php echo _l('file_exceeds_max_filesize'); ?>" + ' (<?php echo bytesToSize('', $maxUploadSize); ?>)',
            validation_extension_not_allowed: "<?php echo _l('validation_extension_not_allowed'); ?>",
            sign_document_validation: "<?php echo _l('sign_document_validation'); ?>",
            dt_length_menu_all: "<?php echo _l('dt_length_menu_all'); ?>",
            drop_files_here_to_upload: "<?php echo _l('drop_files_here_to_upload'); ?>",
            browser_not_support_drag_and_drop: "<?php echo _l('browser_not_support_drag_and_drop'); ?>",
            confirm_action_prompt: "<?php echo _l('confirm_action_prompt'); ?>",
            datatables: <?php echo json_encode(get_datatables_language_array()); ?>,
            discussions_lang: <?php echo json_encode(get_project_discussions_language_array()); ?>,
        };
        window.addEventListener('load', function () {
            custom_fields_hyperlink();
        });
    </script>
    <?php

    _do_clients_area_deprecated_js_vars($date_format, $locale, $maxUploadSize, $isRTL);

    $contents = ob_get_contents();
    ob_end_clean();
    echo html_entity_decode($contents);
}

/**
 * get company name
 * @param  integer $id 
 * @return string    
 */
function get_rec_channel_form_key($id)
{
    $CI = &get_instance();
    $CI->db->where('id', $id);
    $rec_campaign_form_web = $CI->db->get(db_prefix() . 'rec_campaign_form_web')->row();

    if ($rec_campaign_form_web) {
        return $rec_campaign_form_web->form_key;
    } else {
        return '';
    }

}

/**
 * is_rtl_rec
 * @param  boolean $client_area 
 * @return boolean              
 */
function is_rtl_rec($client_area = false)
{
    $CI = &get_instance();

    if ($client_area == true) {
        // Client not logged in and checked from clients area
        if (get_option('rtl_support_client') == 1) {
            return true;
        }
    } elseif (is_staff_logged_in()) {
        if (isset($GLOBALS['current_user'])) {
            $direction = $GLOBALS['current_user']->direction;
        } else {
            $CI->db->select('direction')->from(db_prefix() . 'staff')->where('staffid', get_staff_user_id());
            $direction = $CI->db->get()->row()->direction;
        }

        if ($direction == 'rtl') {
            return true;
        } elseif ($direction == 'ltr') {
            return false;
        } elseif (empty($direction)) {
            if (get_option('rtl_support_admin') == 1) {
                return true;
            }
        }

        return false;
    } elseif ($client_area == false) {
        if (get_option('rtl_support_admin') == 1) {
            return true;
        }
    }

    return false;
}

/**
 * re pdf logo url
 * @return [type] 
 */
function re_pdf_logo_url()
{
    $custom_pdf_logo_image_url = get_option('custom_pdf_logo_image_url');
    $width = get_option('pdf_logo_width');
    $logoUrl = '';

    if ($width == '') {
        $width = 120;
    }
    if ($custom_pdf_logo_image_url != '') {
        $logoUrl = $custom_pdf_logo_image_url;
    } else {
        if (get_option('company_logo_dark') != '' && file_exists(get_upload_path_by_type('company') . get_option('company_logo_dark'))) {
            $logoUrl = get_upload_path_by_type('company') . get_option('company_logo_dark');
        } elseif (get_option('company_logo') != '' && file_exists(get_upload_path_by_type('company') . get_option('company_logo'))) {
            $logoUrl = get_upload_path_by_type('company') . get_option('company_logo');
        }
    }

    $logoImage = '';
    if ($logoUrl != '') {
        $logoImage = '<img class="logo_width" src="' . $logoUrl . '">';
    }

    return hooks()->apply_filters('pdf_logo_url', $logoImage);
}

/**
 * rec get status modules
 * @param  [type] $module_name 
 * @return [type]              
 */
function rec_get_status_modules($module_name)
{
    $CI = &get_instance();

    $sql = 'select * from ' . db_prefix() . 'modules where module_name = "' . $module_name . '" AND active =1 ';
    $module = $CI->db->query($sql)->row();
    if ($module) {
        return true;
    } else {
        return false;
    }
}

function get_candidate_cv($id)
{
    $CI = &get_instance();
    $CI->db->where('id', $id);
    $candidate = $CI->db->get(db_prefix() . 'rec_candidate')->row();
    if ($candidate && $candidate->web_view_link != '') {
        return $candidate->web_view_link;
    } else {
        return '';
    }
}

function get_candidate_hr_remarks($id)
{
    $CI = &get_instance();
    $CI->db->where('id', $id);
    $candidate = $CI->db->get(db_prefix() . 'rec_candidate')->row();
    if ($candidate && $candidate->remarks != '') {
        return $candidate->remarks;
    } else {
        return '';
    }
}

function get_candidate_scheduled_by($id)
{
    $CI = &get_instance();
    $CI->db->where('id', $id);
    $candidate = $CI->db->get(db_prefix() . 'rec_interview')->row();
    if ($candidate && $candidate->added_from != '') {
        return get_staff_full_name($candidate->added_from);
    } else {
        return '';
    }
}

function check_candidate_added_by($candidate_id, $staff_id = '')
{
    if ($staff_id == '') {
        $staff_id = get_staff_user_id();
    }
    $CI = &get_instance();
    $CI->db->where('added_from', $staff_id);
    $CI->db->where('id', $candidate_id);
    $candidate = $CI->db->get(db_prefix() . 'rec_candidate')->row();

    if ($candidate) {
        return true;
    } else {
        return false;
    }


}

function get_next_interviewer_of_candidate($id, $round)
{
    $CI = &get_instance();
    $CI->db->where('candidate', $id);
    $CI->db->where('round', $round);
    $interviewer = $CI->db->get(db_prefix() . 'rec_interview')->row_array();

    return $interviewer;
}

function get_all_feedback_of_candidate($id)
{
    $CI = &get_instance();
    $CI->db->where('candidate', $id);
    $feedbacks = $CI->db->get(db_prefix() . 'rec_interview_feedback')->result_array();
    
    return $feedbacks;
}

/**
 * Datatable WHERE fragment for the interview schedule list.
 *
 * Completed rounds are removed from tblrec_interview when feedback is saved
 * (see Recruitment_model::insert_update_feedback). Do not hide rows that still
 * exist only because older feedback exists for the same round (re-scheduled
 * interviews after Shortlisted / Passed / etc.).
 */
function recruitment_interview_schedule_without_feedback_sql()
{
    return '';
}

/**
 * Interviewer / HR feedback choices (stored in tblrec_interview_feedback.recommendation).
 *
 * @return array<int, array{field_val: string, field_label: string}>
 */
function recruitment_feedback_recommendation_options()
{
    return [
        ['field_val' => 'passed', 'field_label' => 'Passed'],
        ['field_val' => 'fail', 'field_label' => 'Fail'],
        ['field_val' => 'hold', 'field_label' => 'Hold'],
        ['field_val' => 'shortlisted', 'field_label' => 'Shortlisted'],
    ];
}

/**
 * @return string[]
 */
function recruitment_feedback_recommendation_allowed_values()
{
    return array_column(recruitment_feedback_recommendation_options(), 'field_val');
}

function recruitment_normalize_feedback_recommendation($value)
{
    $value = strtolower(trim((string) $value));
    $map = [
        'rejected' => 'fail',
        'onhold' => 'hold',
        'selected' => 'shortlisted',
        'recommended' => 'passed',
    ];

    return $map[$value] ?? $value;
}

function recruitment_feedback_recommendation_label($value)
{
    $value = recruitment_normalize_feedback_recommendation($value);
    foreach (recruitment_feedback_recommendation_options() as $option) {
        if ($option['field_val'] === $value) {
            return $option['field_label'];
        }
    }

    $legacy = [
        'selected' => 'Shortlisted',
        'onhold' => 'Hold',
        'shortlisted' => 'Shortlisted',
        'recommended' => 'Passed',
        'rejected' => 'Fail',
        'passed' => 'Passed',
        'fail' => 'Fail',
        'hold' => 'Hold',
    ];

    return $legacy[$value] ?? ucfirst($value);
}

/**
 * Map feedback recommendation to tblrec_candidate.status.
 *
 * @return int|null null = do not change status
 */
function recruitment_candidate_status_from_feedback($recommendation)
{
    switch (recruitment_normalize_feedback_recommendation($recommendation)) {
        case 'passed':
            return 3;
        case 'fail':
            return 7;
        case 'hold':
            return 8;
        case 'shortlisted':
            return 6;
        default:
            return null;
    }
}

function recruitment_can_submit_interview_feedback($staff_id = '')
{
    if ($staff_id === '') {
        $staff_id = get_staff_user_id();
    }

    return is_admin()
        || (function_exists('in_the_department') && in_the_department('HR'))
        || check_staff_is_interviewer($staff_id);
}

/**
 * Recruitment module view (candidates, schedules, lists).
 */
function recruitment_user_can_view_module($staff_id = '')
{
    if (is_admin($staff_id)) {
        return true;
    }

    if (function_exists('in_the_department') && in_the_department('HR')) {
        return true;
    }

    return has_permission('recruitment', $staff_id, 'view')
        || has_permission('recruitment', $staff_id, 'create')
        || has_permission('recruitment', $staff_id, 'edit');
}

/**
 * HR / admin see every candidate and every scheduled interview (not interviewer-only rows).
 */
function recruitment_staff_sees_all_interview_schedules($staff_id = '')
{
    if ($staff_id === '') {
        $staff_id = get_staff_user_id();
    }

    if (is_admin($staff_id)) {
        return true;
    }

    if (!recruitment_user_can_view_module($staff_id)) {
        return false;
    }

    return function_exists('in_the_department') && in_the_department('HR');
}

/**
 * Sidebar + main recruitment area access.
 */
function recruitment_can_show_recruitment_menu()
{
    if (is_admin()) {
        return true;
    }

    if (!has_permission('recruitment', '', 'view')) {
        return false;
    }

    // HR, HR Ops, HR Recruitment, etc.
    if (function_exists('in_the_department') && in_the_department('HR')) {
        return true;
    }

  // Other roles explicitly granted recruitment view (non-HR recruiters / managers).
    return true;
}

/**
 * @return void
 */
function recruitment_require_view_access()
{
    if (recruitment_user_can_view_module()) {
        return;
    }

    access_denied('recruitment');
}

/**
 * Load PhpSpreadsheet autoloader (local vendor tree or Composer).
 */
function recruitment_load_phpspreadsheet_autoload()
{
    static $loaded = false;
    if ($loaded) {
        return true;
    }

    $paths = [
        FCPATH . 'application/vendor_phpspreadsheet/autoload.php',
        FCPATH . 'vendor/autoload.php',
        APPPATH . 'vendor/autoload.php',
    ];

    foreach ($paths as $path) {
        if (!is_file($path)) {
            continue;
        }
        require_once $path;
        if (class_exists('PhpOffice\\PhpSpreadsheet\\IOFactory')) {
            $loaded = true;

            return true;
        }
    }

    return false;
}

/**
 * Resolve Google service-account JSON for recruitment CV uploads.
 */
function recruitment_google_service_account_json_path()
{
    $candidates = [
        FCPATH . 'google-client/hr-recruit-cv-429106-f3626e643c56.json',
        FCPATH . 'google-client/service-account.json',
    ];

    $CI = &get_instance();
    if ($CI && method_exists($CI, 'config')) {
        $configPath = APPPATH . 'config/google_drive.php';
        if (is_file($configPath)) {
            $CI->load->config('google_drive', true, true);
            $fromConfig = $CI->config->item('service_account_credentials_json');
            if (is_string($fromConfig) && $fromConfig !== '') {
                array_unshift($candidates, $fromConfig);
            }
        }
    }

    foreach ($candidates as $path) {
        if (!is_string($path) || $path === '') {
            continue;
        }
        if (!is_file($path) && is_file(FCPATH . ltrim(str_replace('\\', '/', $path), '/'))) {
            $path = FCPATH . ltrim(str_replace('\\', '/', $path), '/');
        }
        if (is_file($path)) {
            return $path;
        }
    }

    return '';
}

/**
 * Google Drive API client for recruitment (null when not configured).
 *
 * @return Google_Service_Drive|null
 */
/**
 * Save an uploaded CV locally when Google Drive is unavailable.
 *
 * @param string $inputName File input name (e.g. cv_link)
 * @param int|null $index   Index for array file inputs
 * @return array{file_id?:string,web_view_link?:string,file_name?:string,cv_link?:string}
 */
function recruitment_store_cv_upload_local($inputName = 'cv_link', $index = null)
{
    $hasFile = false;
    $tmpName = '';
    $origName = '';

    if ($index === null) {
        $hasFile = isset($_FILES[$inputName]['tmp_name']) && $_FILES[$inputName]['tmp_name'] !== ''
            && ($_FILES[$inputName]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
        if ($hasFile) {
            $tmpName  = $_FILES[$inputName]['tmp_name'];
            $origName = $_FILES[$inputName]['name'];
        }
    } else {
        $hasFile = isset($_FILES[$inputName]['tmp_name'][$index]) && $_FILES[$inputName]['tmp_name'][$index] !== ''
            && ($_FILES[$inputName]['error'][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
        if ($hasFile) {
            $tmpName  = $_FILES[$inputName]['tmp_name'][$index];
            $origName = $_FILES[$inputName]['name'][$index];
        }
    }

    if (!$hasFile) {
        return [];
    }

    $dir = RECRUITMENT_MODULE_UPLOAD_FOLDER . 'candidate/cv/' . date('Y-m-d') . '/';
    _maybe_create_upload_path($dir);
    $filename = unique_filename($dir, $origName);
    $dest     = $dir . $filename;

    if (!@move_uploaded_file($tmpName, $dest) && !@copy($tmpName, $dest)) {
        return [];
    }

    return [
        'file_id'       => '',
        'web_view_link' => '',
        'file_name'     => $filename,
        'cv_link'       => $filename,
    ];
}

/**
 * Merge CV upload metadata into candidate POST data (never throws on false upload).
 *
 * @param array<string, mixed> $data
 * @param array<string, mixed>|false|null $uploaded
 * @return array<string, mixed>
 */
function recruitment_merge_cv_upload_data($data, $uploaded)
{
    if (is_array($uploaded) && $uploaded !== []) {
        return array_merge($data, $uploaded);
    }

    return $data;
}

/**
 * Sorted round indices from interview schedule POST (interview_day[0], [1], …).
 *
 * @param array<string, mixed> $data
 * @return int[]
 */
/**
 * Resolve a datatable row value when MySQL aliases / duplicate column names differ.
 *
 * @param array<string, mixed> $aRow
 */
function recruitment_interview_datatable_row_value(array $aRow, string $column)
{
    if (array_key_exists($column, $aRow)) {
        return $aRow[$column];
    }

    if (stripos($column, ' as ') !== false) {
        $alias = trim(substr($column, stripos($column, ' as ') + 4));
        if ($alias !== '' && array_key_exists($alias, $aRow)) {
            return $aRow[$alias];
        }
        $column = trim(substr($column, 0, stripos($column, ' as ')));
        if (array_key_exists($column, $aRow)) {
            return $aRow[$column];
        }
    }

    $aliases = [
        'tblrec_interview.id' => ['id', 'tblrec_interview.id', 'schedule_id'],
        'tblrec_interview.id as schedule_id' => ['schedule_id', 'id', 'tblrec_interview.id'],
        'tblrec_interview.added_date' => ['added_date', 'tblrec_interview.added_date'],
        'recruiter_staff_id' => ['recruiter_staff_id', 'tblrec_candidate.added_from'],
        'scheduled_by_staff_id' => ['scheduled_by_staff_id', 'tblrec_interview.added_from'],
        'tblrec_candidate.added_from' => ['recruiter_staff_id', 'tblrec_candidate.added_from'],
        'tblrec_interview.added_from' => ['scheduled_by_staff_id', 'tblrec_interview.added_from'],
    ];

    foreach ($aliases[$column] ?? [] as $key) {
        if (array_key_exists($key, $aRow)) {
            return $aRow[$key];
        }
    }

    return '';
}

/**
 * If form POST is a single-round schedule and that round already exists, update it.
 *
 * @param array<string, mixed> $data
 */
function recruitment_resolve_existing_interview_schedule_id(array $data)
{
    $candidateId = (int) ($data['candidate'] ?? 0);
    if ($candidateId <= 0) {
        return 0;
    }

    $indices = recruitment_interview_schedule_round_indices($data);
    if (count($indices) !== 1) {
        return 0;
    }

    $idx = $indices[0];
    $roundNum = (int) ($data['round'][$idx] ?? ($idx + 1));

    $CI = &get_instance();
    $CI->db->where('candidate', $candidateId);
    $CI->db->where('round', $roundNum);
    $row = $CI->db->get(db_prefix() . 'rec_interview')->row();

    return $row ? (int) $row->id : 0;
}

function recruitment_interview_schedule_round_indices($data)
{
    if (empty($data['interview_day']) || !is_array($data['interview_day'])) {
        return [];
    }

    $indices = array_keys($data['interview_day']);
    sort($indices, SORT_NUMERIC);

    return array_map('intval', $indices);
}

/**
 * @param mixed $value POST interviewer field (array or comma string)
 */
function recruitment_interviewer_ids_to_csv($value)
{
    if (is_array($value)) {
        $ids = array_filter(array_map('strval', $value), static function ($id) {
            return $id !== '' && $id !== '0';
        });

        return implode(',', $ids);
    }

    return is_string($value) ? trim($value) : '';
}

/**
 * @param mixed $value
 * @return int[]
 */
function recruitment_interviewer_ids_to_array($value)
{
    if (is_array($value)) {
        return array_values(array_filter(array_map('intval', $value)));
    }

    if (is_string($value) && trim($value) !== '') {
        return array_values(array_filter(array_map('intval', explode(',', $value))));
    }

    return [];
}

function recruitment_init_google_drive_service()
{
    static $service = null;
    static $resolved = false;
    if ($resolved) {
        return $service;
    }
    $resolved = true;

    if (!class_exists('Google_Client', false) && !class_exists('Google\\Client', false)) {
        if (is_file(APPPATH . 'vendor/autoload.php')) {
            require_once APPPATH . 'vendor/autoload.php';
        }
    }

    if (!class_exists('Google_Client') && !class_exists('Google\\Client')) {
        log_message('error', 'Recruitment: Google API client library not available.');

        return null;
    }

    $authConfig = recruitment_google_service_account_json_path();
    if ($authConfig === '') {
        log_message('error', 'Recruitment: Google service account JSON not found; CV Drive upload disabled.');

        return null;
    }

    try {
        $client = class_exists('Google_Client') ? new Google_Client() : new \Google\Client();
        $client->setAuthConfig($authConfig);
        $client->addScope(Google_Service_Drive::DRIVE);

        $service = new Google_Service_Drive($client);
    } catch (Throwable $e) {
        log_message('error', 'Recruitment Google Drive init failed: ' . $e->getMessage());
        $service = null;
    }

    return $service;
}