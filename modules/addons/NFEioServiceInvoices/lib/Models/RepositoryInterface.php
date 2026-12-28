<?php

namespace NFEioServiceInvoices\Models;

/**
 * Contrato comum dos repositórios do módulo.
 *
 * @since 3.4.1
 */
interface RepositoryInterface
{
    /**
     * @return string nome da tabela
     */
    public function tableName();

    /**
     * @return array colunas da tabela
     */
    public function fieldDeclaration();
}
