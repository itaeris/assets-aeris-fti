<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function actingAsAdmin(): \App\Models\User
    {
        $user = \App\Models\User::factory()->create();
        $token = 'test-admin-token';
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();
        $this->withToken($token);

        return $user;
    }
}
