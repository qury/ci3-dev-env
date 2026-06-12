<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends CI_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->load->library('saml_auth');
	}

	public function login()
	{
		$this->saml_auth->login();
	}

	public function acs()
	{
		$result = $this->saml_auth->acs();

		if ($result === false)
		{
			log_message('error', 'SAML ACS error: ' . $this->saml_auth->getLastError());
			show_error('Authentication failed: ' . $this->saml_auth->getLastError(), 401);
		}
	}

	public function sls()
	{
		$this->saml_auth->sls();
	}

	public function metadata()
	{
		$this->saml_auth->metadata();
	}

	public function logout()
	{
		$this->saml_auth->logout();
	}
}
