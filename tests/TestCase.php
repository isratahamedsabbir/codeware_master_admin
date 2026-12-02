<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    /**
     * The REST API lives on its own host (config('app.api_host')), so a bare
     * `/api/...` path is sent there — otherwise every API test would hit the
     * default host and 404. Full URLs are left alone.
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        if (is_string($uri) && preg_match('#^/?api(/|$)#', $uri)) {
            $uri = 'http://'.config('app.api_host').'/'.ltrim($uri, '/');
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }
}
