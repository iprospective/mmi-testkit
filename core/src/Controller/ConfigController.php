<?php
namespace Mmi\TestKit\Controller;

use Mmi\TestKit\Config\ConfigService;
use Mmi\TestKit\Http\Auth;
use Mmi\TestKit\Http\Csrf;
use Mmi\TestKit\Http\Response;
use Mmi\TestKit\Http\Session;

class ConfigController extends BaseController
{
	public function index($request, $params)
	{
		return $this->render('config', array(
			'title' => 'Configuration',
			'config' => $this->config,
			'isAdmin' => Auth::isAdmin(),
			'user' => Auth::user(),
			'csrf' => Csrf::token(),
		));
	}

	public function admin($request, $params)
	{
		if (!Auth::isAdmin()) {
			return new Response('Accès refusé', 403);
		}
		if (!Csrf::validate($request->input('csrf'))) {
			Session::flash('error', 'Jeton CSRF invalide.');
			return $this->redirect('/config');
		}
		try {
			ConfigService::saveAdmin(array(
				'ui_per_page' => $request->input('ui_per_page', 25),
				'ui_allow_user_overrides' => $request->input('ui_allow_user_overrides', ''),
			), $this->config);
			Session::flash('success', 'Configuration administrateur enregistrée.');
		} catch (\Throwable $e) {
			Session::flash('error', $e->getMessage());
		}
		return $this->redirect('/config');
	}

	public function user($request, $params)
	{
		if (!Csrf::validate($request->input('csrf'))) {
			Session::flash('error', 'Jeton CSRF invalide.');
			return $this->redirect('/config');
		}
		ConfigService::saveUser(array(
			'ui_per_page' => $request->input('ui_per_page', 25),
		));
		Session::flash('success', 'Préférences utilisateur enregistrées.');
		return $this->redirect('/config');
	}

	public function resetUser($request, $params)
	{
		if (!Csrf::validate($request->input('csrf'))) {
			Session::flash('error', 'Jeton CSRF invalide.');
			return $this->redirect('/config');
		}
		ConfigService::clearUser();
		Session::flash('success', 'Préférences utilisateur réinitialisées.');
		return $this->redirect('/config');
	}
}
