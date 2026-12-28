<?php

namespace NFEioServiceInvoices\Support;

/**
 * Avisos das telas administrativas, guardados na sessão até a próxima exibição.
 *
 * Informar uma URL de redirecionamento encerra a execução: o código depois da
 * chamada não roda.
 *
 * @since 3.4.1
 */
class FlashMessages
{
    /**
     * @var string chave da sessão, própria do módulo para não misturar avisos com os de outros addons
     */
    private $sessionKey = 'nfeio_flash_messages';

    /**
     * @var array classe CSS de cada tipo de aviso, na ordem de exibição
     */
    private $cssClasses = array(
        'error' => 'alert-danger',
        'warning' => 'alert-warning',
        'success' => 'alert-success',
        'info' => 'alert-info',
    );

    /**
     * @param  string $message HTML do aviso
     * @param  string|null $redirectUrl
     * @param  bool $sticky aviso sem o botão de fechar
     * @return void
     */
    public function error($message, $redirectUrl = null, $sticky = false)
    {
        $this->add('error', $message, $redirectUrl, $sticky);
    }

    /**
     * @param  string $message HTML do aviso
     * @param  string|null $redirectUrl
     * @param  bool $sticky aviso sem o botão de fechar
     * @return void
     */
    public function warning($message, $redirectUrl = null, $sticky = false)
    {
        $this->add('warning', $message, $redirectUrl, $sticky);
    }

    /**
     * @param  string $message HTML do aviso
     * @param  string|null $redirectUrl
     * @param  bool $sticky aviso sem o botão de fechar
     * @return void
     */
    public function success($message, $redirectUrl = null, $sticky = false)
    {
        $this->add('success', $message, $redirectUrl, $sticky);
    }

    /**
     * @param  string $message HTML do aviso
     * @param  string|null $redirectUrl
     * @param  bool $sticky aviso sem o botão de fechar
     * @return void
     */
    public function info($message, $redirectUrl = null, $sticky = false)
    {
        $this->add('info', $message, $redirectUrl, $sticky);
    }

    /**
     * @return bool
     */
    public function hasMessages()
    {
        return !empty($_SESSION[$this->sessionKey]);
    }

    /**
     * Imprime os avisos guardados e os remove da sessão.
     *
     * @return void
     */
    public function display()
    {
        foreach ($this->cssClasses as $type => $cssClass) {
            if (empty($_SESSION[$this->sessionKey][$type])) {
                continue;
            }

            foreach ($_SESSION[$this->sessionKey][$type] as $item) {
                echo $this->render($cssClass, $item['message'], $item['sticky']);
            }
        }

        unset($_SESSION[$this->sessionKey]);
    }

    /**
     * Guarda um aviso. Aviso vazio é ignorado e não redireciona.
     *
     * @param  string $type
     * @param  string $message
     * @param  string|null $redirectUrl
     * @param  bool $sticky
     * @return void
     */
    private function add($type, $message, $redirectUrl, $sticky)
    {
        if (!isset($message[0])) {
            return;
        }

        $_SESSION[$this->sessionKey][$type][] = array('message' => $message, 'sticky' => $sticky);

        if ($redirectUrl) {
            header('Location: ' . $redirectUrl);
            exit();
        }
    }

    /**
     * @param  string $cssClass
     * @param  string $message
     * @param  bool $sticky
     * @return string
     */
    private function render($cssClass, $message, $sticky)
    {
        if ($sticky) {
            return "<div class=\"alert dismissable {$cssClass} sticky\">{$message}</div>\n";
        }

        $closeButton = '<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>';

        return "<div class=\"alert dismissable {$cssClass}\">{$closeButton}{$message}</div>\n";
    }
}
