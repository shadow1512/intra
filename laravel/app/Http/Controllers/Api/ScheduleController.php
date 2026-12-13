<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\ScheduleRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $v = Validator::make($request->all(), array(
            'user_id' => 'required|integer|exists:users,id',
            'from'    => 'required|date_format:Y-m-d',
            'to'      => 'required|date_format:Y-m-d|after_or_equal:from',
        ));

        if ($v->fails()) {
            return response()->json(array('error' => $v->errors()), 422);
        }

        $from = Carbon::createFromFormat('Y-m-d', $request->input('from'))->startOfDay();
        $to   = Carbon::createFromFormat('Y-m-d', $request->input('to'))->startOfDay();

        $map = ScheduleRepository::mapForUser((int) $request->input('user_id'), $from, $to);

        return response()->json($map)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }
}