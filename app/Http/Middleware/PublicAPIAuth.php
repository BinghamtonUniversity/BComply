<?php

namespace App\Http\Middleware;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Closure;

class PublicAPIAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $logged_in = false;

        //12/24/2026, AKT --  IP Checks
        $ipisok=false;
        foreach(config('app.allowed_ips', []) as $ip) {
            if (str_starts_with(request()->ip(), $ip)) {
                $ipisok = true;
                break;
            }
        }
        if(!$ipisok){
            return response()->make('Access denied.', 403);
        }
        //12/24/2026, AKT --  IP Checks DONE

        if ($request->header('PHP_AUTH_USER', null) && $request->header('PHP_AUTH_PW', null)) {
            $username = $request->header('PHP_AUTH_USER');
            $password = $request->header('PHP_AUTH_PW');

            if ($username == config('auth.api.user') && $password == config('auth.api.password')) {
                $logged_in = true;
            }
        }
    
        if ($logged_in === false) {
            $headers = ['WWW-Authenticate' => 'Basic'];
            
            // Invalid Credentials
            $this->logRequest($request, true, false, 401, $$username ?? null);

            return response()->make('Invalid credentials.', 401, $headers);
        } else {
            try {
                $response = $next($request);
            } catch (\Throwable $e) {
                $this->logRequest($request, true, false, 500, $username ?? null);
                throw $e;
            }

            $status = method_exists($response, 'getStatusCode') ? $response->getStatusCode() : 200;
            $successful = $status >= 200 && $status < 400;
            $this->logRequest($request, true, $successful, $status, $username ?? null);

            return $response;
        }    
    }

    protected function logRequest($request, bool $validCredentials, bool $successful, int $status, ?string $username): void
    {
        Log::channel('api')->info('API request', [
            'timestamp' => now()->toIso8601String(),
            'ip' => $request->ip(),
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'valid_credentials' => $validCredentials,
            'successful' => $successful,
            'status' => $status,
            'username' => $username,
        ]);
    }
}
