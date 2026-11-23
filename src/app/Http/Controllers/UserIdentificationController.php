<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class UserIdentificationController extends Controller
{
    public function __invoke($rfid) {
        $thisUser = DB::select(
            'select user_id 
            from cards 
            where uid = :rfid', 
            ['rfid' => $rfid]);

        return $thisUser;
    }
}