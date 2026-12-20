<?php

/*
| Shared helpers for the simulator: settings and a tiny cURL client for the Vendigo machine API.
| No framework on purpose: this app stands in for the firmware of a real machine.
*/

function sim_config(string $key, string $default): string
{
    static $env = null;

    if ($env === null) {
        $env = [];
        $file = __DIR__.'/../.env';
        foreach (is_file($file) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $line) {
            if ($line[0] !== '#' && str_contains($line, '=')) {
                [$k, $v] = explode('=', $line, 2);
                $env[trim($k)] = trim(explode(' #', $v)[0], " \t\"'");
            }
        }
    }

    return $env[$key] ?? (getenv($key) ?: $default);
}

/** @return array{status:int, body:array} */
function vendigo_api(string $method, string $path, array $data = [], bool $auth = true): array
{
    $ch = curl_init(rtrim(sim_config('VENDIGO_URL', 'http://localhost:8000'), '/').$path);
    $headers = ['Accept: application/json'];
    if ($auth) {
        $headers[] = 'X-Simulator-Key: '.sim_config('SIMULATOR_KEY', 'demo-simulator-key');
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers,
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    }

    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        return ['status' => 503, 'body' => ['error' => ['code' => 'vendigo_unreachable', 'message' => 'Cannot reach Vendigo at '.sim_config('VENDIGO_URL', 'http://localhost:8000').". {$error}"]]];
    }

    return ['status' => $status, 'body' => json_decode($raw, true) ?? ['error' => ['code' => 'bad_response', 'message' => 'Vendigo sent an unreadable answer.']]];
}

function sim_json(int $status, array $body): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($body);
    exit;
}
