<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class StandingHeightController extends Controller
{
    public function __invoke($uid) {
        $height = DB::select(
            'select standing_mm 
            from users 
            where id = :uid', 
            ['uid' => $uid]);

        return $height;
    }
}