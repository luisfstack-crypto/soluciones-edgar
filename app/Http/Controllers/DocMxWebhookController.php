<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\DocMxOrderUpdate;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;
use UnexpectedValueException;

class DocMxWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $signature = $request->header('X-DocMX-Signature');
        $secret = env('DOCMX_WEBHOOK_SECRET');

        if (! $signature || ! $secret) {
            Log::warning('DocMX webhook is missing a signature or secret configuration.');

            return response()->json(['error' => 'Missing signature or secret'], 400);
        }

        $expectedSignature = 'sha256=' . hash_hmac('sha256', $request->getContent(), $secret);

        if (! hash_equals($expectedSignature, $signature)) {
            Log::warning('DocMX webhook signature is invalid.');

            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $update = DocMxOrderUpdate::fromPayload($request->json()->all(), webhook: true);
        $context = [
            'local_order_id' => $update->localOrderId,
            'has_docmx_order_id' => $update->docMxOrderId !== null,
            'status' => $update->status,
        ];
        Log::info('DocMX webhook payload received.', $context);

        if ($update->localOrderId === null && $update->docMxOrderId === null) {
            Log::warning('DocMX webhook has no usable order identifier.', $context);

            return response()->json(['error' => 'Missing order identifier'], 400);
        }

        $order = null;
        try {
            $order = $update->localOrderId !== null
                ? Order::findOrFail($update->localOrderId)
                : Order::where('docmx_order_id', $update->docMxOrderId)->firstOrFail();

            $update->applyTo($order);
        } catch (ModelNotFoundException | UnexpectedValueException) {
            Log::warning('DocMX webhook did not match a local order.', $context);

            return response()->json(['error' => 'Order not found'], 404);
        } catch (Throwable $exception) {
            Log::error('DocMX webhook could not update the local order.', [
                'order_id' => $order?->getKey(),
                'exception_type' => $exception::class,
            ]);

            return response()->json(['error' => 'Unable to update order'], 500);
        }

        return response()->json(['received' => true]);
    }
}
