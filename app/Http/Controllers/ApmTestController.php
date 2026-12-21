<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ApmTestController extends Controller
{
    /**
     * List all available APM test endpoints.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'message' => 'APM Telemetry & Error Generator Endpoints',
            'endpoints' => [
                'exceptions' => [
                    '/apm/exceptions/runtime',
                    '/apm/exceptions/invalid-argument',
                    '/apm/exceptions/logic',
                    '/apm/exceptions/division-by-zero',
                    '/apm/exceptions/type-error',
                    '/apm/exceptions/pdo',
                    '/apm/exceptions/caught',
                ],
                'errors' => [
                    '/apm/errors/warning',
                    '/apm/errors/notice',
                    '/apm/errors/deprecated',
                    '/apm/errors/user-error',
                    '/apm/errors/undefined-key',
                ],
                'http_failures' => [
                    '/apm/http-failure/400',
                    '/apm/http-failure/401',
                    '/apm/http-failure/403',
                    '/apm/http-failure/404',
                    '/apm/http-failure/422',
                    '/apm/http-failure/429',
                    '/apm/http-failure/500',
                    '/apm/http-failure/502',
                    '/apm/http-failure/503',
                    '/apm/http-failure/504',
                ],
                'transactions' => [
                    '/apm/transactions/fast',
                    '/apm/transactions/medium',
                    '/apm/transactions/slow',
                    '/apm/transactions/very-slow',
                    '/apm/transactions/cpu-heavy',
                    '/apm/transactions/random',
                ],
                'database' => [
                    '/apm/database/fast',
                    '/apm/database/slow',
                    '/apm/database/very-slow',
                    '/apm/database/multiple',
                    '/apm/database/error',
                ],
                'external' => [
                    '/apm/external/fast',
                    '/apm/external/slow',
                    '/apm/external/very-slow',
                    '/apm/external/curl-fast',
                    '/apm/external/curl-slow',
                    '/apm/external/curl-very-slow',
                    '/apm/external/failure-404',
                    '/apm/external/failure-500',
                    '/apm/external/timeout',
                    '/apm/external/dns-error',
                ],
                'traces' => [
                    '/apm/trace/full',
                    '/apm/trace/slow-with-error',
                ],
            ],
        ]);
    }

    /**
     * Trigger various PHP & Laravel exceptions.
     */
    public function exception(string $type): JsonResponse
    {
        switch ($type) {
            case 'runtime':
                throw new \RuntimeException('APM Test: Simulated RuntimeException');
            case 'invalid-argument':
                throw new \InvalidArgumentException('APM Test: Simulated InvalidArgumentException');
            case 'logic':
                throw new \LogicException('APM Test: Simulated LogicException');
            case 'division-by-zero':
                $x = 1 / 0;
                return response()->json(['result' => $x]);
            case 'type-error':
                $fn = fn (int $a): int => $a;
                return response()->json(['result' => $fn('not-an-int')]);
            case 'pdo':
                DB::select('SELECT * FROM non_existent_table_for_apm_test');
                return response()->json(['status' => 'ok']);
            case 'caught':
                try {
                    throw new \RuntimeException('APM Test: Caught and reported RuntimeException');
                } catch (\Throwable $e) {
                    report($e);
                    return response()->json([
                        'status' => 'caught_and_reported',
                        'exception' => get_class($e),
                        'message' => $e->getMessage(),
                    ]);
                }
            default:
                abort(404, "Unknown exception type: {$type}");
        }
    }

    /**
     * Trigger various PHP errors (warnings, notices, deprecated, user errors).
     */
    public function error(string $type): JsonResponse
    {
        switch ($type) {
            case 'warning':
                trigger_error('APM Test: Simulated E_USER_WARNING', E_USER_WARNING);
                break;
            case 'notice':
                trigger_error('APM Test: Simulated E_USER_NOTICE', E_USER_NOTICE);
                break;
            case 'deprecated':
                trigger_error('APM Test: Simulated E_USER_DEPRECATED', E_USER_DEPRECATED);
                break;
            case 'user-error':
                trigger_error('APM Test: Simulated E_USER_ERROR', E_USER_ERROR);
                break;
            case 'undefined-key':
                $arr = ['a' => 1];
                $val = $arr['missing_key'];
                return response()->json(['val' => $val]);
            default:
                abort(404, "Unknown error type: {$type}");
        }

        return response()->json(['status' => 'triggered', 'type' => $type]);
    }

    /**
     * Return various HTTP 4xx and 5xx failure status codes.
     */
    public function httpFailure(int $code): JsonResponse
    {
        if ($code < 400 || $code > 599) {
            return response()->json(['error' => 'Provide an HTTP status code between 400 and 599'], 400);
        }

        return response()->json([
            'status' => 'http_failure',
            'code' => $code,
            'message' => "APM Test: Simulated HTTP {$code} response",
        ], $code);
    }

    /**
     * Simulate transactions with different response times and CPU profiles.
     */
    public function transaction(string $speed): JsonResponse
    {
        $start = microtime(true);

        switch ($speed) {
            case 'fast':
                usleep(10_000); // 10ms
                break;
            case 'medium':
                usleep(300_000); // 300ms
                break;
            case 'slow':
                usleep(1_500_000); // 1.5s
                break;
            case 'very-slow':
                usleep(3_500_000); // 3.5s
                break;
            case 'cpu-heavy':
                $hash = 'apm-test';
                for ($i = 0; $i < 200_000; $i++) {
                    $hash = hash('sha256', $hash . $i);
                }
                break;
            case 'random':
                $delayMs = random_int(50, 3000);
                usleep($delayMs * 1000);
                break;
            default:
                abort(404, "Unknown transaction speed: {$speed}");
        }

        $durationMs = round((microtime(true) - $start) * 1000, 2);

        return response()->json([
            'transaction' => $speed,
            'duration_ms' => $durationMs,
        ]);
    }

    /**
     * Simulate fast, slow, multiple, and failing database queries.
     */
    public function database(string $type): JsonResponse
    {
        $start = microtime(true);

        switch ($type) {
            case 'fast':
                $result = DB::select('SELECT 1 AS ok');
                break;
            case 'slow':
                $result = DB::select('SELECT SLEEP(1.5) AS slept');
                break;
            case 'very-slow':
                $result = DB::select('SELECT SLEEP(3) AS slept');
                break;
            case 'multiple':
                $result = [];
                for ($i = 1; $i <= 12; $i++) {
                    $result[] = DB::select('SELECT ? AS iteration', [$i]);
                    usleep(15_000);
                }
                break;
            case 'error':
                $result = DB::select('SELECT * FROM non_existent_table_for_apm_db_test');
                break;
            default:
                abort(404, "Unknown database test type: {$type}");
        }

        $durationMs = round((microtime(true) - $start) * 1000, 2);

        return response()->json([
            'database_test' => $type,
            'duration_ms' => $durationMs,
            'result_count' => is_array($result) ? count($result) : 1,
        ]);
    }

    /**
     * Simulate fast, slow, failing, and timing-out external HTTP requests.
     */
    public function external(string $type): JsonResponse
    {
        $start = microtime(true);

        if (str_starts_with($type, 'curl-')) {
            $url = match ($type) {
                'curl-fast' => 'https://httpbin.org/get',
                'curl-slow' => 'https://httpbin.org/delay/3',
                'curl-very-slow' => 'https://httpbin.org/delay/6',
                default => abort(404, "Unknown external curl type: {$type}"),
            };

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            curl_exec($ch);
            $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            return response()->json([
                'external_test' => $type,
                'status_code' => $statusCode,
                'error' => $curlError ?: null,
                'duration_ms' => round((microtime(true) - $start) * 1000, 2),
            ]);
        }

        switch ($type) {
            case 'fast':
                $response = Http::timeout(5)->get('https://httpbin.org/get');
                break;
            case 'slow':
                $response = Http::timeout(10)->get('https://httpbin.org/delay/3');
                break;
            case 'very-slow':
                $response = Http::timeout(15)->get('https://httpbin.org/delay/6');
                break;
            case 'failure-404':
                $response = Http::timeout(5)->get('https://httpbin.org/status/404');
                break;
            case 'failure-500':
                $response = Http::timeout(5)->get('https://httpbin.org/status/500');
                break;
            case 'timeout':
                $response = Http::timeout(1)->get('https://httpbin.org/delay/3');
                break;
            case 'dns-error':
                $response = Http::timeout(3)->get('https://non-existent-domain-atatus-test.invalid');
                break;
            default:
                abort(404, "Unknown external request type: {$type}");
        }

        $durationMs = round((microtime(true) - $start) * 1000, 2);

        return response()->json([
            'external_test' => $type,
            'status_code' => $response->status(),
            'duration_ms' => $durationMs,
        ]);
    }

    /**
     * Combined transaction: DB calls + External requests + PHP processing.
     */
    public function fullTrace(): JsonResponse
    {
        $start = microtime(true);

        DB::select('SELECT 1 AS ok');
        DB::select('SELECT SLEEP(0.5) AS db_delay');

        $extFast = Http::timeout(5)->get('https://httpbin.org/get');
        $extSlow = Http::timeout(10)->get('https://httpbin.org/delay/1');

        usleep(100_000);

        return response()->json([
            'trace' => 'full',
            'external_statuses' => [$extFast->status(), $extSlow->status()],
            'duration_ms' => round((microtime(true) - $start) * 1000, 2),
        ]);
    }

    /**
     * Slow transaction that also triggers an unhandled exception.
     */
    public function slowWithError(): JsonResponse
    {
        DB::select('SELECT SLEEP(0.8) AS db_delay');
        Http::timeout(5)->get('https://httpbin.org/delay/1');

        throw new \RuntimeException('APM Test: Slow transaction failed with RuntimeException');
    }
}
