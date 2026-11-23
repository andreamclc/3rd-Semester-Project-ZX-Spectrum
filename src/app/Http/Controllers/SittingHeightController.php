<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class SittingHeightController extends Controller
{
    public function __invoke($uid) {
        $height = DB::select(
            'select sitting_mm 
            from users 
            where id = :uid', 
            ['uid' => $uid]);

        return $height;
    }
}