<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function actingAsAdmin(): \App\Models\User
    {
        $user = \App\Models\User::factory()->create();
        $this->withToken($user->issueApiToken());

        return $user;
    }
}
