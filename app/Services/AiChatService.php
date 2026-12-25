<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiChatService
{
    protected $baseUrl;
    protected $apiKey;
    protected $apiAdminKey;
    protected string $chatVersion;

    public function __construct()
    {
        $this->baseUrl = config('services.ai_chat.api_url');
        $this->apiKey = config('services.ai_chat.api_key');
        $this->apiAdminKey = config('services.ai_chat.api_admin_key');
        $ver = trim((string) config('services.ai_chat.api_version', 'v2'));
        $this->chatVersion = in_array($ver, ['v1', 'v2'], true) ? $ver : 'v2';
    }

    protected function chatPrefix(): string
    {
        return '/api/' . $this->chatVersion;
    }

    protected function adminUserHeader(): ?string
    {
        try {
            $user = auth('web')->user() ?? auth()->user();
            if ($user) {
                $identity = trim((string) ($user->name ?? ''));
                if ($identity === '') {
                    $identity = trim((string) ($user->email ?? ''));
                }
                if ($identity === '' && isset($user->id)) {
                    $identity = 'admin#' . $user->id;
                }
                if ($identity !== '') {
                    return rawurlencode($identity);
                }
            }
        } catch (\Throwable $e) {
            // ignore outside auth context
        }

        return null;
    }

    protected function clientIpHeader(): ?string
    {
        try {
            // Lấy trực tiếp từ kết nối server (REMOTE_ADDR), không tin header trình duyệt gửi lên
            $ip = request()->server('REMOTE_ADDR');
            if (is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        } catch (\Throwable $e) {
            // ignore outside HTTP context (CLI/queue)
        }

        return null;
    }

    protected function defaultHeaders(bool $json = true): array
    {
        $headers = [
            'X-API-Key' => $this->apiKey,
            'X-Admin-API-Key' => $this->apiAdminKey,
        ];
        if ($json) {
            $headers['Content-Type'] = 'application/json';
        }
        $clientIp = $this->clientIpHeader();
        if ($clientIp !== null) {
            $headers['X-Client-IP'] = $clientIp;
        }
        $adminUser = $this->adminUserHeader();
        if ($adminUser !== null) {
            $headers['X-Admin-User'] = $adminUser;
        }
        return $headers;
    }

    public function buildAdminHeaders(bool $json = true): array
    {
        return $this->defaultHeaders($json);
    }

    protected function client()
    {
        return Http::withHeaders($this->defaultHeaders(true))
            ->connectTimeout(5)
            ->timeout(45);
    }

    protected function multipartClient()
    {
        return Http::withHeaders($this->defaultHeaders(false))
            ->connectTimeout(5)
            ->timeout(300);
    }

    protected function endpointUrl(string $path): string
    {
        return rtrim((string) $this->baseUrl, '/') . $path;
    }

    protected function request(string $method, string $path, array $data = [], array $context = []): Response
    {
        if (empty($this->baseUrl) || empty($this->apiKey)) {
            Log::warning('AI chat service configuration is incomplete.', [
                'endpoint' => $path,
                'has_base_url' => !empty($this->baseUrl),
                'has_api_key' => !empty($this->apiKey),
                'has_admin_key' => !empty($this->apiAdminKey),
            ]);
        }

        try {
            $response = $method === 'get'
                ? $this->client()->get($this->endpointUrl($path), $data)
                : $this->client()->{$method}($this->endpointUrl($path), $data);
        } catch (ConnectionException $e) {
            Log::error('AI chat service connection failed.', $this->logContext($path, $context, [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]));

            throw $e;
        }

        $this->logFailedResponse($response, $path, $context);

        return $response;
    }

    protected function logFailedResponse(Response $response, string $path, array $context = []): void
    {
        if ($response->successful()) {
            return;
        }

        Log::warning('AI chat service returned an error response.', $this->logContext($path, $context, [
            'status' => $response->status(),
            'reason' => $response->reason(),
            'response' => $this->summarizeResponse($response),
        ]));
    }

    protected function logContext(string $path, array $context = [], array $extra = []): array
    {
        return array_merge([
            'endpoint' => $path,
            'base_url' => $this->baseUrl ? parse_url($this->baseUrl, PHP_URL_HOST) : null,
        ], $context, $extra);
    }

    protected function summarizeResponse(Response $response): array
    {
        $body = $response->json();

        if (is_array($body)) {
            return array_intersect_key($body, array_flip([
                'error',
                'message',
                'detail',
                'status',
                'code',
                'request_id',
            ]));
        }

        return [
            'body' => str($response->body())->limit(500)->toString(),
        ];
    }

    public function sendFeedback($data)
    {
        return $this->request('post', $this->chatPrefix() . '/chat/feedback', [
            'session_id' => $data['session_id'],
            'message_id' => $data['message_id'],
            'rating' => $data['rating'],
            'feedback_type' => $data['feedback_type'] ?? 'helpful',
            'comment' => $data['comment'] ?? null
        ], [
            'session_id' => $data['session_id'] ?? null,
            'message_id' => $data['message_id'] ?? null,
            'rating' => $data['rating'] ?? null,
        ]);
    }

    public function chat(array $payload)
    {
        return $this->request('post', $this->chatPrefix() . '/chat', $payload, [
            'session_id' => $payload['session_id'] ?? null,
            'message_length' => isset($payload['message']) ? mb_strlen((string) $payload['message']) : null,
            'language' => $payload['language'] ?? null,
            'page' => $payload['page'] ?? null,
            'project_id' => $payload['project_id'] ?? null,
        ]);
    }

    /**
     * Stream SSE directly from /api/v2/chat with stream=true using cURL write callback
     */
    public function streamChat(array $payload, callable $onChunk): array
    {
        $payload['stream'] = true;
        $url = $this->endpointUrl($this->chatPrefix() . '/chat');
        $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE);

        $ch = curl_init($url);
        $httpCode = 0;
        $contentType = '';
        $errorBody = '';

        $curlHeaders = [
            'X-API-Key: ' . (string) $this->apiKey,
            'Content-Type: application/json',
            'Accept: text/event-stream',
        ];
        $clientIp = $this->clientIpHeader();
        if ($clientIp !== null) {
            $curlHeaders[] = 'X-Client-IP: ' . $clientIp;
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $jsonBody,
            CURLOPT_HTTPHEADER => $curlHeaders,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_BUFFERSIZE => 128,
            CURLOPT_TCP_NODELAY => true,
            CURLOPT_HEADERFUNCTION => function ($ch, $header) use (&$httpCode, &$contentType) {
                if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $m)) {
                    $httpCode = (int) $m[1];
                } elseif (stripos($header, 'Content-Type:') === 0) {
                    $contentType = trim(substr($header, 13));
                }
                return strlen($header);
            },
            CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use ($onChunk, &$httpCode, &$errorBody) {
                if ($httpCode >= 400) {
                    $errorBody .= $chunk;
                } else {
                    $onChunk($chunk);
                }
                return strlen($chunk);
            },
        ]);

        $ok = curl_exec($ch);
        $curlErr = curl_error($ch);
        $curlErrno = curl_errno($ch);
        if ($httpCode === 0) {
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        }
        curl_close($ch);

        return [
            'ok' => $ok !== false && $curlErrno === 0 && $httpCode >= 200 && $httpCode < 300,
            'status' => $httpCode,
            'content_type' => $contentType,
            'error' => $curlErr,
            'error_body' => $errorBody,
        ];
    }

    public function getKeyInfo()
    {
        return $this->request('get', $this->chatPrefix() . '/chat/key-info');
    }

    public function getPageScenario(string $page, ?int $projectId = null, string $language = 'vi')
    {
        $params = [
            'page' => $page,
            'language' => $language,
        ];
        if ($projectId !== null && $projectId > 0) {
            $params['project_id'] = $projectId;
        }
        return $this->request('get', $this->chatPrefix() . '/page-scenario', $params);
    }

    public function getProjectAskAi(int $projectId, string $language = 'vi')
    {
        return $this->request('get', $this->chatPrefix() . "/projects/{$projectId}/ask-ai", [
            'language' => $language,
        ]);
    }

    public function getProjectScenes(int $projectId, string $language = 'vi')
    {
        return $this->request('get', $this->chatPrefix() . "/projects/{$projectId}/scenes", [
            'language' => $language,
        ]);
    }

    public function compareProjectsReview(array $projectIds, string $language = 'vi', ?string $needs = null)
    {
        $payload = [
            'project_ids' => array_values(array_map('intval', $projectIds)),
            'language' => $language,
        ];
        if ($needs !== null && trim($needs) !== '') {
            $payload['needs'] = trim($needs);
        }
        return $this->request('post', $this->chatPrefix() . '/projects/compare-review', $payload);
    }

    public function aiSearch(string $query, string $language = 'vi', int $limit = 20)
    {
        return $this->request('post', $this->chatPrefix() . '/search', [
            'query' => $query,
            'language' => $language,
            'limit' => max(1, min(50, $limit)),
        ]);
    }

    public function extractContent($file, string $summaryMode = 'auto', string $language = 'auto')
    {
        return $this->multipartClient()
            ->attach('file', fopen($file->getRealPath(), 'r'), $file->getClientOriginalName())
            ->post($this->baseUrl . '/api/v1/admin/extract-jobs', [
                'summary_mode' => $summaryMode,
                'language' => $language,
            ]);
    }

    public function extractContentFromPath(string $path, ?string $filename = null, string $summaryMode = 'auto', string $language = 'auto')
    {
        return $this->multipartClient()
            ->attach('file', fopen($path, 'r'), $filename ?: basename($path))
            ->post($this->baseUrl . '/api/v1/admin/extract-jobs', [
                'summary_mode' => $summaryMode,
                'language' => $language,
            ]);
    }

    public function getExtractJob(string $jobId)
    {
        return $this->client()->get($this->baseUrl . "/api/v1/admin/extract-jobs/{$jobId}");
    }

    public function getExtractConfig()
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/extract/config');
    }

    public function createKnowledgeFromPath(string $path, ?string $filename = null, array $data = [])
    {
        return $this->multipartClient()
            ->attach('file', fopen($path, 'r'), $filename ?: basename($path))
            ->post($this->baseUrl . '/api/v1/admin/knowledge', array_filter([
                'title' => $data['title'] ?? null,
                'language' => $data['language'] ?? 'auto',
                'summary_mode' => $data['summary_mode'] ?? 'none',
                'doc_status' => $data['doc_status'] ?? null,
                'expires_at' => $data['expires_at'] ?? null,
            ], fn ($value) => $value !== null && $value !== ''));
    }

    public function createKnowledgeFromText(array $data)
    {
        return $this->multipartClient()->asMultipart()->post($this->baseUrl . '/api/v1/admin/knowledge', array_filter([
            'text' => $data['text'] ?? '',
            'title' => $data['title'] ?? null,
            'language' => $data['language'] ?? 'auto',
            'summary_mode' => $data['summary_mode'] ?? 'none',
            'doc_status' => $data['doc_status'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
        ], fn ($value) => $value !== null && $value !== ''));
    }

    public function updateKnowledgeDoc(string $docId, array $data)
    {
        return $this->client()->patch($this->endpointUrl("/api/v1/admin/knowledge/{$docId}"), $data);
    }

    public function exportKnowledgeDocs(array $params = [])
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/knowledge/export'), $params);
    }

    public function getKnowledgeConfig()
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/knowledge-config');
    }

    public function getKnowledgeJobs(array $params = [])
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/knowledge/jobs', $params);
    }

    public function getKnowledgeJob(string $jobId)
    {
        return $this->client()->get($this->baseUrl . "/api/v1/admin/knowledge/jobs/{$jobId}");
    }

    public function getKnowledgeDocs(array $params = [])
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/knowledge', $params);
    }

    public function getKnowledgeDoc(string $docId)
    {
        return $this->client()->get($this->baseUrl . "/api/v1/admin/knowledge/{$docId}");
    }

    public function deleteKnowledgeDoc(string $docId)
    {
        return $this->client()->delete($this->baseUrl . "/api/v1/admin/knowledge/{$docId}");
    }

    public function getAdminUsage(array $params = [])
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/usage', $params);
    }

    public function getAdminUsageSummary(array $params = [])
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/usage/summary', $params);
    }

    public function getAdminSyncHistory(array $params = [])
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/sync/history', $params);
    }

    public function getSessionHistory($sessionId)
    {
        return $this->request('get', $this->chatPrefix() . "/session/{$sessionId}", [], [
            'session_id' => $sessionId,
        ]);
    }

    public function deleteSession($sessionId)
    {
        return $this->request('delete', $this->chatPrefix() . "/session/{$sessionId}", [], [
            'session_id' => $sessionId,
        ]);
    }

    public function getHealthStatus()
    {
        return $this->request('get', '/api/v1/health');
    }

    public function getStatus()
    {
        return $this->request('get', '/api/v1/status');
    }

    public function getMetrics()
    {
        return $this->request('get', '/api/v1/metrics');
    }

    /**
     * Admin Statistics Methods
     */

    public function getAdminOverview($startDate = null, $endDate = null)
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/stats/overview', [
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);
    }

    public function getAdminDaily($startDate = null, $endDate = null)
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/stats/daily', [
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);
    }

    public function getAdminIntents($startDate = null, $endDate = null)
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/stats/intents', [
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);
    }

    public function getAdminLatency($dateFrom = null, $dateTo = null)
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/stats/latency', [
            'date_from' => $dateFrom,
            'date_to' => $dateTo
        ]);
    }

    public function getAdminFallback($dateFrom = null, $dateTo = null)
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/stats/fallback', [
            'date_from' => $dateFrom,
            'date_to' => $dateTo
        ]);
    }

    public function getAdminTopQuestions($dateFrom = null, $dateTo = null, $limit = 10, $language = 'vi')
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/stats/top-questions', [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'limit' => $limit,
            'language' => $language
        ]);
    }

    public function getAdminHealth()
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/stats/health');
    }

    public function getAdminKnowledge($topDistricts = 10)
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/stats/knowledge', [
            'top_districts' => $topDistricts
        ]);
    }

    public function getAdminFeedbackStats($dateFrom = null, $dateTo = null, $language = 'vi')
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/stats/feedback', [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'language' => $language
        ]);
    }

    public function getAdminFeedbackList($params = [])
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/feedback', $params);
    }

    public function getAdminSessions($params = [])
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/sessions', $params);
    }

    public function getAdminSessionDetail($sessionId)
    {
        return $this->client()->get($this->baseUrl . "/api/v1/admin/sessions/{$sessionId}");
    }

    public function exportAdminSessions($params = [])
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/sessions/export', $params);
    }

    public function exportAdminSingleSession($sessionId, $type = 'json')
    {
        return $this->client()->get($this->baseUrl . "/api/v1/admin/sessions/{$sessionId}/export", ['type' => $type]);
    }

    public function getAdminSyncSettings()
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/sync/settings');
    }

    public function updateAdminSyncSettings(array $data)
    {
        return $this->client()->put($this->baseUrl . '/api/v1/admin/sync/settings', $data);
    }

    public function triggerAdminSync($mode = 'delta')
    {
        return $this->client()->post($this->baseUrl . '/api/v1/admin/sync/trigger', ['mode' => $mode]);
    }

    public function swapAdminSyncSlots()
    {
        return $this->client()->post($this->baseUrl . '/api/v1/admin/sync/swap');
    }

    public function getAdminPrompts()
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/prompts');
    }

    public function updateAdminPrompt($key, $language, $content)
    {
        return $this->client()->put($this->baseUrl . "/api/v1/admin/prompts/{$key}/{$language}", [
            'content' => $content
        ]);
    }

    public function resetAdminPrompt($key, $language)
    {
        return $this->client()->post($this->baseUrl . "/api/v1/admin/prompts/{$key}/{$language}/reset");
    }

    public function getAdminBlacklist()
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/blacklist');
    }

    public function addAdminBlacklistKeyword(array $data)
    {
        return $this->client()->post($this->baseUrl . '/api/v1/admin/blacklist', $data);
    }

    public function updateAdminBlacklistKeyword($keywordId, array $data)
    {
        return $this->client()->put($this->baseUrl . "/api/v1/admin/blacklist/{$keywordId}", $data);
    }

    public function deleteAdminBlacklistKeyword($keywordId)
    {
        return $this->client()->delete($this->baseUrl . "/api/v1/admin/blacklist/{$keywordId}");
    }

    public function updateAdminBlacklistRefusal($group, $language, $content)
    {
        return $this->client()->put($this->baseUrl . "/api/v1/admin/blacklist/refusal/{$group}/{$language}", [
            'content' => $content
        ]);
    }

    public function resetAdminBlacklistRefusal($group, $language)
    {
        return $this->client()->post($this->baseUrl . "/api/v1/admin/blacklist/refusal/{$group}/{$language}/reset");
    }

    public function getAdminBlacklistLog($params = [])
    {
        return $this->client()->get($this->baseUrl . '/api/v1/admin/blacklist/log', $params);
    }

    // === Phase 2 Admin APIs (Sections 4.5 - 4.18) ===

    public function getAdminSessionStats(array $params = [])
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/sessions/stats'), $params);
    }

    public function getAdminCitationsStats(array $params = [])
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/stats/citations'), $params);
    }

    public function getAlertEmails()
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/alert-emails'));
    }

    public function updateAlertEmails(array $emails)
    {
        return $this->client()->put($this->endpointUrl('/api/v1/admin/alert-emails'), ['emails' => array_values($emails)]);
    }

    public function testAlertEmails()
    {
        return $this->client()->post($this->endpointUrl('/api/v1/admin/alert-emails/test'));
    }

    public function getPageScenarios()
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/page-scenarios'));
    }

    public function updatePageScenario(string $page, string $language, array $data)
    {
        return $this->client()->put($this->endpointUrl("/api/v1/admin/page-scenarios/{$page}/{$language}"), $data);
    }

    public function resetPageScenario(string $page, string $language)
    {
        return $this->client()->post($this->endpointUrl("/api/v1/admin/page-scenarios/{$page}/{$language}/reset"));
    }

    public function getConfigHistory(array $params = [])
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/config-history'), $params);
    }

    public function restoreConfigHistory($id, string $version = 'before')
    {
        return $this->client()->post($this->endpointUrl("/api/v1/admin/config-history/{$id}/restore"), [
            'version' => $version,
        ]);
    }

    public function getQualityReport(array $params = [])
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/quality/report'), $params);
    }

    public function getQualityReview(array $params = [])
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/quality/review'), $params);
    }

    public function getQualityImprovements(array $params = [])
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/quality/improvements'), $params);
    }

    public function createQualityImprovement(array $data)
    {
        return $this->client()->post($this->endpointUrl('/api/v1/admin/quality/improvements'), $data);
    }

    public function updateQualityImprovement($id, array $data)
    {
        return $this->client()->patch($this->endpointUrl("/api/v1/admin/quality/improvements/{$id}"), $data);
    }

    public function deleteQualityImprovement($id)
    {
        return $this->client()->delete($this->endpointUrl("/api/v1/admin/quality/improvements/{$id}"));
    }

    public function getWeeklyReportSettings()
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/reports/weekly/settings'));
    }

    public function updateWeeklyReportSettings(array $data)
    {
        return $this->client()->put($this->endpointUrl('/api/v1/admin/reports/weekly/settings'), $data);
    }

    public function previewWeeklyReport(array $params = [])
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/reports/weekly'), $params);
    }

    public function sendWeeklyReportNow(array $params = [])
    {
        $url = $this->endpointUrl('/api/v1/admin/reports/weekly/send');
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        return $this->client()->post($url);
    }

    public function getModelRollout()
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/rollout'));
    }

    public function updateModelRollout(array $data)
    {
        return $this->client()->put($this->endpointUrl('/api/v1/admin/rollout'), $data);
    }

    public function rollbackModelRollout()
    {
        return $this->client()->post($this->endpointUrl('/api/v1/admin/rollout/rollback'));
    }

    public function createRolloutApproval(array $data)
    {
        return $this->client()->post($this->endpointUrl('/api/v1/admin/rollout/approvals'), $data);
    }

    public function getRolloutApprovals(array $params = [])
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/rollout/approvals'), $params);
    }

    public function decideRolloutApproval($id, array $data)
    {
        return $this->client()->post($this->endpointUrl("/api/v1/admin/rollout/approvals/{$id}/decision"), $data);
    }

    public function compareModelRollout(array $params = [])
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/rollout/compare'), $params);
    }

    public function getConfigDrafts()
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/config-drafts'));
    }

    public function saveConfigDraft(array $data)
    {
        return $this->client()->put($this->endpointUrl('/api/v1/admin/config-drafts'), $data);
    }

    public function applyConfigDrafts(array $data = [])
    {
        return $this->client()->post($this->endpointUrl('/api/v1/admin/config-drafts/apply'), $data);
    }

    public function deleteConfigDraft(string $scope, string $target)
    {
        $url = $this->endpointUrl('/api/v1/admin/config-drafts') . '?' . http_build_query([
            'scope' => $scope,
            'target' => $target,
        ]);
        return $this->client()->delete($url);
    }

    public function startEvalRun(array $data = [])
    {
        return $this->client()->post($this->endpointUrl('/api/v1/admin/evals/runs'), $data);
    }

    public function getEvalRuns(array $params = [])
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/evals/runs'), $params);
    }

    public function getEvalRunDetail($id)
    {
        return $this->client()->get($this->endpointUrl("/api/v1/admin/evals/runs/{$id}"));
    }

    public function compareEvalRuns(array $params = [])
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/evals/compare'), $params);
    }

    public function getEvalSettings()
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/evals/settings'));
    }

    public function updateEvalSettings(array $data)
    {
        return $this->client()->put($this->endpointUrl('/api/v1/admin/evals/settings'), $data);
    }

    public function getProceduresStatus()
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/procedures/status'));
    }

    public function exportProceduresExcel()
    {
        return $this->client()->get($this->endpointUrl('/api/v1/admin/procedures/export'));
    }

    public function importProceduresExcel($file, bool $dryRun = true)
    {
        $url = $this->endpointUrl('/api/v1/admin/procedures/import') . '?dry_run=' . ($dryRun ? 'true' : 'false');
        return $this->multipartClient()
            ->attach('file', fopen($file->getRealPath(), 'r'), $file->getClientOriginalName())
            ->post($url);
    }
}
