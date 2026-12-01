<?php

namespace App\Http\Controllers;

use App\Enums\Bank;
use App\Jobs\ProcessWebhook;
use App\Models\User;
use App\Webhooks\WebhookSignature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class StoreWebhookController extends Controller
{
    public function __invoke(Request $request, Bank $bank, User $user): JsonResponse
    {
        $body = $request->getContent();

        $signed = WebhookSignature::verify(
            $body,
            (string) $request->header('X-Signature'),
            (string) config("services.webhooks.secrets.{$bank->value}"),
        );

        if (! $signed) {
            return $this->error(401, 'Invalid signature.');
        }

        if (trim($body) === '') {
            return $this->error(422, 'The webhook body is empty.');
        }

        $webhookCall = $user->webhookCalls()->create([
            'bank' => $bank,
            'raw_body' => $body,
        ]);

        if (! Cache::has('webhooks:paused')) {
            ProcessWebhook::dispatch($webhookCall->id);
        }

        return $this->success(202, 'Webhook received.');
    }
}
