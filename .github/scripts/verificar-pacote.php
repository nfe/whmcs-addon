<?php

/**
 * Verifica se o pacote do módulo convive com as bibliotecas do WHMCS.
 *
 * O cliente instala a própria árvore do Git, com o vendor versionado. O autoload
 * do módulo tem prioridade sobre o do WHMCS: uma biblioteca que exista nos dois
 * passa a ser servida pelo módulo para o WHMCS inteiro.
 *
 * Uso: php .github/scripts/verificar-pacote.php <autoload.php das bibliotecas do WHMCS>
 *
 * @see https://github.com/nfe/whmcs-addon/issues/212
 */

$root = dirname(__DIR__, 2);
$module = $root . '/modules/addons/NFEioServiceInvoices';
$vendor = $module . '/lib/vendor';
$allowed = array('autoload.php', 'composer', 'nfe');
$errors = array();

if (!isset($argv[1]) || !is_file($argv[1])) {
    fwrite(STDERR, "Uso: php {$argv[0]} <autoload.php das bibliotecas do WHMCS>\n");
    exit(2);
}

// O vendor só pode ter as bibliotecas que o módulo usa.
foreach (array_diff(scandir($vendor), array('.', '..'), $allowed) as $entry) {
    $errors[] = "lib/vendor/{$entry} não está na lista de bibliotecas permitidas.";
}

// Esse arquivo carrega funções globais em toda requisição do WHMCS.
if (file_exists($vendor . '/composer/autoload_files.php')) {
    $errors[] = 'lib/vendor/composer/autoload_files.php não pode existir.';
}

// O vendor versionado tem de ser o do composer.lock, sem pacotes de desenvolvimento.
$lock = json_decode(file_get_contents($root . '/composer.lock'), true);
$installed = json_decode(file_get_contents($vendor . '/composer/installed.json'), true);

if (array_column($installed['packages'], 'version', 'name') != array_column($lock['packages'], 'version', 'name')) {
    $errors[] = 'lib/vendor não corresponde aos pacotes de produção do composer.lock.';
}

// Mesma ordem de uma instalação real: o WHMCS carrega o autoload dele e depois o do módulo.
require $argv[1];
define('WHMCS', true);
require $module . '/Loader.php';
new \NFEioServiceInvoices\Loader();

foreach (array('GuzzleHttp\Client', 'GuzzleHttp\Psr7\Utils', 'Psr\Http\Message\UriInterface') as $class) {
    $file = (new ReflectionClass($class))->getFileName();

    if (strpos($file, $module) === 0) {
        $errors[] = "{$class} vem do módulo, e não do WHMCS.";
    }
}

// O conflito só aparece quando a chamada termina em erro.
try {
    (new \GuzzleHttp\Client(array('timeout' => 3)))->request('GET', 'http://127.0.0.1:1/');
    $errors[] = 'A chamada de teste do Guzzle deveria falhar na conexão.';
} catch (\GuzzleHttp\Exception\ConnectException $e) {
    echo "Guzzle do WHMCS: falha de conexão tratada como esperado.\n";
} catch (\Throwable $e) {
    $errors[] = 'Guzzle do WHMCS quebrou com o módulo carregado: ' . $e->getMessage();
}

foreach ($errors as $error) {
    fwrite(STDERR, "ERRO: {$error}\n");
}

if ($errors) {
    exit(1);
}

echo "Pacote verificado.\n";
