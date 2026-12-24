<?php
// Finds Composer's autoloader: MAP_FIELD_AUTOLOAD, then this plugin's own vendor, then a Craft project above it.
$candidates = array_filter([
    getenv('MAP_FIELD_AUTOLOAD') ?: null,
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../../../vendor/autoload.php',
]);
foreach ($candidates as $file) {
    if (is_file($file)) {
        require $file;
        require_once dirname($file) . '/yiisoft/yii2/Yii.php';
        // The global Craft class (Craft::t and friends) is not autoloaded by Composer.
        if (!class_exists('Craft', false) && is_file(dirname($file) . '/craftcms/cms/src/Craft.php')) {
            require_once dirname($file) . '/craftcms/cms/src/Craft.php';
        }
        spl_autoload_register(function ($class) {
            $prefix = 'urgesta\\mapfield\\';
            if (strpos($class, $prefix) === 0) {
                $path = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                if (is_file($path)) {
                    require $path;
                }
            }
        });
        return;
    }
}
fwrite(STDERR, "No Composer autoloader found. Set MAP_FIELD_AUTOLOAD to a vendor/autoload.php that has yiisoft/yii2.\n");
exit(1);
