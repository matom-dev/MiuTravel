<?php

namespace App\Http\Controllers\Page;

use App\Http\Controllers\Controller;
use App\Models\AgencyLoyaltyReward;

class CustomerRewardController extends Controller
{
    public function index()
    {
        $user = auth('users')->user();
        $rewards = AgencyLoyaltyReward::where('user_id', $user->id)->with('agency')->latest('id')->paginate(15);

        return response()->view('page.auth.discounts', compact('user', 'rewards'))->header('Cache-Control', 'private, no-store');
    }
}
