<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/** Customer sign-in by email link and the e-book library are built in the accounts phase. */
class AccountController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('site/account');
    }
}
