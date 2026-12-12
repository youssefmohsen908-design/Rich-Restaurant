<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Legacy route tests isolate business behavior; AccountSecurityFlowTest enables real step-up.
        config(['verification.required' => false]);
    }

    private mixed $lastActingUserId = null;

    /**
     * The app uses AuthenticateSession, which logs a user out when the password hash kept in the session
     * belongs to someone else. A real second person has their own browser session, so when a test switches
     * to a different user it starts from a clean session; the same user keeps theirs (cart, etc.).
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        $id = $user->getAuthIdentifier();
        if ($this->lastActingUserId !== null && $this->lastActingUserId != $id) {
            $this->flushSession();
        }
        $this->lastActingUserId = $id;

        return parent::actingAs($user, $guard);
    }
}
