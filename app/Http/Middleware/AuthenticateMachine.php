<?php

namespace App\Http\Middleware;

use App\Models\Machine;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates the machine API (SKELETON section 14).
 *   X-Machine-Token: <token>        a real machine; compared with machines.api_token_hash
 *   X-Simulator-Key: <SIMULATOR_KEY> the demo simulator; refused when APP_ENV is production
 * `machine.auth:token` allows only a real token (used by endpoints a simulator must not call).
 * The resolved machine is stored on the request as `machine` and the way in as `machine_auth`.
 */
class AuthenticateMachine
{
    public function handle(Request $request, Closure $next, string $mode = 'any'): Response
    {
        $machine = Machine::withoutTenancy()->where('code', $request->route('code'))->first();

        if (! $machine) {
            return $this->fail('machine_not_found', 'No machine with that code.', 404);
        }

        if ($token = $request->header('X-Machine-Token')) {
            if (! $machine->api_token_hash || ! hash_equals($machine->api_token_hash, hash('sha256', $token))) {
                return $this->fail('invalid_token', 'The machine token is not valid.', 401);
            }
            $request->attributes->set('machine_auth', 'token');
        } elseif ($mode === 'any' && ($key = $request->header('X-Simulator-Key')) && ! app()->isProduction()) {
            if (! hash_equals((string) config('vendigo.simulator.key'), $key)) {
                return $this->fail('invalid_key', 'The simulator key is not valid.', 401);
            }
            $request->attributes->set('machine_auth', 'simulator');
        } else {
            return $this->fail('unauthenticated', 'Send an X-Machine-Token header.', 401);
        }

        $request->attributes->set('machine', $machine);

        return $next($request);
    }

    private function fail(string $code, string $message, int $status): Response
    {
        return response()->json(['error' => ['code' => $code, 'message' => $message]], $status);
    }
}
