<?php
$core = dirname(__DIR__);
$root = dirname($core);
$defaults = require __DIR__.'/defaults.php';
$local = is_file(__DIR__.'/app.local.php') ? require __DIR__.'/app.local.php' : array();
$config = array_replace($defaults, is_array($local) ? $local : array());

$config = array_replace($config, array(
	'base_path' => $core,
	'report_dir' => getenv('MMI_TESTKIT_REPORT_DIR') ?: $root.'/reports',
	'job_dir' => getenv('MMI_TESTKIT_JOB_DIR') ?: $root.'/var/jobs',
	'manifest_dir' => $root.'/plugins/dolibarr/manifests',
	'views_dir' => $core.'/views',
	'php_bin' => getenv('MMI_TESTKIT_PHP_BIN') ?: 'php',
	'envs' => is_file($root.'/plugins/dolibarr/config/envs.php') ? require $root.'/plugins/dolibarr/config/envs.php' : array(),
	'base_url' => getenv('MMI_TESTKIT_BASE_URL') ?: '',
));
if (getenv('MMI_TESTKIT_MANIFEST_DIR')) { $config['manifest_dir'] = getenv('MMI_TESTKIT_MANIFEST_DIR'); }
if (getenv('MMI_TESTKIT_UI_PER_PAGE')) { $config['ui_per_page'] = (int) getenv('MMI_TESTKIT_UI_PER_PAGE'); }
$config['admin_config_file'] = $root.'/var/config/admin.json';
return \Mmi\TestKit\Config\ConfigService::applyAdmin($config);
