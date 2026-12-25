<?php

namespace App\Http\Controllers;

use App\Services\AiChatService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AIChatController extends Controller
{
    protected $aiChatService;

    public function __construct(AiChatService $aiChatService)
    {
        $this->aiChatService = $aiChatService;
    }

    public function chat(Request $request)
    {
        if (!auth('guest')->check() && !auth('web')->check()) {
            $ip = request()->ip();
            $cacheKey = 'ai_chat_limit_' . $ip;
            $attempts = cache()->get($cacheKey, 0);
            $limit = 5;
            if ($attempts >= $limit) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn đã hết lượt hỏi miễn phí (' . $limit . ' lượt/ngày). Vui lòng đăng nhập để tiếp tục sử dụng Trợ lý ảo AI không giới hạn.',
                    'limit_reached' => true,
                ], 403);
            }
            cache()->put($cacheKey, $attempts + 1, now()->endOfDay());
        }

        $payload = [
            'language' => $request->input('language', 'auto') ?: 'auto',
            'message' => (string) $request->input('message', ''),
            'session_id' => (string) $request->input('session_id', ''),
            'stream' => $request->boolean('stream', false),
        ];

        if ($request->filled('page') && in_array($request->input('page'), ['home', 'project', 'vrtour'], true)) {
            $payload['page'] = $request->input('page');
        }
        if ($request->filled('project_id') && (int) $request->input('project_id') >= 1) {
            $payload['project_id'] = (int) $request->input('project_id');
        }
        if ($request->has('scene') && $request->input('scene') !== null && $request->input('scene') !== '' && (int) $request->input('scene') >= 0) {
            $payload['scene'] = (int) $request->input('scene');
        }
        if ($request->filled('link_style') && in_array($request->input('link_style'), ['text', 'buttons'], true)) {
            $payload['link_style'] = $request->input('link_style');
        }
        if ($request->filled('model')) {
            $payload['model_name'] = $request->input('model');
        }

        if ($payload['stream']) {
            return new StreamedResponse(function () use ($payload) {
                if (function_exists('set_time_limit')) {
                    @set_time_limit(180);
                }
                @ini_set('zlib.output_compression', '0');
                @ini_set('output_buffering', '0');
                @ini_set('implicit_flush', '1');
                if (function_exists('apache_setenv')) {
                    @apache_setenv('no-gzip', '1');
                }
                while (ob_get_level() > 0) {
                    @ob_end_clean();
                }
                ob_implicit_flush(true);

                $result = $this->aiChatService->streamChat($payload, function (string $chunk) {
                    echo $chunk;
                    flush();
                });

                if (!$result['ok']) {
                    $errPayload = null;
                    if (!empty($result['error_body'])) {
                        $decoded = json_decode($result['error_body'], true);
                        if (is_array($decoded)) {
                            $errPayload = $decoded;
                        }
                    }

                    $errMsg = $errPayload['message']
                        ?? $errPayload['detail']
                        ?? __('app.chatbot_error_connection');
                    $recoverable = ($result['status'] === 503 || $result['status'] === 429)
                        || (($errPayload['error_code'] ?? '') === 'ERR_SERVICE_001');

                    Log::warning('AI chat SSE stream failed.', [
                        'status' => $result['status'],
                        'curl_error' => $result['error'],
                        'session_id' => $payload['session_id'] ?? null,
                    ]);

                    echo 'data: ' . json_encode([
                        'type' => 'error',
                        'content' => null,
                        'metadata' => [
                            'error_code' => $errPayload['error_code'] ?? ('HTTP_' . ($result['status'] ?: 502)),
                            'message' => $errMsg,
                            'trace_id' => $errPayload['trace_id'] ?? null,
                            'recoverable' => $recoverable,
                        ],
                    ], JSON_UNESCAPED_UNICODE) . "\n\n";
                    flush();
                }
            }, 200, [
                'Content-Type' => 'text/event-stream; charset=utf-8',
                'Cache-Control' => 'no-cache, no-store, no-transform, must-revalidate',
                'Connection' => 'keep-alive',
                'X-Accel-Buffering' => 'no',
                'Content-Encoding' => 'none',
            ]);
        }

        try {
            $response = $this->aiChatService->chat($payload);
        } catch (ConnectionException $e) {
            return $this->aiConnectionErrorResponse($e, '/chat', [
                'session_id' => $payload['session_id'] ?? null,
                'message_length' => mb_strlen($payload['message']),
            ]);
        } catch (Throwable $e) {
            return $this->aiUnexpectedErrorResponse($e, '/chat');
        }

        return response()->json($response->json() ?? [], $response->status());
    }

    public function pageScenario(Request $request)
    {
        $page = $request->query('page', 'home');
        if (!in_array($page, ['home', 'project', 'vrtour'], true)) {
            $page = 'home';
        }
        $projectId = $request->filled('project_id') ? (int) $request->query('project_id') : null;
        $language = $request->query('language', app()->getLocale() === 'en' ? 'en' : 'vi');
        $language = $language === 'en' ? 'en' : 'vi';

        try {
            $response = $this->aiChatService->getPageScenario($page, $projectId, $language);
        } catch (ConnectionException $e) {
            return $this->aiConnectionErrorResponse($e, '/chat/page-scenario', ['page' => $page, 'project_id' => $projectId]);
        } catch (Throwable $e) {
            return $this->aiUnexpectedErrorResponse($e, '/chat/page-scenario');
        }

        return response()->json($response->json() ?? [], $response->status());
    }

    public function projectAskAi(Request $request, int $projectId)
    {
        $language = $request->query('language', app()->getLocale() === 'en' ? 'en' : 'vi');
        $language = $language === 'en' ? 'en' : 'vi';

        try {
            $response = $this->aiChatService->getProjectAskAi($projectId, $language);
        } catch (ConnectionException $e) {
            return $this->aiConnectionErrorResponse($e, '/chat/projects/ask-ai', ['project_id' => $projectId]);
        } catch (Throwable $e) {
            return $this->aiUnexpectedErrorResponse($e, '/chat/projects/ask-ai');
        }

        return response()->json($response->json() ?? [], $response->status());
    }

    public function projectScenes(Request $request, int $projectId)
    {
        $language = $request->query('language', app()->getLocale() === 'en' ? 'en' : 'vi');
        $language = $language === 'en' ? 'en' : 'vi';

        try {
            $response = $this->aiChatService->getProjectScenes($projectId, $language);
        } catch (ConnectionException $e) {
            return $this->aiConnectionErrorResponse($e, '/chat/projects/scenes', ['project_id' => $projectId]);
        } catch (Throwable $e) {
            return $this->aiUnexpectedErrorResponse($e, '/chat/projects/scenes');
        }

        return response()->json($response->json() ?? [], $response->status());
    }

    public function compareReview(Request $request)
    {
        $validated = $request->validate([
            'project_ids' => 'required|array|min:2|max:3',
            'project_ids.*' => 'integer|min:1',
            'language' => 'nullable|in:vi,en',
            'needs' => 'nullable|string|max:500',
        ]);

        $language = $validated['language'] ?? (app()->getLocale() === 'en' ? 'en' : 'vi');

        try {
            $response = $this->aiChatService->compareProjectsReview(
                $validated['project_ids'],
                $language,
                $validated['needs'] ?? null
            );
        } catch (ConnectionException $e) {
            return $this->aiConnectionErrorResponse($e, '/chat/compare-review');
        } catch (Throwable $e) {
            return $this->aiUnexpectedErrorResponse($e, '/chat/compare-review');
        }

        return response()->json($response->json() ?? [], $response->status());
    }

    public function aiSearch(Request $request)
    {
        $validated = $request->validate([
            'query' => 'required|string|min:1|max:300',
            'language' => 'nullable|in:vi,en',
            'limit' => 'nullable|integer|min:1|max:50',
        ]);

        $language = $validated['language'] ?? (app()->getLocale() === 'en' ? 'en' : 'vi');
        $limit = (int) ($validated['limit'] ?? 20);

        try {
            $response = $this->aiChatService->aiSearch($validated['query'], $language, $limit);
        } catch (ConnectionException $e) {
            return $this->aiConnectionErrorResponse($e, '/chat/ai-search');
        } catch (Throwable $e) {
            return $this->aiUnexpectedErrorResponse($e, '/chat/ai-search');
        }

        return response()->json($response->json() ?? [], $response->status());
    }

    public function sessionHistory($sessionId)
    {
        try {
            $response = $this->aiChatService->getSessionHistory($sessionId);
        } catch (ConnectionException $e) {
            return $this->aiConnectionErrorResponse($e, '/chat/session', [
                'session_id' => $sessionId,
            ]);
        } catch (Throwable $e) {
            return $this->aiUnexpectedErrorResponse($e, '/chat/session');
        }

        return response()->json($response->json() ?? [], $response->status());
    }

    public function deleteSession($sessionId)
    {
        try {
            $response = $this->aiChatService->deleteSession($sessionId);
        } catch (ConnectionException $e) {
            return $this->aiConnectionErrorResponse($e, '/chat/session/delete', [
                'session_id' => $sessionId,
            ]);
        } catch (Throwable $e) {
            return $this->aiUnexpectedErrorResponse($e, '/chat/session/delete');
        }

        return response()->json($response->json() ?? [], $response->status());
    }

    public function submitFeedback(Request $request)
    {
        $payload = [
            'session_id' => $request->session_id,
            'message_id' => $request->message_id,
            'rating' => $request->rating,
            'feedback_type' => $request->feedback_type ?? 'helpful',
            'comment' => $request->comment,
        ];

        try {
            $response = $this->aiChatService->sendFeedback($payload);
        } catch (ConnectionException $e) {
            return $this->aiConnectionErrorResponse($e, '/chat/feedback', [
                'session_id' => $payload['session_id'] ?? null,
                'message_id' => $payload['message_id'] ?? null,
            ]);
        } catch (Throwable $e) {
            return $this->aiUnexpectedErrorResponse($e, '/chat/feedback');
        }

        return response()->json($response->json() ?? [], $response->status());
    }

    public function getHealthStatus()
    {
        try {
            $response = $this->aiChatService->getHealthStatus();
        } catch (ConnectionException $e) {
            return $this->aiConnectionErrorResponse($e, '/chat/health');
        } catch (Throwable $e) {
            return $this->aiUnexpectedErrorResponse($e, '/chat/health');
        }

        $data = $response->json() ?? [];
        // F-08: Không tiết lộ environment/version công khai
        return response()->json([
            'status' => $data['status'] ?? ($response->successful() ? 'healthy' : 'unhealthy'),
            'timestamp' => $data['timestamp'] ?? now()->toIso8601String(),
        ], $response->successful() ? 200 : 503);
    }

    private function aiConnectionErrorResponse(ConnectionException $e, string $endpoint, array $context = [])
    {
        Log::error('AI chat controller could not connect to AI service.', array_merge($context, [
            'endpoint' => $endpoint,
            'exception' => get_class($e),
            'message' => $e->getMessage(),
        ]));

        return response()->json([
            'success' => false,
            'message' => __('app.chatbot_error_connection'),
        ], 502);
    }

    private function aiUnexpectedErrorResponse(Throwable $e, string $endpoint)
    {
        Log::error('AI chat controller failed unexpectedly.', [
            'endpoint' => $endpoint,
            'exception' => get_class($e),
            'message' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => __('app.chatbot_error_connection'),
        ], 500);
    }
}
