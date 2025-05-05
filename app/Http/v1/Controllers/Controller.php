<?php

namespace App\Http\v1\Controllers;

use App\Http\v1\Responses\Response;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    description: 'Api методы',
    title: 'Seller API',
)]
#[OA\Server(
    url: 'http://10.2.5.14:3021/v1',
    description: 'RC Sandbox',
)]
#[OA\Server(
    url: 'http://10.2.5.4:3021/v1',
    description: 'Maslov Sandbox',
)]
#[OA\Server(
    url: 'http://10.2.5.7:3021/v1',
    description: 'Pak Sandbox',
)]
#[OA\Tag(
    name: 'Projects',
    description: 'API методы проекта',
)]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: "http",
    name: "Authorization",
    in: "header",
    scheme: "bearer"
)]
class Controller extends BaseController
{
    public function welcome()
    {
        return new Response(
            new JsonResource('Hello, this is api')
        );
    }
}
