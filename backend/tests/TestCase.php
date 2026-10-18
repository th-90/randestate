<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Seed an empty Accept-Language for every test request.
     *
     * Symfony's Request::create() fabricates `Accept-Language: en-us,en;q=0.5`
     * when no value is supplied, so a test that deliberately sends no header
     * would otherwise reach the app as an English client. An explicit header
     * passed via withHeaders()/json() overrides this (call() merges it last).
     *
     * @var array<string, string>
     */
    protected $serverVariables = ['HTTP_ACCEPT_LANGUAGE' => ''];
}
