<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Services\DeskClient;
use App\Models\Desk;

class ChangeHeightController extends Controller
{
    public function __invoke($PicoAtDeskID, $userID)
    {   
        $userHeights = DB::select(
            'SELECT sitting_mm, standing_mm
            FROM users
            WHERE id = :user_id',
            ['user_id' => $userID]
        );

        if (empty($userHeights)) {
            return response()->json(['success' => false, 'error' => 'userHeights is empty']);
        }

        $desk = Desk::find($PicoAtDeskID);

        if (!$desk) {
            return response()->json(['success' => false, 'error' => 'Desk not found.']);
        }

        try {
            $deskClient = new DeskClient();
            $currHeight = $desk->current_height;
            $sittingHeight = (int) $userHeights[0]->sitting_mm;
            $standingHeight = (int) $userHeights[0]->standing_mm;

            if ($currHeight == "NULL") {
                return response()->json(['success' => false, 'error' => 'currHeight is NULL.']);
            }

            if ($sittingHeight == "NULL") {
                return response()->json(['success' => false, 'error' => 'sittingHeight is NULL.']);
            }

            if ($standingHeight == "NULL") {
                return response()->json(['success' => false, 'error' => 'standingHeight is NULL.']);
            }

            if (abs($currHeight - $sittingHeight) <= 2) {
                $desk->target_height = (int) $standingHeight;
                $deskClient->moveTo($desk, $standingHeight);

            } elseif (abs($currHeight - $standingHeight) <= 2) {
                $desk->target_height = (int) $sittingHeight;
                $deskClient->moveTo($desk, $sittingHeight);

            } else {
                $desk->target_height = (int) $sittingHeight;
                $deskClient->moveTo($desk, $sittingHeight);  // if desk is in an unexpected position, default to sitting height
            }

        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()]);
        }

        return response()->json(['success' => true, 'error' => '']);
    }
}