<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use OneLogin\Saml2\Auth;
use OneLogin\Saml2\Utils;

class Saml_auth
{
	protected $CI;
	protected $_auth;
	protected $_last_error;

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->CI->load->config('saml');

		$saml_config = $this->CI->config->item('saml');
		$idp_choice  = $saml_config['idp_choice'];

		$settings = array(
			'sp'        => $saml_config['sp'],
			'idp'       => $saml_config['idp'][$idp_choice],
			'security'  => $saml_config['security'],
		);

		Utils::setSelfProtocol('http');
		$this->_auth = new Auth($settings);
	}

	public function login($return_to = null)
	{
		if ($return_to === null)
		{
			$saml_config = $this->CI->config->item('saml');
			$this->CI->load->library('session');
			$redirect_to = $this->CI->session->flashdata('saml_redirect_to');

			$return_to = $redirect_to ?: $saml_config['default_login_destination'];
		}
		$this->_auth->login($return_to);
	}

	public function acs()
	{
		$this->_auth->processResponse();

		$errors = $this->_auth->getErrors();
		if ( ! empty($errors))
		{
			$this->_last_error = implode(', ', $errors);
			return false;
		}

		if ( ! $this->_auth->isAuthenticated())
		{
			$this->_last_error = 'Not authenticated after SAML response processing';
			return false;
		}

		$attrs = $this->_auth->getAttributes();
		$name_id = $this->_auth->getNameId();
		$session_index = $this->_auth->getSessionIndex();

		$saml_config = $this->CI->config->item('saml');
		$mapped = array();
		foreach ($saml_config['attribute_mapping'] as $key => $possible_attrs)
		{
			foreach ($possible_attrs as $attr)
			{
				if (isset($attrs[$attr]))
				{
					$mapped[$key] = is_array($attrs[$attr]) ? $attrs[$attr][0] : $attrs[$attr];
					break;
				}
			}
		}

		$this->CI->load->library('session');
		$this->CI->session->set_userdata(array(
			'saml_authenticated' => true,
			'saml_attributes'    => $mapped,
			'saml_name_id'       => $name_id,
			'saml_session_index' => $session_index,
		));

		$relay_state = $this->CI->input->post('RelayState');
		if ($relay_state && ! preg_match('#/auth/#', $relay_state))
		{
			redirect($relay_state);
		}

		redirect($saml_config['default_login_destination']);
	}

	public function sls()
	{
		$this->_auth->processSLO();

		$errors = $this->_auth->getErrors();
		if ( ! empty($errors))
		{
			$this->_last_error = implode(', ', $errors);
		}

		$this->CI->load->library('session');
		$this->CI->session->sess_destroy();

		$saml_config = $this->CI->config->item('saml');
		redirect($saml_config['default_logout_destination']);
	}

	public function metadata()
	{
		$metadata = $this->_auth->getSettings()->getSPMetadata();
		$errors = $this->_auth->getSettings()->validateMetadata($metadata);

		if (empty($errors))
		{
			$this->CI->output
				->set_content_type('text/xml')
				->set_output($metadata);
		}
		else
		{
			$this->CI->output
				->set_status_header(500)
				->set_output(implode("\n", $errors));
		}
	}

	public function logout($return_to = null)
	{
		if ($return_to === null)
		{
			$saml_config = $this->CI->config->item('saml');
			$return_to = $this->CI->config->item('base_url') . $saml_config['default_logout_destination'];
			$return_to = site_url($saml_config['default_logout_destination']);
		}

		$name_id = null;
		$session_index = null;

		if ($this->isAuthenticated())
		{
			$name_id = $this->CI->session->userdata('saml_name_id');
			$session_index = $this->CI->session->userdata('saml_session_index');
		}

		$this->CI->session->sess_destroy();

		$this->_auth->logout($return_to, array(), $name_id, $session_index, true);
	}

	public function isAuthenticated()
	{
		$this->CI->load->library('session');
		return $this->CI->session->userdata('saml_authenticated') === true;
	}

	public function getUser()
	{
		if ( ! $this->isAuthenticated())
		{
			return null;
		}

		return $this->CI->session->userdata('saml_attributes');
	}

	public function getLastError()
	{
		return $this->_last_error;
	}

	public function getAuthInstance()
	{
		return $this->_auth;
	}
}
