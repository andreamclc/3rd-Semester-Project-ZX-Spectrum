<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class ScheduleController extends Controller
{
    public function __invoke() {
        $bookedUsers = DB::select(
            'select user_id 
            from bookings 
            where starts_at <= :time_now 
            and ends_at > :time_now', 
            ['time_now' => date('Y-m-d H:i:s')]);

        return $bookedUsers;
    }
}