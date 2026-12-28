<?php

namespace NFEioServiceInvoices\Support;

/**
 * Renderiza os templates do módulo em uma instância própria do Smarty.
 *
 * O WHMCS não entrega o Smarty dele às páginas administrativas de um addon.
 *
 * @since 3.4.1
 */
class SmartyTemplate
{
    /**
     * @var \Smarty
     */
    private $smarty;

    /**
     * @param string $templateDir diretório dos arquivos .tpl
     */
    public function __construct($templateDir)
    {
        $this->smarty = new \Smarty();
        $this->smarty->caching = false;
        $this->smarty->compile_check = true;
        $this->smarty->debugging = false;
        $this->smarty->setTemplateDir($templateDir);
        $this->smarty->setCompileDir($GLOBALS['templates_compiledir']);
    }

    /**
     * Retorna o HTML de um template.
     *
     * @param  string $file nome do arquivo, sem a extensão .tpl
     * @param  array $vars variáveis do template
     * @return string
     */
    public function fetch($file, $vars = array())
    {
        $this->smarty->assign($vars);

        return $this->smarty->fetch("{$file}.tpl");
    }

    /**
     * Imprime o HTML de um template.
     *
     * @param  string $file nome do arquivo, sem a extensão .tpl
     * @param  array $vars variáveis do template
     * @return void
     */
    public function display($file, $vars = array())
    {
        $this->smarty->assign($vars);

        $this->smarty->display("{$file}.tpl");
    }
}
