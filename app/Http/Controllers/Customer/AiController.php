<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\AiSmsGenerator;
use Illuminate\Http\Request;

class AiController extends Controller
{
    public function generate(Request $request, AiSmsGenerator $ai)
    {
        $data = $request->validate(['prompt' => ['required', 'string', 'max:500']]);
        $result = $ai->generate($data['prompt']);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }
}
