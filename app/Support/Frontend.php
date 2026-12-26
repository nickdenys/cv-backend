<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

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

        defer(fn () => Http::timeout(10)->post($url)->throw(), 'deploy-frontend');
    }
}
