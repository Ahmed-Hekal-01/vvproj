<?php
// Loads PHPUnit, OpenCart's classes and the test helpers. No shop is started.
require_once '/opt/vv/vendor/autoload.php';

const OPENCART = '/var/www/html/';
const DB_PREFIX = 'oc_';

foreach (glob(OPENCART . 'system/helper/*.php') as $helper) {
	if (!in_array(basename($helper), ['db_schema.php', 'vendor.php'])) {
		require_once $helper;
	}
}

require_once OPENCART . 'system/engine/autoloader.php';

$autoloader = $GLOBALS['autoloader'] = new \Opencart\System\Engine\Autoloader();
$autoloader->register('Opencart\Catalog\Model\Extension\Opencart', OPENCART . 'extension/opencart/catalog/model/');
$autoloader->register('Opencart\Catalog', OPENCART . 'catalog/');
$autoloader->register('Opencart\System\Library\Extension\Ejust', dirname(__DIR__) . '/extension/ejust/system/library/');
$autoloader->register('Opencart\System', OPENCART . 'system/');

spl_autoload_register(function (string $class): void {
	if (str_starts_with($class, 'Tests\\')) {
		$file = __DIR__ . '/' . lcfirst(str_replace('\\', '/', substr($class, 6))) . '.php';

		if (is_file($file)) {
			require_once $file;
		}
	}
});
