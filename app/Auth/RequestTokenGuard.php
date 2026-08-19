<?php

namespace App\Auth;

use Illuminate\Auth\RequestGuard;
use Illuminate\Http\Request;

class RequestTokenGuard extends RequestGuard
{
    /**
     * Replace the request and clear the user resolved for the previous one.
     *
     * Laravel feature tests and long-running application servers can reuse a
     * guard instance. RequestGuard updates its request but otherwise retains
     * the cached user, which would make authorization depend on the prior
     * request's bearer token.
     */
    public function setRequest(Request $request)
    {
        $this->forgetUser();

        return parent::setRequest($request);
    }
}
