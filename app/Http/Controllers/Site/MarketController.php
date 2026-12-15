<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\Market;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MarketController extends Controller
{
    public function update(Request $request, Market $market): RedirectResponse
    {
        $market->set($request->validate(['country' => ['required', Rule::in(Market::COUNTRIES)]])['country']);

        return back();
    }
}
