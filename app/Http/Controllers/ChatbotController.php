<?php

namespace App\Http\Controllers;

use App\Services\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    /** Satu giliran percakapan. Server tidak menyimpan riwayat; klien mengirim giliran terakhir. */
    public function message(Request $request, ChatbotService $chatbot): JsonResponse
    {
        abort_unless(config('ai.features.chatbot'), 404);

        $data = $request->validate([
            'messages' => ['required', 'array', 'min:1', 'max:'.(ChatbotService::MAX_TURNS + 4)],
            'messages.*.role' => ['required', 'in:user,assistant'],
            'messages.*.content' => ['required', 'string', 'max:400'],
        ]);

        $result = $chatbot->reply($data['messages']);
        $action = $chatbot->actionLink($result['action'], $result['purpose'], $result['host_id']);

        return response()->json([
            'reply' => $result['reply'],
            'actions' => $action ? [$action] : [],
            'source' => $result['source'],
        ]);
    }
}
