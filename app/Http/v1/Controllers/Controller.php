<?php

namespace App\Http\v1\Controllers;

use App\Http\v1\Responses\Response;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Routing\Controller as BaseController;
use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    description: 'Api методы',
    title: 'Seller API',
)]
#[OA\Server(
    url: 'http://10.2.5.14:84',
    description: 'RC Sandbox',
)]
#[OA\Server(
    url: 'http://10.2.5.4:84',
    description: 'Maslov Sandbox',
)]
#[OA\Server(
    url: 'http://10.2.5.7:84',
    description: 'Pak Sandbox',
)]
#[OA\Tag(
    name: 'Projects',
    description: 'API методы проекта',
)]
#[OA\PathItem(
    path: '/v1',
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
