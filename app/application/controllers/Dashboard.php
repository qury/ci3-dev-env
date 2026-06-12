<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends MY_Controller
{
	public function index()
	{
		$data['user'] = $this->saml_user;
		$this->load->view('dashboard', $data);
	}
}
