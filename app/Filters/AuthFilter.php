<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\MerchantModel;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $apiKey = $request->getHeaderLine('X-API-KEY');

        if (empty($apiKey)) {
            return response()->setJSON(['message' => 'Missing X-API-KEY header'])->setStatusCode(401);
        }

        $merchantModel = new MerchantModel();
        $merchant = $merchantModel->where('api_key', $apiKey)->first();

        if (!$merchant) {
            return response()->setJSON(['message' => 'Invalid API Key'])->setStatusCode(401);
        }

        // Store merchant in request or a custom property so controllers can access it
        // Or we can just let controllers fetch by API key if needed
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing
    }
}
