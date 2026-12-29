<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Services\Payments\PaystackService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaystackWebhookController extends Controller
{
    public function __invoke(Request $request, PaystackService $paystack): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = (string) $request->header('x-paystack-signature', '');

        $result = $paystack->handleWebhook($rawBody, $signature);

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
        ], $result['http_status']);
    }
}
