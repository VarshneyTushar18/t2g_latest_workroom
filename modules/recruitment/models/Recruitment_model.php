<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Recruitment Model
 */
class Recruitment_model extends App_Model
{
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * get job position
	 * @param  boolean $id
	 * @return object
	 */
	public function get_job_position($id = false)
	{

		if (is_numeric($id)) {
			$this->db->where('position_id', $id);

			return $this->db->get(db_prefix() . 'rec_job_position')->row();
		}

		if ($id == false) {
			return $this->db->query('select * from tblrec_job_position')->result_array();
		}
	}

	/**
	 * add job position
	 * @param object $data
	 */
	public function add_job_position($data)
	{

		if (isset($data['job_skill'])) {
			$data['job_skill'] = implode(',', $data['job_skill']);
		}

		$this->db->insert(db_prefix() . 'rec_job_position', $data);
		$insert_id = $this->db->insert_id();
		return $insert_id;
	}

	/**
	 * update job position
	 * @param  object $data
	 * @param  int $id
	 * @return bool
	 */
	public function update_job_position($data, $id)
	{
		if (isset($data['job_skill'])) {
			$data['job_skill'] = implode(',', $data['job_skill']);
		} else {

			$data['job_skill'] = '';
		}

		$this->db->where('position_id', $id);
		$this->db->update(db_prefix() . 'rec_job_position', $data);
		if ($this->db->affected_rows() > 0) {
			return true;
		}
		return false;
	}

	/**
	 * delete job position
	 * @param  int $id
	 * @return bool
	 */
	public function delete_job_position($id)
	{
		$this->db->where('position_id', $id);
		$this->db->delete(db_prefix() . 'rec_job_position');
		if ($this->db->affected_rows() > 0) {
			return true;
		}

		return false;
	}

	/**
	 * add recruitment proposal
	 * @param object $data
	 */
	public function add_recruitment_proposal($data)
	{
		if (isset($data['file'])) {
			unset($data['file']);
		}
		$data['salary_from'] = reformat_currency_rec($data['salary_from']);
		$data['salary_to'] = reformat_currency_rec($data['salary_to']);
		$data['from_date'] = to_sql_date($data['from_date']);
		$data['to_date'] = to_sql_date($data['to_date']);
		$data['date_add'] = date('Y-m-d');
		$data['status'] = 1;
		$this->db->insert(db_prefix() . 'rec_proposal', $data);
		$insert_id = $this->db->insert_id();
		return $insert_id;
	}

	/**
	 * update recruitment proposal
	 * @param  object $data
	 * @param  int $id
	 * @return bool
	 */
	public function update_recruitment_proposal($data, $id)
	{
		if (isset($data['file'])) {
			unset($data['file']);
		}
		$data['salary_from'] = reformat_currency_rec($data['salary_from']);
		$data['salary_to'] = reformat_currency_rec($data['salary_to']);
		$data['from_date'] = to_sql_date($data['from_date']);
		$data['to_date'] = to_sql_date($data['to_date']);
		$this->db->where('id', $id);
		$this->db->update(db_prefix() . 'rec_proposal', $data);
		if ($this->db->affected_rows() > 0) {
			return true;
		}
		return false;
	}

	/**
	 * delete recruitment proposal
	 * @param  int $id
	 * @return bool
	 */
	public function delete_recruitment_proposal($id)
	{
		$this->db->where('rel_id', $id);
		$this->db->where('rel_type', 'rec_proposal');
		$attachments = $this->db->get('tblfiles')->result_array();
		foreach ($attachments as $attachment) {
			$this->delete_proposal_attachment($attachment['id']);
		}
		$this->db->where('id', $id);
		$this->db->delete(db_prefix() . 'rec_proposal');
		if ($this->db->affected_rows() > 0) {
			return true;
		}

		return false;
	}

	/**
	 * get rec proposal
	 * @param  string $id
	 * @return object
	 */
	public function get_rec_proposal($id = '')
	{
		if ($id != '') {
			$this->db->where('id', $id);
			return $this->db->get(db_prefix() . 'rec_proposal')->row();
		} elseif ($id == '') {
			return $this->db->get(db_prefix() . 'rec_proposal')->result_array();
		}
	}

	/**
	 * get rec proposal by status
	 * @param  int $status
	 * @return object
	 */
	public function get_rec_proposal_by_status($status)
	{
		$this->db->where('status', $status);
		return $this->db->get(db_prefix() . 'rec_proposal')->result_array();
	}

	/**
	 * get proposal file
	 * @param  object $proposal
	 * @return int
	 */
	public function get_proposal_file($proposal)
	{
		$this->db->where('rel_id', $proposal);
		$this->db->where('rel_type', 'rec_proposal');
		return $this->db->get('tblfiles')->result_array();
	}

	/**
	 * delete proposal attachment
	 * @param  int $id
	 * @return bool
	 */
	public function delete_proposal_attachment($id)
	{
		$attachment = $this->get_proposal_attachments('', $id);
		$deleted = false;
		if ($attachment) {
			if (empty($attachment->external)) {
				unlink(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/proposal/' . $attachment->rel_id . '/' . $attachment->file_name);
			}
			$this->db->where('id', $attachment->id);
			$this->db->delete('tblfiles');
			if ($this->db->affected_rows() > 0) {
				$deleted = true;
			}

			if (is_dir(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/proposal/' . $attachment->rel_id)) {
				// Check if no attachments left, so we can delete the folder also
				$other_attachments = list_files(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/proposal/' . $attachment->rel_id);
				if (count($other_attachments) == 0) {
					// okey only index.html so we can delete the folder also
					delete_dir(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/proposal/' . $attachment->rel_id);
				}
			}
		}

		return $deleted;
	}

	/**
	 * get proposal attachments
	 * @param  object $proposal
	 * @param  string $id
	 * @return int
	 */
	public function get_proposal_attachments($proposal, $id = '')
	{
		// If is passed id get return only 1 attachment
		if (is_numeric($id)) {
			$this->db->where('id', $id);
		} else {
			$this->db->where('rel_id', $proposal);
		}
		$this->db->where('rel_type', 'rec_proposal');
		$result = $this->db->get('tblfiles');
		if (is_numeric($id)) {
			return $result->row();
		}

		return $result->result_array();
	}

	/**
	 * get file
	 * @param  int  $id
	 * @param  boolean $rel_id
	 * @return object
	 */
	public function get_file($id, $rel_id = false)
	{
		$this->db->where('id', $id);
		$file = $this->db->get('tblfiles')->row();

		if ($file && $rel_id) {
			if ($file->rel_id != $rel_id) {
				return false;
			}
		}
		return $file;
	}

	/**
	 * approve reject proposal
	 * @param  int $type
	 * @param  int $id
	 * @return bool
	 */
	public function approve_reject_proposal($type, $id)
	{
		if ($type == 'approved') {
			$this->db->where('id', $id);
			$this->db->update(db_prefix() . 'rec_proposal', ['status' => 2]);
			if ($this->db->affected_rows() > 0) {
				return 'approved';
			}
			return false;
		} elseif ($type == 'reject') {
			$this->db->where('id', $id);
			$this->db->update(db_prefix() . 'rec_proposal', ['status' => 4]);
			if ($this->db->affected_rows() > 0) {
				return 'reject';
			}
			return false;
		}
	}

	/**
	 * add recruitment campaign
	 * @param object $data
	 */
	public function add_recruitment_campaign($data)
	{

		$data['cp_position'] = implode(',', $data['cp_position']);

		if (isset($data['display_salary'])) {
			$data['display_salary'] = 1;
		} else {
			$data['display_salary'] = 0;
		}

		if (isset($data['file'])) {
			unset($data['file']);
		}
		if (isset($data['cp_proposal'])) {
			$data['cp_proposal'] = implode(',', $data['cp_proposal']);
		}

		if (isset($data['cp_manager'])) {
			$data['cp_manager'] = implode(',', $data['cp_manager']);
		}

		if (isset($data['cp_follower'])) {
			$data['cp_follower'] = implode(',', $data['cp_follower']);
		}

		$data['cp_salary_from'] = reformat_currency_rec($data['cp_salary_from']);
		$data['cp_salary_to'] = reformat_currency_rec($data['cp_salary_to']);
		$data['cp_from_date'] = to_sql_date($data['cp_from_date']);
		$data['cp_to_date'] = to_sql_date($data['cp_to_date']);
		$data['cp_date_add'] = date('Y-m-d');
		$data['cp_status'] = 1;
		$data['cp_add_from'] = get_staff_user_id();

		$this->db->insert(db_prefix() . 'rec_campaign', $data);
		$insert_id = $this->db->insert_id();
		return $insert_id;
	}

	/**
	 * update recruitment campaign
	 * @param  object $data
	 * @param  int $id
	 * @return bool
	 */
	public function update_recruitment_campaign($data, $id)
	{
		$data['cp_position'] = implode(',', $data['cp_position']);

		if (isset($data['display_salary'])) {
			$data['display_salary'] = 1;
		} else {
			$data['display_salary'] = 0;
		}

		if (isset($data['file'])) {
			unset($data['file']);
		}
		if (isset($data['cp_proposal'])) {
			$data['cp_proposal'] = implode(',', $data['cp_proposal']);
		}

		if (isset($data['cp_manager'])) {
			$data['cp_manager'] = implode(',', $data['cp_manager']);
		}

		if (isset($data['cp_follower'])) {
			$data['cp_follower'] = implode(',', $data['cp_follower']);
		}
		$data['cp_salary_from'] = reformat_currency_rec($data['cp_salary_from']);
		$data['cp_salary_to'] = reformat_currency_rec($data['cp_salary_to']);
		$data['cp_from_date'] = to_sql_date($data['cp_from_date']);
		$data['cp_to_date'] = to_sql_date($data['cp_to_date']);
		$data['cp_add_from'] = get_staff_user_id();

		$this->db->where('cp_id', $id);
		$this->db->update(db_prefix() . 'rec_campaign', $data);
		if ($this->db->affected_rows() > 0) {
			return true;
		}
		return false;
	}

	/**
	 * delete recruitment campaign
	 * @param  [type] $id
	 * @return [type]
	 */
	public function delete_recruitment_campaign($id)
	{
		$this->db->where('rel_id', $id);
		$this->db->where('rel_type', 'rec_campaign');
		$attachments = $this->db->get('tblfiles')->result_array();
		foreach ($attachments as $attachment) {
			$this->delete_campaign_attachment($attachment['id']);
		}
		$this->db->where('cp_id', $id);
		$this->db->delete(db_prefix() . 'rec_campaign');
		if ($this->db->affected_rows() > 0) {
			return true;
		}

		return false;
	}

	/**
	 * get rec campaign
	 * @param  string $id
	 * @return object
	 */
	public function get_rec_campaign($id = '')
	{
		if ($id != '') {
			$this->db->where('cp_id', $id);
			return $this->db->get(db_prefix() . 'rec_campaign')->row();
		} elseif ($id == '') {
			return $this->db->get(db_prefix() . 'rec_campaign')->result_array();
		}
	}

	/**
	 * get campaign_file
	 * @param  object $proposal
	 * @return object
	 */
	public function get_campaign_file($proposal)
	{
		$this->db->where('rel_id', $proposal);
		$this->db->where('rel_type', 'rec_campaign');
		return $this->db->get('tblfiles')->result_array();
	}

	/**
	 * delete campaign attachment
	 * @param  int $id
	 * @return bool
	 */
	public function delete_campaign_attachment($id)
	{
		$attachment = $this->get_campaign_attachments('', $id);
		$deleted = false;
		if ($attachment) {
			if (empty($attachment->external)) {
				unlink(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/campaign/' . $attachment->rel_id . '/' . $attachment->file_name);
			}
			$this->db->where('id', $attachment->id);
			$this->db->delete('tblfiles');
			if ($this->db->affected_rows() > 0) {
				$deleted = true;
			}

			if (is_dir(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/campaign/' . $attachment->rel_id)) {
				// Check if no attachments left, so we can delete the folder also
				$other_attachments = list_files(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/campaign/' . $attachment->rel_id);
				if (count($other_attachments) == 0) {
					// okey only index.html so we can delete the folder also
					delete_dir(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/campaign/' . $attachment->rel_id);
				}
			}
		}

		return $deleted;
	}

	/**
	 * get campaign attachments
	 * @param  object $campaign
	 * @param  int $id
	 * @return object
	 */
	public function get_campaign_attachments($campaign, $id = '')
	{
		// If is passed id get return only 1 attachment
		if (is_numeric($id)) {
			$this->db->where('id', $id);
		} else {
			$this->db->where('rel_id', $campaign);
		}
		$this->db->where('rel_type', 'rec_campaign');
		$result = $this->db->get('tblfiles');
		if (is_numeric($id)) {
			return $result->row();
		}

		return $result->result_array();
	}

	/**
	 * add candidate
	 * @param object $data
	 */
	public function add_candidate($data)
	{
		if (!isset($data['birthday']) || $data['birthday'] === '') {
			$data['birthday'] = null;
		} elseif (!$this->check_format_date($data['birthday'])) {
			$data['birthday'] = to_sql_date($data['birthday']);
		}

		if (!isset($data['days_for_identity']) || $data['days_for_identity'] === '') {
			$data['days_for_identity'] = null;
		} elseif (!$this->check_format_date($data['days_for_identity'])) {
			$data['days_for_identity'] = to_sql_date($data['days_for_identity']);
		}

		if (!isset($data['nation']) || $data['nation'] === '') {
			$data['nation'] = 'India';
		}
		if (!isset($data['desired_salary']) || $data['desired_salary'] === '') {
			$data['desired_salary'] = 0;
		}

		$data['desired_salary'] = reformat_currency_rec($data['desired_salary']);
		$data['status'] = 1;
		$data['date_add'] = date('Y-m-d');

		/* new added from column created in  */
		$data['added_from'] = get_staff_user_id();

		if (isset($data['from_date'])) {
			$from_date = $data['from_date'];
			unset($data['from_date']);
		}

		if (isset($data['to_date'])) {
			$to_date = $data['to_date'];
			unset($data['to_date']);
		}

		if (isset($data['company'])) {
			$company = $data['company'];
			unset($data['company']);
		}

		if (isset($data['position'])) {
			$position = $data['position'];
			unset($data['position']);
		}

		if (isset($data['contact_person'])) {
			$contact_person = $data['contact_person'];
			unset($data['contact_person']);
		}

		if (isset($data['salary'])) {
			$salary = $data['salary'];
			unset($data['salary']);
		}

		if (isset($data['reason_quitwork'])) {
			$reason_quitwork = $data['reason_quitwork'];
			unset($data['reason_quitwork']);
		}

		if (isset($data['job_description'])) {
			$job_description = $data['job_description'];
			unset($data['job_description']);
		}

		if (isset($data['literacy_from_date'])) {
			$literacy_from_date = $data['literacy_from_date'];
			unset($data['literacy_from_date']);
		}

		if (isset($data['literacy_to_date'])) {
			$literacy_to_date = $data['literacy_to_date'];
			unset($data['literacy_to_date']);
		}

		if (isset($data['diploma'])) {
			$diploma = $data['diploma'];
			unset($data['diploma']);
		}

		if (isset($data['training_places'])) {
			$training_places = $data['training_places'];
			unset($data['training_places']);
		}

		if (isset($data['specialized'])) {
			$specialized = $data['specialized'];
			unset($data['specialized']);
		}

		if (isset($data['training_form'])) {
			$training_form = $data['training_form'];
			unset($data['training_form']);
		}

		if (isset($data['relationship'])) {
			$relationship = $data['relationship'];
			unset($data['relationship']);
		}

		if (isset($data['name'])) {
			$name = $data['name'];
			unset($data['name']);
		}

		if (isset($data['fi_birthday'])) {
			$fi_birthday = $data['fi_birthday'];
			unset($data['fi_birthday']);
		}

		if (isset($data['job'])) {
			$job = $data['job'];
			unset($data['job']);
		}

		if (isset($data['address'])) {
			$address = $data['address'];
			// unset($data['address']);
		}

		if (isset($data['phone'])) {
			$phone = $data['phone'];
			unset($data['phone']);
		}

		if (isset($data['skill_name'])) {
			$skill_name = $data['skill_name'];
			unset($data['skill_name']);
		}

		if (isset($data['skill_description'])) {
			$skill_description = $data['skill_description'];
			unset($data['skill_description']);
		}

		if (isset($data['skill'])) {
			$data['skill'] = implode(',', $data['skill']);
		}

		/* added the custom field for the cv link */
		if (isset($data['cv_link'])) {
			$data['cv_link'] = htmlspecialchars($data['cv_link'], ENT_QUOTES, 'UTF-8');
			// unset($data['cv_link']);
		}

		$this->db->insert(db_prefix() . 'rec_candidate', $data);
		$insert_id = $this->db->insert_id();
		if ($insert_id) {
			if (!isset($from_date) || !is_array($from_date)) {
				$from_date = [];
			}
			if (!isset($to_date) || !is_array($to_date)) {
				$to_date = [];
			}
			if (!isset($company) || !is_array($company)) {
				$company = [];
			}
			if (!isset($position) || !is_array($position)) {
				$position = [];
			}
			if (!isset($contact_person) || !is_array($contact_person)) {
				$contact_person = [];
			}
			if (!isset($salary) || !is_array($salary)) {
				$salary = [];
			}
			if (!isset($reason_quitwork) || !is_array($reason_quitwork)) {
				$reason_quitwork = [];
			}
			if (!isset($job_description) || !is_array($job_description)) {
				$job_description = [];
			}
			if (!isset($literacy_from_date) || !is_array($literacy_from_date)) {
				$literacy_from_date = [];
			}
			if (!isset($literacy_to_date) || !is_array($literacy_to_date)) {
				$literacy_to_date = [];
			}
			if (!isset($diploma) || !is_array($diploma)) {
				$diploma = [];
			}
			if (!isset($training_places) || !is_array($training_places)) {
				$training_places = [];
			}
			if (!isset($specialized) || !is_array($specialized)) {
				$specialized = [];
			}
			if (!isset($training_form) || !is_array($training_form)) {
				$training_form = [];
			}
			if (!isset($relationship) || !is_array($relationship)) {
				$relationship = [];
			}
			if (!isset($name) || !is_array($name)) {
				$name = [];
			}
			if (!isset($fi_birthday) || !is_array($fi_birthday)) {
				$fi_birthday = [];
			}
			if (!isset($job) || !is_array($job)) {
				$job = [];
			}
			if (!isset($phone) || !is_array($phone)) {
				$phone = [];
			}
			if (!isset($skill_name) || !is_array($skill_name)) {
				$skill_name = [];
			}
			if (!isset($skill_description) || !is_array($skill_description)) {
				$skill_description = [];
			}

			foreach ($from_date as $key => $val) {
				if ($from_date[$key] != '') {

					if (!$this->check_format_date($val)) {
						$val = to_sql_date($val);
					}
					if (!$this->check_format_date($to_date[$key])) {
						$to_date[$key] = to_sql_date($to_date[$key]);
					}

					$this->db->insert(db_prefix() . 'cd_work_experience', [
						'candidate' => $insert_id,
						'from_date' => $val,
						'to_date' => $to_date[$key],
						'company' => $company[$key],
						'position' => $position[$key],
						'contact_person' => $contact_person[$key],
						'salary' => $salary[$key],
						'reason_quitwork' => $reason_quitwork[$key],
						'job_description' => $job_description[$key],
					]);
				}
			}

			foreach ($literacy_from_date as $key => $val) {
				if ($literacy_from_date[$key] != '') {

					if (!$this->check_format_date($val)) {
						$val = to_sql_date($val);
					}

					if (!$this->check_format_date($literacy_to_date[$key])) {
						$literacy_to_date[$key] = to_sql_date($literacy_to_date[$key]);
					}

					$this->db->insert(db_prefix() . 'cd_literacy', [
						'candidate' => $insert_id,
						'literacy_from_date' => $val,
						'literacy_to_date' => $literacy_to_date[$key],
						'diploma' => $diploma[$key],
						'training_places' => $training_places[$key],
						'specialized' => $specialized[$key],
						'training_form' => $training_form[$key],
					]);
				}
			}

			foreach ($relationship as $key => $val) {
				if ($relationship[$key] != '') {

					if (!$this->check_format_date($fi_birthday[$key])) {
						$fi_birthday[$key] = to_sql_date($fi_birthday[$key]);
					}

					$this->db->insert(db_prefix() . 'cd_family_infor', [
						'candidate' => $insert_id,
						'relationship' => $val,
						'name' => $name[$key],
						'fi_birthday' => $fi_birthday[$key],
						'job' => $job[$key],
						'address' => $address[$key],
						'phone' => $phone[$key],
					]);
				}
			}

			foreach ($skill_name as $key => $val) {
				if ($skill_name[$key] != '') {
					$this->db->insert(db_prefix() . 'cd_skill', [
						'candidate' => $insert_id,
						'skill_name' => $val,
						'skill_description' => $skill_description[$key],
					]);
				}
			}

			return $insert_id;
		}
	}

	/**
	 * change status campaign
	 * @param  int $status
	 * @param  int $id
	 * @return bool
	 */
	public function change_status_campaign($status, $id)
	{
		$this->db->where('cp_id', $id);
		$this->db->update(db_prefix() . 'rec_campaign', ['cp_status' => $status]);
		if ($this->db->affected_rows() > 0) {
			return true;
		}

		return false;
	}

	/**
	 * get candidates
	 * @param  string $id
	 * @return object
	 */
	public function get_candidates($id = '')
	{
		if ($id == '') {
			$this->db->order_by('id', 'desc');
			return $this->db->get(db_prefix() . 'rec_candidate')->result_array();
		} else {
			$this->db->where('id', $id);
			$candidate = $this->db->get(db_prefix() . 'rec_candidate')->row();

			$this->db->where('candidate', $id);
			$candidate->literacy = $this->db->get(db_prefix() . 'cd_literacy')->result_array();

			$this->db->where('candidate', $id);
			$candidate->family_infor = $this->db->get(db_prefix() . 'cd_family_infor')->result_array();

			$this->db->where('candidate', $id);
			$candidate->work_experience = $this->db->get(db_prefix() . 'cd_work_experience')->result_array();

			$this->db->where('rel_id', $id);
			$this->db->where('rel_type', 'rec_cadidate_avar');
			$candidate->avar = $this->db->get(db_prefix() . 'files')->row();

			$this->db->where('rel_id', $id);
			$this->db->where('rel_type', 'rec_cadidate_file');
			$candidate->file = $this->db->get(db_prefix() . 'files')->result_array();

			$this->db->where('candidate', $id);
			$candidate->care = $this->db->get(db_prefix() . 'cd_care')->result_array();

			return $candidate;
		}
	}

	public function get_candidates_paginated($page, $per_page, $search = '', $campaign_filter = [], $status_filter = [])
	{
		$table = db_prefix() . 'rec_candidate'; // Your database table
		
		// Calculate the start index for pagination
		$start = ($page - 1) * $per_page;
		$limit = $per_page;

		// Get total records count (before filtering)
		$totalRecords = $this->db->count_all($table);

		// Query for fetching filtered data
		$this->db->select("id, candidate_code, candidate_name, last_name, job_position, status, email, phonenumber, doj,doe, tblrec_job_position.position_name as position_name,reason_to_exit");
		$this->db->from($table);
		$this->db->join('tblrec_job_position', 'tblrec_candidate.job_position = tblrec_job_position.position_id', 'left');
		$this->db->order_by($table . '.date_add', 'DESC');
		$this->db->order_by($table . '.id', 'DESC');

		// Apply search filter if search term is provided
		if (!empty($search)) {
			$this->db->group_start();
			$this->db->like('candidate_name', $search);
			$this->db->or_like('email', $search);
			$this->db->group_end();
		}

		// Apply campaign filter if provided
		if (!empty($campaign_filter)) {
			$this->db->where_in('rec_campaign', $campaign_filter);
		}

		// Apply status filter if provided
		if (!empty($status_filter)) {
			$this->db->where_in('status', $status_filter);
		}
		
		// Apply pagination
		$this->db->limit($limit, $start);
		$query = $this->db->get();
		$data = $query->result_array();

		// If there are filters, count records after applying filters
		if (!empty($search) || !empty($campaign_filter) || !empty($status_filter)) {
			$this->db->select("id");  // We only need the count of filtered records
			$this->db->from($table);
			$this->db->join('tblrec_job_position', 'tblrec_candidate.job_position = tblrec_job_position.position_id', 'left');
			
			if (!empty($search)) {
				$this->db->group_start();
				$this->db->like('candidate_name', $search);
				$this->db->or_like('email', $search);
				$this->db->group_end();
			}

			if (!empty($campaign_filter)) {
				$this->db->where_in('rec_campaign', $campaign_filter);
			}

			if (!empty($status_filter)) {
				$this->db->where_in('status', $status_filter);
			}

			$totalRecords = $this->db->count_all_results();
		}

		return [
			"draw" => intval($this->input->post('draw')),  // Keeps track of the request
			"total" => $totalRecords, // Total number of records (after applying filters)
			"candidates" => $data // The actual data for the current page
		];
	}

	/**
	 * update cadidate
	 * @param  object $data
	 * @param  int $id
	 * @return
	 */
	public function update_cadidate($data, $id)
	{

		$data['birthday'] = $data['birthday'];

		if (!$this->check_format_date($data['birthday'])) {
			$data['birthday'] = to_sql_date($data['birthday']);
		}

		$data['days_for_identity'] = $data['days_for_identity'];
		if (!$this->check_format_date($data['days_for_identity'])) {
			$data['days_for_identity'] = to_sql_date($data['days_for_identity']);
		}

		$data['desired_salary'] = reformat_currency_rec($data['desired_salary']);

		if (isset($data['from_date'])) {
			$from_date = $data['from_date'];
			unset($data['from_date']);
		}

		if (isset($data['to_date'])) {
			$to_date = $data['to_date'];
			unset($data['to_date']);
		}

		if (isset($data['company'])) {
			$company = $data['company'];
			unset($data['company']);
		}

		if (isset($data['position'])) {
			$position = $data['position'];
			unset($data['position']);
		}

		if (isset($data['contact_person'])) {
			$contact_person = $data['contact_person'];
			unset($data['contact_person']);
		}

		if (isset($data['salary'])) {
			$salary = $data['salary'];
			unset($data['salary']);
		}

		if (isset($data['reason_quitwork'])) {
			$reason_quitwork = $data['reason_quitwork'];
			unset($data['reason_quitwork']);
		}

		if (isset($data['job_description'])) {
			$job_description = $data['job_description'];
			unset($data['job_description']);
		}

		if (isset($data['literacy_from_date'])) {
			$literacy_from_date = $data['literacy_from_date'];
			unset($data['literacy_from_date']);
		}

		if (isset($data['literacy_to_date'])) {
			$literacy_to_date = $data['literacy_to_date'];
			unset($data['literacy_to_date']);
		}

		if (isset($data['diploma'])) {
			$diploma = $data['diploma'];
			unset($data['diploma']);
		}

		if (isset($data['training_places'])) {
			$training_places = $data['training_places'];
			unset($data['training_places']);
		}

		if (isset($data['specialized'])) {
			$specialized = $data['specialized'];
			unset($data['specialized']);
		}

		if (isset($data['training_form'])) {
			$training_form = $data['training_form'];
			unset($data['training_form']);
		}

		if (isset($data['relationship'])) {
			$relationship = $data['relationship'];
			unset($data['relationship']);
		}

		if (isset($data['name'])) {
			$name = $data['name'];
			unset($data['name']);
		}

		if (isset($data['fi_birthday'])) {
			$fi_birthday = $data['fi_birthday'];
			unset($data['fi_birthday']);
		}

		if (isset($data['job'])) {
			$job = $data['job'];
			unset($data['job']);
		}

		if (isset($data['address'])) {
			$address = $data['address'];
			unset($data['address']);
		}

		if (isset($data['phone'])) {
			$phone = $data['phone'];
			unset($data['phone']);
		}

		if (isset($data['skill_name'])) {
			$skill_name = $data['skill_name'];
			unset($data['skill_name']);
		}

		if (isset($data['skill_description'])) {
			$skill_description = $data['skill_description'];
			unset($data['skill_description']);
		}

		if (isset($data['skill'])) {
			$data['skill'] = implode(',', $data['skill']);
		}

		$data['doj'] = to_sql_date($data['doj']);


		$this->db->where('id', $id);
		$this->db->update(db_prefix() . 'rec_candidate', $data);

		$this->db->where('candidate', $id);
		$this->db->delete('cd_work_experience');
		foreach ($from_date as $key => $val) {
			if ($from_date[$key] != '') {

				if (!$this->check_format_date($val)) {
					$val = to_sql_date($val);
				}
				if (!$this->check_format_date($to_date[$key])) {
					$to_date[$key] = to_sql_date($to_date[$key]);
				}

				$this->db->insert(db_prefix() . 'cd_work_experience', [
					'candidate' => $id,
					'from_date' => $val,
					'to_date' => $to_date[$key],
					'company' => $company[$key],
					'position' => $position[$key],
					'contact_person' => $contact_person[$key],
					'salary' => $salary[$key],
					'reason_quitwork' => $reason_quitwork[$key],
					'job_description' => $job_description[$key],
				]);
			}
		}

		$this->db->where('candidate', $id);
		$this->db->delete('cd_literacy');
		foreach ($literacy_from_date as $key => $val) {
			if ($literacy_from_date[$key] != '') {

				if (!$this->check_format_date($val)) {
					$val = to_sql_date($val);
				}

				if (!$this->check_format_date($literacy_to_date[$key])) {
					$literacy_to_date[$key] = to_sql_date($literacy_to_date[$key]);
				}

				$this->db->insert(db_prefix() . 'cd_literacy', [
					'candidate' => $id,
					'literacy_from_date' => $val,
					'literacy_to_date' => $literacy_to_date[$key],
					'diploma' => $diploma[$key],
					'training_places' => $training_places[$key],
					'specialized' => $specialized[$key],
					'training_form' => $training_form[$key],
				]);
			}
		}

		$this->db->where('candidate', $id);
		$this->db->delete('cd_family_infor');
		foreach ($relationship as $key => $val) {
			if ($relationship[$key] != '') {

				if (!$this->check_format_date($fi_birthday[$key])) {
					$fi_birthday[$key] = to_sql_date($fi_birthday[$key]);
				}

				$this->db->insert(db_prefix() . 'cd_family_infor', [
					'candidate' => $id,
					'relationship' => $val,
					'name' => $name[$key],
					'fi_birthday' => $fi_birthday[$key],
					'job' => $job[$key],
					'address' => $address[$key],
					'phone' => $phone[$key],
				]);
			}
		}

		$this->db->where('candidate', $id);
		$this->db->delete('cd_skill');
		foreach ($skill_name as $key => $val) {
			if ($skill_name[$key] != '') {
				$this->db->insert(db_prefix() . 'cd_skill', [
					'candidate' => $id,
					'skill_name' => $val,
					'skill_description' => $skill_description[$key],
				]);
			}
		}

		$this->db->where('rel_id', $id);
		$this->db->where('rel_type', 'rec_cadidate_avar');
		$avar = $this->db->get(db_prefix() . 'files')->row();

		if ($avar && (isset($_FILES['cd_avar']['name']) && $_FILES['cd_avar']['name'] != '')) {
			if (empty($avar->external)) {
				unlink(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/candidate/avartar/' . $avar->rel_id . '/' . $avar->file_name);
			}
			$this->db->where('id', $avar->id);
			$this->db->delete('tblfiles');

			if (is_dir(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/candidate/' . $avar->rel_id)) {
				// Check if no avars left, so we can delete the folder also
				$other_avars = list_files(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/candidate/' . $avar->rel_id);
				if (count($other_avars) == 0) {
					// okey only index.html so we can delete the folder also
					delete_dir(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/candidate/' . $avar->rel_id);
				}
			}
		}

		return true;
	}

	/**
	 * add interview schedules
	 * @param object $data
	 */
	// public function add_interview_schedules($data) {

	// 	$data['interview_day'] = $data['interview_day'];

	// 	if (!$this->check_format_date($data['interview_day'])) {
	// 		$data['interview_day'] = to_sql_date($data['interview_day']);
	// 	}

	// 	$data['interviewer'] = implode(',', $data['interviewer']);
	// 	$data['added_from'] = get_staff_user_id();
	// 	$data['added_date'] = date('Y-m-d');

	// 	$data['from_hours'] = ($data['interview_day'] . ' ' . $data['from_time'] . ':00');
	// 	$data['to_hours'] = $data['interview_day'] . ' ' . $data['to_time'] . ':00';

	// 	if (!$this->check_format_date($data['interview_day'])) {
	// 		$data['from_hours'] = to_sql_date($data['interview_day']) . ' ' . $data['from_time'] . ':00';
	// 	}

	// 	if (!$this->check_format_date($data['interview_day'])) {
	// 		$data['to_hours'] = to_sql_date($data['interview_day']) . ' ' . $data['to_time'] . ':00';
	// 	}

	// 	if (isset($data['candidate'])) {
	// 		$candidate = $data['candidate'];
	// 		unset($data['candidate']);
	// 	}

	// 	$this->db->insert(db_prefix() . 'rec_interview', $data);
	// 	$insert_id = $this->db->insert_id();
	// 	if ($insert_id) {
	// 		if (count($candidate) > 0) {
	// 			foreach ($candidate as $can) {
	// 				$this->db->insert(db_prefix() . 'cd_interview', [
	// 					'candidate' => $can,
	// 					'interview' => $insert_id,
	// 				]);
	// 			}
	// 		}
	// 		return $insert_id;
	// 	}
	// }


	public function add_interview_schedules($data)
	{
		$insert_id = 0;
		$roundIndices = recruitment_interview_schedule_round_indices($data);

		foreach ($roundIndices as $i) {
			$processed_data = $this->build_interview_schedule_row($data, $i);
			if ($processed_data === null) {
				continue;
			}

			$this->db->insert(db_prefix() . 'rec_interview', $processed_data);
			$insert_id = (int) $this->db->insert_id();

			if ($insert_id > 0) {
				foreach (recruitment_interviewer_ids_to_array($data['interviewer'][$i] ?? '') as $interviewer) {
					add_notification([
						'fromuserid'  => get_staff_user_id(),
						'description' => 'You have Interview Scheduled',
						'link'        => 'recruitment/view_interviews',
						'touserid'    => $interviewer,
					]);
				}
			}
		}

		if ($insert_id > 0 && !empty($data['candidate'])) {
			$this->sync_candidate_status_on_interview_scheduled((int) $data['candidate']);
		}

		return $insert_id;
	}

	/**
	 * @param array<string, mixed> $data
	 * @param int|string $i Round index from POST
	 * @return array<string, mixed>|null
	 */
	private function build_interview_schedule_row($data, $i)
	{
		if (empty($data['interview_day'][$i])) {
			return null;
		}

		$processed_data = [];
		$processed_data['campaign'] = !empty($data['campaign']) ? (int) $data['campaign'] : 0;
		$processed_data['position'] = $data['position'] ?? null;
		$processed_data['candidate'] = $data['candidate'] ?? null;

		$processed_data['interview_day'] = $data['interview_day'][$i];
		if (!$this->check_format_date($processed_data['interview_day'])) {
			$processed_data['interview_day'] = to_sql_date($processed_data['interview_day']);
		}

		$processed_data['interviewer'] = recruitment_interviewer_ids_to_csv($data['interviewer'][$i] ?? '');
		$processed_data['added_from'] = get_staff_user_id();
		$processed_data['added_date'] = date('Y-m-d');
		$processed_data['from_time'] = $data['from_time'][$i] ?? '';
		$processed_data['to_time'] = $data['to_time'][$i] ?? '';
		$processed_data['from_hours'] = $processed_data['interview_day'] . ' ' . $processed_data['from_time'] . ':00';
		$processed_data['to_hours'] = $processed_data['interview_day'] . ' ' . $processed_data['to_time'] . ':00';
		$processed_data['round'] = $data['round'][$i] ?? ((int) $i + 1);
		$processed_data['interview_link'] = trim((string) ($data['interview_link'][$i] ?? ''));

		$roundLabel = (string) $processed_data['round'];
		$processed_data['is_name'] = !empty($data['is_name'])
			? (string) $data['is_name']
			: ('Round ' . $roundLabel);

		return $processed_data;
	}
	/**
	 * update interview schedules
	 * @param  object $data
	 * @param  int $id
	 * @return bool
	 */

	/*public function update_interview_schedules($data, $id)
					  {
						  $data['interview_day'] = to_sql_date($data['interview_day']);
						  $data['interviewer'] = implode(',', $data['interviewer']);
						  $data['added_from'] = get_staff_user_id();
						  $data['added_date'] = date('Y-m-d');

						  $data['from_hours'] = ($data['interview_day'] . ' ' . $data['from_time'] . ':00');
						  $data['to_hours'] = $data['interview_day'] . ' ' . $data['to_time'] . ':00';

						  if (!$this->check_format_date($data['interview_day'])) {
							  $data['from_hours'] = to_sql_date($data['interview_day']) . ' ' . $data['from_time'] . ':00';
						  }

						  if (!$this->check_format_date($data['interview_day'])) {
							  $data['to_hours'] = to_sql_date($data['interview_day']) . ' ' . $data['to_time'] . ':00';
						  }

						  if (isset($data['candidate'])) {
							  $candidate = $data['candidate'];
							  unset($data['candidate']);
						  }
						  $this->db->where('interview', $id);
						  $this->db->delete(db_prefix() . 'cd_interview');

						  if (count($candidate) > 0) {
							  foreach ($candidate as $can) {
								  $this->db->insert(db_prefix() . 'cd_interview', [
									  'candidate' => $can,
									  'interview' => $id,
								  ]);
							  }
						  }

						  $this->db->where('id', $id);
						  $this->db->update(db_prefix() . 'rec_interview', $data);

						  return true;
					  }*/

	public function update_interview_schedules($data, $id)
	{
		$roundIndices = recruitment_interview_schedule_round_indices($data);
		if ($roundIndices === []) {
			return false;
		}

		$first = true;
		foreach ($roundIndices as $i) {
			$processed_data = $this->build_interview_schedule_row($data, $i);
			if ($processed_data === null) {
				continue;
			}

			if ($first) {
				$this->db->where('id', (int) $id);
				$this->db->update(db_prefix() . 'rec_interview', $processed_data);
				$first = false;
			} else {
				$this->db->insert(db_prefix() . 'rec_interview', $processed_data);
			}
		}

		if (!empty($data['candidate'])) {
			$this->sync_candidate_status_on_interview_scheduled((int) $data['candidate']);
		}

		return true;
	}

	/**
	 * delete candidate
	 * @param  int $id
	 * @return bool
	 */
	public function delete_candidate($id)
	{
		$this->db->where('rel_id', $id);
		$this->db->where('rel_type', 'rec_cadidate_file');
		$attachments = $this->db->get('tblfiles')->result_array();
		foreach ($attachments as $attachment) {
			$this->delete_candidate_attachment($attachment['id']);
		}

		$this->db->where('rel_id', $id);
		$this->db->where('rel_type', 'rec_cadidate_avar');
		$avartar = $this->db->get('tblfiles')->result_array();
		foreach ($avartar as $avar) {
			$this->delete_candidate_avar_attachment($avar['id']);
		}

		$this->db->where('candidate', $id);
		$this->db->delete(db_prefix() . 'cd_interview');

		$this->db->where('candidate', $id);
		$this->db->delete(db_prefix() . 'rec_interview');

		$this->db->where('candidate', $id);
		$this->db->delete(db_prefix() . 'rec_interview_feedback');

		$this->db->where('candidate', $id);
		$this->db->delete(db_prefix() . 'cd_skill');

		$this->db->where('candidate', $id);
		$this->db->delete(db_prefix() . 'cd_work_experience');

		$this->db->where('candidate', $id);
		$this->db->delete(db_prefix() . 'cd_literacy');

		$this->db->where('candidate', $id);
		$this->db->delete(db_prefix() . 'cd_family_infor');

		$this->db->where('candidate', $id);
		$this->db->delete(db_prefix() . 'cd_care');

		$this->db->where('candidate', $id);
		$this->db->delete(db_prefix() . 'rec_cd_evaluation');

		$this->db->where('id', $id);
		$this->db->delete(db_prefix() . 'rec_candidate');
		if ($this->db->affected_rows() > 0) {
			return true;
		}

		return false;
	}

	/**
	 * Remove all recruitment candidates and their linked data only (never tblstaff / employees).
	 *
	 * @param bool $delete_interview_schedules Also clear interview schedule rows (rec_interview / cd_interview).
	 * @return array{candidates:int,interviews:int,staff_before:int,staff_after:int}
	 */
	public function purge_all_recruitment_candidates($delete_interview_schedules = true)
	{
		$staff_table = db_prefix() . 'staff';
		$staff_before = (int) $this->db->count_all($staff_table);
		$candidate_count = (int) $this->db->count_all(db_prefix() . 'rec_candidate');

		if ($candidate_count > 50) {
			$summary = $this->purge_all_recruitment_candidates_bulk($delete_interview_schedules, $staff_before, $candidate_count);
		} else {
			$summary = $this->purge_all_recruitment_candidates_one_by_one($delete_interview_schedules, $staff_before);
		}

		$staff_after = (int) $this->db->count_all($staff_table);
		$summary['staff_after'] = $staff_after;

		log_activity(
			'Recruitment purge all candidates: removed '
			. (int) ($summary['candidates'] ?? 0) . ' candidate(s), '
			. (int) ($summary['interviews'] ?? 0) . ' interview schedule(s). Staff count unchanged: '
			. ($staff_before === $staff_after ? 'yes' : 'NO (' . $staff_before . ' -> ' . $staff_after . ')')
		);

		return $summary;
	}

	/**
	 * @return array{candidates:int,interviews:int,staff_before:int,staff_after:int}
	 */
	protected function purge_all_recruitment_candidates_one_by_one($delete_interview_schedules, $staff_before)
	{
		$candidates_deleted = 0;
		$candidate_rows = $this->db->select('id')->from(db_prefix() . 'rec_candidate')->get()->result_array();
		foreach ($candidate_rows as $row) {
			$id = (int) ($row['id'] ?? 0);
			if ($id <= 0) {
				continue;
			}
			if ($this->delete_candidate($id)) {
				$candidates_deleted++;
			}
		}

		$interviews_deleted = 0;
		if ($delete_interview_schedules) {
			$interview_rows = $this->db->select('id')->from(db_prefix() . 'rec_interview')->get()->result_array();
			foreach ($interview_rows as $row) {
				$iv_id = (int) ($row['id'] ?? 0);
				if ($iv_id > 0 && $this->delete_interview_schedule($iv_id)) {
					$interviews_deleted++;
				}
			}
			$this->db->query('DELETE FROM ' . db_prefix() . 'cd_interview');
			$this->db->query('DELETE FROM ' . db_prefix() . 'rec_interview');
		}

		return [
			'candidates' => $candidates_deleted,
			'interviews' => $interviews_deleted,
			'staff_before' => $staff_before,
			'staff_after' => $staff_before,
		];
	}

	/**
	 * Fast purge for large datasets — recruitment tables only (not tblstaff).
	 *
	 * @return array{candidates:int,interviews:int,staff_before:int,staff_after:int}
	 */
	protected function purge_all_recruitment_candidates_bulk($delete_interview_schedules, $staff_before, $candidate_count)
	{
		$prefix = db_prefix();
		$interviews_before = (int) $this->db->count_all($prefix . 'rec_interview');

		$this->db->where_in('rel_type', ['rec_cadidate_file', 'rec_cadidate_avar']);
		$this->db->delete(db_prefix() . 'files');

		$child_tables = [
			'cd_interview',
			'rec_interview_feedback',
			'cd_skill',
			'cd_work_experience',
			'cd_literacy',
			'cd_family_infor',
			'cd_care',
			'rec_cd_evaluation',
		];
		foreach ($child_tables as $table) {
			$full = $prefix . $table;
			if ($this->db->table_exists($full)) {
				$this->db->query('DELETE FROM `' . $full . '`');
			}
		}

		if ($delete_interview_schedules && $this->db->table_exists($prefix . 'rec_interview')) {
			$this->db->query('DELETE FROM `' . $prefix . 'rec_interview`');
		}

		$this->db->query('DELETE FROM `' . $prefix . 'rec_candidate`');

		$interviews_deleted = $delete_interview_schedules ? $interviews_before : 0;

		return [
			'candidates' => $candidate_count,
			'interviews' => $interviews_deleted,
			'staff_before' => $staff_before,
			'staff_after' => $staff_before,
		];
	}

	/**
	 * delete candidate attachment
	 * @param  int $id
	 * @return bool
	 */
	public function delete_candidate_attachment($id)
	{
		$attachment = $this->get_candidate_attachments('', $id);
		$deleted = false;
		if ($attachment) {
			if (empty($attachment->external)) {
				unlink(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/candidate/files/' . $attachment->rel_id . '/' . $attachment->file_name);
			}
			$this->db->where('id', $attachment->id);
			$this->db->delete('tblfiles');
			if ($this->db->affected_rows() > 0) {
				$deleted = true;
			}

			if (is_dir(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/candidate/files/' . $attachment->rel_id)) {
				// Check if no attachments left, so we can delete the folder also
				$other_attachments = list_files(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/candidate/files/' . $attachment->rel_id);
				if (count($other_attachments) == 0) {
					// okey only index.html so we can delete the folder also
					delete_dir(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/candidate/files/' . $attachment->rel_id);
				}
			}
		}

		return $deleted;
	}

	/**
	 * delete candidate avar attachment
	 * @param  int $id
	 * @return bool
	 */
	public function delete_candidate_avar_attachment($id)
	{
		$attachment = $this->get_candidate_avar_attachments('', $id);
		$deleted = false;
		if ($attachment) {
			if (empty($attachment->external)) {
				unlink(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/candidate/avartar/' . $attachment->rel_id . '/' . $attachment->file_name);
			}
			$this->db->where('id', $attachment->id);
			$this->db->delete('tblfiles');
			if ($this->db->affected_rows() > 0) {
				$deleted = true;
			}

			if (is_dir(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/candidate/avartar/' . $attachment->rel_id)) {
				// Check if no attachments left, so we can delete the folder also
				$other_attachments = list_files(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/candidate/avartar/' . $attachment->rel_id);
				if (count($other_attachments) == 0) {
					// okey only index.html so we can delete the folder also
					delete_dir(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/candidate/avartar/' . $attachment->rel_id);
				}
			}
		}

		return $deleted;
	}

	/**
	 * get candidate avar attachments
	 * @param  object $candidate
	 * @param  string $id
	 * @return object
	 */
	public function get_candidate_avar_attachments($candidate, $id = '')
	{
		// If is passed id get return only 1 attachment
		if (is_numeric($id)) {
			$this->db->where('id', $id);
		} else {
			$this->db->where('rel_id', $candidate);
		}
		$this->db->where('rel_type', 'rec_cadidate_avar');
		$result = $this->db->get('tblfiles');
		if (is_numeric($id)) {
			return $result->row();
		}

		return $result->result_array();
	}

	/**
	 * get candidate attachments
	 * @param  object $candidate
	 * @param  string $id
	 * @return object
	 */
	public function get_candidate_attachments($candidate, $id = '')
	{
		// If is passed id get return only 1 attachment
		if (is_numeric($id)) {
			$this->db->where('id', $id);
		} else {
			$this->db->where('rel_id', $candidate);
		}
		$this->db->where('rel_type', 'rec_cadidate_file');
		$result = $this->db->get('tblfiles');
		if (is_numeric($id)) {
			return $result->row();
		}

		return $result->result_array();
	}

	/**
	 * add care candidate
	 * @param object $data
	 */
	public function add_care_candidate($data)
	{
		$data['care_time'] = to_sql_date($data['care_time'], true);
		$data['add_from'] = get_staff_user_id();
		$data['add_time'] = date('Y-m-d H:i:s');
		$this->db->insert(db_prefix() . 'cd_care', $data);
		$insert_id = $this->db->insert_id();
		return $insert_id;
	}

	/**
	 * rating candidate
	 * @param  object $data
	 * @return bool
	 */
	public function rating_candidate($data)
	{
		$rs = 0;
		$assessor = get_staff_user_id();
		$evaluation_date = date('Y-m-d H:i:s');
		$this->db->where('candidate', $data['candidate']);
		$rate = $this->db->get(db_prefix() . 'rec_cd_evaluation')->result_array();
		if (count($rate) > 0) {
			$this->db->where('candidate', $data['candidate']);
			$this->db->delete(db_prefix() . 'rec_cd_evaluation');
		}

		foreach ($data['rating'] as $key => $value) {

			$this->db->insert(db_prefix() . 'rec_cd_evaluation', [
				'criteria' => $key,
				'rate_score' => $value,
				'assessor' => $assessor,
				'evaluation_date' => $evaluation_date,
				'percent' => $data['percent'][$key],
				'candidate' => $data['candidate'],
				'feedback' => $data['feedback'],
				'group_criteria' => $data['group'][$key],
			]);
			if ($this->db->insert_id()) {
				$rs++;
			}
		}
		if ($rs > 0) {
			return true;
		} else {
			return false;
		}
	}

	/**
	 * send mail candidate
	 * @param  object $data
	 * @return bool
	 */
	public function send_mail_candidate($data)
	{
		$staff_id = get_staff_user_id();

		$inbox = array();

		$inbox['to'] = $data['email'];
		$inbox['sender_name'] = get_staff_full_name($staff_id);
		$inbox['subject'] = _strip_tags($data['subject']);
		$inbox['body'] = _strip_tags($data['content']);
		$inbox['body'] = nl2br_save_html($inbox['body']);
		$inbox['date_received'] = date('Y-m-d H:i:s');
		$inbox['from_email'] = get_staff_email_by_id_rec($staff_id);

		if (strlen(get_option('smtp_host')) > 0 && strlen(get_option('smtp_password')) > 0 && strlen(get_option('smtp_username')) > 0) {

			$ci = &get_instance();
			$ci->email->initialize();
			$ci->load->library('email');
			$ci->email->clear(true);
			$ci->email->from($inbox['from_email'], $inbox['sender_name']);
			$ci->email->to($inbox['to']);

			$ci->email->subject($inbox['subject']);
			$ci->email->message($inbox['body']);

			$ci->email->send(true);
		}

		$care = array();
		$care['care_time'] = $inbox['date_received'];
		$care['add_from'] = $staff_id;
		$care['add_time'] = $inbox['date_received'];
		$care['candidate'] = $data['candidate'];
		$care['care_result'] = 'Sent';
		$care['type'] = 'send_mail';
		$this->db->insert(db_prefix() . 'cd_care', $care);

		return true;
	}

	/**
	 * send mail list candidate
	 * @param  object $data
	 * @return object
	 */
	public function send_mail_list_candidate($data)
	{
		$staff_id = get_staff_user_id();

		$inbox = array();

		$inbox['to'] = implode(',', $data['email']);
		$inbox['sender_name'] = get_staff_full_name($staff_id);
		$inbox['subject'] = _strip_tags($data['subject']);
		$inbox['body'] = _strip_tags($data['content']);
		$inbox['body'] = nl2br_save_html($inbox['body']);
		$inbox['date_received'] = date('Y-m-d H:i:s');
		$inbox['from_email'] = get_staff_email_by_id_rec($staff_id);

		if (strlen(get_option('smtp_host')) > 0 && strlen(get_option('smtp_password')) > 0 && strlen(get_option('smtp_username')) > 0) {

			$ci = &get_instance();
			$ci->email->initialize();
			$ci->load->library('email');
			$ci->email->clear(true);
			$ci->email->from($inbox['from_email'], $inbox['sender_name']);
			$ci->email->to($inbox['to']);

			$ci->email->subject($inbox['subject']);
			$ci->email->message($inbox['body']);

			$ci->email->send(true);
		}

		$care = array();
		foreach ($data['candidate'] as $cd) {
			$care['care_time'] = $inbox['date_received'];
			$care['add_from'] = $staff_id;
			$care['add_time'] = $inbox['date_received'];
			$care['candidate'] = $cd;
			$care['care_result'] = 'Sent';
			$care['type'] = 'send_mail';
			$this->db->insert(db_prefix() . 'cd_care', $care);
		}

		return true;
	}

	/**
	 * check candidate interview
	 * @param  object $data
	 * @return object
	 */
	public function check_candidate_interview($data)
	{
		$data['interview_day'] = to_sql_date($data['interview_day']);
		$cd = $data['candidate'];

		$from_hours = $data['interview_day'] . ' ' . $data['from_time'] . ':00';
		$to_hours = $data['interview_day'] . ' ' . $data['to_time'] . ':00';

		if (!isset($data['id'])) {
			$list = $this->db->query('SELECT * FROM tblrec_interview ri LEFT JOIN tblcd_interview ON tblcd_interview.interview = ri.id WHERE tblcd_interview.candidate = ' . $cd . ' AND (((ri.from_hours <= "' . $from_hours . '") AND (ri.to_hours >= "' . $from_hours . '")) OR  ((ri.from_hours <= "' . $to_hours . '") AND (ri.to_hours >= "' . $to_hours . '")) OR  ((ri.from_hours >= "' . $from_hours . '") AND (ri.to_hours <= "' . $to_hours . '")) )')->result_array();
			return $list;
		} else {
			$lists = $this->db->query('SELECT * FROM tblrec_interview ri LEFT JOIN tblcd_interview ON tblcd_interview.interview = ri.id WHERE tblcd_interview.candidate = ' . $cd . ' AND ri.id != ' . $data['id'] . ' AND (((ri.from_hours <= "' . $from_hours . '") AND (ri.to_hours >= "' . $from_hours . '")) OR  ((ri.from_hours <= "' . $to_hours . '") AND (ri.to_hours >= "' . $to_hours . '")) OR  ((ri.from_hours >= "' . $from_hours . '") AND (ri.to_hours <= "' . $to_hours . '")) )')->result_array();
			return $lists;
		}
	}

	/**
	 * get list cd
	 * @return object
	 */

	public function get_list_cd()
	{
		$this->db->select('id, CONCAT(candidate_name," ",last_name) as label');
		return $this->db->get(db_prefix() . 'rec_candidate')->result_array();
	}

	/**
	 * get list candidates interview
	 * @param  int $id
	 * @return object
	 */
	public function get_list_candidates_interview($id)
	{
		return $this->db->query('SELECT * FROM tblcd_interview LEFT JOIN tblrec_candidate on tblrec_candidate.id = tblcd_interview.candidate where tblcd_interview.interview = ' . $id)->result_array();
	}

	/**
	 * delete interview schedule
	 * @param  int $id
	 * @return bool
	 */
	public function delete_interview_schedule($id)
	{
		$this->db->where('interview', $id);
		$this->db->delete(db_prefix() . 'cd_interview');

		$this->db->where('id', $id);
		$this->db->delete(db_prefix() . 'rec_interview');
		if ($this->db->affected_rows() > 0) {
			return true;
		}

		return false;
	}

	/**
	 * Remove pending schedule row once interview feedback is submitted for that round.
	 */
	public function remove_interview_schedule_by_candidate_round($candidate_id, $round)
	{
		$candidate_id = (int) $candidate_id;
		$round = (int) $round;
		if ($candidate_id <= 0 || $round <= 0) {
			return false;
		}

		$this->db->where('candidate', $candidate_id);
		$this->db->where('round', $round);
		$row = $this->db->get(db_prefix() . 'rec_interview')->row();
		if (!$row) {
			return false;
		}

		return $this->delete_interview_schedule((int) $row->id);
	}

	/**
	 * get interview schedule
	 * @param  string $id
	 * @return object
	 */
	public function get_interview_schedule($id = '')
	{
		if ($id == '') {
			return $this->db->get(db_prefix() . 'rec_interview')->result_array();
		} else {
			$this->db->where('id', $id);
			$intv_sch = $this->db->get(db_prefix() . 'rec_interview')->row();
			$intv_sch->list_candidate = $this->get_list_candidates_interview($id);

			return $intv_sch;
		}
	}

	/**
	 * add evaluation criteria
	 * @param object $data
	 */
	public function add_evaluation_criteria($data)
	{
		$data['add_from'] = get_staff_user_id();
		$data['add_date'] = date('Y-m-d');
		$this->db->insert(db_prefix() . 'rec_criteria', $data);
		$insert_id = $this->db->insert_id();
		return $insert_id;
	}

	/**
	 * update evaluation criteria
	 * @param  object $data
	 * @param  int $id
	 * @return bool
	 */
	public function update_evaluation_criteria($data, $id)
	{
		$this->db->where('criteria_id', $id);
		$this->db->update(db_prefix() . 'rec_criteria', $data);
		if ($this->db->affected_rows() > 0) {
			return true;
		}
		return false;
	}

	/**
	 * delete evaluation criteria
	 * @param  int $id
	 * @return bool
	 */
	public function delete_evaluation_criteria($id)
	{
		$affected_rows = 0;
		$this->db->where('group_criteria', $id);
		$rs = $this->db->get(db_prefix() . 'rec_criteria')->result_array();
		foreach ($rs as $value) {
			$this->db->where('criteria_id', $value['criteria_id']);
			$this->db->delete(db_prefix() . 'rec_criteria');
			if ($this->db->affected_rows() > 0) {
				$affected_rows++;
			}
		}

		$this->db->where('criteria_id', $id);
		$this->db->delete(db_prefix() . 'rec_criteria');
		if ($this->db->affected_rows() > 0) {
			$affected_rows++;
		}

		if ($affected_rows > 0) {
			return true;
		}
		return false;
	}

	/**
	 * get group evaluation criteria
	 * @param  string $id
	 * @return object
	 */
	public function get_group_evaluation_criteria($id = '')
	{
		if ($id == '') {
			$this->db->where('group_criteria', 0);
			$group = $this->db->get(db_prefix() . 'rec_criteria')->result_array();
		} else {
			$this->db->where('group_criteria', $id);
			$group = $this->db->get(db_prefix() . 'rec_criteria')->row();
		}
		return $group;
	}

	/**
	 * get list child criteria
	 * @return object
	 */
	public function get_list_child_criteria()
	{
		$list_group = $this->get_group_evaluation_criteria();
		$rs = array();
		$list = array();
		$parent = array();
		foreach ($list_group as $gr) {
			$parent[] = $gr;
			$this->db->where('group_criteria', $gr['criteria_id']);
			$rs = $this->db->get(db_prefix() . 'rec_criteria')->result_array();
			foreach ($rs as $value) {
				$parent[] = $value;
			}
		}
		return $parent;
	}

	/**
	 * get criteria by group
	 * @param  int $id
	 * @return object
	 */
	public function get_criteria_by_group($id)
	{
		$this->db->where('group_criteria', $id);
		$rs = $this->db->get(db_prefix() . 'rec_criteria')->result_array();
		return $rs;
	}

	/**
	 * add evaluation form
	 * @param object $data
	 */
	public function add_evaluation_form($data)
	{
		$data['add_from'] = get_staff_user_id();
		$data['add_date'] = date('Y-m-d');

		if (isset($data['job_position'])) {
			$data['position'] = $data['job_position'];
			unset($data['job_position']);
		}

		if (isset($data['group_criteria'])) {
			$group_criteria = $data['group_criteria'];
			unset($data['group_criteria']);
		}

		if (isset($data['evaluation_criteria'])) {
			$evaluation_criteria = $data['evaluation_criteria'];
			unset($data['evaluation_criteria']);
		}

		if (isset($data['percent'])) {
			$percent = $data['percent'];
			unset($data['percent']);
		}

		$this->db->insert(db_prefix() . 'rec_evaluation_form', $data);
		$insert_id = $this->db->insert_id();
		if (isset($insert_id)) {
			foreach ($evaluation_criteria as $key => $value) {
				foreach ($value as $per => $val) {
					$this->db->insert(db_prefix() . 'rec_list_criteria', [
						'evaluation_form' => $insert_id,
						'group_criteria' => $group_criteria[$key],
						'evaluation_criteria' => $val,
						'percent' => $percent[$key][$per],
					]);
				}
			}
			return $insert_id;
		}
	}

	/**
	 * update evaluation form
	 * @param  object $data
	 * @param  int $id
	 * @return bool
	 */
	public function update_evaluation_form($data, $id)
	{

		if (isset($data['job_position'])) {
			$data['position'] = $data['job_position'];
			unset($data['job_position']);
		}

		if (isset($data['group_criteria'])) {
			$group_criteria = $data['group_criteria'];
			unset($data['group_criteria']);
		}

		if (isset($data['evaluation_criteria'])) {
			$evaluation_criteria = $data['evaluation_criteria'];
			unset($data['evaluation_criteria']);
		}

		if (isset($data['percent'])) {
			$percent = $data['percent'];
			unset($data['percent']);
		}

		$this->db->where('form_id', $id);
		$this->db->update(db_prefix() . 'rec_evaluation_form', $data);

		$this->db->where('evaluation_form', $id);
		$this->db->delete(db_prefix() . 'rec_list_criteria');

		foreach ($evaluation_criteria as $key => $value) {
			foreach ($value as $per => $val) {
				$this->db->insert(db_prefix() . 'rec_list_criteria', [
					'evaluation_form' => $id,
					'group_criteria' => $group_criteria[$key],
					'evaluation_criteria' => $val,
					'percent' => $percent[$key][$per],
				]);
			}
		}

		return true;
	}

	/**
	 * delete evaluation form
	 * @param  int $id
	 * @return bool
	 */
	public function delete_evaluation_form($id)
	{
		$affected_rows = 0;

		$this->db->where('form_id', $id);
		$this->db->delete(db_prefix() . 'rec_evaluation_form');
		if ($this->db->affected_rows() > 0) {
			$affected_rows++;
		}

		$this->db->where('evaluation_form', $id);
		$this->db->delete(db_prefix() . 'rec_list_criteria');
		if ($this->db->affected_rows() > 0) {
			$affected_rows++;
		}

		if ($affected_rows > 0) {
			return true;
		}
		return false;
	}

	/**
	 * get list evaluation form
	 * @param  string $id
	 * @return object
	 */
	public function get_list_evaluation_form($id = '')
	{
		if ($id == '') {
			return $this->db->get(db_prefix() . 'rec_evaluation_form')->result_array();
		} else {
			$this->db->where('form_id', $id);
			return $this->db->get(db_prefix() . 'rec_evaluation_form')->row();
		}
	}

	/**
	 * get list criteria edit
	 * @param  int $id
	 * @return object
	 */
	public function get_list_criteria_edit($id)
	{
		$group_criteria = 0;
		$evaluation_criteria = 0;

		$groups = $this->get_group_evaluation_criteria();
		$list_group = $this->db->query('SELECT distinct(tblrec_list_criteria.group_criteria) as id, criteria_title FROM tblrec_list_criteria
                      LEFT JOIN tblrec_criteria on tblrec_criteria.criteria_id = tblrec_list_criteria.group_criteria where tblrec_list_criteria.evaluation_form = ' . $id)->result_array();
		$html = '<div class="new-kpi-group-al">';
		$count_group = 0;
		foreach ($list_group as $gr) {
			$group_criteria++;

			$list_criter = $this->db->query('select evaluation_criteria, criteria_title, percent from tblrec_list_criteria
                        left join tblrec_criteria on tblrec_criteria.criteria_id = tblrec_list_criteria.evaluation_criteria
                         where tblrec_list_criteria.evaluation_form = ' . $id . ' AND tblrec_list_criteria.group_criteria = ' . $gr['id'])->result_array();
			$criterias = $this->get_criteria_by_group($gr['id']);
			$i = 'fa-plus';
			$class = 'success';
			$click = 'new_kpi_group';
			if ($count_group > 0) {
				$i = 'fa-minus';
				$class = 'danger';
				$click = 'remove_kpi_group';
			}

			$html .= '<div id="new_kpi_group" class="col-md-12">
                              <div class="row margin-top-10">
                                <div class="col-md-12">
                                    <label for="group_criteria[' . $count_group . ']" class="control-label"><span class="text-danger">* </span>' . _l('group_criteria') . '</label>
                                      <select onchange="group_criteria_change(this)" name="group_criteria[' . $count_group . ']" class="selectpicker" id="group_criteria[' . $count_group . ']" data-width="100%" data-none-selected-text="' . _l('dropdown_non_selected_tex') . '" required>
                                        <option value=""></option>';
			foreach ($groups as $kpi_coll) {
				$select = '';
				if ($kpi_coll['criteria_id'] == $gr['id']) {
					$select = 'selected';
				}
				$html .= '<option value="' . $kpi_coll['criteria_id'] . '" ' . $select . '> ' . $kpi_coll['criteria_title'] . '</option>';
			}
			$html .= '</select>
                                </div>

                              </div>
                                <br>
                              <div class="row " >

                                <div class="col-md-11 new-kpi-al pull-right margin-left-right-20-0">';
			$count_criter = 0;
			foreach ($list_criter as $li) {
				$evaluation_criteria++;

				$l_i = 'fa-plus';
				$l_class = 'success';
				$l_click = 'new_kpi';
				if ($count_criter > 0) {
					$l_i = 'fa-minus';
					$l_class = 'danger';
					$l_click = 'remove_kpi';
				}

				$html .= '<div id ="new_kpi" class="row padding-bottom-5">';

				$html .= '<div class="col-md-7 padding-right-0">
                                      <label for="evaluation_criteria[' . $count_group . '][' . $count_criter . ']" class="control-label get_id_row " value ="' . $count_criter . '" ><span class="text-danger">* </span>' . _l('evaluation_criteria') . '</label>
                                      <select name="evaluation_criteria[' . $count_group . '][' . $count_criter . ']" class="selectpicker" id="evaluation_criteria[' . $count_group . '][' . $count_criter . ']" data-width="100%" data-none-selected-text="' . _l('dropdown_non_selected_tex') . '" data-sl-id="e_criteria[' . $count_group . ']" required>
                                        <option value=""></option>';
				foreach ($criterias as $cr) {
					$select_cr = '';
					if ($cr['criteria_id'] == $li['evaluation_criteria']) {
						$select_cr = 'selected';
					}
					$html .= '<option value="' . $cr['criteria_id'] . '" ' . $select_cr . '> ' . $cr['criteria_title'] . '</option>';
				}

				$html .= '</select>
                                    </div>

                                    <div class="col-md-3 padding-right-0">
                                      <label for="percent[' . $count_group . '][' . $count_criter . ']" class="control-label"><span class="text-danger">* </span>' . _l('proportion') . '</label>
                                      <input type="number" id="percent[' . $count_group . '][' . $count_criter . ']" name="percent[' . $count_group . '][' . $count_criter . ']" class="form-control" min="1" max="100" step="1" value="' . $li['percent'] . '" aria-invalid="false" required>
                                    </div>
                                    <div class="col-md-1 lightheight-84-nowrap" name="button_add_kpi">
                                      <button name="add" class="btn ' . $l_click . ' btn-' . $l_class . ' border-radius-20" data-ticket="true" type="button"><i class="fa ' . $l_i . '"></i></button>
                                    </div>
                                  </div>';
				$count_criter++;
			}
			$html .= '</div>

                              </div>

                              <div class="row">
                                <div class="col-md-2 lightheight-84-nowrap" name="button_add_kpi_group">
                                        <button name="add_kpi_group" class="btn ' . $click . ' btn-' . $class . ' border-radius-20" data-ticket="true" type="button"><i class="fa ' . $i . '"></i></button>
                                </div>
                              </div>

                            </div>';

			$count_group++;
		}

		$result = [];
		$result['html'] = $html;
		$result['group_criteria'] = $group_criteria;
		$result['evaluation_criteria'] = $evaluation_criteria;

		return $result;
	}

	/**
	 * get evaluation form by position
	 * @param  string $position
	 * @return object
	 */
	public function get_evaluation_form_by_position($position = '')
	{
		$this->db->where('position', $position);
		$e_form = $this->db->get(db_prefix() . 'rec_evaluation_form')->row();

		if (!isset($e_form)) {
			$this->db->where('position', 0);
			$e_form = $this->db->get(db_prefix() . 'rec_evaluation_form')->row();
		}

		if ($e_form) {
			$rs['groups'] = $this->db->query('SELECT distinct(tblrec_list_criteria.group_criteria) as id, criteria_title FROM tblrec_list_criteria
                          LEFT JOIN tblrec_criteria on tblrec_criteria.criteria_id = tblrec_list_criteria.group_criteria where tblrec_list_criteria.evaluation_form = ' . $e_form->form_id)->result_array();

			$rs['criteria'] = $this->db->query('select tblrec_list_criteria.group_criteria as group_cr, evaluation_criteria, criteria_title, percent from tblrec_list_criteria
                            left join tblrec_criteria on tblrec_criteria.criteria_id = tblrec_list_criteria.evaluation_criteria
                             where tblrec_list_criteria.evaluation_form = ' . $e_form->form_id)->result_array();
			return $rs;
		} else {
			return '';
		}
	}

	/**
	 * get cd evaluation
	 * @param  object $candidate
	 * @return object
	 */
	public function get_cd_evaluation($candidate)
	{
		$this->db->where('candidate', $candidate);
		return $this->db->get(db_prefix() . 'rec_cd_evaluation')->result_array();
	}

	/**
	 * get interview by candidate
	 * @param  object $candidate
	 * @return object
	 */
	public function get_interview_by_candidate($candidate)
	{
		return $this->db->query('SELECT * FROM tblcd_interview LEFT JOIN tblrec_interview on tblrec_interview.id = tblcd_interview.interview where tblcd_interview.candidate = ' . $candidate)->result_array();
	}

	/**
	 * change status candidate
	 * @param  int $status
	 * @param  int $id
	 * @return bool
	 */
	public function change_status_candidate($status, $id)
	{
		$this->db->where('id', $id);
		$this->db->update(db_prefix() . 'rec_candidate', ['status' => $status]);
		if ($this->db->affected_rows() > 0) {
			return true;
		}

		return false;
	}

	/**
	 * add setting tranfer
	 * @param object $data
	 */
	public function add_setting_tranfer($data)
	{
		$data['add_from'] = get_staff_user_id();
		$data['add_date'] = date('Y-m-d');
		if (isset($data['email_to'])) {
			$data['email_to'] = implode(',', $data['email_to']);
		}

		$this->db->insert(db_prefix() . 'rec_set_transfer_record', $data);
		$insert_id = $this->db->insert_id();
		if (isset($insert_id)) {
			return $insert_id;
		}
	}

	/**
	 * update setting tranfer
	 * @param  object $data
	 * @param  int $id
	 * @return bool
	 */
	public function update_setting_tranfer($data, $id)
	{
		$rs = 0;
		if (isset($data['email_to'])) {
			$data['email_to'] = implode(',', $data['email_to']);
		}

		$this->db->where('rel_id', $id);
		$this->db->where('rel_type', 'rec_set_transfer');
		$avar = $this->db->get(db_prefix() . 'files')->row();

		if ($avar && (isset($_FILES['attachment']['name']) && $_FILES['attachment']['name'] != '')) {
			if (empty($avar->external)) {
				unlink(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/set_transfer/' . $avar->rel_id . '/' . $avar->file_name);
			}
			$this->db->where('id', $avar->id);
			$this->db->delete('tblfiles');
			if ($this->db->affected_rows() > 0) {
				$rs++;
			}

			if (is_dir(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/set_transfer/' . $avar->rel_id)) {
				// Check if no avars left, so we can delete the folder also
				$other_avars = list_files(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/set_transfer/' . $avar->rel_id);
				if (count($other_avars) == 0) {
					// okey only index.html so we can delete the folder also
					delete_dir(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/set_transfer/' . $avar->rel_id);
				}
			}
		}

		$this->db->where('set_id', $id);
		$this->db->update(db_prefix() . 'rec_set_transfer_record', $data);
		if ($this->db->affected_rows() > 0) {
			$rs++;
		}

		if ($rs > 0) {
			return true;
		}
		return false;
	}

	/**
	 * delete setting tranfer
	 * @param  int $id
	 * @return object
	 */
	public function delete_setting_tranfer($id)
	{
		$rs = 0;
		$this->db->where('set_id', $id);
		$this->db->delete(db_prefix() . 'rec_set_transfer_record');
		if ($this->db->affected_rows() > 0) {
			$rs++;
		}

		$this->db->where('rel_id', $id);
		$this->db->where('rel_type', 'rec_set_transfer');
		$avar = $this->db->get(db_prefix() . 'files')->row();

		if ($avar) {
			if (empty($avar->external)) {
				unlink(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/set_transfer/' . $avar->rel_id . '/' . $avar->file_name);
			}
			$this->db->where('id', $avar->id);
			$this->db->delete('tblfiles');
			if ($this->db->affected_rows() > 0) {
				$rs++;
			}

			if (is_dir(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/set_transfer/' . $avar->rel_id)) {
				// Check if no avars left, so we can delete the folder also
				$other_avars = list_files(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/set_transfer/' . $avar->rel_id);
				if (count($other_avars) == 0) {
					// okey only index.html so we can delete the folder also
					delete_dir(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/set_transfer/' . $avar->rel_id);
				}
			}
		}

		if ($rs > 0) {
			return true;
		}
		return false;
	}

	/**
	 * get list set transfer
	 * @param  boolean $id
	 * @return object
	 */
	public function get_list_set_transfer($id = false)
	{
		if (is_numeric($id)) {
			$this->db->where('set_id', $id);
			return $this->db->get(db_prefix() . 'rec_set_transfer_record')->row();
		}

		if ($id == false) {
			return $this->db->get(db_prefix() . 'rec_set_transfer_record')->result_array();
		}
	}

	/**
	 * get step transfer setting
	 * @return object
	 */
	public function get_step_transfer_setting()
	{
		return $this->db->query('SELECT * FROM tblrec_set_transfer_record order by tblrec_set_transfer_record.order ASC;')->result_array();
	}

	/**
	 * action transfer hr
	 * @param  object $data
	 * @return object
	 */
	public function action_transfer_hr($data)
	{

		$this->db->where('rel_id', $data['id']);
		$this->db->where('rel_type', 'rec_set_transfer');
		$file = $this->db->get(db_prefix() . 'files')->row();

		$inbox = array();

		$inbox['to'] = $data['email'];
		$inbox['sender_name'] = get_option('companyname');
		$inbox['subject'] = _strip_tags($data['subject']);
		$inbox['body'] = _strip_tags($data['content']);
		$inbox['body'] = nl2br_save_html($inbox['body']);
		$inbox['date_received'] = date('Y-m-d H:i:s');
		$inbox['from_email'] = get_option('smtp_email');

		if (strlen(get_option('smtp_host')) > 0 && strlen(get_option('smtp_password')) > 0 && strlen(get_option('smtp_username')) > 0) {

			$ci = &get_instance();
			$ci->email->initialize();
			$ci->load->library('email');
			$ci->email->clear(true);
			$ci->email->from($inbox['from_email'], $inbox['sender_name']);
			$ci->email->to($inbox['to']);

			$ci->email->subject($inbox['subject']);
			$ci->email->message($inbox['body']);

			if ($file) {
				$attachment_url = site_url(RECRUITMENT_PATH . 'set_transfer/' . $data['id'] . '/' . $file->file_name);
				$ci->email->attach($attachment_url);
			}

			$ci->email->send(true);
		}
	}

	/**
	 * get rec dashboard count
	 * @return object
	 */
	public function get_rec_dashboard_count()
	{
		$rs = [];

		$total = $this->db->query('Select * from tblrec_campaign')->result_array();
		$inprogress = $this->db->query('Select * from tblrec_campaign where cp_status = 3')->result_array();
		$planning = $this->db->query('Select * from tblrec_campaign where cp_status = 1')->result_array();
		$finish = $this->db->query('Select * from tblrec_campaign where cp_status = 4')->result_array();
		$candidate_need = $this->db->query('Select amount_recruiment from tblrec_proposal')->result_array();
		$recruited = $this->db->query('Select * from tblrec_candidate where status = 6')->result_array();
		$upcomming_intv = $this->get_upcoming_interview();

		$rs['candidate_need'] = 0;
		foreach ($candidate_need as $cd) {
			$rs['candidate_need'] += $cd['amount_recruiment'];
		}

		$rs['recruiting'] = 0;
		foreach ($inprogress as $cd) {
			$rs['recruiting'] += $cd['cp_amount_recruiment'];
		}

		$rs['upcomming_intv'] = count($upcomming_intv);
		$rs['recruited'] = count($recruited);
		$rs['total'] = count($total);
		$rs['inprogress'] = count($inprogress);
		$rs['planning'] = count($planning);
		$rs['finish'] = count($finish);

		return $rs;
	}

	/**
	 * rec plan chart by status
	 * @return object
	 */
	public function rec_plan_chart_by_status()
	{
		$plans = $this->get_rec_proposal();

		$chart = [];
		$status_1 = ['name' => _l('planning'), 'color' => '#777', 'y' => 0, 'z' => 100];
		$status_2 = ['name' => _l('approved'), 'color' => '#ff6f00', 'y' => 0, 'z' => 100];
		$status_3 = ['name' => _l('made_finish'), 'color' => '#03a9f4', 'y' => 0, 'z' => 100];
		$status_4 = ['name' => _l('reject'), 'color' => '#fc2d42', 'y' => 0, 'z' => 100];

		foreach ($plans as $pl) {

			if ($pl['status'] == 1) {
				$status_1['y'] += 1;
			} elseif ($pl['status'] == 2) {
				$status_2['y'] += 1;
			} elseif ($pl['status'] == 3) {
				$status_3['y'] += 1;
			} elseif ($pl['status'] == 4) {
				$status_4['y'] += 1;
			}
		}

		if ($status_1['y'] > 0) {
			array_push($chart, $status_1);
		}
		if ($status_2['y'] > 0) {
			array_push($chart, $status_2);
		}
		if ($status_3['y'] > 0) {
			array_push($chart, $status_3);
		}
		if ($status_4['y'] > 0) {
			array_push($chart, $status_4);
		}

		return $chart;
	}

	/**
	 * rec campaign chart by status
	 * @return object
	 */
	public function rec_campaign_chart_by_status()
	{
		$campaign = $this->get_rec_campaign();

		$chart = [];
		$status_1 = ['name' => _l('planning'), 'color' => '#c53da9', 'y' => 0, 'z' => 100];
		$status_2 = ['name' => _l('in_progress'), 'color' => '#28B8DA', 'y' => 0, 'z' => 100];
		$status_3 = ['name' => _l('finish'), 'color' => '#84C529', 'y' => 0, 'z' => 100];
		$status_4 = ['name' => _l('cancel'), 'color' => '#fb3b3b', 'y' => 0, 'z' => 100];

		foreach ($campaign as $cp) {

			if ($cp['cp_status'] == 1) {
				$status_1['y'] += 1;
			} elseif ($cp['cp_status'] == 3) {
				$status_2['y'] += 1;
			} elseif ($cp['cp_status'] == 4) {
				$status_3['y'] += 1;
			} elseif ($cp['cp_status'] == 5) {
				$status_4['y'] += 1;
			}
		}

		if ($status_1['y'] > 0) {
			array_push($chart, $status_1);
		}
		if ($status_2['y'] > 0) {
			array_push($chart, $status_2);
		}
		if ($status_3['y'] > 0) {
			array_push($chart, $status_3);
		}
		if ($status_4['y'] > 0) {
			array_push($chart, $status_4);
		}

		return $chart;
	}

	/**
	 * get upcoming interview
	 * @return object
	 */
	public function get_upcoming_interview()
	{
		return $this->db->query('select * from tblrec_interview where from_hours >= "' . date('Y-m-d H:i:s') . '"')->result_array();
	}

	/**
	 * get form
	 * @param  string $where
	 * @return object
	 */
	public function get_form($where)
	{
		$this->db->where($where);
		return $this->db->get(db_prefix() . 'rec_campaign_form_web')->row();
	}

	/**
	 * add recruitment channel
	 * @param [object $data
	 */
	public function add_recruitment_channel($data)
	{

		if (isset($data['r_form_name'])) {
			$r_form_name = $data['r_form_name'];
		}

		$data['form_data'] = preg_replace('/=\\\\/m', "=''", $data['form_data']);
		if (isset($data['notify_lead_imported'])) {
			$data['notify_lead_imported'] = 1;
		} else {
			$data['notify_lead_imported'] = 0;
		}

		$data = $this->convert_data_campaign($data);
		$data['success_submit_msg'] = nl2br($data['success_submit_msg']);
		$data['form_key'] = app_generate_hash();

		if (isset($data['notify_ids_staff']) && $data['notify_ids_staff'] != null) {
			$data['notify_ids_staff'] = implode(',', $data['notify_ids_staff']);
		}

		if (isset($data['notify_ids_roles']) && $data['notify_ids_roles'] != null) {
			$data['notify_ids_roles'] = implode(',', $data['notify_ids_roles']);
		}

		$data['r_form_name'] = $r_form_name;
		$this->db->insert(db_prefix() . 'rec_campaign_form_web', $data);
		$insert_id = $this->db->insert_id();
		return $insert_id;
	}

	/**
	 * convert data campaign
	 * @param  object $data
	 * @return object
	 */
	public function convert_data_campaign($data)
	{

		$data_out['rec_campaign_id'] = isset($data['rec_campaign_id']) ? $data['rec_campaign_id'] : '';
		$data_out['form_type'] = isset($data['form_type']) ? $data['form_type'] : '';

		$data_out['lead_status'] = isset($data['lead_status']) ? $data['lead_status'] : '';
		$data_out['notify_ids_staff'] = isset($data['notify_ids_staff']) ? $data['notify_ids_staff'] : '';
		$data_out['notify_ids_roles'] = isset($data['notify_ids_roles']) ? $data['notify_ids_roles'] : '';
		$data_out['form_key'] = isset($data['form_key']) ? $data['form_key'] : '';
		$data_out['notify_lead_imported'] = isset($data['notify_lead_imported']) ? $data['notify_lead_imported'] : '';
		$data_out['notify_type'] = isset($data['notify_type']) ? $data['notify_type'] : '';
		$data_out['notify_ids'] = isset($data['notify_ids']) ? $data['notify_ids'] : '';
		$data_out['responsible'] = isset($data['responsible']) ? $data['responsible'] : '';
		$data_out['form_data'] = isset($data['form_data']) ? $data['form_data'] : '';
		$data_out['recaptcha'] = isset($data['recaptcha']) ? $data['recaptcha'] : '';
		$data_out['submit_btn_name'] = isset($data['submit_btn_name']) ? $data['submit_btn_name'] : '';
		$data_out['success_submit_msg'] = isset($data['success_submit_msg']) ? $data['success_submit_msg'] : '';
		$data_out['language'] = isset($data['language']) ? $data['language'] : '';
		$data_out['allow_duplicate'] = isset($data['allow_duplicate']) ? $data['allow_duplicate'] : '';
		$data_out['mark_public'] = isset($data['mark_public']) ? $data['mark_public'] : '';
		$data_out['track_duplicate_field'] = isset($data['track_duplicate_field']) ? $data['track_duplicate_field'] : '';
		$data_out['track_duplicate_field_and'] = isset($data['track_duplicate_field_and']) ? $data['track_duplicate_field_and'] : '';
		$data_out['create_task_on_duplicate'] = isset($data['create_task_on_duplicate']) ? $data['create_task_on_duplicate'] : '';

		return $data_out;
	}

	/**
	 * get recruitment channel
	 * @param  boolean $id
	 * @return object
	 */
	public function get_recruitment_channel($id = false)
	{
		if (is_numeric($id)) {
			$this->db->where('id', $id);

			return $this->db->get(db_prefix() . 'rec_campaign_form_web')->row();
		}

		if ($id == false) {
			return $this->db->query('select * from tblrec_campaign_form_web')->result_array();
		}
	}

	/**
	 * delete recruitment channel
	 * @param  int $id
	 * @return bool
	 */
	public function delete_recruitment_channel($id)
	{
		$this->db->where('id', $id);
		$this->db->delete(db_prefix() . 'rec_campaign_form_web');
		if ($this->db->affected_rows() > 0) {
			return true;
		}
		return false;
	}

	/**
	 * count cv from recruitment channel
	 * @param  int $id
	 * @param  object $recruitment_channel
	 * @return object
	 */
	public function count_cv_from_recruitment_channel($id, $recruitment_channel)
	{
		$this->db->where('rec_campaign', $id);
		$this->db->where('recruitment_channel', $recruitment_channel);
		return $this->db->count_all_results(db_prefix() . 'rec_candidate');
	}

	/**
	 * count row all candidate profile
	 * @return object
	 */
	public function count_row_all_candidate_profile()
	{
		return $this->db->count_all('rec_candidate');
	}

	/**
	 * add candidate forms
	 * @param object $data
	 * @param string $form_key
	 */
	public function add_candidate_forms($data, $form_key = '')
	{

		//Remove terms conditions checkbox
		if (isset($data['accept_terms_and_conditions'])) {
			unset($data['accept_terms_and_conditions']);
		}

		$this->db->where('form_key', $form_key);
		$rec_campaign_form_web = $this->db->get(db_prefix() . 'rec_campaign_form_web')->row();
		$count_row = $this->recruitment_model->count_row_all_candidate_profile();

		if (isset($data['birthday'])) {
			$data['birthday'] = $data['birthday'];
			if (!$this->check_format_date($data['birthday'])) {
				$data['birthday'] = to_sql_date($data['birthday']);
			}
		}

		if (isset($data['days_for_identity'])) {

			$data['days_for_identity'] = $data['days_for_identity'];
			if (!$this->check_format_date($data['days_for_identity'])) {
				$data['days_for_identity'] = to_sql_date($data['days_for_identity']);
			}
		}

		/*general candidate code*/
		$sql_where = 'SELECT * FROM ' . db_prefix() . 'rec_candidate order by id desc limit 1';
		$last_candidate_id = $this->db->query($sql_where)->row();

		if ($last_candidate_id) {
			$last_id = (int) ($last_candidate_id->id) + 1;
			$data['candidate_code'] = "WEB_" . $last_id;
		} else {
			$data['candidate_code'] = "WEB_1";
		}

		$data['recruitment_channel'] = 1; /*type: forms*/

		if (isset($data['rec_campaignid'])) {
			$data['rec_campaign'] = $data['rec_campaignid'];
			unset($data['rec_campaignid']);
		}

		if (isset($data['desired_salary'])) {
			$data['desired_salary'] = $data['desired_salary'];
			unset($data['desired_salary']);
		}

		if ($rec_campaign_form_web) {
			$data['status'] = $rec_campaign_form_web->lead_status;
		}

		$data['date_add'] = date('Y-m-d');

		if (isset($data['from_date'])) {
			$from_date = $data['from_date'];

			if (!$this->check_format_date($data['from_date'])) {
				$from_date = to_sql_date($data['from_date']);
			}

			unset($data['from_date']);
		} else {
			$from_date = '';
		}

		if (isset($data['to_date'])) {
			$to_date = $data['to_date'];

			if (!$this->check_format_date($data['to_date'])) {
				$to_date = to_sql_date($data['to_date']);
			}

			unset($data['to_date']);
		} else {
			$to_date = '';
		}

		if (isset($data['company'])) {
			$company = $data['company'];
			unset($data['company']);
		} else {
			$company = '';
		}

		if (isset($data['contact_person'])) {
			$contact_person = $data['contact_person'];
			unset($data['contact_person']);
		} else {
			$contact_person = '';
		}

		if (isset($data['salary'])) {
			$salary = $data['salary'];
			unset($data['salary']);
		} else {
			$salary = '';
		}

		if (isset($data['reason_quitwork'])) {
			$reason_quitwork = $data['reason_quitwork'];
			unset($data['reason_quitwork']);
		} else {

			$reason_quitwork = '';
		}

		if (isset($data['job_description'])) {
			$job_description = $data['job_description'];
			unset($data['job_description']);
		} else {
			$job_description = '';
		}

		if (isset($data['literacy_from_date'])) {
			$literacy_from_date = $data['literacy_from_date'];

			if (!$this->check_format_date($data['literacy_from_date'])) {
				$literacy_from_date = to_sql_date($data['literacy_from_date']);
			}

			unset($data['literacy_from_date']);
		} else {
			$literacy_from_date = '';
		}

		if (isset($data['literacy_to_date'])) {
			$literacy_to_date = $data['literacy_to_date'];

			if (!$this->check_format_date($data['literacy_to_date'])) {
				$literacy_to_date = to_sql_date($data['literacy_to_date']);
			}

			unset($data['literacy_to_date']);
		} else {
			$literacy_to_date = '';
		}

		if (isset($data['diploma'])) {
			$diploma = $data['diploma'];
			unset($data['diploma']);
		}

		if (isset($data['training_places'])) {
			$training_places = $data['training_places'];
			unset($data['training_places']);
		}

		if (isset($data['specialized'])) {
			$specialized = $data['specialized'];
			unset($data['specialized']);
		}

		if (isset($data['training_form'])) {
			$training_form = $data['training_form'];
			unset($data['training_form']);
		}

		if (isset($data['relationship'])) {
			$relationship = $data['relationship'];
			unset($data['relationship']);
		}

		if (isset($data['name'])) {
			$name = $data['name'];
			unset($data['name']);
		}

		if (isset($data['fi_birthday'])) {
			$fi_birthday = $data['fi_birthday'];

			if (!$this->check_format_date($data['fi_birthday'])) {
				$fi_birthday = to_sql_date($data['fi_birthday']);
			}

			unset($data['fi_birthday']);
		} else {
			$fi_birthday = '';
		}

		if (isset($data['job'])) {
			$job = $data['job'];
			unset($data['job']);
		}

		if (isset($data['address'])) {
			$address = $data['address'];
			unset($data['address']);
		}

		if (isset($data['phone'])) {
			$phone = $data['phone'];
			unset($data['phone']);
		}
		if (isset($data['position'])) {
			$position_id = $data['position'];
			unset($data['position']);
		}
		if (isset($data['year_experience'])) {
			$data['year_experience'] = $data['year_experience'];
			unset($data['year_experience']);
		}

		if (isset($data['recruitment_channel'])) {
			$data['recruitment_channel'] = $data['recruitment_channel'];
			unset($data['recruitment_channel']);
		}

		if (isset($data['key'])) {
			unset($data['key']);
		}

		if (isset($data['key'])) {
			unset($data['key']);
		}
		if (isset($data['zip'])) {
			unset($data['zip']);
		}

		if (isset($data['position_id'])) {
			$data['position_id'] = $data['position_id'];
			unset($data['position_id']);
		}

		if (isset($data['skill'])) {
			$data['skill'] = implode(',', $data['skill']);
		}

		$this->db->insert(db_prefix() . 'rec_candidate', $data);
		$insert_id = $this->db->insert_id();

		if ($insert_id) {

			if (isset($position_id)) {

				$this->db->insert(db_prefix() . 'cd_work_experience', [
					'candidate' => $insert_id,
					'from_date' => $from_date,
					'to_date' => $to_date,
					'company' => $company,
					'position' => $position_id,
					'contact_person' => $contact_person,
					'salary' => $salary,
					'reason_quitwork' => $reason_quitwork,
					'job_description' => $job_description,
				]);
			}

			if (isset($diploma)) {

				$this->db->insert(db_prefix() . 'cd_literacy', [

					'candidate' => $insert_id,
					'literacy_from_date' => $literacy_from_date,
					'literacy_to_date' => $literacy_to_date,
					'diploma' => isset($diploma) ? $diploma : '',
					'training_places' => isset($training_places) ? $training_places : '',
					'specialized' => isset($specialized) ? $specialized : '',
					'training_form' => isset($training_form) ? $training_form : '',
				]);
			}

			if (isset($relationship)) {

				$this->db->insert(db_prefix() . 'cd_family_infor', [
					'candidate' => $insert_id,
					'relationship' => isset($training_form) ? $cd_family_infor : '',
					'name' => isset($name) ? $name : '',
					'fi_birthday' => $fi_birthday,
					'job' => isset($job) ? $job : '',
					'address' => isset($address) ? $address : '',
					'phone' => isset($phone) ? $phone : '',
				]);
			}

			/*send notifi to personal related*/

			if ($rec_campaign_form_web->notify_lead_imported == 1) {

				$additional_data = '';
				$mes = 'notify_new_candidate';
				$link = 'recruitment/candidate/' . $insert_id;

				if ($rec_campaign_form_web->notify_type == 'assigned') {
					$notified = add_notification([
						'description' => $mes,
						'touserid' => $rec_campaign_form_web->responsible,
						'link' => $link,
						'additional_data' => serialize([
							$additional_data,
						]),
					]);
					if ($notified) {
						pusher_trigger_notification([$rec_campaign_form_web->responsible]);
					}
				} elseif ($rec_campaign_form_web->notify_type == 'roles') {

					$str_roles = $rec_campaign_form_web->notify_ids_roles;
					if (strlen($str_roles) > 0) {

						$sql_role = 'role IN (' . $str_roles . ')';
						$this->db->where($sql_role);
						$arr_staff = $this->db->get(db_prefix() . 'staff')->result_array();

						if (count($arr_staff) > 0) {
							foreach ($arr_staff as $staff_value) {

								$notified = add_notification([
									'description' => $mes,
									'touserid' => $staff_value['staffid'],
									'link' => $link,
									'additional_data' => serialize([
										$additional_data,
									]),
								]);

								if ($notified) {
									pusher_trigger_notification([$staff_value['staffid']]);
								}
							}
						}
					}
				} elseif ($rec_campaign_form_web->notify_type == 'specific_staff') {
					$str_staff = $rec_campaign_form_web->notify_ids_staff;
					if (strlen($str_staff) > 0) {
						$arr_staff = explode(",", $str_staff);
						foreach ($arr_staff as $staff_value) {

							$notified = add_notification([
								'description' => $mes,
								'touserid' => $staff_value,
								'link' => $link,
								'additional_data' => serialize([
									$additional_data,
								]),
							]);

							if ($notified) {
								pusher_trigger_notification([$staff_value]);
							}
						}
					}
				}
			}

			return $insert_id;
		}
	}

	/**
	 * update recruitment channel
	 * @param  object $data
	 * @param  int $id
	 * @return bool
	 */
	public function update_recruitment_channel($data, $id)
	{
		if (isset($data['r_form_name'])) {
			$r_form_name = $data['r_form_name'];
		}

		$data['form_data'] = preg_replace('/=\\\\/m', "=''", $data['form_data']);
		if (isset($data['notify_lead_imported'])) {
			$data['notify_lead_imported'] = 1;
		} else {
			$data['notify_lead_imported'] = 0;
		}

		$data = $this->convert_data_campaign($data);
		$data['success_submit_msg'] = nl2br($data['success_submit_msg']);
		$data['form_key'] = app_generate_hash();

		if (isset($data['notify_ids_staff']) && $data['notify_ids_staff'] != null) {
			$data['notify_ids_staff'] = implode(',', $data['notify_ids_staff']);
		}

		if (isset($data['notify_ids_roles']) && $data['notify_ids_roles'] != null) {
			$data['notify_ids_roles'] = implode(',', $data['notify_ids_roles']);
		}

		$data['r_form_name'] = $r_form_name;
		$this->db->where('id', $id);
		$this->db->update(db_prefix() . 'rec_campaign_form_web', $data);

		if ($this->db->affected_rows() > 0) {
			return true;
		}
		return false;
	}

	/**
	 * get calendar interview schedule data
	 * @param  [type]  $start
	 * @param  [type]  $end
	 * @param  boolean $filters
	 * @return [type]
	 */
	public function get_calendar_interview_schedule_data($start, $end, $data)
	{
		$data = [];
		$list_interview = $this->get_interview_schedule();

		foreach ($list_interview as $interview) {

			$calendar['title'] = $interview['is_name'];
			$calendar['color'] = '#7cb342';
			$calendar['_tooltip'] = $interview['is_name'] . "\n" . ' Day: ' . _d($interview['interview_day']) . "\n" . ' Start: ' . ($interview['from_time']) . ' End: ' . ($interview['to_time']);

			$calendar['url'] = admin_url('recruitment/interview_schedule/' . $interview['id']);
			$calendar['start'] = $interview['from_hours'];
			$calendar['end'] = $interview['to_hours'];
			array_push($data, $calendar);
		}

		return $data;
	}

	/**
	 * check format date Y-m-d
	 *
	 * @param      String   $date   The date
	 *
	 * @return     boolean
	 */
	public function check_format_date($date)
	{
		if (preg_match("/^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[1-2][0-9]|3[0-1])$/", $date)) {
			return true;
		} else {
			return false;
		}
	}

	/**
	 * do kanban query
	 * @param  [type]  $status
	 * @param  string  $search
	 * @param  integer $page
	 * @param  boolean $count
	 * @param  array   $where
	 * @return [type]
	 */
	public function do_kanban_query($status, $search = '', $page = 1, $count = false, $where = [])
	{
		$candidates_profile_limit = 50;
		$candidate_where = '';

		$this->db->select('*');

		$this->db->from(db_prefix() . 'rec_candidate');
		$this->db->where('status', $status);

		$this->db->where($where);

		if ($candidate_where != '') {
			$this->db->where($candidate_where);
		}

		$this->db->order_by('id', 'desc');

		if ($count == false) {
			if ($page > 1) {
				$page--;
				$position = ($page * $candidates_profile_limit);
				$this->db->limit($candidates_profile_limit, $position);
			} else {
				$this->db->limit($candidates_profile_limit);
			}
		}

		if ($count == false) {
			return $this->db->get()->result_array();
		}

		return $this->db->count_all_results();
	}

	/**
	 * get recruitment channel form rec campaingn
	 * @param  integer $id
	 * @return array
	 */
	public function get_recruitment_channel_form_campaingn($campaingn_id)
	{
		$form_id = '';
		/*get form id from rec_campain*/
		$rec_campain_value = $this->get_rec_campaign($campaingn_id);
		if ($rec_campain_value) {
			$form_id = $rec_campain_value->rec_channel_form_id;
		}

		$this->db->where('id', $form_id);
		$data = $this->db->get(db_prefix() . 'rec_campaign_form_web')->row();
		return $data;
	}

	/**
	 * get skill
	 * @param  boolean $id
	 * @return object
	 */
	public function get_skill($id = false)
	{

		if (is_numeric($id)) {
			$this->db->where('id', $id);

			return $this->db->get(db_prefix() . 'rec_skill')->row();
		}

		if ($id == false) {
			return $this->db->query('select * from tblrec_skill')->result_array();
		}
	}

	/**
	 * add skill
	 * @param object $data
	 */
	public function add_skill($data)
	{
		$this->db->insert(db_prefix() . 'rec_skill', $data);
		$insert_id = $this->db->insert_id();
		return $insert_id;
	}

	/**
	 * update skill
	 * @param  object $data
	 * @param  int $id
	 * @return bool
	 */
	public function update_skill($data, $id)
	{
		$this->db->where('id', $id);
		$this->db->update(db_prefix() . 'rec_skill', $data);
		if ($this->db->affected_rows() > 0) {
			return true;
		}
		return false;
	}

	/**
	 * delete skill
	 * @param  int $id
	 * @return bool
	 */
	public function delete_skill($id)
	{
		$this->db->where('id', $id);
		$this->db->delete(db_prefix() . 'rec_skill');
		if ($this->db->affected_rows() > 0) {
			return true;
		}

		return false;
	}

	/**
	 * do kanban query
	 * @param  [type]  $status
	 * @param  string  $search
	 * @param  integer $page
	 * @param  boolean $count
	 * @param  array   $where
	 * @return [type]
	 */
	public function do_recruitment_portal_search($status, $search = '', $page = 1, $count = false, $where = [])
	{

		$rec_campaign_limit = 10;

		$rec_campaign_where = '';

		$this->db->select('*,' . db_prefix() . 'rec_campaign.company_id');
		$this->db->from(db_prefix() . 'rec_campaign');

		$this->db->join(db_prefix() . 'rec_job_position', '' . db_prefix() . 'rec_job_position.position_id = ' . db_prefix() . 'rec_campaign.cp_position', 'left');

		$this->db->join(db_prefix() . 'rec_company', '' . db_prefix() . 'rec_campaign.company_id = ' . db_prefix() . 'rec_company.id', 'left');

		$this->db->join(db_prefix() . 'job_industry', '' . db_prefix() . 'rec_job_position.industry_id = ' . db_prefix() . 'job_industry.id', 'left');

		$this->db->where('cp_status', '3');

		$this->db->group_start();

		$this->db->like('campaign_code', $search);
		$this->db->or_like('campaign_name', $search);
		$this->db->or_like('cp_proposal', $search);
		$this->db->or_like(db_prefix() . 'rec_job_position.position_name', $search);

		$this->db->or_like('cp_form_work', $search);
		$this->db->or_like('cp_form_work', str_replace(' ', '_', $search));
		$this->db->or_like('cp_workplace', $search);
		$this->db->or_like('cp_salary_from', $search);
		$this->db->or_like('cp_salary_to', $search);
		$this->db->or_like('cp_ages_from', $search);
		$this->db->or_like('cp_ages_to', $search);
		$this->db->or_like('cp_gender', $search);
		$this->db->or_like('cp_literacy', $search);

		$this->db->or_like('cp_experience', $search);
		$this->db->or_like('cp_experience', str_replace(' ', '_', $search));
		$this->db->or_like('company_name', $search);
		$this->db->or_like('company_industry', $search);
		$this->db->or_like('company_address', $search);
		$this->db->or_like('industry_name', $search);
		$this->db->or_like('industry_description', $search);

		$this->db->group_end();

		$this->db->where($where);

		if ($rec_campaign_where != '') {
			$this->db->where($rec_campaign_where);
		}

		$this->db->order_by('cp_id', 'desc');

		if ($count == false) {
			if ($page > 1) {
				$page--;
				$position = ($page * $rec_campaign_limit);
				$this->db->limit($rec_campaign_limit, $position);
			} else {
				$this->db->limit($rec_campaign_limit);
			}
		}

		if ($count == false) {
			$data = $this->db->get()->result_array();

			/*get company logo*/
			foreach ($data as $key => $value) {
				$data[$key]['company_logo'] = RECRUITMENT_PATH . 'no_logo.jpg';
				$data[$key]['alt_logo'] = 'no_logo.jpg';

				if (($value['company_id'] != '') && ($value['company_id'] != 0)) {
					$this->db->where('rel_id', $value['company_id']);
					$this->db->where('rel_type', "rec_company");
					$logo = $this->db->get(db_prefix() . 'files')->row();
					if ($logo) {
						$data[$key]['company_logo'] = RECRUITMENT_PATH . '/company_images/' . $value['company_id'] . '/' . $logo->file_name;
						$data[$key]['alt_logo'] = $logo->file_name;
					}
				}
			}
			return $data;
		}

		return $this->db->count_all_results();
	}

	/**
	 * [do_recruitment_portal_search
	 * @param  [type]  $status
	 * @param  string  $search
	 * @param  integer $page
	 * @param  boolean $count
	 * @param  array   $where
	 * @return [type]
	 */
	public function do_recruitment_show_more_job($status, $search = '', $page = 1, $count = false, $where = [])
	{

		$arr_job = $this->do_recruitment_portal_search($status, $search, $page, $count, $where = []);

		$string_job = '';
		if (count($arr_job) > 0) {
			foreach ($arr_job as $key => $rec_value) {

				$string_job .= '<div class="job" id="job_68268">';

				$string_job .= '<div class="row">';
				$string_job .= '<div class="col-md-12">';
				$string_job .= '<div class="row">';

				$string_job .= '<div class="job_content col-md-12">';

				if (!isset($rec_value["company_id"]) || ($rec_value["company_id"] == "0")) {

					$string_job .= '<div class="job-company-logo col-md-2 hide">';
				} else {
					$string_job .= '<div class="job-company-logo col-md-2 ">';
				}

				$string_job .= '<img class="images_w_table" src="' . site_url($rec_value['company_logo']) . '" alt="' . $rec_value['alt_logo'] . '">';
				$string_job .= '</div>';
				if (!isset($rec_value["company_id"]) || ($rec_value["company_id"] == "0")) {
					$string_job .= '<div class="job__description col-md-7 job__description_margin">';
				} else {
					$string_job .= '<div class="job__description col-md-7 ">';
				}

				$string_job .= '<div class="job__body">';
				$string_job .= '<div class="details">';

				$string_job .= '<h2 class="title"><a class="bold a-color" data-controller="utm-tracking" href="' . site_url("recruitment/recruitment_portal/job_detail/" . $rec_value['cp_id']) . '">' . $rec_value['campaign_name'] . '</a>';
				$string_job .= '</h2>';

				$string_job .= '<div class="salary not-signed-in">';

				$string_job .= '<a class="view-salary text-muted " data-toggle="modal" data-target="#sign-in-modal" rel="nofollow" href="#">' . _l($rec_value['company_name']) . '</a>';
				$string_job .= '</div>';

				$string_job .= '<div class="salary not-signed-in">';

				$string_job .= '<div class="job-bottom">';
				$string_job .= '<div class="tag-list ">';
				if ($rec_value['cp_form_work']) {
					$string_job .= '<a class="job__skill ilabel mkt-track ' . $rec_value['cp_form_work'] . '-color" data-controller="utm-tracking" href="#">
                                                                    <span>
                                                                    ' . _l($rec_value['cp_form_work']) . '
                                                                    </span>
                                                                </a>';
				}

				$string_job .= '<a class="job__skill ilabel-cp-workplace  mkt-track " data-controller="utm-tracking" href="#">

                                                                <span> - ' . $rec_value['cp_workplace'] . '</span>
                                                           		</a>';

				$string_job .= '</div>';

				$string_job .= '</div>';

				$string_job .= '</div>';

				$string_job .= '<div class="salary not-signed-in">';

				$string_job .= '<h5 class="view-salary bold " data-toggle="modal" data-target="#sign-in-modal" rel="nofollow" href="#">' . _l($rec_value['position_name']) . '</h5>';
				$string_job .= '</div>';

				$string_job .= '<div class="job-description">';

				$string_job .= '<p>' . $rec_value['cp_job_description'] . ' ...' . '</p>';
				$string_job .= '</div>';

				$string_job .= '</div>';
				$string_job .= '</div>';

				$string_job .= '</div>';

				$string_job .= '<div class="city_and_posted_date hidden-xs col-md-3">';

				$string_job .= '<div class="feature-view_detail new text ">';
				$string_job .= '<a class="bold a-color text-uppercase" data-controller="utm-tracking" href="' . site_url('recruitment/recruitment_portal/job_detail/' . $rec_value['cp_id']) . '">' . _l('view_detail') . '</a>';
				$string_job .= '</div>';

				if (strtotime(date("Y-m-d")) > strtotime($rec_value['cp_to_date'])) {
					$string_job .= '<div class="feature new text ">' . _l('overdue') . '</div>';
				} else {
					$string_job .= '<div class=""></div>';
				}

				$string_job .= '<div class="distance-time-job-posted">';
				$string_job .= '<span class="distance-time highlight">' .
					$rec_value['cp_from_date'] . ' - ' . $rec_value['cp_to_date'] . '
                                </span>';
				$string_job .= '</div>';

				$string_job .= '</div>';
				$string_job .= '</div>';
				$string_job .= '</div>';

				$string_job .= '</div>';
				$string_job .= '</div> ';

				$string_job .= '</div>';
			}

			$status = true;
		} else {

			$status = false;
		}

		$data = [];
		$data['value'] = $string_job;
		$data['status'] = $status;
		$data['page'] = (int) $page + 1;

		return $data;
	}

	/**
	 * list position by campaign
	 * @param  integer $campaingn_id
	 * @return string
	 */
	public function list_position_by_campaign($campaingn_id)
	{
		$options = '';
		if ($campaingn_id) {
			$this->db->where('cp_id', $campaingn_id);
			$rec_campaign = $this->db->get(db_prefix() . 'rec_campaign')->row();
			if ($rec_campaign) {
				$position = $this->get_job_position($rec_campaign->cp_position);
				if ($position) {
					$options .= '<option value=""></option>';
					$options .= '<option value="' . $position->position_id . '">' . $position->position_name . '</option>';
				}
			}
		} else {
			$position = $this->get_job_position();
			if (count($position) > 0) {
				$options .= '<option value=""></option>';

				foreach ($position as $po_value) {
					$options .= '<option value="' . $po_value['position_id'] . '">' . $po_value['position_name'] . '</option>';
				}
			}
		}
		return $options;
	}

	/**
	 * { recruitment campaign setting }
	 *
	 * @param      <type>   $data   The data
	 *
	 * @return     boolean
	 */
	public function recruitment_campaign_setting($data)
	{

		$val = $data['input_name_status'] == 'true' ? 1 : 0;
		$this->db->where('name', $data['input_name']);
		$this->db->update(db_prefix() . 'options', [
			'value' => $val,
		]);
		if ($this->db->affected_rows() > 0) {
			return true;
		} else {
			return false;
		}
	}

	/**
	 * get skill
	 * @param  boolean $id
	 * @return object
	 */
	public function get_company($id = false)
	{

		if (is_numeric($id)) {
			$this->db->where('id', $id);

			return $this->db->get(db_prefix() . 'rec_company')->row();
		}

		if ($id == false) {
			return $this->db->query('select * from tblrec_company')->result_array();
		}
	}

	/**
	 * add skill
	 * @param object $data
	 */
	public function add_company($data)
	{
		$this->db->insert(db_prefix() . 'rec_company', $data);
		$insert_id = $this->db->insert_id();
		return $insert_id;
	}

	/**
	 * update skill
	 * @param  object $data
	 * @param  int $id
	 * @return bool
	 */
	public function update_company($data, $id)
	{
		$this->db->where('id', $id);
		$this->db->update(db_prefix() . 'rec_company', $data);
		if ($this->db->affected_rows() > 0) {
			return true;
		}
		return false;
	}

	/**
	 * delete skill
	 * @param  int $id
	 * @return bool
	 */
	public function delete_company($id)
	{

		/*delete file*/
		$this->db->where('rel_id', $id);
		$this->db->where('rel_type', 'rec_company');

		$array_file = $this->db->get(db_prefix() . 'files')->result_array();
		if (count($array_file) > 0) {
			foreach ($array_file as $key => $file_value) {
				$this->delete_company_file($file_value['id']);
			}
		}

		$this->db->where('id', $id);
		$this->db->delete(db_prefix() . 'rec_company');
		if ($this->db->affected_rows() > 0) {
			return true;
		}

		return false;
	}

	/**
	 * get company attachments
	 * @param  integer $company_id
	 * @return array
	 */
	public function get_company_attachments($company_id)
	{

		$this->db->order_by('dateadded', 'desc');
		$this->db->where('rel_id', $company_id);
		$this->db->where('rel_type', 'rec_company');

		return $this->db->get(db_prefix() . 'files')->result_array();
	}

	/**
	 * delete company file
	 * @param  integer $attachment_id
	 * @return boolean
	 */
	public function delete_company_file($attachment_id)
	{
		$deleted = false;
		$attachment = $this->get_company_attachments_delete($attachment_id);

		if ($attachment) {
			if (empty($attachment->external)) {
				if (file_exists(RECRUITMENT_COMPANY_UPLOAD . $attachment->rel_id . '/' . $attachment->file_name)) {
					unlink(RECRUITMENT_COMPANY_UPLOAD . $attachment->rel_id . '/' . $attachment->file_name);
				} else {
					unlink('modules/recruitment/uploads/company_images/' . $attachment->rel_id . '/' . $attachment->file_name);
				}
			}
			$this->db->where('id', $attachment->id);
			$this->db->delete(db_prefix() . 'files');
			if ($this->db->affected_rows() > 0) {
				$deleted = true;
				log_activity('commodity Attachment Deleted [commodityID: ' . $attachment->rel_id . ']');
			}
			if (file_exists(RECRUITMENT_COMPANY_UPLOAD . $attachment->rel_id . '/' . $attachment->file_name)) {
				if (is_dir(RECRUITMENT_COMPANY_UPLOAD . $attachment->rel_id)) {

					// Check if no attachments left, so we can delete the folder also
					$other_attachments = list_files(RECRUITMENT_COMPANY_UPLOAD . $attachment->rel_id);
					if (count($other_attachments) == 0) {
						// okey only index.html so we can delete the folder also
						delete_dir(RECRUITMENT_COMPANY_UPLOAD . $attachment->rel_id);
					}
				}
			} else {
				if (is_dir('modules/recruitment/uploads/company_images/' . $attachment->rel_id)) {

					// Check if no attachments left, so we can delete the folder also
					$other_attachments = list_files('modules/recruitment/uploads/company_images/' . $attachment->rel_id);
					if (count($other_attachments) == 0) {
						// okey only index.html so we can delete the folder also
						delete_dir('modules/recruitment/uploads/company_images/' . $attachment->rel_id);
					}
				}
			}
		}

		return $deleted;
	}

	/**
	 * get company attachments delete
	 * @param  integer $id
	 * @return object
	 */
	public function get_company_attachments_delete($id)
	{

		if (is_numeric($id)) {
			$this->db->where('id', $id);

			return $this->db->get(db_prefix() . 'files')->row();
		}
	}

	/**
	 * get industry
	 * @param  boolean $id
	 * @return array
	 */
	public function get_industry($id = false)
	{

		if (is_numeric($id)) {
			$this->db->where('id', $id);

			return $this->db->get(db_prefix() . 'job_industry')->row();
		}

		if ($id == false) {
			return $this->db->query('select * from tbljob_industry')->result_array();
		}
	}

	/**
	 * add industry
	 * @param array $data
	 */
	public function add_industry($data)
	{
		$this->db->insert(db_prefix() . 'job_industry', $data);
		$insert_id = $this->db->insert_id();
		return $insert_id;
	}

	/**
	 * update industry
	 * @param  array $data
	 * @param  integer $id
	 * @return boolean
	 */
	public function update_industry($data, $id)
	{
		$this->db->where('id', $id);
		$this->db->update(db_prefix() . 'job_industry', $data);
		if ($this->db->affected_rows() > 0) {
			return true;
		}
		return false;
	}

	/**
	 * delete industry
	 * @param  integer $id
	 * @return boolean
	 */
	public function delete_industry($id)
	{

		$this->db->where('id', $id);
		$this->db->delete(db_prefix() . 'job_industry');
		if ($this->db->affected_rows() > 0) {
			return true;
		}

		return false;
	}

	/**
	 * get rec campaign detail
	 * @param  integer $id
	 * @return  object
	 */
	public function get_rec_campaign_detail($id)
	{

		$this->db->where('cp_id', $id);
		$rec_campaign = $this->db->get(db_prefix() . 'rec_campaign')->row();

		if ($rec_campaign) {
			/*get rec job position*/
			$this->db->where('position_id', $rec_campaign->cp_position);
			$rec_job_position = $this->db->get(db_prefix() . 'rec_job_position')->row();

			$rec_campaign->position_name = '';
			$rec_campaign->position_description = '';
			$rec_campaign->industry_name = '';
			$rec_campaign->industry_description = '';

			$rec_campaign->company_name = '';
			$rec_campaign->company_description = '';
			$rec_campaign->company_address = '';
			$rec_campaign->company_industry = '';

			$rec_campaign->company_logo = RECRUITMENT_PATH . 'no_logo.jpg';
			$rec_campaign->alt_logo = 'no_logo.jpg';

			if ($rec_job_position) {
				$rec_campaign->position_name = $rec_job_position->position_name;
				$rec_campaign->position_description = $rec_job_position->position_description;

				/*get job industry*/
				$this->db->where('id', $rec_job_position->industry_id);
				$rec_job_industry = $this->db->get(db_prefix() . 'job_industry')->row();

				if ($rec_job_industry) {
					$rec_campaign->industry_name = $rec_job_industry->industry_name;
					$rec_campaign->industry_description = $rec_job_industry->industry_description;
				}

				/*get job skill*/
				if ($rec_job_position->job_skill) {

					$this->db->where('id IN ' . '(' . $rec_job_position->job_skill . ')');
					$rec_job_skill = $this->db->get(db_prefix() . 'rec_skill')->result_array();

					$rec_campaign->rec_job_skill = $rec_job_skill;
				}

				/*get job company*/
				$this->db->where('id', $rec_campaign->company_id);
				$rec_company = $this->db->get(db_prefix() . 'rec_company')->row();

				if ($rec_company) {
					$rec_campaign->company_name = $rec_company->company_name;
					$rec_campaign->company_description = $rec_company->company_description;
					$rec_campaign->company_address = $rec_company->company_address;
					$rec_campaign->company_industry = $rec_company->company_industry;

					/*get company logo*/

					$this->db->where('rel_id', $rec_campaign->company_id);
					$this->db->where('rel_type', "rec_company");
					$logo = $this->db->get(db_prefix() . 'files')->row();
					if ($logo) {
						$rec_campaign->company_logo = RECRUITMENT_PATH . '/company_images/' . $rec_campaign->company_id . '/' . $logo->file_name;
						$rec_campaign->alt_logo = $logo->file_name;
					}

					/*get job in company*/
					$this->db->select('*,' . db_prefix() . 'rec_campaign.company_id');
					$this->db->from(db_prefix() . 'rec_campaign');

					$this->db->join(db_prefix() . 'rec_job_position', '' . db_prefix() . 'rec_job_position.position_id = ' . db_prefix() . 'rec_campaign.cp_position', 'left');

					$this->db->join(db_prefix() . 'rec_company', '' . db_prefix() . 'rec_campaign.company_id = ' . db_prefix() . 'rec_company.id', 'left');

					$this->db->join(db_prefix() . 'job_industry', '' . db_prefix() . 'rec_job_position.industry_id = ' . db_prefix() . 'job_industry.id', 'left');

					$this->db->where(db_prefix() . 'rec_campaign.company_id', $rec_company->id);
					$this->db->where('cp_id !=', $id);
					$this->db->where('cp_status =', '3');

					$this->db->order_by('cp_id', 'desc');
					$this->db->limit(10);

					$job_in_company = $this->db->get()->result_array();
					/*get company logo*/
					foreach ($job_in_company as $key => $value) {
						$job_in_company[$key]['company_logo'] = RECRUITMENT_PATH . 'no_logo.jpg';
						$job_in_company[$key]['alt_logo'] = 'no_logo.jpg';

						if (($value['company_id'] != '') && ($value['company_id'] != 0)) {
							$this->db->where('rel_id', $value['company_id']);
							$this->db->where('rel_type', "rec_company");
							$logo = $this->db->get(db_prefix() . 'files')->row();
							if ($logo) {
								$job_in_company[$key]['company_logo'] = RECRUITMENT_PATH . '/company_images/' . $value['company_id'] . '/' . $logo->file_name;
								$job_in_company[$key]['alt_logo'] = $logo->file_name;
							}
						}
					}

					$rec_campaign->job_in_company = $job_in_company;
				}
			}
		}
		return $rec_campaign;
	}

	/**
	 * portal send mail to friend
	 * @param  [type] $data
	 * @return [type]
	 */
	public function portal_send_mail_to_friend($data)
	{

		$inbox['body'] = _strip_tags($data['content']);
		$inbox['body'] = nl2br_save_html($inbox['body']);

		$ci = &get_instance();
		$ci->email->initialize();
		$ci->load->library('email');
		$ci->email->clear(true);

		if (strlen(get_option('smtp_host_sms_email')) > 0 && strlen(get_option('smtp_password_sms_email')) > 0 && strlen(get_option('smtp_username_sms_email'))) {

			$ci->email->from(get_option('smtp_email_sms_email'), get_option('companyname'));
		} else {
			$ci->email->from(get_option('smtp_email'), get_option('companyname'));
		}

		$ci->email->to($data['email']);

		$ci->email->message(get_option('email_header') . $inbox['body'] . get_option('email_footer'));

		$ci->email->subject(_strip_tags($data['subject']));

		if ($ci->email->send(true)) {
			return true;
		}
	}

	public function get_tranfer_personnel_file($id)
	{
		$data = [];
		$arr_file = $this->re_get_attachments_file($id, 'rec_set_transfer');

		$htmlfile = '';
		//get file attachment html
		if (isset($arr_file)) {
			$htmlfile = '<div class="row col-md-12" id="attachment_file">';
			foreach ($arr_file as $attachment) {
				$href_url = site_url('modules/recruitment/uploads/set_transfer/' . $attachment['rel_id'] . '/' . $attachment['file_name']) . '" download';
				if (!empty($attachment['external'])) {
					$href_url = $attachment['external_link'];
				}
				$htmlfile .= '<div class="display-block contract-attachment-wrapper">';
				$htmlfile .= '<div class="col-md-10">';
				$htmlfile .= '<div class="col-md-1 mr-5">';
				$htmlfile .= '<a name="preview-btn" onclick="preview_file_tranfer_personnel(this); return false;" rel_id = "' . $attachment['rel_id'] . '" id = "' . $attachment['id'] . '" href="Javascript:void(0);" class="mbot10 btn btn-success pull-left" data-toggle="tooltip" title data-original-title="' . _l("preview_file") . '">';
				$htmlfile .= '<i class="fa fa-eye"></i>';
				$htmlfile .= '</a>';
				$htmlfile .= '</div>';
				$htmlfile .= '<div class=col-md-9>';
				$htmlfile .= '<div class="pull-left"><i class="' . get_mime_class($attachment['filetype']) . '"></i></div>';
				$htmlfile .= '<a href="' . $href_url . '>' . $attachment['file_name'] . '</a>';
				$htmlfile .= '<p class="text-muted">' . $attachment["filetype"] . '</p>';
				$htmlfile .= '</div>';
				$htmlfile .= '</div>';
				$htmlfile .= '<div class="col-md-2 text-right">';
				if (is_admin() || hrm_permissions('recruitment', '', 'delete')) {
					$htmlfile .= '<a href="#" class="text-danger" onclick="delete_tranfer_personnel_attachment(this,' . $attachment['id'] . '); return false;"><i class="fa fa fa-times"></i></a>';
				}
				$htmlfile .= '</div>';
				$htmlfile .= '<div class="clearfix"></div><hr/>';
				$htmlfile .= '</div>';
			}
			$htmlfile .= '</div>';
		}

		$data['htmlfile'] = $htmlfile;

		return $data;
	}

	/**
	 * re get attachments file
	 * @param  [type] $rel_id
	 * @param  [type] $rel_type
	 * @return [type]
	 */
	public function re_get_attachments_file($rel_id, $rel_type, $id = false)
	{
		if (is_numeric($id)) {
			$this->db->where('id', $id);
			$this->db->where('rel_type', $rel_type);
			$result = $this->db->get(db_prefix() . 'files');

			return $result->row();
		}

		if ($id == false) {
			$this->db->order_by('dateadded', 'desc');
			$this->db->where('rel_id', $rel_id);
			$this->db->where('rel_type', $rel_type);

			return $this->db->get(db_prefix() . 'files')->result_array();
		}
	}

	/**
	 * delete transfer personnal attachment file
	 * @param  [type] $attachment_id
	 * @return [type]
	 */
	public function delete_transfer_personnal_attachment_file($id)
	{
		$attachment = $this->re_get_attachments_file('', 'rec_set_transfer', $id);
		$deleted = false;
		if ($attachment) {
			if (empty($attachment->external)) {
				unlink(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/set_transfer/' . $attachment->rel_id . '/' . $attachment->file_name);
			}
			$this->db->where('id', $attachment->id);
			$this->db->delete('tblfiles');
			if ($this->db->affected_rows() > 0) {
				$deleted = true;
			}

			if (is_dir(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/set_transfer/' . $attachment->rel_id)) {
				// Check if no attachments left, so we can delete the folder also
				$other_attachments = list_files(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/set_transfer/' . $attachment->rel_id);
				if (count($other_attachments) == 0) {
					// okey only index.html so we can delete the folder also
					delete_dir(RECRUITMENT_MODULE_UPLOAD_FOLDER . '/set_transfer/' . $attachment->rel_id);
				}
			}
		}

		return $deleted;
	}

	/**
	 * rec add staff
	 * @param  [type] $data
	 * @return [type]
	 */
	public function rec_add_staff($data)
	{
		$data['birthday'] = to_sql_date($data['birthday']);
		$data['days_for_identity'] = to_sql_date($data['days_for_identity']);
		if (isset($data['fakeusernameremembered'])) {
			unset($data['fakeusernameremembered']);
		}
		if (isset($data['fakepasswordremembered'])) {
			unset($data['fakepasswordremembered']);
		}
		if (isset($data['DataTables_Table_3_length'])) {
			unset($data['DataTables_Table_3_length']);
		}
		if (isset($data['DataTables_Table_1_length'])) {
			unset($data['DataTables_Table_1_length']);
		}
		if (isset($data['DataTables_Table_2_length'])) {
			unset($data['DataTables_Table_2_length']);
		}
		if (isset($data['DataTables_Table_11_length'])) {
			unset($data['DataTables_Table_11_length']);
		}
		if (isset($data['DataTables_Table_12_length'])) {
			unset($data['DataTables_Table_12_length']);
		}
		if (isset($data['DataTables_Table_13_length'])) {
			unset($data['DataTables_Table_13_length']);
		}
		// First check for all cases if the email exists.
		$this->db->where('email', $data['email']);
		$email = $this->db->get(db_prefix() . 'staff')->row();
		if ($email) {
			// Avoid hard-crashing the request; caller can show an error if needed.
			return false;
		}
		$data['admin'] = 0;
		if (is_admin()) {
			if (isset($data['administrator'])) {
				$data['admin'] = 1;
				unset($data['administrator']);
			}
		}

		$send_welcome_email = true;
		$original_password = $data['password'];
		if (!isset($data['send_welcome_email'])) {
			$send_welcome_email = false;
		} else {
			unset($data['send_welcome_email']);
		}

		$data['password'] = app_hash_password($data['password']);
		$data['datecreated'] = date('Y-m-d H:i:s');
		if (isset($data['departments'])) {
			$departments = $data['departments'];
			unset($data['departments']);
		}

		$permissions = [];
		if (isset($data['permissions'])) {
			$permissions = $data['permissions'];
			unset($data['permissions']);
		}

		if (isset($data['custom_fields'])) {
			$custom_fields = $data['custom_fields'];
			unset($data['custom_fields']);
		}
		if (isset($data['nationality'])) {
			unset($data['nationality']);
		}
		if ($data['admin'] == 1) {
			$data['is_not_staff'] = 0;
		}

		$this->db->insert(db_prefix() . 'staff', $data);
		$data['lastname'] = '';
		$staffid = $this->db->insert_id();
		if ($staffid) {
			$slug = $data['firstname'] . ' ' . $data['lastname'];

			if ($slug == ' ') {
				$slug = 'unknown-' . $staffid;
			}

			if ($send_welcome_email == true) {
				send_mail_template('staff_created', $data['email'], $staffid, $original_password);
			}

			$this->db->where('staffid', $staffid);
			$this->db->update(db_prefix() . 'staff', [
				'media_path_slug' => slug_it($slug),
			]);

			if (isset($custom_fields)) {
				handle_custom_fields_post($staffid, $custom_fields);
			}
			if (isset($departments)) {
				foreach ($departments as $department) {
					$this->db->insert(db_prefix() . 'staff_departments', [
						'staffid' => $staffid,
						'departmentid' => $department,
					]);
				}
			}

			// Delete all staff permission if is admin we dont need permissions stored in database (in case admin check some permissions)
			$this->rec_update_permissions($data['admin'] == 1 ? [] : $permissions, $staffid);

			log_activity('New Staff Member Added [ID: ' . $staffid . ', ' . $data['firstname'] . ' ' . $data['lastname'] . ']');

			// Get all announcements and set it to read.
			$this->db->select('announcementid');
			$this->db->from(db_prefix() . 'announcements');
			$this->db->where('showtostaff', 1);
			$announcements = $this->db->get()->result_array();
			foreach ($announcements as $announcement) {
				$this->db->insert(db_prefix() . 'dismissed_announcements', [
					'announcementid' => $announcement['announcementid'],
					'staff' => 1,
					'userid' => $staffid,
				]);
			}
			hooks()->do_action('staff_member_created', $staffid);

			return $staffid;
		}

		return false;
	}

	/**
	 * rec update permissions
	 * @param  [type] $permissions
	 * @param  [type] $id
	 * @return [type]
	 */
	public function rec_update_permissions($permissions, $id)
	{
		$this->db->where('staff_id', $id);
		$this->db->delete('staff_permissions');

		$is_staff_member = is_staff_member($id);

		foreach ($permissions as $feature => $capabilities) {
			foreach ($capabilities as $capability) {

				// Maybe do this via hook.
				if ($feature == 'leads' && !$is_staff_member) {
					continue;
				}

				$this->db->insert('staff_permissions', ['staff_id' => $id, 'feature' => $feature, 'capability' => $capability]);
			}
		}

		return true;
	}

	/**
	 * candidate export pdf
	 * @param  [type] $export_candidate
	 * @return [type]
	 */
	public function candidate_export_pdf($export_candidate)
	{
		return app_pdf('export_candidate', module_dir_path(RECRUITMENT_MODULE_NAME, 'libraries/pdf/Export_candidate_pdf.php'), $export_candidate);
	}

	/**
	 * get candidate profile by id
	 * @param  [type] $ids
	 * @return [type]
	 */
	public function get_candidate_profile_by_id($ids)
	{
		$arr_id = implode(",", $ids);

		$this->db->where('id IN (' . $arr_id . ')');
		$candidates = $this->db->get(db_prefix() . 'rec_candidate')->result_array();

		$this->db->where('candidate IN (' . $arr_id . ')');
		$literacy = $this->db->get(db_prefix() . 'cd_literacy')->result_array();

		$candidate_literacy = [];
		foreach ($literacy as $value) {
			$candidate_literacy[$value['candidate']][] = $value;
		}

		$this->db->where('candidate IN (' . $arr_id . ')');
		$work_experience = $this->db->get(db_prefix() . 'cd_work_experience')->result_array();

		$candidate_experience = [];
		foreach ($work_experience as $w_value) {
			$candidate_experience[$w_value['candidate']][] = $w_value;
		}

		$this->db->where('rel_id IN (' . $arr_id . ')');
		$this->db->where('rel_type', 'rec_cadidate_avar');
		$result = $this->db->get(db_prefix() . 'files')->result_array();

		$cadidate_avatar = [];
		foreach ($result as $avatar) {
			$cadidate_avatar[$avatar['rel_id']] = $avatar;
		}

		/*get job skill*/

		$rec_job_skill = $this->db->get(db_prefix() . 'rec_skill')->result_array();
		$rec_skill = [];
		foreach ($rec_job_skill as $value) {
			$rec_skill[$value['id']] = $value['skill_name'];
		}

		//get job name by campaign
		$sql_where = 'SELECT cp.cp_id, jp.position_name FROM ' . db_prefix() . 'rec_campaign as cp
		left join ' . db_prefix() . 'rec_job_position as jp on cp.cp_position = jp.position_id
		';
		$campaigns = $this->db->query($sql_where)->result_array();

		$job_positions = [];
		foreach ($campaigns as $campaign) {
			$job_positions[$campaign['cp_id']] = $campaign['position_name'];
		}

		$data = [];
		$data['candidate'] = $candidates;
		$data['candidate_literacy'] = $candidate_literacy;
		$data['candidate_experience'] = $candidate_experience;
		$data['cadidate_avatar'] = $cadidate_avatar;
		$data['rec_skill'] = $rec_skill;
		$data['job_positions'] = $job_positions;

		return $data;
	}

	/**
	 * get last staff id
	 * @return [type]
	 */
	public function get_last_staff_id()
	{
		$sql_where = "SELECT * FROM " . db_prefix() . "staff
    	order by staffid desc
    	limit 1
    	;";

		$staff = $this->db->query($sql_where)->row();
		if ($staff) {
			return $staff->staffid;
		} else {
			return 1;
		}
	}

	public function get_candidate_position($id)
	{
		$query = "select position from tblrec_interview where candidate = $id";
		$row = $this->db->query($query)->row();

		return $row ? $row->position : null;
	}

	/**
	 * Email onboarding link to the candidate's registered email (status must be Selected).
	 *
	 * @return array{success: bool, message: string, token?: string}
	 */
	public function send_onboarding_link_for_candidate($candidate_id)
	{
		$candidate_id = (int) $candidate_id;
		if ($candidate_id <= 0) {
			return ['success' => false, 'message' => 'Invalid candidate.'];
		}

		$candidate = $this->get_candidates($candidate_id);
		if (!$candidate) {
			return ['success' => false, 'message' => 'Candidate not found.'];
		}

		if ((int) $candidate->status !== 6) {
			return ['success' => false, 'message' => 'Send Link is available only when the candidate status is Selected.'];
		}

		$email = trim((string) $candidate->email);
		if ($email === '') {
			return ['success' => false, 'message' => 'Candidate has no registered email address.'];
		}

		$this->load->model('onboarding_model');
		$staff = $this->db->get_where('tblstaff', ['personal_email' => $email])->row_array();

		if (!$staff) {
			$staffData = [
				'firstname' => (string) $candidate->candidate_name,
				'lastname' => (string) $candidate->last_name,
				'birthday' => !empty($candidate->birthday) ? $candidate->birthday : null,
				'doj' => !empty($candidate->doj) ? $candidate->doj : null,
				'phonenumber' => (string) ($candidate->phonenumber ?? ''),
				'contact_2' => (string) ($candidate->mobile_no_2 ?? ''),
				'current_address' => (string) ($candidate->address ?? ''),
				'city' => (string) ($candidate->city ?? ''),
				'sex' => (string) ($candidate->gender ?? ''),
				'marital_status' => (string) ($candidate->marital_status ?? ''),
				'pin_code' => (string) ($candidate->pin ?? ''),
				'active' => 0,
				'datecreated' => date('Y-m-d H:i:s'),
				'personal_email' => $email,
			];

			$this->db->insert('tblstaff', $staffData);
			$staffid = (int) $this->db->insert_id();
			if ($staffid <= 0) {
				return ['success' => false, 'message' => 'Could not create onboarding profile for the candidate.'];
			}

			$this->onboarding_model->insert_into_tblshift($staffid);
			$this->onboarding_model->add_shift_mon_to_sat($staffid);
			$this->onboarding_model->generate_token_and_insert($staffid);
			$this->onboarding_model->add_onboarding_data_into_tblinfo($staffData, $staffid);
			$staff = $this->db->get_where('tblstaff', ['staffid' => $staffid])->row_array();
		} else {
			$staffid = (int) $staff['staffid'];
			$tokenRow = $this->db->get_where('tblonboard_tokens', ['staffid' => $staffid])->row_array();
			if (!$tokenRow) {
				$this->onboarding_model->generate_token_and_insert($staffid);
			}
		}

		$emailPayload = [
			'firstname' => $staff['firstname'] ?? $candidate->candidate_name,
			'lastname' => $staff['lastname'] ?? $candidate->last_name,
			'personal_email' => $email,
		];

		$tokenRow = $this->db->get_where(db_prefix() . 'onboard_tokens', ['staffid' => $staffid])->row();
		if (!$tokenRow || empty($tokenRow->token)) {
			return ['success' => false, 'message' => 'Onboarding link could not be generated. Please contact support.'];
		}

		$sent = $this->onboarding_model->send_onboarding_email($emailPayload, $staffid);
		if (!$sent) {
			if (defined('APP_DISABLE_EMAIL') && APP_DISABLE_EMAIL) {
				return [
					'success' => false,
					'message' => 'Outbound email is turned off on this environment (127.0.0.1 / local dev). To send for real: in application/config/app-config.php add define(\'APP_FORCE_ENABLE_EMAIL\', true); then configure Setup → Settings → Email (SMTP). Until then, use Copy Link for the onboarding URL.',
				];
			}

			return ['success' => false, 'message' => 'Failed to send email. Check Setup → Settings → Email (SMTP host, user, password).'];
		}

		return [
			'success' => true,
			'message' => 'Onboarding link sent to ' . $email . '.',
			'token' => $tokenRow ? $tokenRow->token : null,
		];
	}

	public function insert_update_feedback($data)
	{
		$check_query = "SELECT * FROM tblrec_interview_feedback WHERE candidate = ? AND round = ? AND added_from = ?";
		$update_array = array('candidate' => $data['candidate'], 'round' => $data['round'], 'added_from' => $data['added_from']);
		$is_data_present = $this->db->query($check_query, $update_array)->result_array();

		$saved = false;
		if ($is_data_present) {
			$this->db->update('tblrec_interview_feedback', $data, $update_array);
			$saved = true;
		} else {
			$saved = (bool) $this->db->insert('tblrec_interview_feedback', $data);
		}

		if ($saved && isset($data['candidate'], $data['round'])) {
			$this->remove_interview_schedule_by_candidate_round($data['candidate'], $data['round']);
			if (!empty($data['recommendation'])) {
				$status = recruitment_candidate_status_from_feedback($data['recommendation']);
				if ($status !== null) {
					$this->change_status_candidate($status, (int) $data['candidate']);
				}
			}
		}

		return $saved;
	}

	/**
	 * Move candidate to Interview when a round is scheduled.
	 */
	public function sync_candidate_status_on_interview_scheduled($candidate_id)
	{
		$candidate_id = (int) $candidate_id;
		if ($candidate_id <= 0) {
			return false;
		}

		return $this->change_status_candidate(3, $candidate_id);
	}

	public function get_all_interview_data($candidate_id)
	{
		$query = $this->db->query("SELECT * FROM tblrec_interview_feedback WHERE candidate = ? ", $candidate_id);
		$data = $query->result_array();
		return $data;
	}

	public function send_interview_email($data)
	{

		// echo '<pre>';
		// print_r($data);
		// die;
		$this->email->set_mailtype("html");

		$all_interviewers = $data['interviewer'];

		// echo count($all_interviewers);die;
		// for ($i = 0; $i < count($all_interviewers); $i++) {

		// 	foreach ($data['interviewer'][$i] as $interviewer) {
		$i = 0;
		//$des = '';
		foreach ($all_interviewers as $subArray) {
			// foreach ($subArray as $ids) {
			foreach ($subArray as $interviewer) {
				
				$interviewer_email = get_staff_email_id($interviewer);
				$startTime = date('Y-m-d H:i:s', strtotime($data['interview_day'][$i] . ' ' . $data['from_time'][$i]));
				$endTime = date('Y-m-d H:i:s', strtotime($data['interview_day'][$i] . ' ' . $data['to_time'][$i]));
				$position = get_rec_position_name($data['position']);
				$scheduled_by = get_staff_full_name($data['scheduled_by']);
				$description = get_candidate_hr_remarks($data['candidate']);
				$attendee = get_staff_full_name($interviewer);
				// $des =  "Hello :" . $attendee . "                Interview Date :" . $data['interview_day'][$i] ."                   Interview Time :". $data['from_time'][$i] . " to " . $data['to_time'][$i] ."        Position :" . $position . "                CV Link :" . get_candidate_cv($data['candidate']) . "                    Scheduled By :" . $scheduled_by . "    HR Remarks :" . $description . "      Interview Link :" . $data['interview_link'][$i] . "      ";
				$des = "Hello " . $attendee . ",<br><br>" .
					"<b>Interview Date:</b> " . $data['interview_day'][$i] . "<br>" .
					"<b>Interview Time:</b> " . $data['from_time'][$i] . " to " . $data['to_time'][$i] . "<br>" .
					"<b>Position:</b> " . $position . "<br>" .
					"<b>CV Link:</b> " . get_candidate_cv($data['candidate']) . "<br>" .
					"<b>Scheduled By:</b> " . $scheduled_by . "<br>" .
					"<b>HR Remarks:</b> " . $description . "<br>" .
					"<b>Interview Link:</b> <a href='" . $data['interview_link'][$i] . "'>Join Interview</a>";


				$eventDetails = [
					'start_time' => $startTime,
					'end_time' => $endTime,
					//'summary' => 'Interview is Scheduled.',
					'summary' => get_candidate_name($data['candidate']) . ' | ' . get_rec_position_name($data['position']) . ' | ' . get_staff_full_name($interviewer) . ' | Round ' . $data['round'][$i],
					//'description' => 'Please take the interview for the candidate',
					'description' => $des, 
					'location' => 'Tech2Globe',
					'attendee_name' => $attendee,
					'attendee_email' => $interviewer_email,
					'organizer_name' => 'T2G Workroom',
					'organizer_email' => 'noreply@t2gworkroom.com'
				];

				// echo '<pre>';
				// print_r($eventDetails);die;
				$this->email->clear(TRUE);

				$this->email->from($eventDetails['organizer_email'], $eventDetails['organizer_name']);

				$this->email->to(get_staff_email_id($interviewer));
			
				$this->email->subject(  get_candidate_name($data['candidate']) . ' | ' . get_rec_position_name($data['position']) . ' | ' . get_staff_full_name($interviewer) . ' | Round ' . $data['round'][$i] );

				$icsContent = $this->createICS($eventDetails);
				$message = '<!DOCTYPE html>
				<html lang="en">
				<head>
					<meta charset="UTF-8">
					<meta http-equiv="X-UA-Compatible" content="IE=edge">
					<meta name="viewport" content="width=device-width, initial-scale=1.0">
					<title>Performance review</title>
				</head>
				<body>
					<p> Hello ' . $attendee . ' ,  <br><br>
					<b>Interview Date :</b> ' . $data['interview_day'][$i] . '<br>
					<b>Interview Time :</b> ' . $data['from_time'][$i] . ' to ' . $data['to_time'][$i] . '<br>
					<b>Position :</b> ' . $position . '<br>
					<b>CV Link :</b> <a href = "' . get_candidate_cv($data['candidate']) . '">Click Here</a><br>
					<b>Scheduled By :</b> ' . $scheduled_by . '<br>
					<b>HR Remarks :</b> ' . $description . ' <br><br>
					
					<b>Interview Link:</b> <a href = "' . $data['interview_link'][$i] . '">Click Here</a> <br>
					<em>NOTE: Kindly share your remarks of the interview using Workroom. Don\'t respond on this email.</em></p>
				</body>
				</html>
				';
				$mime = "text/x-vCalendar";
				// Attach the iCalendar file
				$this->email->attach($icsContent, 'attachment', 'invite.ics', 'text/calendar; charset=utf-8; method=REQUEST',$mime);

				$this->email->message($message);


				sleep(2);  // Delay for 1 second
				// echo $message. "\n";
				$this->db->select('id');
				$this->db->from('tblrec_interview_feedback');
				$this->db->where('candidate', $data['candidate']);
				$this->db->where('round', $data['round'][$i]);
				$result = $this->db->get();

				if($result->num_rows() == 0){
					if ($this->email->send()) {
						log_message('error', 'Email sent successfully!');
					} else {
						log_message('error', $this->email->print_debugger());
					}
				}

				// Optional: Delay between sends to avoid hitting rate limits

				// Clear the email settings for the next iteration

			}
			$i++;

		}

		// die;


	}

	public function send_interview_email_to_user($data)
	{
		$all_interviewers = $data['interviewer'];
		$i = 0;

		foreach ($all_interviewers as $subArray) {
			foreach ($subArray as $interviewer) {

				// Retrieve necessary data
				$interviewer_email = get_staff_email_id($interviewer);
				$startTime = date('Y-m-d H:i:s', strtotime($data['interview_day'][$i] . ' ' . $data['from_time'][$i]));
				$endTime = date('Y-m-d H:i:s', strtotime($data['interview_day'][$i] . ' ' . $data['to_time'][$i]));
				$position = get_rec_position_name($data['position']);
				$candidate_name = get_candidate_name($data['candidate']);
				$candidate_email = get_candidate_email($data['candidate']);
				$scheduled_by = get_staff_full_name($data['scheduled_by']);
				$interview_link = $data['interview_link'][$i] ?? '';
				$round = $data['round'][$i] ?? '';

				// Email content
				if ($interview_link !== '') {
					$message = "
						<html>
						<head>
							<title>Interview Schedule</title>
						</head>
						<body>
							<p>Hello {$candidate_name},</p>
							<p>Your online interview is scheduled for the role of <b>{$position}</b>. The details are as follows:</p>
							<p>
								<b>Interview Date:</b> {$data['interview_day'][$i]}<br>
								<b>Interview Time:</b> {$data['from_time'][$i]} to {$data['to_time'][$i]}<br>
								<b>Interview Link:</b> <a href='{$interview_link}'>Click Here</a>
							</p>
							<p><em>NOTE: Ensure that you sit in a place with a stable internet connection and minimal background disturbance. Please check your system's mic and camera in advance. All the best!</em></p>
						</body>
						</html>
					";
				} else {
					$message = "
						<html>
						<head>
							<title>Interview Schedule</title>
						</head>
						<body>
							<p>Hello {$candidate_name},</p>
							<p>Your offline interview is scheduled for the role of <b>{$position}</b>. The details are as follows:</p>
							<p>
								<b>Interview Date:</b> {$data['interview_day'][$i]}<br>
								<b>Interview Time:</b> {$data['from_time'][$i]} to {$data['to_time'][$i]}
							</p>
							<p><em>NOTE: Ensure that you reach 15 minutes before the reporting time and bring all the necessary documents. All the best!</em></p>
						</body>
						</html>
					";
				}

				// Set recipients
				$to = $candidate_email;
				$subject = "Interview Schedule for the role of {$position} | Round {$round}";

				$this->email->from('noreply@t2gworkroom.com','T2G Workroom');
				$this->email->to($to);
				$this->email->subject($subject);
				$this->email->message($message);

				$this->db->select('id');
				$this->db->from('tblrec_interview_feedback');
				$this->db->where('candidate', $data['candidate']);
				$this->db->where('round', $round);
				$result = $this->db->get();

				if($result->num_rows() == 0){
					if ($this->email->send()) {
						log_message('info', "Email sent successfully to: {$candidate_email}");
					} else {
						log_message('error', 'Failed to send email: ' . $this->email->print_debugger());
					}
				}
			}
			$i++;
		}
	}

	public function sent_feedback_mail_to_interviewer($interviewer, $feedbacks)
	{
		$interviewer_email = get_staff_email_id($interviewer['interviewer']);
		$startTime = date('Y-m-d H:i:s', strtotime($interviewer['interview_day'] . ' ' . $interviewer['from_time']));
		$endTime = date('Y-m-d H:i:s', strtotime($interviewer['interview_day'] . ' ' . $interviewer['to_time']));
		$position = get_rec_position_name($interviewer['position']);
		$scheduled_by = get_staff_full_name($interviewer['added_from']);
		$description = get_candidate_hr_remarks($interviewer['candidate']);
		$attendee = get_staff_full_name($interviewer['interviewer']);

		$des = "Hello " . $attendee . ",<br><br>" .
				"<b>Interview Date:</b> " . $interviewer['interview_day'] . "<br>" .
				"<b>Interview Time:</b> " . $interviewer['from_time'] . ' to ' . $interviewer['to_time'] . "<br>" .
				"<b>Position:</b> " . $position . "<br>" .
				"<b>CV Link:</b> " . get_candidate_cv($interviewer['candidate']) . "<br>" .
				"<b>Scheduled By:</b> " . $scheduled_by . "<br>" .
				"<b>HR Remarks:</b> " . $description . "<br>" .
				"<b>Interview Link:</b> <a href='" . $interviewer['interview_link'] . "'>Join Interview</a>";
				
		$eventDetails = [
			'start_time' => $startTime,
			'end_time' => $endTime,
			'summary' => 'Interview is Scheduled.',
			// 'description' => 'Please take the interview for the candidate',
			'description' => $des,
			'location' => 'Tech2Globe',
			'attendee_name' => $attendee,
			'attendee_email' => $interviewer_email,
			'organizer_name' => 'T2G Workroom',
			'organizer_email' => 'noreply@t2gworkroom.com'
		];

	
		$this->email->clear(TRUE);
		$this->email->from($eventDetails['organizer_email'], $eventDetails['organizer_name']);
		$this->email->to(get_staff_email_id($interviewer['interviewer']));
		$this->email->subject(' Interview Scheduled: '. get_candidate_name($interviewer['candidate']) . ' | ' . get_rec_position_name($interviewer['position']) . ' | ' . get_staff_full_name($interviewer['interviewer']) . ' | Round ' . $interviewer['round'] );

		$icsContent = $this->createICS($eventDetails);

		// Build the email body
		$message = '<!DOCTYPE html>
			<html lang="en">
			<head>
				<meta charset="UTF-8">
				<meta http-equiv="X-UA-Compatible" content="IE=edge">
				<meta name="viewport" content="width=device-width, initial-scale=1.0">
				<title>Interview Scheduled</title>
			</head>
			<body>
				<p> Hello ' . $attendee . ' ,  <br><br>

				You are scheduled to conduct an interview on '. $interviewer['interview_day'] .'. Below are the details: <br><br>
				<b>Interviewee Name :</b> ' . get_candidate_name($interviewer['candidate']) . '<br>
				<b>Round Number :</b> ' . $interviewer['round'] . '<br>
				<b>Interview Date :</b> ' . $interviewer['interview_day'] . '<br>
				<b>Interview Time :</b> ' . $interviewer['from_time'] . ' to ' . $interviewer['to_time'] . '<br>
				<b>Position :</b> ' . $position . '<br>
				<b>CV Link :</b> <a href = "' . get_candidate_cv($interviewer['candidate']) . '">Click Here</a><br>
				<b>Scheduled By :</b> ' . $scheduled_by . '<br>
				<b>HR Remarks :</b> ' . $description . ' <br><br>
				Previous Round Reviews: <br>
				<table border="1" cellpadding="5" cellspacing="0">
					<thead>
						<tr>
							<th>Round Number</th>
							<th>Interviewer Name</th>
							<th>Recommendation</th>
							<th>Remarks</th>
						</tr>
					</thead>
					<tbody>';

		foreach ($feedbacks as $feedback) {
			$message .= '
						<tr>
							<td>' . htmlspecialchars($feedback['round']) . '</td>
							<td>' . htmlspecialchars(get_staff_full_name($feedback['added_from'])) . '</td>
							<td>' . htmlspecialchars(recruitment_feedback_recommendation_label($feedback['recommendation'])) . '</td>
							<td>' . $feedback['remarks'] . '</td>
						</tr>';
		}

		$message .= '
					</tbody>
				</table>

				';

				if(!empty($interviewer['interview_link'])){
					$message .= '<b>Interview Link:</b> <a href = "' . $interviewer['interview_link'] . '">Click Here</a> <br>';
				}

				
		$message .=	'
					<br><br>
					Note: In case of a scheduling conflict or other concerns, kindly reach out to the HR Team immediately.
				</p>
				<p>Best regards,<br>T2G Workroom</p>
			</body>
			</html>';

		$mime = "text/x-vCalendar";
		// Attach the iCalendar file
		$this->email->attach($icsContent, 'attachment', 'invite.ics', 'text/calendar; charset=utf-8; method=REQUEST',$mime);

		// Set the email body
		$this->email->message($message);

		// Send the email and log the result
		if ($this->email->send()) {
			log_message('info', 'Feedback email sent successfully!');
		} else {
			log_message('error', 'Failed to send feedback email: ' . $this->email->print_debugger());
		}
	}


	// function createICS($eventDetails)
	// {
	// 	$descriptionHtml = $eventDetails['description']; // HTML content
	// 	$descriptionPlain = strip_tags(str_replace('<br>', "\n", $descriptionHtml)); // Convert <br> to new lines

	// 	// Correct encoding for large HTML content
	// 	$descriptionHtmlQP = quoted_printable_encode($descriptionHtml);
	// 	$descriptionHtmlQP = preg_replace('/\r\n/', "\n ", $descriptionHtmlQP); // Proper folding

	// 	// Ensure long descriptions are wrapped correctly (75 char max per line)
	// 	$descriptionPlain = wordwrap($descriptionPlain, 75, "\r\n ", true);
		
	// 	$ics = "BEGIN:VCALENDAR\r\n";
	// 	$ics .= "VERSION:2.0\r\n";
	// 	$ics .= "PRODID:-//Your Organization//Your Product//EN\r\n";
	// 	$ics .= "METHOD:REQUEST\r\n";
	// 	$ics .= "BEGIN:VEVENT\r\n";
	// 	$ics .= "UID:" . uniqid() . "\r\n";
	// 	$ics .= "DTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\n";
	// 	$ics .= "DTSTART:" . gmdate('Ymd\THis\Z', strtotime($eventDetails['start_time'])) . "\r\n";
	// 	$ics .= "DTEND:" . gmdate('Ymd\THis\Z', strtotime($eventDetails['end_time'])) . "\r\n";
	// 	$ics .= "SUMMARY:" . wordwrap($eventDetails['summary'], 75, "\r\n ", true) . "\r\n";
	// 	$ics .= "DESCRIPTION:" . $descriptionPlain . "\r\n"; // Plain text fallback
	// 	$ics .= "X-ALT-DESC;FMTTYPE=text/html;charset=UTF-8:\r\n " . $descriptionHtmlQP . "\r\n"; // Encoded HTML
	// 	$ics .= "LOCATION:" . wordwrap($eventDetails['location'], 75, "\r\n ", true) . "\r\n";
	// 	$ics .= "ORGANIZER;CN=" . wordwrap($eventDetails['organizer_name'], 75, "\r\n ", true) . ":MAILTO:" . $eventDetails['organizer_email'] . "\r\n";
	// 	$ics .= "ATTENDEE;CN=" . wordwrap($eventDetails['attendee_name'], 75, "\r\n ", true) . ";RSVP=TRUE:MAILTO:" . $eventDetails['attendee_email'] . "\r\n";
	// 	$ics .= "END:VEVENT\r\n";
	// 	$ics .= "END:VCALENDAR\r\n";

	// 	return $ics;
	// }

	// Ensure proper text wrapping without breaking words
	function wrapText($text) {
		return wordwrap($text, 75, "\r\n ", true);
	}

	// Escape special characters in ICS format
	function escapeICS($string) {
		return preg_replace('/([,;])/', '\\\$1', $string);
	}

	function createICS($eventDetails)
	{
		$descriptionHtml = $eventDetails['description']; // HTML content
		$descriptionPlain = strip_tags(str_replace('<br>', "\n", $descriptionHtml)); // Convert <br> to new lines

		$ics = "BEGIN:VCALENDAR\r\n";
		$ics .= "VERSION:2.0\r\n";
		$ics .= "PRODID:-//Your Organization//Your Product//EN\r\n";
		$ics .= "METHOD:REQUEST\r\n";
		$ics .= "BEGIN:VEVENT\r\n";
		$ics .= "UID:" . uniqid() . "\r\n";
		$ics .= "DTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\n";
		$ics .= "DTSTART:" . gmdate('Ymd\THis\Z', strtotime($eventDetails['start_time'])) . "\r\n";
		$ics .= "DTEND:" . gmdate('Ymd\THis\Z', strtotime($eventDetails['end_time'])) . "\r\n";
		$ics .= "SUMMARY:" . $this->wrapText($this->escapeICS($eventDetails['summary'])) . "\r\n";
		$ics .= "DESCRIPTION:" . $this->wrapText($this->escapeICS($descriptionPlain)) . "\r\n"; // Plain text fallback
		$ics .= "X-ALT-DESC;FMTTYPE=text/html;charset=UTF-8:" . $this->wrapText($descriptionHtml) . "\r\n"; // Cleaned HTML
		$ics .= "LOCATION:" . $this->wrapText($this->escapeICS($eventDetails['location'])) . "\r\n";
		$ics .= "ORGANIZER;CN=" . $this->wrapText($this->escapeICS($eventDetails['organizer_name'])) . ":MAILTO:" . $eventDetails['organizer_email'] . "\r\n";
		$ics .= "ATTENDEE;CN=" . $this->wrapText($this->escapeICS($eventDetails['attendee_name'])) . ";RSVP=TRUE:MAILTO:" . $eventDetails['attendee_email'] . "\r\n";
		$ics .= "END:VEVENT\r\n";
		$ics .= "END:VCALENDAR\r\n";

		return $ics;
	}

}
