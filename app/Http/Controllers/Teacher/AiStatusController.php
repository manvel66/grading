<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Services\AiStatusChecker;
use Illuminate\Http\Request;

class AiStatusController extends Controller
{
    public function show(Request $request, AiStatusChecker $checker)
    {
        return response()->json(
            $checker->check($request->boolean('fresh'))
        );
    }
}
