<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Controller extends CI_Controller
{
	protected $saml_user;

	public function __construct()
	{
		parent::__construct();

		$this->load->library('session');
		$this->load->library('saml_auth');

		$this->saml_user = $this->saml_auth->getUser();

		$this->_checkAuth();
	}

	protected function _checkAuth()
	{
		if ($this->saml_auth->isAuthenticated())
		{
			return;
		}

		$whitelist = array(
			'auth/login',
			'auth/login/index',
			'auth/acs',
			'auth/acs/index',
			'auth/sls',
			'auth/sls/index',
			'auth/metadata',
			'auth/metadata/index',
			'welcome',
			'welcome/index',
		);

		$controller = $this->router->class;
		$method     = $this->router->method;
		$route      = $controller . '/' . $method;

		if (in_array($route, $whitelist))
		{
			return;
		}

		$this->session->set_flashdata('saml_redirect_to', uri_string());
		redirect('auth/login');
	}
}
