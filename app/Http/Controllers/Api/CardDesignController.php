<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CardDesignerService;
use Illuminate\Http\Request;

class CardDesignController extends Controller
{
    // POST /api/cards/ai-design {description, message?}
    public function generate(Request $request, CardDesignerService $designer)
    {
        $data = $request->validate([
            'description' => 'required|string|min:3|max:500',
            'message' => 'nullable|string|max:400',
        ]);

        return response()->json([
            'design' => $designer->design($data['description'], $data['message'] ?? null),
            'price' => (float) config('salla.ai_card_price'),
        ]);
    }
}
