<?php
namespace Tests\Support;

use Opencart\System\Engine\Registry;

/**
 * Starts OpenCart's real storefront (models, cart, tax, events) against the real
 * database, without a web server. The start-up steps copy system/framework.php.
 */
final class RealShop {
	private static ?object $db = null;

	public static function db(): object {
		return self::$db ??= new \Opencart\System\Library\DB('mysqli', getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASS'), getenv('DB_NAME'), '3306');
	}

	/** A new visitor. Each call has its own session, as if from another browser. */
	public static function visitor(): Registry {
		self::defineConstants();

		$registry = new Registry();
		$config = new \Opencart\System\Engine\Config();
		$config->addPath(DIR_CONFIG);
		$config->load('default');
		$config->load('catalog');
		$config->set('application', 'Catalog');
		$config->set('config_store_id', 0);

		$registry->set('autoloader', $GLOBALS['autoloader']);
		$registry->set('config', $config);
		$registry->set('log', new \Opencart\System\Library\Log('integration.log'));

		$event = new \Opencart\System\Engine\Event($registry);
		$registry->set('event', $event);

		foreach ($config->get('action_event') as $trigger => $actions) {
			foreach ($actions as $priority => $action) {
				$event->register($trigger, new \Opencart\System\Engine\Action($action), $priority);
			}
		}

		$registry->set('factory', new \Opencart\System\Engine\Factory($registry));
		$registry->set('load', new \Opencart\System\Engine\Loader($registry));

		$request = new \stdClass();
		$request->get = ['language' => 'en-gb'];
		$request->post = $request->cookie = [];
		$request->server = ['REMOTE_ADDR' => '127.0.0.1', 'HTTPS' => false];
		$registry->set('request', $request);
		$registry->set('response', new \Opencart\System\Library\Response());
		$registry->set('db', self::db());
		$registry->set('cache', new \Opencart\System\Library\Cache('file', 3600));

		$session = new \Opencart\System\Library\Session('db', $registry);
		$session->start();
		$registry->set('session', $session);

		$template = new \Opencart\System\Library\Template('twig');
		$template->addPath(DIR_TEMPLATE);
		$registry->set('template', $template);

		$language = new \Opencart\System\Library\Language('en-gb');
		$language->addPath(DIR_LANGUAGE);
		$language->load('default');
		$registry->set('language', $language);
		$registry->set('url', new \Opencart\System\Library\Url(HTTP_SERVER));
		$registry->set('document', new \Opencart\System\Library\Document());

		foreach (['setting', 'language', 'extension', 'customer', 'tax', 'currency', 'application', 'startup', 'event'] as $step) {
			$registry->get('load')->controller('startup/' . $step);
		}

		return $registry;
	}

	private static function defineConstants(): void {
		if (defined('DIR_SYSTEM')) {
			return;
		}

		require_once '/var/www/storage/vendor/autoload.php'; // Twig, used by OpenCart's templates

		// Own cache folder: the web server's files are never touched.
		$storage = sys_get_temp_dir() . '/vv-storage/';

		foreach (['cache', 'logs', 'session', 'upload', 'download'] as $folder) {
			is_dir($storage . $folder) || mkdir($storage . $folder, 0777, true);
		}

		define('APPLICATION', 'Catalog');
		define('DB_DRIVER', 'mysqli');
		define('DB_HOSTNAME', getenv('DB_HOST'));
		define('DB_USERNAME', getenv('DB_USER'));
		define('DB_PASSWORD', getenv('DB_PASS'));
		define('DB_DATABASE', getenv('DB_NAME'));
		define('DB_PORT', '3306');
		define('CACHE_ENGINE', 'file');
		define('HTTP_SERVER', 'http://localhost:8411/');
		define('DIR_OPENCART', OPENCART);
		define('DIR_APPLICATION', OPENCART . 'catalog/');
		define('DIR_SYSTEM', OPENCART . 'system/');
		define('DIR_EXTENSION', OPENCART . 'extension/');
		define('DIR_IMAGE', OPENCART . 'image/');
		define('DIR_STORAGE', $storage);
		define('DIR_LANGUAGE', DIR_APPLICATION . 'language/');
		define('DIR_TEMPLATE', DIR_APPLICATION . 'view/template/');
		define('DIR_CONFIG', DIR_SYSTEM . 'config/');
		define('DIR_CACHE', $storage . 'cache/');
		define('DIR_LOGS', $storage . 'logs/');
		define('DIR_SESSION', $storage . 'session/');
		define('DIR_UPLOAD', $storage . 'upload/');
		define('DIR_DOWNLOAD', $storage . 'download/');
	}
}
