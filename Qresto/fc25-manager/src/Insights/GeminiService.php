<?php
namespace FC25Manager\Insights;

use FC25Manager\Settings\SettingsRepository;
use Exception;

class GeminiService {
    private string $apiKey;
    private string $model;
    private const API_URL = 'https://generativelanguage.googleapis.com/v1beta/models/';

    public function __construct(int $userId) {
        $settings = new SettingsRepository();
        $this->apiKey = $settings->getGeminiKey($userId);
        $this->model = $settings->getGeminiModel($userId);
    }
    
    /**
     * Check if API is configured
     */
    public function isConfigured(): bool {
        return !empty($this->apiKey);
    }

    /**
     * Send prompt to Gemini API
     */
    public function generateContent(string $prompt): array {
        if (!$this->isConfigured()) {
            throw new Exception("Gemini API Key is not configured.");
        }

        try {
            return $this->makeApiCall($this->model, $prompt);
        } catch (Exception $e) {
            // Provide a clear hint if it's a model not found error
            if (strpos($e->getMessage(), '404') !== false) {
                throw new Exception("Model '{$this->model}' not found. Please select a different model in Settings > AI Config.");
            }
            throw $e;
        }
    }

    /**
     * List available models for this API key
     */
    public function listModels(): array {
        if (!$this->isConfigured()) {
            return [];
        }
        
        $url = "https://generativelanguage.googleapis.com/v1beta/models?key=" . trim($this->apiKey);
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            return ['error' => "API Error ($httpCode): Could not list models."];
        }
        
        $data = json_decode($response, true);
        $models = [];
        
        if (isset($data['models'])) {
            foreach ($data['models'] as $m) {
                // Only include models that support generateContent
                if (in_array('generateContent', $m['supportedGenerationMethods'] ?? [])) {
                    $models[] = str_replace('models/', '', $m['name']);
                }
            }
        }
        
        return $models;
    }

    private function makeApiCall(string $model, string $prompt): array {
        $url = self::API_URL . $model . ':generateContent?key=' . trim($this->apiKey);
        
        $data = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.7,
                'topK' => 40,
                'topP' => 0.95,
                'maxOutputTokens' => 8192,
            ]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_errno($ch)) {
            throw new Exception("Curl Error: " . curl_error($ch));
        }
        
        curl_close($ch);
        
        if ($httpCode !== 200) {
            $errorBody = json_decode($response, true);
            $errorMessage = $errorBody['error']['message'] ?? "Unknown API Error ($httpCode)";
            throw new Exception("API Error ($httpCode): " . $errorMessage);
        }
        
        $result = json_decode($response, true);
        $text = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';
        
        return $this->parseResponse($text);
    }
    
    /**
     * Parse the JSON response from Gemini
     * (We will instruct Gemini to return strictly valid JSON)
     */
    private function parseResponse(string $text): array {
        // Clean markdown code blocks if present (e.g. ```json ... ```)
        $text = preg_replace('/^```json\s*|\s*```$/', '', trim($text));
        
        $json = json_decode($text, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            // Fallback: Return raw text wrapped in structure if JSON fails
            return [
                [
                    'type' => 'tactical',
                    'priority' => 5,
                    'icon' => '🤖',
                    'title' => 'AI Analysis',
                    'message' => 'Raw response received (JSON parse failed)',
                    'recommendation' => substr($text, 0, 100) . '...',
                    'action_label' => 'View',
                    'action_url' => '#'
                ]
            ];
        }
        
        return $json;
    }
}
