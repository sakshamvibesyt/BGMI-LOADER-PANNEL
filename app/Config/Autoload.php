
<?php

namespace Config;

use CodeIgniter\Config\AutoloadConfig;

class Autoload extends AutoloadConfig
{
    /**
     * Namespaces
     */
    public $psr4 = [
        APP_NAMESPACE => APPPATH,
        'Config'      => APPPATH . 'Config',
    ];

    /**
     * Class Map
     */
    public $classmap = [];

    /**
     * Files
     */
    public $files = [];

    /**
     * Helpers
     */
    public $helpers = [];
}
