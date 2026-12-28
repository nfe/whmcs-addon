<?php

namespace NFEioServiceInvoices\Support;

use WHMCS\Database\Capsule;

/**
 * Lê e grava as configurações do módulo na tabela tbladdonmodules.
 *
 * Os registros são carregados uma única vez, no construtor. Depois disso, a
 * instância só enxerga as mudanças que ela mesma fizer.
 *
 * @since 3.4.1
 */
class ModuleStorage
{
    /**
     * @var string
     */
    private $tableName = 'tbladdonmodules';

    /**
     * @var string valor da coluna module
     */
    private $module;

    /**
     * @var array valores da coluna value, indexados pela coluna setting
     */
    private $data = array();

    /**
     * @param string $module valor da coluna module
     */
    public function __construct($module)
    {
        $this->module = $module;

        $rows = Capsule::table($this->tableName)
            ->where('module', $module)
            ->select('setting', 'value')
            ->get();

        foreach ($rows as $row) {
            $this->data[$row->setting] = $row->value;
        }
    }

    /**
     * Retorna o valor de uma configuração, ou todas elas quando a chave não é informada.
     *
     * @param  string|null $key
     * @param  mixed $default valor retornado quando a chave não existe
     * @return mixed
     */
    public function get($key = null, $default = null)
    {
        if ($key === null) {
            return $this->data;
        }

        return $this->has($key) ? $this->data[$key] : $default;
    }

    /**
     * Grava uma configuração. Valor nulo é ignorado, pois a coluna value não aceita nulo.
     *
     * @param  string $key
     * @param  mixed $value
     * @return $this
     */
    public function set($key, $value)
    {
        if ($value === null) {
            return $this;
        }

        Capsule::table($this->tableName)->updateOrInsert(
            array('module' => $this->module, 'setting' => $key),
            array('value' => $value)
        );

        $this->data[$key] = $value;

        return $this;
    }

    /**
     * @param  string $key
     * @return bool
     */
    public function has($key)
    {
        return array_key_exists($key, $this->data);
    }

    /**
     * Exclui uma configuração.
     *
     * @param  string $key
     * @return $this
     */
    public function remove($key)
    {
        Capsule::table($this->tableName)
            ->where('module', $this->module)
            ->where('setting', $key)
            ->delete();

        unset($this->data[$key]);

        return $this;
    }
}
