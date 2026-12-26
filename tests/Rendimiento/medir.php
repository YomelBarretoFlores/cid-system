<?php

declare(strict_types=1);

// Times the main screens against ciln_rendimiento, each pass on a fresh application like a PHP-FPM request. See docs/rendimiento.md; run it through tests/Rendimiento/medir.sh.

use App\Shared\Auth\Http\Middleware\ProtegerSesionDelPanel;
use App\Shared\Auth\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

require __DIR__.'/../../vendor/autoload.php';

define('PASADAS', (int) (getenv('PASADAS') ?: 3));

$opciones = getopt('', ['solo:', 'json:', 'explicar', 'caso:']);
$consultas = [];

/** @return array{ms: float, sql: float, consultas: list<array{sql: string, bindings: array<mixed>, ms: float}>, mb: float, estado: int, cuerpo: string} */
$pedir = function (?string $correo, string $metodo, string $ruta, ?array $cuerpo = null) use (&$consultas): array {
    gc_collect_cycles();
    $app = require __DIR__.'/../../bootstrap/app.php';
    $kernel = $app->make(Kernel::class);
    $app->instance('request', Request::create($ruta, $metodo));
    $kernel->bootstrap();

    if (DB::connection()->getDatabaseName() !== 'ciln_rendimiento') {
        fwrite(STDERR, "Solo se mide sobre ciln_rendimiento.\n");
        exit(1);
    }

    DB::connection()->getPdo();
    $galletas = [];

    if ($correo !== null) {
        $usuario = User::query()->where('email', $correo)->firstOrFail();
        Auth::guard('web')->setUser($usuario);
        // The panel only accepts sessions opened by its own sign-in, so the simulated session carries that mark.
        $sesion = $app->make('session')->driver();
        $sesion->start();
        $sesion->put(ProtegerSesionDelPanel::ULTIMA_ACTIVIDAD, ProtegerSesionDelPanel::marca($usuario->id));
        $sesion->save();
        $nombre = $sesion->getName();
        $galletas = [$nombre => $app->make('encrypter')->encrypt(CookieValuePrefix::create($nombre, $app->make('encrypter')->getKey()).$sesion->getId(), false)];
    }

    $consultas = [];
    DB::listen(function (QueryExecuted $consulta) use (&$consultas): void {
        $consultas[] = ['sql' => $consulta->sql, 'bindings' => $consulta->connection->prepareBindings($consulta->bindings), 'ms' => $consulta->time];
    });
    $servidor = ['HTTP_ACCEPT' => 'text/html', 'HTTP_SEC_FETCH_SITE' => 'same-origin', 'REMOTE_ADDR' => '127.0.0.1'];
    $peticion = $cuerpo === null
        ? Request::create($ruta, $metodo, cookies: $galletas, server: $servidor)
        : Request::create($ruta, $metodo, cookies: $galletas, server: [...$servidor, 'CONTENT_TYPE' => 'application/json', 'HTTP_X_LIVEWIRE' => '1', 'HTTP_ACCEPT' => 'application/json'], content: json_encode($cuerpo, JSON_THROW_ON_ERROR));
    memory_reset_peak_usage();
    $base = memory_get_usage();
    $inicio = hrtime(true);
    $respuesta = $kernel->handle($peticion);
    ob_start();
    $respuesta->sendContent();
    $contenido = (string) ob_get_clean();
    $ms = (hrtime(true) - $inicio) / 1e6;
    $mb = (memory_get_peak_usage() - $base) / 1048576;
    $kernel->terminate($peticion, $respuesta);
    DB::disconnect();
    $app->flush();

    return ['ms' => $ms, 'sql' => array_sum(array_column($consultas, 'ms')), 'consultas' => $consultas, 'mb' => $mb, 'estado' => $respuesta instanceof Response ? $respuesta->getStatusCode() : 0, 'cuerpo' => $contenido];
};

// The Livewire component that owns a given public property, as the browser would send it back.
$foto = function (string $html, string $propiedad): string {
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $fotos);
    foreach ($fotos[1] as $codificada) {
        $json = html_entity_decode($codificada, ENT_QUOTES);
        if (array_key_exists($propiedad, json_decode($json, true, 512, JSON_THROW_ON_ERROR)['data'])) {
            return $json;
        }
    }
    throw new RuntimeException("No hay un componente con «{$propiedad}».");
};

$casos = require __DIR__.'/casos.php';
$resultados = [];

// One process per case: applications rebuilt in the same process pile up memory and would blur the figures.
if (! isset($opciones['caso'])) {
    [$medidos, $fallidos] = [0, 0];
    foreach (array_keys($casos) as $indice) {
        if (isset($opciones['solo']) && ! str_contains(mb_strtolower($casos[$indice]['nombre']), mb_strtolower((string) $opciones['solo']))) {
            continue;
        }
        $medidos++;
        $parcial = (string) tempnam(sys_get_temp_dir(), 'medir');
        $directivas = [];
        foreach (['memory_limit', 'opcache.enable_cli', 'opcache.max_accelerated_files', 'opcache.memory_consumption'] as $directiva) {
            $directivas[] = '-d';
            $directivas[] = $directiva.'='.ini_get($directiva);
        }
        $proceso = proc_open([PHP_BINARY, ...$directivas, __FILE__, "--caso={$indice}", "--json={$parcial}", ...(isset($opciones['explicar']) ? ['--explicar'] : [])], [1 => STDOUT, 2 => STDERR], $tubos);
        if ($proceso !== false && proc_close($proceso) !== 0) {
            fwrite(STDERR, "FALLA {$casos[$indice]['nombre']}\n");
            $fallidos++;
        }
        array_push($resultados, ...(array) json_decode((string) file_get_contents($parcial), true));
        unlink($parcial);
    }
    if (isset($opciones['json'])) {
        file_put_contents((string) $opciones['json'], json_encode($resultados, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    fwrite(STDERR, "{$medidos} casos, {$fallidos} con falla.\n");
    exit($medidos === 0 || $fallidos > 0 ? 1 : 0);
}
$casos = [$casos[(int) $opciones['caso']]];

foreach ($casos as $caso) {
    $caso += ['rol' => null, 'propiedad' => null, 'cambios' => [], 'llamadas' => [], 'meta' => 500];
    try {
        $cuerpo = null;
        [$metodo, $ruta] = ['GET', $caso['ruta']];
        if ($caso['propiedad'] !== null) {
            $pagina = $pedir($caso['rol'], 'GET', $caso['ruta']);
            preg_match('/data-update-uri="([^"]+)"/', $pagina['cuerpo'], $uri);
            $cuerpo = ['components' => [[
                'snapshot' => $foto($pagina['cuerpo'], $caso['propiedad']), 'updates' => (object) $caso['cambios'],
                'calls' => array_map(fn (array $llamada): array => ['method' => $llamada[0], 'params' => $llamada[1] ?? [], 'metadata' => (object) []], $caso['llamadas']),
            ]]];
            [$metodo, $ruta] = ['POST', $uri[1] ?? throw new RuntimeException("Sin Livewire ({$pagina['estado']}).")];
        }
        $pedir($caso['rol'], $metodo, $ruta, $cuerpo);
        $pasadas = array_map(fn (): array => $pedir($caso['rol'], $metodo, $ruta, $cuerpo), range(1, PASADAS));
        // An error page is fast; it must never count as a screen that meets its target.
        foreach ($pasadas as $pasada) {
            throw_if($pasada['estado'] !== 200, RuntimeException::class, "respondió {$pasada['estado']}");
        }
    } catch (Throwable $error) {
        fwrite(STDERR, "FALLA {$caso['nombre']}: {$error->getMessage()}\n");

        exit(1);
    }

    usort($pasadas, fn (array $a, array $b): int => $a['ms'] <=> $b['ms']);
    $mediana = $pasadas[intdiv(PASADAS, 2)];
    $repetidas = array_count_values(array_column($mediana['consultas'], 'sql'));
    arsort($repetidas);
    $lentas = $mediana['consultas'];
    usort($lentas, fn (array $a, array $b): int => $b['ms'] <=> $a['ms']);
    $resultados[] = $fila = [
        'nombre' => $caso['nombre'], 'meta' => $caso['meta'], 'estado' => $mediana['estado'], 'ms' => round($mediana['ms']), 'peor' => round($pasadas[PASADAS - 1]['ms']),
        'sql' => round($mediana['sql']), 'consultas' => count($mediana['consultas']), 'repetida' => (int) (reset($repetidas) ?: 0), 'mb' => round($mediana['mb'], 1), 'kb' => round(strlen($mediana['cuerpo']) / 1024),
        'lentas' => array_map(fn (array $consulta): array => ['ms' => round($consulta['ms'], 1), 'sql' => $consulta['sql'], 'bindings' => $consulta['bindings']], array_slice($lentas, 0, 3)),
        'mas_repetida' => (string) (array_key_first($repetidas) ?? ''),
    ];
    fprintf(STDERR, "%-52s %3d %6d ms (peor %6d) sql %6d ms %4d consultas (x%d) %6.1f MB %5d KB%s\n", mb_str_pad($fila['nombre'], 52), $fila['estado'], $fila['ms'], $fila['peor'], $fila['sql'], $fila['consultas'], $fila['repetida'], $fila['mb'], $fila['kb'], $fila['ms'] > $caso['meta'] ? '  << supera' : '');
}

if (isset($opciones['explicar'])) {
    $app = require __DIR__.'/../../bootstrap/app.php';
    $app->instance('request', Request::create('/'));
    $app->make(Kernel::class)->bootstrap();
    foreach ($resultados as $fila) {
        foreach ($fila['lentas'] as $lenta) {
            if ($lenta['ms'] >= 40 && str_starts_with(ltrim($lenta['sql'], '( '), 'select')) {
                echo "\n### {$fila['nombre']} · {$lenta['ms']} ms\n{$lenta['sql']}\n";
                foreach (DB::select('explain (analyze, buffers) '.$lenta['sql'], $lenta['bindings']) as $linea) {
                    echo '    '.((array) $linea)['QUERY PLAN']."\n";
                }
            }
        }
    }
}

if (isset($opciones['json'])) {
    file_put_contents((string) $opciones['json'], json_encode($resultados, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}
