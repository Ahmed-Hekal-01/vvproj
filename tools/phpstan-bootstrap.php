<?php
// Lets PHPStan find OpenCart's own extension and the constants its installer writes.
require_once '/opt/opencart/tools/phpstan/LoadedProperty.php';
require_once '/opt/opencart/tools/phpstan/RegistryPropertyReflectionExtension.php';

foreach (['DB_PREFIX', 'DIR_IMAGE', 'DIR_SYSTEM', 'DIR_APPLICATION', 'DIR_EXTENSION', 'DIR_STORAGE', 'DIR_CACHE', 'DIR_DOWNLOAD', 'DIR_UPLOAD', 'HTTP_SERVER'] as $name) {
	defined($name) || define($name, 'x');
}
