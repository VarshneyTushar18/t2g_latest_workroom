<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Recruitment Controller
 */
class recruitment extends AdminController
{
	public function __construct()
	{
		parent::__construct();
		$this->load->model('recruitment_model');
	}

	/**
	 * @return Google_Service_Drive|null
	 */
	private function getGoogleDriveService()
	{
		return recruitment_init_google_drive_service();
	}

	/**
	 * setting
	 * @return view
	 */
	public function setting()
	{
		if (!has_permission('recruitment', '', 'edit') && !is_admin()) {
			access_denied('recruitment');
		}
		$data['group'] = $this->input->get('group');
		$data['title'] = _l('setting');
		$data['tab'][] = 'job_position';
		$data['tab'][] = 'evaluation_criteria';
		$data['tab'][] = 'evaluation_form';
		$data['tab'][] = 'tranfer_personnel';
		$data['tab'][] = 'skills';
		$data['tab'][] = 'company_list';
		$data['tab'][] = 'industry_list';
		$data['tab'][] = 'recruitment_campaign_setting';


		if ($data['group'] == '') {
			$data['group'] = 'job_position';
		}
		$data['tabs']['view'] = 'includes/' . $data['group'];

		$data['positions'] = $this->recruitment_model->get_job_position();

		$data['list_group'] = $this->recruitment_model->get_group_evaluation_criteria();

		$data['group_criterias'] = $this->recruitment_model->get_list_child_criteria();

		$data['list_form'] = $this->recruitment_model->get_list_evaluation_form();

		$data['list_set_tran'] = $this->recruitment_model->get_list_set_transfer();

		$data['skills'] = $this->recruitment_model->get_skill();

		$data['company_list'] = $this->recruitment_model->get_company();

		$data['industry_list'] = $this->recruitment_model->get_industry();


		$this->load->view('manage_setting', $data);
	}

	/**
	 * job position
	 * @return redirect
	 */
	public function job_position()
	{
		if ($this->input->post()) {
			$message = '';
			$data = $this->input->post();
			if (!$this->input->post('id')) {
				$id = $this->recruitment_model->add_job_position($data);
				if ($id) {
					$success = true;
					$message = _l('added_successfully', _l('job_position'));
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/setting?group=job_position'));
			} else {
				$id = $data['id'];
				unset($data['id']);
				$success = $this->recruitment_model->update_job_position($data, $id);
				if ($success) {
					$message = _l('updated_successfully', _l('job_position'));
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/setting?group=job_position'));
			}
			die;
		}
	}

	/**
	 * delete job_position
	 * @param  integer $id
	 * @return redirect
	 */
	public function delete_job_position($id)
	{
		if (!$id) {
			redirect(admin_url('recruitment/setting?group=job_position'));
		}
		$response = $this->recruitment_model->delete_job_position($id);
		if (is_array($response) && isset($response['referenced'])) {
			set_alert('warning', _l('is_referenced', _l('job_position')));
		} elseif ($response == true) {
			set_alert('success', _l('deleted', _l('job_position')));
		} else {
			set_alert('warning', _l('problem_deleting', _l('job_position')));
		}
		redirect(admin_url('recruitment/setting?group=job_position'));
	}

	/**
	 * recruitmentproposal
	 * @param  string $id 
	 * @return view
	 */
	public function recruitment_proposal($id = '')
	{
		$this->load->model('departments_model');
		$this->load->model('staff_model');
		$this->load->model('currencies_model');
		$data['base_currency'] = $this->currencies_model->get_base_currency();

		$data['departments'] = $this->departments_model->get();
		$data['positions'] = $this->recruitment_model->get_job_position();
		$data['staffs'] = $this->staff_model->get();
		$data['proposal_id'] = $id;

		$data['title'] = _l('recruitment_proposal');
		$this->load->view('recruitment_proposal', $data);
	}

	/**
	 * proposal
	 * @return redirect
	 */
	public function proposal()
	{
		if ($this->input->post()) {
			$message = '';
			$data = $this->input->post();
			$data = $this->input->post();
			$data['job_description'] = $this->input->post('job_description', false);
			if ($this->input->post('no_editor')) {
				$data['job_description'] = nl2br(clear_textarea_breaks($this->input->post('job_description')));
			}
			if (!$this->input->post('id')) {
				$id = $this->recruitment_model->add_recruitment_proposal($data);
				if ($id) {
					handle_rec_proposal_file($id);
					$success = true;
					$message = _l('added_successfully', _l('recruitment_proposal'));
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/recruitment_proposal'));
			} else {
				$id = $data['id'];
				unset($data['id']);
				$success = $this->recruitment_model->update_recruitment_proposal($data, $id);
				handle_rec_proposal_file($id);
				if ($success) {
					$message = _l('updated_successfully', _l('recruitment_proposal'));
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/recruitment_proposal'));
			}
			die;
		}
	}

	/**
	 * delete recruitment proposal
	 * @param  integer $id
	 * @return redirect
	 */
	public function delete_recruitment_proposal($id)
	{
		if (!$id) {
			redirect(admin_url('recruitment/recruitment_proposal'));
		}
		$response = $this->recruitment_model->delete_recruitment_proposal($id);
		if (is_array($response) && isset($response['referenced'])) {
			set_alert('warning', _l('is_referenced', _l('recruitment_proposal')));
		} elseif ($response == true) {
			set_alert('success', _l('deleted', _l('recruitment_proposal')));
		} else {
			set_alert('warning', _l('problem_deleting', _l('recruitment_proposal')));
		}
		redirect(admin_url('recruitment/recruitment_proposal'));
	}

	/**
	 * table proposal
	 * @return
	 */
	public function table_proposal()
	{
		if ($this->input->is_ajax_request()) {
			$this->app->get_table_data(module_views_path('recruitment', 'table_proposal'));
		}
	}

	/**
	 * table campaign
	 * @return
	 */
	public function table_campaign()
	{
		if ($this->input->is_ajax_request()) {
			$this->app->get_table_data(module_views_path('recruitment', 'recruitment_campaign/table_campaign'));
		}
	}

	/**
	 * get proposal data ajax
	 * @param  integer $id
	 * @return view
	 */
	public function get_proposal_data_ajax($id)
	{

		$data['id'] = $id;
		$data['proposals'] = $this->recruitment_model->get_rec_proposal($id);
		$data['proposal_file'] = $this->recruitment_model->get_proposal_file($id);

		$this->load->view('proposal_preview', $data);
	}

	/**
	 * delete proposal attachment
	 * @param  int $id
	 * @return
	 */
	public function delete_proposal_attachment($id)
	{
		$this->load->model('misc_model');
		$file = $this->misc_model->get_file($id);
		if ($file->staffid == get_staff_user_id() || is_admin()) {
			echo html_entity_decode($this->recruitment_model->delete_proposal_attachment($id));
		} else {
			header('HTTP/1.0 400 Bad error');
			echo _l('access_denied');
			die;
		}
	}

	/**
	 * file
	 * @param  int $id
	 * @param  int $rel_id
	 * @return view
	 */
	public function file($id, $rel_id)
	{
		$data['discussion_user_profile_image_url'] = staff_profile_image_url(get_staff_user_id());
		$data['current_user_is_admin'] = is_admin();
		$data['file'] = $this->recruitment_model->get_file($id, $rel_id);
		if (!$data['file']) {
			header('HTTP/1.0 404 Not Found');
			die;
		}
		$this->load->view('_file', $data);
	}

	/**
	 * approve reject proposal
	 * @param  int $type
	 * @param  int $id
	 * @return redirect
	 */
	public function approve_reject_proposal($type, $id)
	{
		$result = $this->recruitment_model->approve_reject_proposal($type, $id);
		if ($result == 'approved') {
			set_alert('success', _l('approved') . ' ' . _l('recruitment_proposal') . ' ' . _l('successfully'));
		} elseif ($result == 'reject') {
			set_alert('success', _l('reject') . ' ' . _l('recruitment_proposal') . ' ' . _l('successfully'));
		} else {
			set_alert('warning', _l('action') . ' ' . _l('fail'));
		}
		redirect(admin_url('recruitment/recruitment_proposal#' . $id));
	}

	/**
	 * recruitment campaign
	 * @param  int $id
	 * @return view
	 */
	public function recruitment_campaign($id = '')
	{
		$this->load->model('departments_model');
		$this->load->model('staff_model');
		$this->load->model('currencies_model');
		$data['base_currency'] = $this->currencies_model->get_base_currency();

		$data['rec_proposal'] = $this->recruitment_model->get_rec_proposal_by_status(2);
		$data['departments'] = $this->departments_model->get();
		$data['positions'] = $this->recruitment_model->get_job_position();
		$data['staffs'] = $this->staff_model->get();
		$data['campaign_id'] = $id;
		$data['rec_channel_form'] = $this->recruitment_model->get_recruitment_channel();
		$data['company_list'] = $this->recruitment_model->get_company();

		$data['title'] = _l('recruitment_campaign');
		$this->load->view('recruitment_campaign/recruitment_campaign', $data);
	}

	/**
	 * campaign
	 * @return redirect
	 */
	public function campaign()
	{
		if ($this->input->post()) {
			$message = '';
			$data = $this->input->post();
			$data = $this->input->post();
			$data['cp_job_description'] = $this->input->post('cp_job_description', false);

			if ($this->input->post('no_editor')) {
				$data['cp_job_description'] = trim(nl2br(clear_textarea_breaks($this->input->post('cp_job_description'))));
			}

			// var_dump($data['cp_job_description']);die;

			if (!$this->input->post('cp_id')) {
				$id = $this->recruitment_model->add_recruitment_campaign($data);
				if ($id) {
					handle_rec_campaign_file($id);
					$success = true;
					$message = _l('added_successfully', _l('recruitment_campaign'));
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/recruitment_campaign'));
			} else {
				$id = $data['cp_id'];
				unset($data['cp_id']);
				$success = $this->recruitment_model->update_recruitment_campaign($data, $id);
				handle_rec_campaign_file($id);
				if ($success) {
					$message = _l('updated_successfully', _l('recruitment_campaign'));
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/recruitment_campaign'));
			}
			die;
		}
	}

	/**
	 * delete recruitment campaign
	 * @param  int $id
	 * @return redirect
	 */
	public function delete_recruitment_campaign($id)
	{
		if (!$id) {
			redirect(admin_url('recruitment/recruitment_campaign'));
		}
		$response = $this->recruitment_model->delete_recruitment_campaign($id);
		if (is_array($response) && isset($response['referenced'])) {
			set_alert('warning', _l('is_referenced', _l('recruitment_campaign')));
		} elseif ($response == true) {
			set_alert('success', _l('deleted', _l('recruitment_campaign')));
		} else {
			set_alert('warning', _l('problem_deleting', _l('recruitment_campaign')));
		}
		redirect(admin_url('recruitment/recruitment_campaign'));
	}

	/**
	 * campaign code exists
	 * @return
	 */
	public function campaign_code_exists()
	{
		if ($this->input->is_ajax_request()) {
			if ($this->input->post()) {
				// First we need to check if the email is the same
				$cp_id = $this->input->post('cp_id');
				if ($cp_id != '') {
					$this->db->where('cp_id', $cp_id);
					$campaign = $this->db->get('tblrec_campaign')->row();
					if ($campaign->campaign_code == $this->input->post('campaign_code')) {
						echo json_encode(true);
						die();
					}
				}
				$this->db->where('campaign_code', $this->input->post('campaign_code'));
				$total_rows = $this->db->count_all_results('tblrec_campaign    ');
				if ($total_rows > 0) {
					echo json_encode(false);
				} else {
					echo json_encode(true);
				}
				die();
			}
		}
	}

	/**
	 * get campaign data ajax
	 * @param  int $id
	 * @return view
	 */
	public function get_campaign_data_ajax($id)
	{
		$this->load->model('departments_model');
		$data['id'] = $id;
		$data['campaigns'] = $this->recruitment_model->get_rec_campaign($id);
		$data['campaign_file'] = $this->recruitment_model->get_campaign_file($id);
		$data['departments'] = $this->departments_model->get();
		$data['rec_channel_form'] = $this->recruitment_model->get_recruitment_channel($data['campaigns']->rec_channel_form_id);
		$this->load->view('recruitment_campaign/campaign_preview', $data);
	}

	/**
	 * campaign file
	 * @param  int $id
	 * @param  int $rel_id
	 * @return
	 */
	public function campaign_file($id, $rel_id)
	{
		$data['discussion_user_profile_image_url'] = staff_profile_image_url(get_staff_user_id());
		$data['current_user_is_admin'] = is_admin();
		$data['file'] = $this->recruitment_model->get_file($id, $rel_id);
		if (!$data['file']) {
			header('HTTP/1.0 404 Not Found');
			die;
		}
		$this->load->view('recruitment_campaign/_file', $data);
	}

	/**
	 * delete campaign attachment
	 * @param  int $id
	 * @return
	 */
	public function delete_campaign_attachment($id)
	{
		$this->load->model('misc_model');
		$file = $this->misc_model->get_file($id);
		if ($file->staffid == get_staff_user_id() || is_admin()) {
			echo html_entity_decode($this->recruitment_model->delete_campaign_attachment($id));
		} else {
			header('HTTP/1.0 400 Bad error');
			echo _l('access_denied');
			die;
		}
	}

	/**
	 * candidate profile
	 * @return view
	 */
	public function candidate_profile()
	{
		recruitment_require_view_access();
		if ($this->input->get('kanban')) {
			$this->switch_kanban(0, true);
		}

		$data['switch_kanban'] = false;
		$data['bodyclass'] = 'tasks-page';

		if ($this->session->userdata('candidate_profile_kanban_view') == 'true') {
			$data['switch_kanban'] = true;
			$data['bodyclass'] = 'tasks-page kan-ban-body';
		}
		$data['rec_campaigns'] = $this->recruitment_model->get_rec_campaign();

		// $data['candidates'] = $this->recruitment_model->get_candidates();
		$data['title'] = _l('candidate_profile');


		$data['total_candidates'] = $this->db->query("select count(*) as total from tblrec_candidate")->row()->total;
		$data['todays_candidates'] = $this->db->query("SELECT count(*) as total FROM `tblrec_candidate` WHERE date_add = CURDATE();")->row()->total;
		$data['yesterday_candidates'] = $this->db->query("SELECT count(*) as total FROM `tblrec_candidate` WHERE date_add = CURDATE() - INTERVAL 1 DAY;")->row()->total;
		$data['weekly_candidates'] = $this->db->query("SELECT count(*) as total FROM `tblrec_candidate` WHERE date_add >= CURDATE() - INTERVAL ( WEEKDAY(CURDATE()) + 1 ) DAY AND date_add <= CURDATE();")->row()->total;


	//	print_r($data);die;

		$this->load->view('candidate_profile/candidate_profile2', $data);
	}

	public function candidate_profile2()
	{
		recruitment_require_view_access();
		if ($this->input->get('kanban')) {
			$this->switch_kanban(0, true);
		}

		$data['switch_kanban'] = false;
		$data['bodyclass'] = 'tasks-page';

		if ($this->session->userdata('candidate_profile_kanban_view') == 'true') {
			$data['switch_kanban'] = true;
			$data['bodyclass'] = 'tasks-page kan-ban-body';
		}
		$data['rec_campaigns'] = $this->recruitment_model->get_rec_campaign();

		// $data['candidates'] = $this->recruitment_model->get_candidates();
		$data['title'] = _l('candidate_profile');


		$data['total_candidates'] = $this->db->query("select count(*) as total from tblrec_candidate")->row()->total;
		$data['todays_candidates'] = $this->db->query("SELECT count(*) as total FROM `tblrec_candidate` WHERE date_add = CURDATE();")->row()->total;
		$data['yesterday_candidates'] = $this->db->query("SELECT count(*) as total FROM `tblrec_candidate` WHERE date_add = CURDATE() - INTERVAL 1 DAY;")->row()->total;
		$data['weekly_candidates'] = $this->db->query("SELECT count(*) as total FROM `tblrec_candidate` WHERE date_add >= CURDATE() - INTERVAL ( WEEKDAY(CURDATE()) + 1 ) DAY AND date_add <= CURDATE();")->row()->total;

		// echo "<pre>";
		// print_r($data['candidates']);
		// die;

		$this->load->view('candidate_profile/candidate_profile2', $data);
	}
	
	public function fetch_candidates() {
		if (!recruitment_user_can_view_module()) {
			header('Content-Type: application/json');
			echo json_encode([
				'total'      => 0,
				'candidates' => [],
				'message'    => _l('access_denied'),
			]);
			die;
		}
		// Get page number and items per page from the request
		$page = $this->input->post('page') ? $this->input->post('page') : 1; // Default to page 1 if not provided
		$per_page = $this->input->post('per_page') ? $this->input->post('per_page') : 10; // Default to 10 items per page if not provided
		$search = $this->input->post('search') ? $this->input->post('search') : '';
		$campaign_filter = $this->input->post('campaign_filter');
		$status_filter = $this->input->post('status_filter');
	
		// Fetch data using model
		$data = $this->recruitment_model->get_candidates_paginated($page, $per_page, $search, $campaign_filter, $status_filter);

		for ($i = 0; $i < count($data['candidates']); $i++) {
			$data['candidates'][$i]['status_id'] = (int) $data['candidates'][$i]['status'];
			$data['candidates'][$i]['status'] = get_status_candidate($data['candidates'][$i]['status_id']);
			$data['candidates'][$i]['token'] = $this->get_token_candidate($data['candidates'][$i]['email']);
			$data['candidates'][$i]['recommendation'] = $this->get_recommendation_candidate($data['candidates'][$i]['id']);
		}
		
		// Return the response as JSON
		echo json_encode($data); 
	}

	function get_token_candidate($email) {
		$this->db->select('token');
		$this->db->from('tblonboard_tokens');
		$this->db->where('staffid', "(SELECT staffid FROM tblstaff WHERE personal_email = " . $this->db->escape($email) . " LIMIT 1)", false);
		
		$query = $this->db->get();
		
		if ($query->num_rows() > 0) {
			return $query->row()->token; // Return the token if found
		}
		
		return null; // Return null if no token is found
	}
	
	public function send_candidate_onboarding_link()
	{
		if (!has_permission('recruitment', '', 'edit') && !is_admin()) {
			echo json_encode(['success' => false, 'message' => _l('access_denied')]);
			die;
		}

		$candidate_id = (int) $this->input->post('candidate_id');
		$result = $this->recruitment_model->send_onboarding_link_for_candidate($candidate_id);
		header('Content-Type: application/json');
		echo json_encode($result);
	}

	function get_recommendation_candidate($id) {
		$this->db->select('recommendation');
		$this->db->from('tblrec_interview_feedback');
		$this->db->where('candidate', $id);
		$this->db->order_by('id', 'DESC');
		$this->db->limit(1); // Ensure only the latest record is fetched
	
		$query = $this->db->get();
	
		if ($query->num_rows() > 0) {
			return $query->row()->recommendation; // Return the recommendation, not token
		}
	
		return null; // Return null if no recommendation is found
	}	


	/**
	 * candidates
	 * @param  int $id
	 * @return
	 */
	public function candidates($id = '')
	{
		if ($id != '') {

			$data['candidate'] = $this->recruitment_model->get_candidates($id);

			$data['title'] = $data['candidate']->candidate_name . ' ' . $data['candidate']->last_name;
		} else {

			$data['title'] = _l('new_candidate');
		}
		$this->load->model('currencies_model');
		$data['base_currency'] = $this->currencies_model->get_base_currency();

		$data['rec_campaigns'] = $this->recruitment_model->get_rec_campaign();
		$data['job_positions'] = $this->recruitment_model->get_job_position();
		$data['skills'] = $this->recruitment_model->get_skill();

		$this->load->view('candidate_profile/candidate', $data);
	}

	/**
	 * candidates add more
	 * @param  int $id
	 * @return
	 */
	public function candidatesaddmore()
	{
		$this->load->model('currencies_model');
		$data['base_currency'] = $this->currencies_model->get_base_currency();

		$data['rec_campaigns'] = $this->recruitment_model->get_rec_campaign();
		$data['job_positions'] = $this->recruitment_model->get_job_position();
		$data['skills'] = $this->recruitment_model->get_skill();

		$this->load->view('candidate_profile/candidatesaddmore', $data);
	}

	/**
	 * add update candidate
	 * @param int $id
	 */
	public function add_update_candidate($id = '')
	{
		if (!has_permission('recruitment', '', 'create') && !is_admin()) {
			access_denied('recruitment');
		}

		$data = $this->input->post();
		if ($data) {

			if ($id == '') {

				$uploaded = $this->upload_file_to_gdrive();
				$data = recruitment_merge_cv_upload_data($data, $uploaded);

				// print_r($data);
				// die;
				// $data['file_id'] = $this->upload_cv_google_drive();
				$ids = $this->recruitment_model->add_candidate($data);
				if ($ids) {
					$message = _l('added_successfully', _l('candidate_profile'));
					set_alert('success', $message);
				} else {
					set_alert('warning', _l('problem_adding', _l('candidate_profile')));
				}
				redirect(admin_url('recruitment/candidate_profile'));
			} else {
				$uploaded = $this->upload_file_to_gdrive();
				$data = recruitment_merge_cv_upload_data($data, $uploaded);

				$success = $this->recruitment_model->update_cadidate($data, $id);
				if ($success == true) {
					// handle_rec_candidate_file($id);
					// handle_rec_candidate_avar_file($id);
					$message = _l('updated_successfully', _l('candidate_profile'));
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/candidate_profile'));
			}
		}
	}

	/**
	 * table candidates
	 * @return
	 */
	public function table_candidates()
	{
		if ($this->input->is_ajax_request()) {
			if (!recruitment_user_can_view_module()) {
				echo json_encode([
					'draw'                 => (int) $this->input->post('draw'),
					'iTotalRecords'        => 0,
					'iTotalDisplayRecords' => 0,
					'aaData'               => [],
				]);
				die;
			}
			$this->app->get_table_data(module_views_path('recruitment', 'candidate_profile/table_candidates'));
		}
	}

	/**
	 * change status campaign
	 * @param  int $status
	 * @param  int $cp_id
	 * @return
	 */
	public function change_status_campaign($status, $cp_id)
	{
		$change = $this->recruitment_model->change_status_campaign($status, $cp_id);
		if ($change == true) {

			$message = _l('change_status_campaign') . ' ' . _l('successfully');
			echo json_encode([
				'result' => $message,
			]);
		} else {
			$message = _l('change_status_campaign') . ' ' . _l('fail');
			echo json_encode([
				'result' => $message,
			]);
		}
	}

	/**
	 * candidate code exists
	 * @return
	 */
	public function candidate_code_exists()
	{
		if ($this->input->is_ajax_request()) {
			if ($this->input->post()) {
				// First we need to check if the email is the same
				$candidate = $this->input->post('candidate');
				if ($candidate != '') {
					$this->db->where('id', $candidate);
					$cd = $this->db->get('tblrec_candidate')->row();
					if ($cd->candidate_code == $this->input->post('candidate_code')) {
						echo json_encode(true);
						die();
					}
				}
				$this->db->where('candidate_code', $this->input->post('candidate_code'));
				$total_rows = $this->db->count_all_results('tblrec_candidate');
				if ($total_rows > 0) {
					echo json_encode(false);
				} else {
					echo json_encode(true);
				}
				die();
			}
		}
	}

	/**
	 * candidate email exists
	 * @return
	 */
	public function candidate_email_exists()
	{
		if ($this->input->is_ajax_request()) {
			if ($this->input->post()) {
				// First we need to check if the email is the same
				$candidate = $this->input->post('candidate');
				if ($candidate != '') {
					$this->db->where('id', $candidate);
					$_current_email = $this->db->get(db_prefix() . 'rec_candidate')->row();
					if ($_current_email->email == $this->input->post('email')) {
						echo json_encode(true);
						die();
					}
				}
				$this->db->where('email', $this->input->post('email'));
				$total_rows = $this->db->count_all_results(db_prefix() . 'rec_candidate');
				if ($total_rows > 0) {
					echo json_encode(false);
				} else {
					echo json_encode(true);
				}
				die();
			}
		}
	}

	/**
	 * interview schedule
	 * @param  int $id
	 * @return view
	 */
	public function interview_schedule($id = '')
	{
		recruitment_require_view_access();
		$data['staffs'] = $this->staff_model->get('', ['active' => 1]);
		$data['candidates'] = $this->recruitment_model->get_candidates();
		$data['list_cd'] = $this->recruitment_model->get_list_cd();
		$data['rec_campaigns'] = $this->recruitment_model->get_rec_campaign();
		$data['positions'] = $this->recruitment_model->get_job_position();
		$data['interview_id'] = $id;
		$data['title'] = _l('interview_schedule');
		$this->load->view('interview_schedule/interview_schedule', $data);
	}

	/**
	 * get candidate infor change
	 * @param  object $candidate
	 * @return json
	 */
	public function get_candidate_infor_change($candidate)
	{
		$candidate = (int) $candidate;
		$infor = $this->recruitment_model->get_candidates($candidate);

		$this->db->where('candidate', $candidate);
		$this->db->order_by('round', 'ASC');
		$scheduled = $this->db->get(db_prefix() . 'rec_interview')->result_array();

		$rounds = [];
		$maxRound = 0;
		foreach ($scheduled as $row) {
			$roundNum = (int) $row['round'];
			$maxRound = max($maxRound, $roundNum);
			$rounds[] = [
				'id'             => (int) $row['id'],
				'round'          => $roundNum,
				'interview_day'  => $row['interview_day'],
				'from_time'      => $row['from_time'],
				'to_time'        => $row['to_time'],
				'interview_link' => $row['interview_link'],
				'interviewers'   => $row['interviewer'],
				'campaign'       => (int) $row['campaign'],
			];
		}

		echo json_encode([
			'email'         => $infor->email,
			'phonenumber'   => $infor->phonenumber,
			'job_position'  => $infor->job_position,
			'rec_campaign'  => $infor->rec_campaign,
			'scheduled_rounds' => $rounds,
			'max_round'     => $maxRound,
		]);
	}


	public function get_candidate_infor_change_edit($candidate, $round)
	{
		$candidate = (int) $candidate;
		$round = (int) $round;
		$infor = $this->recruitment_model->get_candidates($candidate);

		$interview_data = $this->db->where('candidate', $candidate)
			->where('round', $round)
			->get(db_prefix() . 'rec_interview')
			->row();

		if (!$interview_data) {
			echo json_encode([
				'email'        => $infor->email,
				'phonenumber'  => $infor->phonenumber,
				'job_position' => $infor->job_position,
				'rec_campaign' => $infor->rec_campaign,
				'found'        => false,
			]);
			die;
		}

		echo json_encode([
			'email'          => $infor->email,
			'phonenumber'    => $infor->phonenumber,
			'job_position'   => $infor->job_position,
			'rec_campaign'   => $infor->rec_campaign,
			'interview_date' => $interview_data->interview_day,
			'from'           => $interview_data->from_time,
			'to'             => $interview_data->to_time,
			'round'          => $interview_data->round,
			'interview_link' => $interview_data->interview_link,
			'interviewers'   => $interview_data->interviewer,
			'id'             => $interview_data->id,
			'found'          => true,
		]);
	}

	/**
	 * interview schedules
	 * @return redirect
	 */
	public function interview_schedules()
	{	
		if ($this->input->post()) {
			$message = '';
			$data = $this->input->post();
			$data['scheduled_by'] = get_staff_user_id();

			// echo '<pre>';
			// print_r($data);
			// die;

			if (empty($data['id'])) {
				$existingId = recruitment_resolve_existing_interview_schedule_id($data);
				if ($existingId > 0) {
					$data['id'] = $existingId;
				}
			}

			if (!empty($data['id'])) {
				$id = (int) $data['id'];
				unset($data['id']);

				$success = $this->recruitment_model->update_interview_schedules($data, $id);

				if ($success) {
					$message = _l('updated_successfully', _l('interview_schedule'));
					try {
						$this->recruitment_model->send_interview_email($data);
						$this->recruitment_model->send_interview_email_to_user($data);
					} catch (Throwable $e) {
						log_message('error', 'Interview schedule email failed: ' . $e->getMessage());
					}
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/interview_schedule'));
			}

			$id = $this->recruitment_model->add_interview_schedules($data);
			if ($id) {
				try {
					$this->recruitment_model->send_interview_email($data);
					$this->recruitment_model->send_interview_email_to_user($data);
				} catch (Throwable $e) {
					log_message('error', 'Interview schedule email failed: ' . $e->getMessage());
				}
				$message = _l('added_successfully', _l('interview_schedule'));
				set_alert('success', $message);
			}
			redirect(admin_url('recruitment/interview_schedule'));
			die;
		}
	}

	/**
	 * deletecandidate
	 * @param  int $id
	 * @return redirect
	 */
	public function delete_candidate($id)
	{
		if (!$id) {
			redirect(admin_url('recruitment/candidate_profile'));
		}
		$response = $this->recruitment_model->delete_candidate($id);
		if (is_array($response) && isset($response['referenced'])) {
			set_alert('warning', _l('is_referenced', _l('candidate')));
		} elseif ($response == true) {
			set_alert('success', _l('deleted', _l('candidate')));
		} else {
			set_alert('warning', _l('problem_deleting', _l('candidate')));
		}
		redirect(admin_url('recruitment/candidate_profile'));
	}

	/**
	 * Admin: delete all recruitment candidates (not employees / tblstaff).
	 */
	public function purge_all_candidates()
	{
		if (!is_admin() && !has_permission('recruitment', '', 'delete')) {
			access_denied('recruitment');
		}

		if (!$this->input->post('confirm_purge')) {
			echo json_encode([
				'success' => false,
				'message' => 'Confirmation required (confirm_purge=1).',
			]);
			die;
		}

		$summary = $this->recruitment_model->purge_all_recruitment_candidates(true);

		$ok = ($summary['staff_before'] ?? 0) === ($summary['staff_after'] ?? -1);

		echo json_encode([
			'success' => $ok,
			'message' => 'Removed ' . (int) ($summary['candidates'] ?? 0) . ' candidate(s) and '
				. (int) ($summary['interviews'] ?? 0) . ' interview schedule(s). Employee records unchanged.',
			'summary' => $summary,
		]);
		die;
	}

	/**
	 * table interview
	 * @return
	 */
	public function table_interview()
	{
		if ($this->input->is_ajax_request()) {
			if (!recruitment_user_can_view_module()) {
				echo json_encode([
					'draw'                 => (int) $this->input->post('draw'),
					'iTotalRecords'        => 0,
					'iTotalDisplayRecords' => 0,
					'aaData'               => [],
				]);
				die;
			}
			$this->app->get_table_data(module_views_path('recruitment', 'interview_schedule/table_interview'));
		}
	}


	/**
	 * custom interviewer table BY bhavya
	 * @return
	 */
	public function interviewer_table()
	{
		if ($this->input->is_ajax_request()) {
			if (!recruitment_user_can_view_module()) {
				echo json_encode([
					'draw'                 => (int) $this->input->post('draw'),
					'iTotalRecords'        => 0,
					'iTotalDisplayRecords' => 0,
					'aaData'               => [],
				]);
				die;
			}
			$this->app->get_table_data(module_views_path('recruitment', 'interview_schedule/interviewer_table'));
		}
	}



	/**
	 * candidate
	 * @param  int $id
	 * @return view
	 */
	public function candidate($id)
	{
		$data['title'] = _l('candidate_detail');

		$data['candidate'] = $this->recruitment_model->get_candidates($id);
		$data['skill_name'] = '';

		if ($data['candidate']) {
			if ($data['candidate']->skill) {
				$skill_array = explode(',', $data['candidate']->skill);
				foreach ($skill_array as $value) {
					if ($value) {
						$skill_value = $this->recruitment_model->get_skill($value);
						if ($skill_value) {
							$data['skill_name'] .= $skill_value->skill_name . ', ';
						}
					}
				}
			}
		}



		if ($data['candidate']->rec_campaign > 0) {
			$campaign = $this->recruitment_model->get_rec_campaign($data['candidate']->rec_campaign);
			if ($campaign) {
				$data['evaluation'] = $this->recruitment_model->get_evaluation_form_by_position($campaign->cp_position);
			} else {
				$data['evaluation'] = '';
			}
		} else {
			$data['evaluation'] = '';
		}

		$data['list_interview'] = $this->recruitment_model->get_interview_by_candidate($id);
		$data['cd_evaluation'] = $this->recruitment_model->get_cd_evaluation($id);
		$data['assessor'] = '';
		$data['feedback'] = '';
		$data['evaluation_date'] = '';
		$data['avg_score'] = 0;
		$data['data_group'] = [];
		$rs_evaluation = [];
		if (count($data['cd_evaluation']) > 0) {
			$data['assessor'] = $data['cd_evaluation'][0]['assessor'];
			$data['feedback'] = $data['cd_evaluation'][0]['feedback'];
			$data['evaluation_date'] = $data['cd_evaluation'][0]['evaluation_date'];

			foreach ($data['cd_evaluation'] as $eval) {
				$data['avg_score'] += ($eval['rate_score'] * $eval['percent']) / 100;

				if (!isset($rs_evaluation[$eval['group_criteria']])) {
					$rs_evaluation[$eval['group_criteria']]['toltal_percent'] = 0;
					$rs_evaluation[$eval['group_criteria']]['result'] = 0;
				}
				$rs_evaluation[$eval['group_criteria']]['toltal_percent'] += $eval['percent'];
				$rs_evaluation[$eval['group_criteria']]['result'] += ($eval['rate_score'] * $eval['percent']) / 100;
			}

			$data['data_group'] = $rs_evaluation;
		}

		$this->load->view('candidate_profile/candidate_detail', $data);
	}
	
	public function candidate_id()
	{
	$id = end($this->uri->segment_array());
	$data['candidate'] = $this->recruitment_model->get_candidates($id);
	if ($data['candidate']) {
			if ($data['candidate']->skill) {
				$skill_array = explode(',', $data['candidate']->skill);
				foreach ($skill_array as $value) {
					if ($value) {
						$skill_value = $this->recruitment_model->get_skill($value);
						if ($skill_value) {
							$data['skill_name'] .= $skill_value->skill_name . ', ';
						}
					}
				}
			}
		}



		if ($data['candidate']->rec_campaign > 0) {
			$campaign = $this->recruitment_model->get_rec_campaign($data['candidate']->rec_campaign);
			if ($campaign) {
				$data['evaluation'] = $this->recruitment_model->get_evaluation_form_by_position($campaign->cp_position);
			} else {
				$data['evaluation'] = '';
			}
		} else {
			$data['evaluation'] = '';
		}

		$data['list_interview'] = $this->recruitment_model->get_interview_by_candidate($id);
		$data['cd_evaluation'] = $this->recruitment_model->get_cd_evaluation($id);
		$data['assessor'] = '';
		$data['feedback'] = '';
		$data['evaluation_date'] = '';
		$data['avg_score'] = 0;
		$data['data_group'] = [];
		$rs_evaluation = [];
		if (count($data['cd_evaluation']) > 0) {
			$data['assessor'] = $data['cd_evaluation'][0]['assessor'];
			$data['feedback'] = $data['cd_evaluation'][0]['feedback'];
			$data['evaluation_date'] = $data['cd_evaluation'][0]['evaluation_date'];

			foreach ($data['cd_evaluation'] as $eval) {
				$data['avg_score'] += ($eval['rate_score'] * $eval['percent']) / 100;

				if (!isset($rs_evaluation[$eval['group_criteria']])) {
					$rs_evaluation[$eval['group_criteria']]['toltal_percent'] = 0;
					$rs_evaluation[$eval['group_criteria']]['result'] = 0;
				}
				$rs_evaluation[$eval['group_criteria']]['toltal_percent'] += $eval['percent'];
				$rs_evaluation[$eval['group_criteria']]['result'] += ($eval['rate_score'] * $eval['percent']) / 100;
			}

			$data['data_group'] = $rs_evaluation;
		}
	//echo "<pre>"; print_r($data);	

		$this->load->view('interview_form',$data);
		
	}

	/**
	 * candidate file
	 * @param  int $id
	 * @param  int $rel_id
	 * @return view
	 */
	public function candidate_file($id, $rel_id)
	{
		$data['discussion_user_profile_image_url'] = staff_profile_image_url(get_staff_user_id());
		$data['current_user_is_admin'] = is_admin();
		$data['file'] = $this->recruitment_model->get_file($id, $rel_id);
		if (!$data['file']) {
			header('HTTP/1.0 404 Not Found');
			die;
		}
		$this->load->view('candidate_profile/_file', $data);
	}

	/**
	 * deletec andidate attachment
	 * @param  int $id
	 * @return
	 */
	public function delete_candidate_attachment($id)
	{
		$this->load->model('misc_model');
		$file = $this->misc_model->get_file($id);
		if ($file->staffid == get_staff_user_id() || is_admin()) {
			echo html_entity_decode($this->recruitment_model->delete_candidate_attachment($id));
		} else {
			header('HTTP/1.0 400 Bad error');
			echo _l('access_denied');
			die;
		}
	}

	/**
	 * care candidate
	 * @return json
	 */
	public function care_candidate()
	{
		if ($this->input->post()) {
			$data = $this->input->post();

			$id = $this->recruitment_model->add_care_candidate($data);
			if ($id) {
				$mess = _l('care_candidate_success');
				echo json_encode([
					'mess' => $mess,
				]);
			} else {
				$mess = _l('care_candidate_fail');
				echo json_encode([
					'mess' => $mess,
				]);
			}
		}
	}

	/**
	 * rating candidate
	 * @return json
	 */
	public function rating_candidate()
	{
		if ($this->input->post()) {
			$data = $this->input->post();

			$id = $this->recruitment_model->rating_candidate($data);
			if ($id == true) {
				$mess = _l('rating_candidate_success');
				echo json_encode([
					'mess' => $mess,
					'rate' => $data['rating'],
				]);
			} else {
				$mess = _l('rating_candidate_fail');
				echo json_encode([
					'mess' => $mess,
					'rate' => 0,
				]);
			}
		}
	}

	/**
	 * send mail candidate
	 * @return redirect
	 */
	public function send_mail_candidate()
	{
		if ($this->input->post()) {
			$data = $this->input->post();
			$rs = $this->recruitment_model->send_mail_candidate($data);
			if ($rs == true) {
				set_alert('success', _l('send_mail_successfully'));
			}
			redirect(admin_url('recruitment/candidate/' . $data['candidate']));
		}
	}

	/**
	 * send mail list candidate
	 * @return redirect
	 */
	public function send_mail_list_candidate()
	{
		if ($this->input->post()) {
			$data = $this->input->post();
			foreach ($data['candidate'] as $cd) {
				$cdate = $this->recruitment_model->get_candidates($cd);
				$data['email'][] = $cdate->email;
			}
			$rs = $this->recruitment_model->send_mail_list_candidate($data);
			if ($rs == true) {
				set_alert('success', _l('send_mail_successfully'));
			}
			redirect(admin_url('recruitment/candidate_profile'));
		}
	}

	/**
	 * check time interview
	 * @return json
	 */
	public function check_time_interview()
	{
		if ($this->input->post()) {
			$data = $this->input->post();
			if ($data['candidate'] != '') {
				// if ($data['interview_day'] == '' || $data['from_time'] == '' || $data['to_time'] == '') {
				// 	$rs = _l('please_enter_the_full_interview_time');
				// 	echo json_encode([
				// 		'return' => true,
				// 		'rs' => $rs,
				// 	]);
				// } elseif ($data['interview_day'] != '' && $data['from_time'] != '' && $data['to_time'] != '') {
				if ($data['interview_day'] != '' && $data['from_time'] != '' && $data['to_time'] != '') {
					$check = $this->recruitment_model->check_candidate_interview($data);

					if (count($check) > 0) {
						$rs = _l('check_candidate_interview_1');
						echo json_encode([
							'return' => true,
							'rs' => $rs,
						]);
					} else {
						echo json_encode([
							'return' => false,
						]);
					}
				}
			}
		}
	}

	/**
	 * [get_candidate_edit_interview description]
	 * @param  [type] $id [description]
	 * @return [type]     [description]
	 */
	// public function get_candidate_edit_interview($id) {
	// 	$list_cd = $this->recruitment_model->get_list_candidates_interview($id);
	// 	$cd = $this->recruitment_model->get_candidates();
	// 	$html = '';
	// 	$count = 0;
	// 	$total_candidate = 0;
	// 	foreach ($list_cd as $l) {
	// 		if ($count == 0) {
	// 			$class = 'success';
	// 			$class_btn = 'new_candidates';
	// 			$i = 'plus';
	// 		} else {
	// 			$class_btn = 'remove_candidates';
	// 			$class = 'danger';
	// 			$i = 'minus';
	// 		}
	// 		$html .= '<div class="row col-md-12" id="candidates-item">
	//                     <div class="col-md-4 form-group">
	//                       <select name="candidate[' . $count . ']" onchange="candidate_infor_change(this); return false;" id="candidate[' . $count . ']" class="selectpicker"  data-live-search="true" data-width="100%" data-none-selected-text="' . _l('ticket_settings_none_assigned') . '" required>
	//                           <option value=""></option>';
	// 		foreach ($cd as $s) {
	// 			$attr = '';
	// 			if ($s['id'] == $l['candidate']) {
	// 				$attr = 'selected';
	// 			}
	// 			$html .= '<option value="' . $s['id'] . '" ' . $attr . ' >' . $s['candidate_code'] . ' ' . $s['candidate_name']. ' ' . $s['last_name'] . '</option>';
	// 		}
	// 		$html .= '</select>
	//                     </div>
	//                     <div class="col-md-4">
	//                       <input type="text" disabled="true" name="email[' . $count . ']" id="email[' . $count . ']" value="' . $l['email'] . '" class="form-control" />
	//                     </div>
	//                     <div class="col-md-3">
	//                       <input type="text" disabled="true" name="phonenumber[' . $count . ']" id="phonenumber[' . $count . ']" value="' . $l['phonenumber'] . '" class="form-control" />
	//                     </div>
	//                     <div class="col-md-1 lightheight-34-nowrap">
	//                           <span class="input-group-btn pull-bot">
	//                               <button name="add" class="btn ' . $class_btn . ' btn-' . $class . ' border-radius-4" data-ticket="true" type="button"><i class="fa fa-' . $i . '"></i></button>
	//                           </span>
	//                     </div>
	//                   </div>';
	// 		$count++;
	// 		$total_candidate++;
	// 	}
	// 	echo json_encode([
	// 		'html' => $html,
	// 		'total_candidate' => $total_candidate
	// 	]);
	// }

	public function get_candidate_edit_interview($id)
	{
		$list_cd = $this->recruitment_model->get_list_candidates_interview($id);
		$cd = $this->recruitment_model->get_candidates();
		$html = '';
		$count = 0;
		$total_candidate = 0;
		foreach ($list_cd as $l) {
			if ($count == 0) {
				$class = 'success';
				$i = 'plus';
			} else {
				$class_btn = 'remove_candidates';
				$class = 'danger';
				$i = 'minus';
			}
			$html .= '<div class="row col-md-12" id="candidates-item">
			<div class="col-md-4 form-group">
			<select name="candidate[' . $count . ']" onchange="candidate_infor_change(this); return false;" id="candidate[' . $count . ']" class="selectpicker"  data-live-search="true" data-width="100%" data-none-selected-text="' . _l('ticket_settings_none_assigned') . '" required>
			<option value=""></option>';
			foreach ($cd as $s) {
				$attr = '';
				if ($s['id'] == $l['candidate']) {
					$attr = 'selected';
				}
				$html .= '<option value="' . $s['id'] . '" ' . $attr . ' >' . $s['candidate_code'] . ' ' . $s['candidate_name'] . ' ' . $s['last_name'] . '</option>';
			}
			$html .= '</select>
			</div>
			<div class="col-md-4">
			<input type="text" disabled="true" name="email[' . $count . ']" id="email[' . $count . ']" value="' . $l['email'] . '" class="form-control" />
			</div>
			<div class="col-md-3">
			<input type="text" disabled="true" name="phonenumber[' . $count . ']" id="phonenumber[' . $count . ']" value="' . $l['phonenumber'] . '" class="form-control" />
			</div>
			</div>';
			$count++;
			$total_candidate++;
		}
		echo json_encode([
			'html' => $html,
			'total_candidate' => $total_candidate
		]);
	}

	/**
	 * delete interview schedule
	 * @param  int $id
	 * @return redirect
	 */
	public function delete_interview_schedule($id)
	{
		if (!$id) {
			redirect(admin_url('recruitment/interview_schedule'));
		}
		$response = $this->recruitment_model->delete_interview_schedule($id);
		if (is_array($response) && isset($response['referenced'])) {
			set_alert('warning', _l('is_referenced', _l('interview_schedule')));
		} elseif ($response == true) {
			set_alert('success', _l('deleted', _l('interview_schedule')));
		} else {
			set_alert('warning', _l('problem_deleting', _l('interview_schedule')));
		}
		redirect(admin_url('recruitment/interview_schedule'));
	}

	/**
	 * get interview data ajax
	 * @param  int $id
	 * @return view
	 */
	public function get_interview_data_ajax($id)
	{
		$data['id'] = $id;
		$data['intv_sch'] = $this->recruitment_model->get_interview_schedule($id);
		$this->load->view('interview_schedule/intv_sch_preview', $data);
	}

	/**
	 * evaluation criteria
	 * @return redirect
	 */
	public function evaluation_criteria()
	{
		if ($this->input->post()) {
			$message = '';
			$data = $this->input->post();
			if (!$this->input->post('id')) {
				$id = $this->recruitment_model->add_evaluation_criteria($data);
				if ($id) {
					$success = true;
					$message = _l('added_successfully', _l('evaluation_criteria'));
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/setting?group=evaluation_criteria'));
			} else {
				$id = $data['id'];
				unset($data['id']);
				$success = $this->recruitment_model->update_evaluation_criteria($data, $id);
				if ($success) {
					$message = _l('updated_successfully', _l('evaluation_criteria'));
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/setting?group=evaluation_criteria'));
			}
			die;
		}
	}

	/**
	 * delete evaluation criteria
	 * @param  int $id
	 * @return redirect
	 */
	public function delete_evaluation_criteria($id)
	{
		if (!$id) {
			redirect(admin_url('recruitment/setting?group=evaluation_criteria'));
		}
		$response = $this->recruitment_model->delete_evaluation_criteria($id);
		if (is_array($response) && isset($response['referenced'])) {
			set_alert('warning', _l('is_referenced', _l('evaluation_criteria')));
		} elseif ($response == true) {
			set_alert('success', _l('deleted', _l('evaluation_criteria')));
		} else {
			set_alert('warning', _l('problem_deleting', _l('evaluation_criteria')));
		}
		redirect(admin_url('recruitment/setting?group=evaluation_criteria'));
	}

	/**
	 * get criteria by group
	 * @param  int $id
	 * @return json
	 */
	public function get_criteria_by_group($id)
	{
		$list = $this->recruitment_model->get_criteria_by_group($id);
		$html = '<option value=""></option>';
		foreach ($list as $li) {
			$html .= '<option value="' . $li['criteria_id'] . '">' . $li['criteria_title'] . '</option>';
		}
		echo json_encode([
			'html' => $html,
		]);
	}

	/**
	 * evaluation form
	 * @return redirect
	 */
	public function evaluation_form()
	{
		if ($this->input->post()) {
			$message = '';
			$data = $this->input->post();
			if (!$this->input->post('id')) {
				$id = $this->recruitment_model->add_evaluation_form($data);
				if ($id) {
					$success = true;
					$message = _l('added_successfully', _l('evaluation_form'));
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/setting?group=evaluation_form'));
			} else {
				$id = $data['id'];
				unset($data['id']);
				$success = $this->recruitment_model->update_evaluation_form($data, $id);
				if ($success) {
					$message = _l('updated_successfully', _l('evaluation_form'));
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/setting?group=evaluation_form'));
			}
			die;
		}
	}

	/**
	 * delete evaluation form
	 * @param  int $id
	 * @return redirect
	 */
	public function delete_evaluation_form($id)
	{
		if (!$id) {
			redirect(admin_url('recruitment/setting?group=evaluation_form'));
		}
		$response = $this->recruitment_model->delete_evaluation_form($id);
		if (is_array($response) && isset($response['referenced'])) {
			set_alert('warning', _l('is_referenced', _l('evaluation_form')));
		} elseif ($response == true) {
			set_alert('success', _l('deleted', _l('evaluation_form')));
		} else {
			set_alert('warning', _l('problem_deleting', _l('evaluation_form')));
		}
		redirect(admin_url('recruitment/setting?group=evaluation_form'));
	}

	/**
	 * get list criteria edit
	 * @param  int $id
	 * @return json
	 */
	public function get_list_criteria_edit($id)
	{
		$list = $this->recruitment_model->get_list_criteria_edit($id);
		echo json_encode([
			'html' => $list['html'],
			'group_criteria' => $list['group_criteria'],
			'evaluation_criteria' => $list['evaluation_criteria'],
		]);
	}

	/**
	 * change status candidate
	 * @param  int $status
	 * @param  int $id
	 * @return json
	 */
	public function change_status_candidate($status, $id)
	{
		$change = $this->recruitment_model->change_status_candidate($status, $id);
		if ($change == true) {

			$message = _l('change_status_campaign') . ' ' . _l('successfully');
			echo json_encode([
				'result' => $message,
			]);
		} else {
			$message = _l('change_status_campaign') . ' ' . _l('fail');
			echo json_encode([
				'result' => $message,
			]);
		}
	}

	/**
	 * change send to
	 * @param  int $type
	 * @return json
	 */
	public function change_send_to($type)
	{
		$this->load->model('staff_model');
		$this->load->model('departments_model');
		if ($type == 'staff') {
			$staff = $this->staff_model->get();
			echo json_encode([
				'type' => $type,
				'list' => $staff,
			]);
		} elseif ($type == 'department') {
			$dpm = $this->departments_model->get();
			echo json_encode([
				'type' => $type,
				'list' => $dpm,
			]);
		}
	}

	/**
	 * setting tranfer
	 * @return redirect
	 */
	public function setting_tranfer()
	{
		if ($this->input->post()) {
			$message = '';
			$data = $this->input->post();

			$data['content'] = $this->input->post('content', false);
			if ($this->input->post('no_editor')) {
				$data['content'] = nl2br(clear_textarea_breaks($this->input->post('content')));
			}
			if (!$this->input->post('id')) {
				$id = $this->recruitment_model->add_setting_tranfer($data);
				if ($id) {
					handle_rec_set_transfer_record($id);
					$success = true;
					$message = _l('added_successfully', _l('setting_tranfer'));
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/setting?group=tranfer_personnel'));
			} else {
				$id = $data['id'];
				unset($data['id']);
				$success = $this->recruitment_model->update_setting_tranfer($data, $id);
				handle_rec_set_transfer_record($id);
				if ($success) {
					$message = _l('updated_successfully', _l('setting_tranfer'));
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/setting?group=tranfer_personnel'));
			}
			die;
		}
	}

	/**
	 * delete setting tranfer
	 * @param  int $id
	 * @return redirect
	 */
	public function delete_setting_tranfer($id)
	{
		if (!$id) {
			redirect(admin_url('recruitment/setting?group=tranfer_personnel'));
		}
		$response = $this->recruitment_model->delete_setting_tranfer($id);
		if (is_array($response) && isset($response['referenced'])) {
			set_alert('warning', _l('is_referenced', _l('setting_tranfer')));
		} elseif ($response == true) {
			set_alert('success', _l('deleted', _l('setting_tranfer')));
		} else {
			set_alert('warning', _l('problem_deleting', _l('setting_tranfer')));
		}
		redirect(admin_url('recruitment/setting?group=tranfer_personnel'));
	}

	/**
	 * transfer to hr
	 * @param  int $candidate
	 * @return view
	 */
	public function transfer_to_hr($candidate)
	{
		$this->load->model('roles_model');
		$data['candidate'] = $this->recruitment_model->get_candidates($candidate);
		$data['title'] = _l('tranfer_personnel');
		$data['roles'] = $this->roles_model->get();

		if (rec_get_status_modules('hr_profile')) {
			$prefix_str = get_hr_profile_option('staff_code_prefix');
			$next_number = (int) get_hr_profile_option('staff_code_number');
			$data['staff_code'] = $prefix_str . str_pad($next_number, 5, '0', STR_PAD_LEFT);
		} else {
			$prefix_str = 'EC';
			$next_number = (int) $this->recruitment_model->get_last_staff_id();
			$data['staff_code'] = $prefix_str . str_pad($next_number, 5, '0', STR_PAD_LEFT);
		}

		$this->load->view('candidate_profile/transfer_to_hr', $data);
	}

	/**
	 * transfer hr
	 * @param  int $candidate
	 * @return redirect
	 */
	public function transfer_hr($candidate)
	{

		if ($this->input->post()) {
			$data = $this->input->post();
			$id = $this->recruitment_model->rec_add_staff($data);
			if ($id) {
				$change = $this->recruitment_model->change_status_candidate(9, $candidate);
				//handle_staff_profile_image_upload($id);
				if ($change == true) {
					set_alert('success', _l('added_successfully', _l('staff_member')));
				}

				redirect(admin_url('recruitment/candidate_profile'));
			}
		}
		redirect(admin_url('recruitment/candidate_profile'));
	}

	/**
	 * action transfer hr
	 * @param  int $candidate
	 * @return json
	 */
	public function action_transfer_hr($candidate)
	{
		$this->load->model('departments_model');
		$this->load->model('staff_model');
		$cd = $this->recruitment_model->get_candidates($candidate);
		$step_setting = $this->recruitment_model->get_step_transfer_setting();
		$step = [];
		foreach ($step_setting as $st) {
			$step['id'] = $st['set_id'];
			$step['subject'] = $st['subject'];
			$step['content'] = $st['content'];
			if ($st['send_to'] = 'candidate') {
				$step['email'] = $cd->email;
				$action_step = $this->recruitment_model->action_transfer_hr($step);
			}

			if ($st['send_to'] = 'staff') {
				$step['email'] = $st['email_to'];
				$action_step = $this->recruitment_model->action_transfer_hr($step);
			}

			if ($st['send_to'] = 'department') {
				$dpm = [];
				if (strlen($st['email_to']) == 1) {
					$dpm[] = $st['email_to'];
				} else {
					$dpm[] = explode(',', $st['email_to']);
				}
				$list_mail = [];
				foreach ($dpm as $dp) {
					$dpment = $this->departments_model->get($dp);
					if (isset($dpment->manager_id) && $dpment->manager_id != '') {
						$mng_dpm = $this->staff_model->get($dpment->manager_id);
						if ($mng_dpm != '') {
							$list_mail[] = $mng_dpm->email;
						} else {
							$list_mail[] = '';
						}
					}
				}
				$step['email'] = implode(',', $list_mail);
				$action_step = $this->recruitment_model->action_transfer_hr($step);
			}
		}
		echo json_encode([
			'rs' => _l('successful_personnel_file_transfer'),
		]);
	}

	/**
	 * dashboard
	 * @return view
	 */
	public function dashboard()
	{
		$data['title'] = _l('dashboard');

		$data['rec_campaign_chart_by_status'] = json_encode($this->recruitment_model->rec_campaign_chart_by_status());
		$data['rec_plan_chart_by_status'] = json_encode($this->recruitment_model->rec_plan_chart_by_status());
		$data['cp_count'] = $this->recruitment_model->get_rec_dashboard_count();
		$data['upcoming_interview'] = $this->recruitment_model->get_upcoming_interview();
		$this->load->view('dashboard', $data);
	}

	/**
	 * get recruitment proposal edit
	 * @param  int $id
	 * @return
	 */
	public function get_recruitment_proposal_edit($id)
	{
		$list = $this->recruitment_model->get_rec_proposal($id);
		if (isset($list)) {
			$description = $list->job_description;
		} else {
			$description = '';
		}
		echo json_encode([
			'description' => $description,

		]);
	}

	/**
	 * get recruitment campaign edit
	 * @param  int $id
	 * @return json
	 */
	public function get_recruitment_campaign_edit($id)
	{
		$list = $this->recruitment_model->get_rec_campaign($id);
		if (isset($list)) {
			$description = $list->cp_job_description;
		} else {
			$description = '';
		}
		echo json_encode([
			'description' => $description,

		]);
	}

	/**
	 * get tranfer personnel edit
	 * @param  int $id
	 * @return json
	 */
	public function get_tranfer_personnel_edit($id)
	{
		$list = $this->recruitment_model->get_list_set_transfer($id);
		//get attachment file
		$tranfer_personnel_file = $this->recruitment_model->get_tranfer_personnel_file($id);

		if (isset($list)) {
			$description = $list->content;
		} else {
			$description = '';
		}
		echo json_encode([
			'description' => $description,
			'htmlfile' => $tranfer_personnel_file['htmlfile'],
		]);
	}

	/**
	 * recruitment channel
	 * @param  int $id
	 * @return view
	 */
	public function recruitment_channel($id = '')
	{
		if (!has_permission('recruitment', '', 'view') && !is_admin()) {
			access_denied('_recruitment_channel');
		}
		$data['rec_channel_id'] = $id;
		$data['candidates'] = $this->recruitment_model->get_candidates();
		$data['title'] = _l('_recruitment_channel');

		$this->load->view('recruitment_channel/manage_recruitment_channel', $data);
	}

	/**
	 * add edit recruitment channel
	 * @param string $id [description]
	 */
	public function add_edit_recruitment_channel($id = '')
	{

		if ($this->input->post()) {
			$data = $this->input->post();

			if (!isset($data['recruitment_channel_id'])) {

				if (!has_permission('recruitment', '', 'create') && !is_admin()) {
					access_denied('_recruitment_channel');
				}

				$ids = $this->recruitment_model->add_recruitment_channel($data);
				if ($ids) {
					$message = _l('added_successfully');
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/recruitment_channel'));
			} else {

				$id = $data['recruitment_channel_id'];

				if (!has_permission('recruitment', '', 'edit') && !is_admin()) {
					access_denied('_recruitment_channel');
				}

				if (isset($data['recruitment_channel_id'])) {
					unset($data['recruitment_channel_id']);
				}

				$success = $this->recruitment_model->update_recruitment_channel($data, $id);
				if ($success == true) {
					$message = _l('updated_successfully');
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/recruitment_channel'));
			}
		}

		if ($id != '') {
			/*edit*/
			$data['form'] = $this->recruitment_model->get_recruitment_channel($id);
			$data['formData'] = $data['form']->form_data;
			$data['recruitment_channel_id'] = $id;
		} else {
			/*add*/
			$data['title'] = _l('new_candidate');
			$data['formData'] = '';
			$data['form'] = $this->recruitment_model->get_form([
				'id' => 1,
			]);
		}

		$custom_fields = get_custom_fields('leads', 'type != "link"');
		$cfields = format_external_form_custom_fields($custom_fields);

		$data['languages'] = $this->app->get_available_languages();
		$data['cfields'] = $cfields;

		$data['members'] = $this->staff_model->get('', [
			'active' => 1,
			'is_not_staff' => 0,
		]);

		$db_fields = [];
		$fields = [
			'candidate_name',
			'last_name',
			'candidate_code',
			'birthday',
			'gender',
			'desired_salary',
			'birthplace',
			'home_town',
			'identification',
			'place_of_issue',
			'marital_status',
			'nation',
			'religion',
			'height',
			'weight',
			'email',
			'phonenumber',
			'company',
			'resident',
			'nationality',
			'zip',
			'introduce_yourself',
			'skype',
			'facebook',
			'current_accommodation',
			'position',
			'contact_person',
			'salary',
			'reason_quitwork',
			'job_description',
			'diploma',
			'training_places',
			'specialized',
			'training_form',
			'days_for_identity',
			'year_experience',
			'skill',
			'interests'
		];
		$className = 'form-control';

		foreach ($fields as $f) {
			$_field_object = new stdClass();
			$type = 'text';
			$subtype = '';
			$class = $className;
			if ($f == 'email') {
				$subtype = 'email';
			} elseif ($f == 'current_accommodation' || $f == 'address') {
				$type = 'textarea';
			} elseif ($f == 'nationality') {
				$type = 'select';
			} elseif ($f == 'marital_status') {
				$type = 'select';
			} elseif ($f == 'gender') {
				$type = 'select';
			} elseif ($f == 'diploma') {
				$type = 'select';
			} elseif ($f == 'days_for_identity') {
				$type = 'text';
				$class .= ' datepicker';
			} elseif ($f == 'birthday') {
				$type = 'text';
				$class .= ' datepicker';
			} elseif ($f == 'position') {
				$type = 'text';
			} elseif ($f == 'year_experience') {
				$type = 'select';
			} elseif ($f == 'skill') {
				$type = 'select';
			} elseif ($f == 'interests') {
				$type = 'textarea';
			}

			if ($f == 'candidate_name') {
				$label = _l('first_name');
			} elseif ($f == 'last_name') {
				$label = _l('last_name');
			} elseif ($f == 'email') {
				$label = _l('lead_add_edit_email');
			} elseif ($f == 'phonenumber') {
				$label = _l('lead_add_edit_phonenumber');
			} elseif ($f == 'candidate_code') {
				$label = _l('candidate_code');
			} elseif ($f == 'birthday') {
				$label = _l('birthday');
			} elseif ($f == 'gender') {
				$label = _l('gender');
			} elseif ($f == 'desired_salary') {
				$label = _l('desired_salary');
			} elseif ($f == 'birthplace') {
				$label = _l('birthplace');
			} elseif ($f == 'home_town') {
				$label = _l('home_town');
			} elseif ($f == 'identification') {
				$label = _l('identification');
			} elseif ($f == 'place_of_issue') {
				$label = _l('place_of_issue');
			} elseif ($f == 'marital_status') {
				$label = _l('marital_status');
			} elseif ($f == 'nationality') {
				$label = _l('nationality');
			} elseif ($f == 'nation') {
				$label = _l('nation');
			} elseif ($f == 'religion') {
				$label = _l('religion');
			} elseif ($f == 'height') {
				$label = _l('height');
			} elseif ($f == 'weight') {
				$label = _l('weight');
			} elseif ($f == 'introduce_yourself') {
				$label = _l('introduce_yourself');
			} elseif ($f == 'skype') {
				$label = _l('skype');
			} elseif ($f == 'facebook') {
				$label = _l('facebook');
			} elseif ($f == 'resident') {
				$label = _l('resident');
			} elseif ($f == 'current_accommodation') {
				$label = _l('current_accommodation');
			} elseif ($f == 'position') {
				$label = _l('position_in_the_old_company');
			} elseif ($f == 'contact_person') {
				$label = _l('contact_person');
			} elseif ($f == 'reason_quitwork') {
				$label = _l('reason_quitwork');
			} elseif ($f == 'salary') {
				$label = _l('salary');
			} elseif ($f == 'job_description') {
				$label = _l('job_description');
			} elseif ($f == 'diploma') {
				$label = _l('diploma');
			} elseif ($f == 'training_places') {
				$label = _l('training_places');
			} elseif ($f == 'specialized') {
				$label = _l('specialized');
			} elseif ($f == 'training_form') {
				$label = _l('training_form');
			} elseif ($f == 'diploma') {
				$label = _l('diploma');
			} elseif ($f == 'days_for_identity') {
				$label = _l('days_for_identity');
			} elseif ($f == 'year_experience') {
				$label = _l('experience');
			} elseif ($f == 'skill') {
				$label = _l('skill');
			} elseif ($f == 'interests') {
				$label = _l('interests');
			} else {
				$label = _l('lead_' . $f);
			}

			$field_array = [
				'subtype' => $subtype,
				'type' => $type,
				'label' => $label,
				'className' => $class,
				'name' => $f,
			];

			if ($f == 'nationality') {
				$field_array['values'] = [];

				$field_array['values'][] = [
					'label' => '',
					'value' => '',
					'selected' => false,
				];

				$countries = get_all_countries();
				foreach ($countries as $country) {
					$selected = false;
					if (get_option('customer_default_country') == $country['country_id']) {
						$selected = true;
					}

					if ((int) $country['country_id'] == '54') {
						$label = str_replace("'", "", $country['short_name']);

						array_push($field_array['values'], [
							'label' => $label,
							'value' => (int) $country['country_id'],
							'selected' => $selected,
						]);
					} else {
						array_push($field_array['values'], [
							'label' => $country['short_name'],
							'value' => (int) $country['country_id'],
							'selected' => $selected,
						]);
					}
				}
			}

			if ($f == 'skill') {
				$field_array['values'] = [];


				$field_array['multiple'] = true;

				$skills = $this->recruitment_model->get_skill();
				foreach ($skills as $skill) {
					$selected = false; {
						array_push($field_array['values'], [
							'label' => $skill['skill_name'],
							'value' => (int) $skill['id'],
							'selected' => $selected,
						]);
					}
				}
			}

			if ($f == 'marital_status') {
				$field_array['values'] = [];

				$field_array['values'][] = [
					'label' => '',
					'value' => '',
					'selected' => false,
				];
				array_push($field_array['values'], [
					'label' => _l('single'),
					'value' => 'single',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('married'),
					'value' => 'married',
					'selected' => false,
				]);
			}
			if ($f == 'gender') {
				$field_array['values'] = [];

				$field_array['values'][] = [
					'label' => '',
					'value' => '',
					'selected' => false,
				];
				array_push($field_array['values'], [
					'label' => _l('male'),
					'value' => 'male',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('female'),
					'value' => 'female',
					'selected' => false,
				]);
			}
			if ($f == 'diploma') {
				$field_array['values'] = [];

				$field_array['values'][] = [
					'label' => '',
					'value' => '',
					'selected' => false,
				];

				array_push($field_array['values'], [
					'label' => _l('primary_level'),
					'value' => 'primary_level',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('intermediate_level'),
					'value' => 'intermediate_level',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('college_level'),
					'value' => 'college_level',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('masters'),
					'value' => 'masters',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('doctor'),
					'value' => 'doctor',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('bachelor'),
					'value' => 'bachelor',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('engineer'),
					'value' => 'engineer',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('university'),
					'value' => 'university',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('intermediate_vocational'),
					'value' => 'intermediate_vocational',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('college_vocational'),
					'value' => 'college_vocational',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('in-service'),
					'value' => 'in-service',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('high_school'),
					'value' => 'high_school',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('intermediate_level_pro'),
					'value' => 'intermediate_level_pro',
					'selected' => false,
				]);
			}
			if ($f == 'year_experience') {
				$field_array['values'] = [];

				$field_array['values'][] = [
					'label' => _l('no_experience_yet'),
					'value' => 'no_experience_yet',
					'selected' => false,
				];
				array_push($field_array['values'], [
					'label' => _l('less_than_1_year'),
					'value' => 'less_than_1_year',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('1_year'),
					'value' => '1_year',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('2_years'),
					'value' => '2_years',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('3_years'),
					'value' => '3_years',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('4_years'),
					'value' => '4_years',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('5_years'),
					'value' => '5_years',
					'selected' => false,
				]);
				array_push($field_array['values'], [
					'label' => _l('over_5_years'),
					'value' => 'over_5_years',
					'selected' => false,
				]);
			}
			if ($f == 'name') {
				$field_array['required'] = true;
			}

			$_field_object->label = $label;
			$_field_object->name = $f;
			$_field_object->fields = [];
			$_field_object->fields[] = $field_array;
			$db_fields[] = $_field_object;
		}
		$data['bodyclass'] = 'web-to-lead-form';
		$data['db_fields'] = $db_fields;
		$data['par_id'] = $id;

		$data['list_rec_campaign'] = $this->recruitment_model->get_rec_campaign();
		$this->load->model('roles_model');

		$data['roles'] = $this->roles_model->get();
		$this->load->view('recruitment_channel/recruitment_channel_detail', $data);
	}

	/**
	 * table recruitment channel
	 * @return
	 */
	public function table_recruitment_channel()
	{
		if ($this->input->is_ajax_request()) {
			$this->app->get_table_data(module_views_path('recruitment', 'recruitment_channel/table_recruitment_channel'));
		}
	}

	/**
	 * delete recruitment channel
	 * @param  int $id
	 * @return [type]
	 */
	public function delete_recruitment_channel($id)
	{
		if (!$id) {
			redirect(admin_url('recruitment/recruitment_campaign'));
		}

		if (!has_permission('recruitment', '', 'delete()') && !is_admin()) {
			access_denied('_recruitment_channel');
		}

		$response = $this->recruitment_model->delete_recruitment_channel($id);

		if ($response == true) {
			set_alert('success', _l('deleted'));
		} else {
			set_alert('warning', _l('problem_deleting'));
		}

		redirect(admin_url('recruitment/recruitment_channel'));
	}

	/**
	 * get recruitment channel data ajax
	 * @param  int $id
	 * @return view
	 */
	public function get_recruitment_channel_data_ajax($id)
	{

		$data['id'] = $id;

		$data['total_cv_form'] = $this->recruitment_model->count_cv_from_recruitment_channel($id, 1);

		$data['recruitment_channel'] = $this->recruitment_model->get_recruitment_channel($id);

		$this->load->view('recruitment_channel/recruitment_channel_preview', $data);
	}

	/**
	 * add candidate form recruitment channel
	 * @param redirect
	 */
	public function add_candidate_form_recruitment_channel($form_key)
	{
		$data = $this->input->post();
		if ($data) {
			$ids = $this->recruitment_model->add_candidate_forms($data, $form_key);
			if ($ids) {
				handle_rec_candidate_file_form($ids);
				handle_rec_candidate_avar_file($ids);
				$success = true;
				$message = _l('added_successfully', _l('candidate_profile'));
				set_alert('success', $message);
				redirect(site_url('recruitment/forms/wtl/' . $form_key));
			}
		}
	}


	/**
	 * calendar interview schedule
	 * @return view 
	 */
	public function calendar_interview_schedule()
	{

		$data['staffs'] = $this->staff_model->get();
		$data['candidates'] = $this->recruitment_model->get_candidates();
		$data['list_cd'] = $this->recruitment_model->get_list_cd();
		$data['rec_campaigns'] = $this->recruitment_model->get_rec_campaign();

		$data['title'] = _l('interview_schedule');

		$data['google_calendar_api'] = get_option('google_calendar_api_key');
		$data['title'] = _l('calendar');
		add_calendar_assets();
		$this->load->view('interview_schedule/calendar', $data);
	}

	/**
	 * get calendar interview schedule data
	 * @return json 
	 */
	public function get_calendar_interview_schedule_data()
	{
		if ($this->input->is_ajax_request()) {
			$data = $this->recruitment_model->get_calendar_interview_schedule_data(
				$this->input->post('start'),
				$this->input->post('end'),
				'',
				'',
				$this->input->post()
			);
			echo json_encode($data);
			die();
		}
	}

	/**
	 * switch kanban, recruitment switch kan ban
	 * @param  integer $set    
	 * @param  boolean $manual 
	 * @return redirect         
	 */
	public function switch_kanban($set = 0, $manual = false)
	{
		if ($set == 1) {
			$set = 'false';
		} else {
			$set = 'true';
		}

		$this->session->set_userdata([
			'candidate_profile_kanban_view' => $set,
		]);
		if ($manual == false) {
			// clicked on VIEW KANBAN from projects area and will redirect again to the same view
			if (strpos($_SERVER['HTTP_REFERER'], 'project_id') !== false) {
				redirect(admin_url('tasks'));
			} else {
				redirect($_SERVER['HTTP_REFERER']);
			}
		}
	}

	/**
	 * kanban
	 * @return [type] 
	 */
	public function kanban()
	{
		echo html_entity_decode($this->load->view('candidate_profile/kan_ban', [], true));
	}

	/**
	 * recruitment tasks kanban load more
	 * 
	 */
	public function recruitment_kanban_load_more()
	{
		$status = $this->input->get('status');
		$page = $this->input->get('page');

		$candidates = $this->recruitment_model->do_kanban_query($status, $this->input->get('search'), $page, false, []);

		foreach ($candidates as $candidate) {
			$this->load->view('candidate_profile/_kan_ban_card', [
				'candidate' => $candidate,
				'status' => $status,
			]);
		}
	}


	/**
	 * candidate change status
	 * @param  integer $status 
	 * @param  integer $id     
	 *          
	 */
	public function candidate_change_status($status, $id)
	{
		$change = $this->recruitment_model->change_status_candidate($status, $id);
		if ($change == true) {

			$message = _l('change_status_campaign') . ' ' . _l('successfully');
			echo json_encode([
				'success' => 'true',
				'message' => $message,
			]);
		} else {
			$message = _l('change_status_campaign') . ' ' . _l('fail');
			echo json_encode([
				'success' => 'false',
				'message' => $message,
			]);
		}
	}

	/**
	 * skill
	 * @return redirect
	 */
	public function skill()
	{
		if ($this->input->post()) {
			$message = '';
			$data = $this->input->post();
			if (!$this->input->post('id')) {
				$id = $this->recruitment_model->add_skill($data);
				if ($id) {
					$success = true;
					$message = _l('added_successfully');
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/setting?group=skills'));
			} else {
				$id = $data['id'];
				unset($data['id']);
				$success = $this->recruitment_model->update_skill($data, $id);
				if ($success) {
					$message = _l('updated_successfully');
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/setting?group=skills'));
			}
			die;
		}
	}

	/**
	 * delete job_position
	 * @param  integer $id
	 * @return redirect
	 */
	public function delete_skill($id)
	{
		if (!$id) {
			redirect(admin_url('recruitment/setting?group=skills'));
		}
		$response = $this->recruitment_model->delete_skill($id);
		if (is_array($response) && isset($response['referenced'])) {
			set_alert('warning', _l('is_referenced'));
		} elseif ($response == true) {
			set_alert('success', _l('deleted'));
		} else {
			set_alert('warning', _l('problem_deleting'));
		}
		redirect(admin_url('recruitment/setting?group=skills'));
	}

	/**
	 * get position fill data
	 * @return html 
	 */
	public function get_position_fill_data()
	{
		$data = $this->input->post();

		$position = $this->recruitment_model->list_position_by_campaign($data['campaign']);

		echo json_encode([
			'position' => $position
		]);
	}

	/**
	 * recruitment campaign setting
	 * @return  json
	 */
	public function recruitment_campaign_setting()
	{
		$data = $this->input->post();
		if ($data != 'null') {
			$value = $this->recruitment_model->recruitment_campaign_setting($data);
			if ($value) {
				$success = true;
				$message = _l('updated_successfully');
			} else {
				$success = false;
				$message = _l('updated_false');
			}
			echo json_encode([
				'message' => $message,
				'success' => $success,
			]);
			die;
		}
	}


	/**
	 * company add edit
	 * @param  string $id 
	 * @return json     
	 */
	public function company_add_edit($id = '')
	{
		$data = $this->input->post();
		if ($data) {
			if (!isset($data['id'])) {

				$ids = $this->recruitment_model->add_company($data);
				if ($ids) {

					// handle commodity list add edit file
					$success = true;
					$message = _l('added_successfully');
					set_alert('success', $message);
					/*upload multifile*/
					echo json_encode([
						'url' => admin_url('recruitment/setting?group=company_list'),
						'companyid' => $ids,
					]);
					die;
				}
				echo json_encode([
					'url' => admin_url('recruitment/commodity_list'),
				]);
				die;
			} else {

				$id = $data['id'];
				unset($data['id']);
				$success = $this->recruitment_model->update_company($data, $id);

				/*update file*/

				if ($success == true) {

					$message = _l('updated_successfully');
					set_alert('success', $message);
				}

				echo json_encode([
					'url' => admin_url('recruitment/setting?group=company_list'),
					'companyid' => $id,
				]);
				die;
			}
		}
	}


	/**
	 * add company attachment
	 * @param integer $id 
	 */
	public function add_company_attachment($id)
	{

		handle_company_attachments($id);
		echo json_encode([

			'url' => admin_url('recruitment/setting?group=company_list'),
		]);
	}


	/**
	 * get company file url
	 * @param  integer $company_id 
	 * @return json             
	 */
	public function get_company_file_url($company_id)
	{
		$arr_company_file = $this->recruitment_model->get_company_attachments($company_id);
		/*get images old*/
		$images_old_value = '';

		if (count($arr_company_file) > 0) {
			foreach ($arr_company_file as $key => $value) {
				$images_old_value .= '<div class="dz-preview dz-image-preview image_old' . $value["id"] . '">';

				$images_old_value .= '<div class="dz-image">';
				if (file_exists(RECRUITMENT_COMPANY_UPLOAD . $value["rel_id"] . '/' . $value["file_name"])) {
					$images_old_value .= '<img class="image-w-h" data-dz-thumbnail alt="' . $value["file_name"] . '" src="' . site_url('modules/recruitment/uploads/company_images/' . $value["rel_id"] . '/' . $value["file_name"]) . '">';
				} else {
					$images_old_value .= '<img class="image-w-h" data-dz-thumbnail alt="' . $value["file_name"] . '" src="' . site_url('modules/purchase/uploads/company/company_images/' . $value["rel_id"] . '/' . $value["file_name"]) . '">';
				}

				$images_old_value .= '</div>';

				$images_old_value .= '<div class="dz-error-mark">';
				$images_old_value .= '<a class="dz-remove" data-dz-remove>Remove file';
				$images_old_value .= '</a>';
				$images_old_value .= '</div>';

				$images_old_value .= '<div class="remove_file">';

				$images_old_value .= '<a href="#" class="text-danger" onclick="delete_company_attachment(this,' . $value["id"] . '); return false;"><i class="fa fa fa-times"></i></a>';

				$images_old_value .= '</div>';

				$images_old_value .= '</div>';
			}
		}

		echo json_encode([
			'arr_images' => $images_old_value,
		]);
		die();
	}

	/**
	 * delete company file
	 * @param  integer $attachment_id 
	 * @return json                
	 */
	public function delete_company_file($attachment_id)
	{
		if (!has_permission('recruitment', '', 'delete') && !is_admin()) {
			access_denied('recruitment');
		}

		$file = $this->misc_model->get_file($attachment_id);
		echo json_encode([
			'success' => $this->recruitment_model->delete_company_file($attachment_id),
		]);
	}


	/**
	 * delete company
	 * @param  integer $id 
	 * @return redirect     
	 */
	public function delete_company($id)
	{
		if (!$id) {
			redirect(admin_url('recruitment/setting?group=company_list'));
		}
		$response = $this->recruitment_model->delete_company($id);
		if (is_array($response) && isset($response['referenced'])) {
			set_alert('warning', _l('is_referenced', _l('company')));
		} elseif ($response == true) {
			set_alert('success', _l('deleted', _l('company')));
		} else {
			set_alert('warning', _l('problem_deleting', _l('company')));
		}
		redirect(admin_url('recruitment/setting?group=company_list'));
	}


	/**
	 * industry
	 * @return redirect 
	 */
	public function industry()
	{
		if ($this->input->post()) {
			$message = '';
			$data = $this->input->post();
			if (!$this->input->post('id')) {
				$id = $this->recruitment_model->add_industry($data);
				if ($id) {
					$success = true;
					$message = _l('added_successfully');
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/setting?group=industry_list'));
			} else {
				$id = $data['id'];
				unset($data['id']);
				$success = $this->recruitment_model->update_industry($data, $id);
				if ($success) {
					$message = _l('updated_successfully');
					set_alert('success', $message);
				}
				redirect(admin_url('recruitment/setting?group=industry_list'));
			}
			die;
		}
	}

	/**
	 * delete job_position
	 * @param  integer $id
	 * @return redirect
	 */
	public function delete_industry($id)
	{
		if (!$id) {
			redirect(admin_url('recruitment/setting?group=industry_list'));
		}
		$response = $this->recruitment_model->delete_industry($id);
		if (is_array($response) && isset($response['referenced'])) {
			set_alert('warning', _l('is_referenced'));
		} elseif ($response == true) {
			set_alert('success', _l('deleted'));
		} else {
			set_alert('warning', _l('problem_deleting'));
		}
		redirect(admin_url('recruitment/setting?group=industry_list'));
	}

	/**
	 * delete transfer personnal attachment file
	 * @param  [type] $attachment_id 
	 * @return [type]                
	 */
	public function delete_transfer_personnal_attachment_file($attachment_id)
	{
		if (!has_permission('recruitment', '', 'delete') && !is_admin()) {
			access_denied('recruitment');
		}

		$file = $this->misc_model->get_file($attachment_id);
		$result = $this->recruitment_model->delete_transfer_personnal_attachment_file($attachment_id);

		if ($result == true) {
			$message = _l('transfer_personnel_file_s');
		} else {
			$message = _l('transfer_personnel_file_f');
		}

		echo json_encode([
			'message' => $message,
			'success' => $result,
		]);
	}

	/**
	 * re preview transfer personnal file
	 * @param  [type] $id     
	 * @param  [type] $rel_id 
	 * @return [type]         
	 */
	public function re_preview_transfer_personnal_file($id, $rel_id)
	{
		$data['discussion_user_profile_image_url'] = staff_profile_image_url(get_staff_user_id());
		$data['current_user_is_admin'] = is_admin();
		$data['file'] = $this->recruitment_model->get_file($id, $rel_id);
		if (!$data['file']) {
			header('HTTP/1.0 404 Not Found');
			die;
		}
		$this->load->view('recruitment/includes/tranfer_personnel_file', $data);
	}

	/**
	 * get candidate sample
	 * @return [type] 
	 */
	// public function get_candidate_sample()
	// {
	// 	if ($this->input->is_ajax_request()) { 

	// 		$cd = $this->recruitment_model->get_candidates();
	// 		$html = '';
	// 		$total_candidate = 1;
	// 		$count = 0;

	// 		$class = 'success';
	// 		$class_btn = 'new_candidates';
	// 		$i = 'plus';

	// 		$html .= '<div class="row col-md-12" id="candidates-item">
	//                     <div class="col-md-4 form-group">
	//                       <select name="candidate[' . $count . ']" onchange="candidate_infor_change(this); return false;" id="candidate[' . $count . ']" class="selectpicker"  data-live-search="true" data-width="100%" data-none-selected-text="' . _l('ticket_settings_none_assigned') . '" required>
	//                           <option value=""></option>';
	// 		foreach ($cd as $s) {
	// 			$attr = '';
	// 			$html .= '<option value="' . $s['id'] . '" ' . $attr . ' >' . $s['candidate_code'] . ' ' . $s['candidate_name'] .' '. $s['last_name'] . '</option>';
	// 		}
	// 		$html .= '</select>
	//                     </div>
	//                     <div class="col-md-4">
	//                       <input type="text" disabled="true" name="email[' . $count . ']" id="email[' . $count . ']" class="form-control" />
	//                     </div>
	//                     <div class="col-md-3">
	//                       <input type="text" disabled="true" name="phonenumber[' . $count . ']" id="phonenumber[' . $count . ']"  class="form-control" />
	//                     </div>
	//                     <div class="col-md-1 lightheight-34-nowrap">
	//                           <span class="input-group-btn pull-bot">
	//                               <button name="add" class="btn ' . $class_btn . ' btn-' . $class . ' border-radius-4" data-ticket="true" type="button"><i class="fa fa-' . $i . '"></i></button>
	//                           </span>
	//                     </div>
	//                   </div>';

	// 		echo json_encode([
	// 			'html' => $html,
	// 			'total_candidate' => $total_candidate,
	// 		]);
	// 	}
	// }

	public function get_candidate_sample()
	{
		if ($this->input->is_ajax_request()) {

			$cd = $this->recruitment_model->get_job_position();
			$html = '';
			$total_candidate = 1;


			$class = 'success';

			$i = 'plus';

			$html .= '<div class="row col-md-12" id="candidates-item">
    		<div class="col-md-4 form-group">
    		<select id="position" class="selectpicker" disabled="true" data-live-search="true" data-width="100%" data-none-selected-text="' . _l('ticket_settings_none_assigned') . '" required>
    		<option value=""></option>';
			foreach ($cd as $s) {
				$attr = '';
				$html .= '<option value="' . $s['position_id'] . '" ' . $attr . ' >' . $s['position_name'] . '</option>';
			}
			$html .= '</select>
    		</div>
			<input type="hidden" id="hiddenSelect" name="position">
    		<div class="col-md-4">
    		<input type="text" disabled="true" name="email" id="email" class="form-control" />
    		</div>
    		<div class="col-md-3">
    		<input type="text" disabled="true" name="phonenumber" id="phonenumber"  class="form-control" />
    		</div>

    		</div>';

			echo json_encode([
				'html' => $html,
				'total_candidate' => $total_candidate,
			]);
		}
	}

	/**
	 * item print candidate
	 * @return [type] 
	 */
	public function item_print_candidate()
	{
		$data = $this->input->post();
		//delete sub folder STOCK_EXPORT
		foreach (glob(TEMFOLDER_EXPORT_CANDIDATE . '*') as $file) {
			$file_arr = explode("/", $file);
			$filename = array_pop($file_arr);

			if (file_exists($file)) {
				unlink(TEMFOLDER_EXPORT_CANDIDATE . $filename);
			}
		}

		$candidate_ids = $data['item_select_print_candidate'];
		$get_candidate_profile = $this->recruitment_model->get_candidate_profile_by_id($candidate_ids);

		$candidate_profile = $get_candidate_profile['candidate'];
		$candidate_literacy = $get_candidate_profile['candidate_literacy'];
		$candidate_experience = $get_candidate_profile['candidate_experience'];
		$cadidate_avatar = $get_candidate_profile['cadidate_avatar'];

		foreach ($candidate_profile as $candidate) {
			$temp_candidate_literacy = '';
			$temp_candidate_experience = '';
			$temp_cadidate_avatar = '';

			if (isset($candidate_literacy[$candidate['id']])) {
				$temp_candidate_literacy = $candidate_literacy[$candidate['id']];
			}

			if (isset($candidate_experience[$candidate['id']])) {
				$temp_candidate_experience = $candidate_experience[$candidate['id']];
			}

			if (isset($cadidate_avatar[$candidate['id']])) {
				$temp_cadidate_avatar = $cadidate_avatar[$candidate['id']];
			}

			$data = [];
			$data['candidate'] = $candidate;
			$data['temp_candidate_literacy'] = $temp_candidate_literacy;
			$data['temp_candidate_experience'] = $temp_candidate_experience;
			$data['cadidate_avatar'] = $temp_cadidate_avatar;
			$data['rec_skill'] = $get_candidate_profile['rec_skill'];
			$data['job_positions'] = $get_candidate_profile['job_positions'];

			$html = $this->load->view('recruitment/candidate_profile/export_candidate_pdf', $data, true);

			$html .= '<link href="' . module_dir_url(RECRUITMENT_MODULE_NAME, 'assets/css/export_candidate_pdf.css') . '"  rel="stylesheet" type="text/css" />';

			try {
				$pdf = $this->recruitment_model->candidate_export_pdf($html);
			} catch (Exception $e) {
				echo html_entity_decode($e->getMessage());
				die;
			}

			$this->re_save_to_dir($pdf, strtoupper(slug_it($candidate['candidate_code'] . '-' . $candidate['candidate_name'] . ' ' . $candidate['last_name'])) . '.pdf');
		}

		$this->load->library('zip');

		//get list file
		foreach (glob(TEMFOLDER_EXPORT_CANDIDATE . '*') as $file) {
			$file_arr = explode("/", $file);
			$filename = array_pop($file_arr);

			$this->zip->read_file(TEMFOLDER_EXPORT_CANDIDATE . $filename);
		}

		$this->zip->download(slug_it(get_option('companyname')) . '-candidate_profile.zip');
		$this->zip->clear_data();
	}

	/**
	 * re save to dir
	 * @param  [type] $pdf       
	 * @param  [type] $file_name 
	 * @return [type]            
	 */
	private function re_save_to_dir($pdf, $file_name)
	{
		$dir = TEMFOLDER_EXPORT_CANDIDATE;

		$dir .= $file_name;

		$pdf->Output($dir, 'F');
	}


	public function view_interviews($id = '')
	{
		recruitment_require_view_access();
		$data['staffs'] = $this->staff_model->get();
		$data['candidates'] = $this->recruitment_model->get_candidates();
		$data['list_cd'] = $this->recruitment_model->get_list_cd();
		$data['rec_campaigns'] = $this->recruitment_model->get_rec_campaign();
		$data['positions'] = $this->recruitment_model->get_job_position();
		$data['interview_id'] = $id;
		$data['title'] = _l('interview_schedule');

		$this->load->view('interview_schedule/view_interviews', $data);
	}


	public function feedback_form()
	{


		// echo 'value : ' . check_staff_is_interviewer() || is_admin();
		// die;

		if (recruitment_can_submit_interview_feedback()) {

			if ($this->input->get('candidate')) {
				$id = $this->input->get('candidate');
				$round = $this->input->get('round');
				$data['candidate_id'] = $id;
				$data['candidate_name'] = get_candidate_name($id);
				$position_id = $this->recruitment_model->get_candidate_position($id);
				$data['position'] = get_rec_position_name($position_id);
				$data['round'] = $round;
				$data['title'] = 'Interview Feedback Form';

				$data['previous_rounds_data'] = $this->recruitment_model->get_all_interview_data($id);

				// echo "<pre>";
				// print_r($data);
				// echo "</pre>";
				// die;

				$this->load->view('interview_schedule/feedback_form', $data);
			} else {
				access_denied();
			}
		} else {
			access_denied();
		}
	}

	public function add_feedback()
	{
		if (!recruitment_can_submit_interview_feedback()) {
			access_denied('recruitment');
		}

		$this->load->helper('security');
		$data = $this->input->post();
		if (empty($data['candidate']) || !isset($data['round'])) {
			set_alert('warning', 'Invalid feedback submission.');
			redirect(admin_url('recruitment/interview_schedule'));
		}

		$recommendation = strtolower(trim((string) ($data['recommendation'] ?? '')));
		if (!in_array($recommendation, recruitment_feedback_recommendation_allowed_values(), true)) {
			set_alert('warning', 'Please choose Passed, Fail, Hold, or Shortlisted.');
			redirect(admin_url('recruitment/feedback_form?candidate=' . (int) $data['candidate'] . '&round=' . (int) $data['round']));
		}

		$data['recommendation'] = $recommendation;
		$id = $data['candidate'];
		$data['added_from'] = get_staff_user_id();

		$data['remarks'] = $this->security->xss_clean($data['remarks'] ?? '');

		$this->recruitment_model->insert_update_feedback($data);

		$interviewer = get_next_interviewer_of_candidate($id, $data['round'] + 1);
		$all_feedback = get_all_feedback_of_candidate($id);

		if(!empty($interviewer)){
			$this->recruitment_model->sent_feedback_mail_to_interviewer($interviewer,$all_feedback);
		}

		// echo "<pre>";
		// print_r($interviewer);
		// echo "</pre>";
		// die;

		redirect(admin_url('recruitment/feedback_form?candidate=' . $data['candidate'] . '&round=' . $data['round']));
	}


	public function upload_cv_google_drive()
	{
		$service = $this->getGoogleDriveService();
		if (!$service) {
			return false;
		}
		$this->load->config('google_drive');

		$file = $_FILES['cv_link'];

		$fileMetadata = new Google_Service_Drive_DriveFile(
			array(
				'name' => $file['name'],
				'parents' => array($this->config->item('folder_id'))
			)
		);
		$content = file_get_contents($file['tmp_name']);
		$file = $service->files->create(
			$fileMetadata,
			array(
				'data' => $content,
				'mimeType' => $file['type'],
				'uploadType' => 'multipart',
				'fields' => 'id'
			)
		);

		$fileId = $file->id;

		return $fileId;
	}


	public function upload_file_to_gdrive()
	{
		if (isset($_FILES['cv_link']['name']) && !empty($_FILES['cv_link']['tmp_name'])) {
			$service = $this->getGoogleDriveService();
			if (!$service) {
				return recruitment_store_cv_upload_local('cv_link');
			}

			$folderNname = Date('Y-m-d');
			$folderId = $this->getFolderId($folderNname, $service);
			// Upload the file
			$file = new Google_Service_Drive_DriveFile();
			$file->setName($_FILES['cv_link']['name']);
			$file->setParents([$folderId]);

			$result = $service->files->create($file, [
				'data' => file_get_contents($_FILES['cv_link']['tmp_name']),
				'mimeType' => $_FILES['cv_link']['type'],
				'uploadType' => 'multipart',
				'fields' => 'id,webViewLink,webContentLink'
			]);

			$permission = new Google_Service_Drive_Permission([
				'type' => 'anyone',
				'role' => 'reader',
			]);

			$service->permissions->create($result->id, $permission);

			$data = [
				'file_id' => $result->id,
				'web_view_link' => $result->webViewLink,
				'file_name' => $file->name
			];


			if ($result) {
				return $data;
			} else {
				return false;
			}
		} else {
			return false;
		}
	}

	public function upload_file_to_gdrive_for_bulk($i)
	{
		if (isset($_FILES['cv_link']['name'][$i]) && !empty($_FILES['cv_link']['tmp_name'][$i])) {
			$service = $this->getGoogleDriveService();
			if (!$service) {
				return recruitment_store_cv_upload_local('cv_link', (int) $i);
			}

			$folderNname = Date('Y-m-d');
			$folderId = $this->getFolderId($folderNname, $service);
			// Upload the file
			$file = new Google_Service_Drive_DriveFile();
			$file->setName($_FILES['cv_link']['name'][$i]);
			$file->setParents([$folderId]);

			$result = $service->files->create($file, [
				'data' => file_get_contents($_FILES['cv_link']['tmp_name'][$i]),
				'mimeType' => $_FILES['cv_link']['type'][$i],
				'uploadType' => 'multipart',
				'fields' => 'id,webViewLink,webContentLink'
			]);

			$permission = new Google_Service_Drive_Permission([
				'type' => 'anyone',
				'role' => 'reader',
			]);

			$service->permissions->create($result->id, $permission);

			// echo '<pre>';
			// print_r($file);
			// die;
			$data = [
				'file_id' => $result->id,
				'web_view_link' => $result->webViewLink,
				'file_name' => $file->name
			];


			if ($result) {
				return $data;
			} else {
				return false;
			}
		} else {
			return false;
		}
	}

	public function create_gdrive_folder()
	{
		$service = $this->getGoogleDriveService();
		if (!$service) {
			return false;
		}

		$name = Date('Y-m-d');
		$folderMetadata = new Google_Service_Drive_DriveFile([
			'name' => $name,
			'mimeType' => 'application/vnd.google-apps.folder',
			'parents' => ['1X8igwsOqOPkPP9fgORKicpCIhYqmBbUZ']
		]);
		$folder = $service->files->create($folderMetadata, [
			'fields' => 'id'
		]);

		return $folder->id;
	}

	public function getFolderId($folderName, $service = null)
	{
		if (!$service) {
			$service = $this->getGoogleDriveService();
		}
		if (!$service) {
			return false;
		}

		$parentFolderId = '1X8igwsOqOPkPP9fgORKicpCIhYqmBbUZ';
		// Query to check if the folder exists
		$query = sprintf(
			"name = '%s' and mimeType = 'application/vnd.google-apps.folder' and '%s' in parents and trashed = false",
			$folderName,
			$parentFolderId
		);
		$response = $service->files->listFiles([
			'q' => $query,
			'spaces' => 'drive',
			'fields' => 'files(id, name)'
		]);

		// If the folder exists, return its ID
		if (count($response->files) > 0) {
			return $response->files[0]->id;
		}

		// If the folder doesn't exist, create it and return its ID
		$folderMetadata = new Google_Service_Drive_DriveFile([
			'name' => $folderName,
			'mimeType' => 'application/vnd.google-apps.folder',
			'parents' => [$parentFolderId]
		]);
		$folder = $service->files->create($folderMetadata, [
			'fields' => 'id'
		]);

		return $folder->id;
	}

	public function save_joining_date()
	{

		$doj = $this->input->post('doj');

		$candidate_id = $this->input->post('candidate-id');
		$id = $this->db->query("UPDATE tblrec_candidate SET doj = '$doj' WHERE id = $candidate_id");
		if ($id) {
			redirect(admin_url('recruitment/candidate_profile'));
		}
	}
	public function save_end_date()
	{

		$doe = $this->input->post('doe');
		$reason_to_exit = $this->input->post('reason_to_exit');

		$candidate_id = $this->input->post('candidate-id');
		
		$id = $this->db->query("UPDATE tblrec_candidate SET doe = '$doe',reason_to_exit = '$reason_to_exit' WHERE id = $candidate_id");
	
		if ($id) {
			redirect(admin_url('recruitment/candidate_profile'));
		}
	}
	public function get_candidate_exit_data()
		{
			$id = $this->input->post('id');

			$this->db->select('doe, reason_to_exit');
			$this->db->from('tblrec_candidate');
			$this->db->where('id', $id);
			$query = $this->db->get();
			$result = $query->row();

			if ($result) {
				echo json_encode([
					'doe' => $result->doe,
					'reason_to_exit' => $result->reason_to_exit
				]);
			} else {
				echo json_encode([
					'doe' => '',
					'reason_to_exit' => ''
				]);
			}
		}

	
	
	public function save_candidate_bulk_data() {
		if (!recruitment_load_phpspreadsheet_autoload()) {
			set_alert('danger', 'Excel import library is not available on this server.');
			redirect(admin_url('recruitment/candidate_profile'));
		}

		// Allowed fields in the Excel sheet
		$allowed_fields = [
			"Recruitment Campaign", "Candidate Code", "First Name", "Last Name", 
			"Gender", "Position", "Remarks", "Package Details", "Phone Number", 
			"Email"
		];
	
		$allowed_fields_name = [
			"rec_campaign", "candidate_code", "candidate_name", "last_name", 
			"gender", "job_position", "remarks", "package_details", "phonenumber", 
			"email"
		];
	
		// Check if the file is uploaded
		if (!isset($_FILES['excelFile']['tmp_name']) || empty($_FILES['excelFile']['tmp_name'])) {
			set_alert('warning', 'Please upload a file.');
			redirect(admin_url('recruitment/candidate_profile'));
		}
	
		$file = $_FILES['excelFile']['tmp_name'];
		$file_name = $_FILES['excelFile']['name'];
		$file_type = $_FILES['excelFile']['type'];

		// Validate file extension
		$allowed_extensions = ['xls', 'xlsx'];
		$file_extension = pathinfo($file_name, PATHINFO_EXTENSION);

		if (!in_array($file_extension, $allowed_extensions)) {
			set_alert('warning', 'Invalid file type. Only Excel files (.xls, .xlsx) are allowed.');
			redirect(admin_url('recruitment/candidate_profile'));
		}

		// Validate MIME type (optional, but adds extra security)
		$allowed_mime_types = [
			'application/vnd.ms-excel',
			'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
		];

		if (!in_array($file_type, $allowed_mime_types)) {
			set_alert('warning', 'Invalid file format. Please upload a valid Excel file.');
			redirect(admin_url('recruitment/candidate_profile'));
		}
	
		// Load the Excel file
		try {
			$spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
			$sheet = $spreadsheet->getActiveSheet();
			$data = $sheet->toArray();

			// Ensure file is not empty
			if (count($data) <= 1) { // Only headers exist, no records
				set_alert('warning', 'The uploaded file must contain at least one candidate record.');
				redirect(admin_url('recruitment/candidate_profile'));
			}
	
			// Validate headers
			$headers = array_map('trim', $data[0]); // Get the first row as headers
			$invalid_fields = array_diff($headers, $allowed_fields);
			if (!empty($invalid_fields)) {
				set_alert('warning', "Invalid fields found in the file: " . implode(", ", $invalid_fields));
				redirect(admin_url('recruitment/candidate_profile'));
			}
	
			$inserted = false;
	
			foreach ($data as $index => $row) {
				if ($index == 0) continue; // Skip header row
	
				// Validate row length before combining
				if (count($row) !== count($allowed_fields_name)) {
					set_alert('warning', "Row " . ($index + 1) . " has missing or extra columns.");
					continue;
				}
	
				// Create an associative array using allowed field names as keys
				$candidate_data = array_combine($allowed_fields_name, $row);
	
				// Process only allowed fields
				$filtered_data = array_intersect_key($candidate_data, array_flip($allowed_fields_name));
	
				// Insert candidate data
				$ids = $this->recruitment_model->add_candidate($filtered_data);
	
				if ($ids) {
					$inserted = true;
				}
			}
	
			if ($inserted) {
				set_alert('success', _l('added_successfully', _l('candidate_profile')));
			}
	
			redirect(admin_url('recruitment/candidate_profile'));
	
		} catch (Exception $e) {
			die("Error loading file: " . $e->getMessage());
		}
	}

	public function add_candidate_in_bulk(){
		if (!has_permission('recruitment', '', 'create') && !is_admin()) {
			access_denied('recruitment');
		}

		$data = $this->input->post();
		if (empty($data) || !is_array(reset($data))) {
			set_alert('warning', 'No candidate data submitted.');
			redirect(admin_url('recruitment/candidatesaddmore'));
		}

		$formattedData = [];
		$entriesCount = count(reset($data));

		for ($i = 0; $i < $entriesCount; $i++) {
			$entry = [];
			foreach ($data as $key => $values) {
				$entry[$key] = is_array($values) ? ($values[$i] ?? '') : $values;
			}
			$formattedData[] = $entry;
		}

		$added = 0;
		for ($i = 0; $i < count($formattedData); $i++) {
			$uploaded = $this->upload_file_to_gdrive_for_bulk($i);
			$candidate_data = recruitment_merge_cv_upload_data($formattedData[$i], $uploaded);
			$id = $this->recruitment_model->add_candidate($candidate_data);
			if ($id) {
				$added++;
			}
		}

		if ($added > 0) {
			set_alert('success', _l('added_successfully', _l('candidate_profile')) . ' (' . $added . ')');
			redirect(admin_url('recruitment/candidate_profile'));
		}

		set_alert('warning', _l('problem_adding', _l('candidate_profile')));
		redirect(admin_url('recruitment/candidatesaddmore'));
	}

	public function checkCandidateCode(){
		$code = $this->input->post('code');
	
		$this->db->where('candidate_code', $code);
		$query = $this->db->get('tblrec_candidate');
	
		if ($query->num_rows() > 0) {
			echo 1; // Record exists
		} else {
			echo 0; // Record does not exist
		}
	}
}
