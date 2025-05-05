<?php
/**
 * Created by PhpStorm.
 * User: darkfriend <hi@darkfriend.ru>
 * Date: 21.09.2023
 * Time: 17:01
 */

namespace App\Http\v1\Middleware;

use App\Services\Auth\AuthApiService;
use Closure;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;

class AuthenticateAuthApi implements AuthenticatesRequests
{
    /**
     * The container instance.
     *
     * @var \Illuminate\Contracts\Container\Container
     */
    protected $container;

    /**
     * @var AuthApiService
     */
    protected $authApiService;

    /**
     * @param Container $container
     * @param AuthApiService $authApiService
     */
    public function __construct(Container $container, AuthApiService $authApiService)
    {
        $this->container = $container;
        $this->authApiService = $authApiService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (!$this->authenticate($request)) {
            return response()->json([
                'success' => false,
                'code' => 401,
                'message' => 'Unauthorised',
            ], 401);
        }

        return $next($request);
    }

    /**
     * @param Request $request
     * @return bool
     */
    protected function authenticate(Request $request)
    {
        return \App\Facades\AuthApi::checkTokenApplication($request, $this->authApiService);
    }
}
