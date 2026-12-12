<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GiftAssistantService;
use Illuminate\Http\Request;

class AssistantController extends Controller
{
    // POST /api/assistant {message: "a coffee gift for 30 JOD"}
    public function suggest(Request $request, GiftAssistantService $assistant)
    {
        $data = $request->validate(['message' => 'required|string|min:2|max:400']);

        return response()->json($assistant->suggest($data['message']));
    }
}
