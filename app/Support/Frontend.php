<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class Frontend
{
    /**
     * The frontend reads its content while it builds, so changed content
     * only shows after a deployment. Several changes in one request, such as
     * a bulk delete, start one deployment.
     */
    public static function deployAfterResponse(): void
    {
        $url = config('services.frontend.deploy_hook_url');

        if (blank($url)) {
            return;
        }

        // The change is already saved, so deploy even when the browser
        // disconnects or the rest of the request fails.
        ignore_user_abort(true);

        defer(fn () => self::deploy($url), 'deploy-frontend', always: true);
    }

    private static function deploy(string $url): void
    {
        try {
            $response = Http::withoutRedirecting()->timeout(10)->post($url);
            $failure = $response->successful() ? null : "status {$response->status()}";
        } catch (Throwable $e) {
            // The message can contain the URL, which is a secret.
            $failure = $e::class;
        }

        if ($failure) {
            Log::error("Frontend deploy hook failed: {$failure}");
        }
    }
}
