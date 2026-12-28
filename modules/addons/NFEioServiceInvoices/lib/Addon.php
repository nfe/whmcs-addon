<?php

namespace NFEioServiceInvoices;

use WHMCS\Database\Capsule;
use NFEioServiceInvoices\Configuration;

/**
 * Description of Addon
 *
 * @SuppressWarnings(PHPMD)
 */
class Addon
{
    /**
     * @var Addon|null
     */
    private static $instance;

    /**
     * @var Configuration
     */
    private $configuration;

    /**
     * @var bool indica se a execução atual é da área administrativa
     */
    private $isAdmin = false;

    private function __construct()
    {
        $this->configuration = new Configuration();
    }

    /**
     * Retorna a instância única do módulo.
     *
     * @param  bool $force descarta a instância atual e cria outra
     * @return Addon
     */
    public static function I($force = false)
    {
        if (self::$instance === null || $force) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * @return Configuration
     */
    public function configuration()
    {
        return $this->configuration;
    }

    /**
     * Informa se a execução atual é da área administrativa. Com argumento, define antes de informar.
     *
     * @param  bool|null $status
     * @return bool
     */
    public function isAdmin($status = null)
    {
        if ($status !== null) {
            $this->isAdmin = $status;
        }

        return $this->isAdmin;
    }

    public function loadAddonData()
    {

        $response = new \stdClass();

        $result = Capsule::table('tbladdonmodules')
            ->where('module', self::I()->configuration()->systemName)
            ->select('setting', 'value')
            ->get();

        if (!empty($result)) {
            foreach ($result as $row) {
                $response->{$row->setting} = $row->value;
            }
        }

        return $response;
    }

    /**
     * Load Addon WHMCS Configuration
     */
    public function loadAddonConfiguration()
    {

        $response = new \stdClass();

        $result = Capsule::table('tbladdonmodules')
            ->where('module', self::I()->configuration()->systemName)
            ->select('setting', 'value')
            ->get();
        if (!empty($result)) {
            foreach ($result as $row) {
                $response->{$row->setting} = $row->value;
            }
        }

        return $response;
        // while ($row = $result) {
        //     $this->configuration()->{$row['setting']} = $row['value'];
        // }
    }

    /**
     * Return Tempalates Path
     *
     * @param boolean $relative
     * @return string
     */
    public static function getModuleTemplatesDir($relative = false)
    {
        $dir = ($relative) ? '' : (__DIR__ . DS);

        $dir .= 'templates' . DS;

        if (self::I()->isAdmin()) {
            return $dir . 'admin';
        } else {
            $template = $GLOBALS['CONFIG']['Template'];

            if (file_exists(__DIR__ . DS . DS . $template)) {
                return $dir . 'clientarea' . DS . $template;
            } else {
                return $dir . 'clientarea';
            }
        }
    }

    public function getCon()
    {
        return self::I()->configuration();
    }

    // phpcs:ignore
    public function getAssetsURL()
    {
        if ($this->isAdmin()) {
            // phpcs:ignore Generic.Files.LineLength.TooLong
            return '../modules/addons/' . self::I()->configuration()->systemName . '/lib/' . self::getModuleTemplatesDir(true) . '/assets';
        } else {
            // phpcs:ignore Generic.Files.LineLength.TooLong
            return 'modules/addons/' . self::I()->configuration()->systemName . '/' . self::getModuleTemplatesDir(true) . '/assets';
        }
    }

    public static function getUrl($page = null, $action = null, $params = array())
    {
        if (self::I()->isAdmin()) {
            $url = 'addonmodules.php?module=' . self::I()->configuration()->systemName;
        } else {
            $url = 'index.php?m=' . self::I()->configuration()->systemName;
        }

        if ($page) {
            $url .= '&page=' . $page;
            if ($action) {
                $url .= '&action=' . $action;
            }

            if ($params) {
                $url .= '&' . http_build_query($params);
            }
        }

        if ($action) {
            $url .= '&action=' . $action;
        }

        return $url;
    }

    public static function genCustomPageUrl($page = null, $action = null, $params = array())
    {
        if (self::I()->isAdmin()) {
            $url = 'addonmodules.php?module=' . self::I()->configuration()->systemName . '&customPage=1';
        } else {
            $url = 'index.php?m=' . self::I()->configuration()->systemName . '&customPage=1';
        }

        if ($page) {
            $url .= '&mg-page=' . $page;
        }

        if ($action) {
            $url .= '&mg-action=' . $action;
        }

        if ($params) {
            $url .= '&' . http_build_query($params);
        }

        return $url;
    }

    public static function genJSONUrl($action)
    {
        if (self::I()->isAdmin()) {
            return 'addonmodules.php?module=' . self::I()->configuration()->systemName . '&json=1&action=' . $action;
        } else {
            return 'index.php?m=' . self::I()->configuration()->systemName . '&json=1&action=' . $action;
        }
    }

    /**
     * Retorna o caminho absoluto do módulo
     *
     * @return string https://dominio.com/diretorio/modules/addons/modulo/
     */
    public static function getAddonPath()
    {
        $path = '/modules/addons/' . self::I()->configuration()->systemName . '/';

        return self::getSystemUrl($path);
    }

    public static function getCallBackPath()
    {
        $callBackFile = '/callback.php';
        $path = '/modules/addons/' . self::I()->configuration()->systemName . $callBackFile;

        return self::getSystemUrl($path);
    }

    /**
     * Monta a URL absoluta de um caminho da instalação do WHMCS.
     *
     * @param  string $path
     * @return string
     */
    private static function getSystemUrl($path)
    {
        return rtrim($GLOBALS['CONFIG']['SystemURL'], '/') . '/' . ltrim($path, '/');
    }

    public static function config()
    {
        $config = new \NFEioServiceInvoices\Configuration();

        return array(
            'name' => $config->getName(),
            'description' => $config->getDescription(),
            'version' => $config->getVersion(),
            'author' => $config->getAuthor(),
            'fields' => $config->getAddonWHMCSConfig(),
        );
    }

    public static function activate()
    {
        try {
            self::I(true)->configuration()->activate();

            return array(
                'status' => 'success'
            );
        } catch (\Exception $ex) {
            return array(
                'status' => 'error'
            , 'description' => $ex->getMessage()
            );
        }
    }

    public static function deactivate()
    {
        try {
            self::I(true)->configuration()->deactivate();

            return array(
                'status' => 'success'
            );
        } catch (\Exception $ex) {
            return array(
                'status' => 'error'
            , 'description' => $ex->getMessage()
            );
        }
    }


    public static function upgrade($vars)
    {
        try {
            self::I(true)->configuration()->upgrade($vars);
            return array(
                'status' => 'success'
            );
        } catch (\Exception $ex) {
            return array(
                'status' => 'error'
            , 'description' => $ex->getMessage()
            );
        }
    }
}
