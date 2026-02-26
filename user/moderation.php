<?php

/**
 * Gemini Content Moderation Class
 */
class GeminiContentModerator
{
    private $apiKey;
    private $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models/';
    private $model = 'gemini-2.5-flash';

    public function __construct($apiKey)
    {
        $this->apiKey = $apiKey;
    }

    public function moderateContent($text)
    {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $this->apiKey;

        // Ask Gemini to classify the content strictly
        $data = [
            "contents" => [[
                "parts" => [[
                    "text" => "You are a content moderation system. 
                Analyze the following review and return ONLY JSON like this: 
                {\"flagged\": true/false, \"reason\": \"...\"}. 
                Do not add explanations.

                Review: \"$text\""
                ]]
            ]]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return ["success" => false, "error" => $error];
        }

        $decoded = json_decode($response, true);

        if (!isset($decoded['candidates'][0]['content']['parts'][0]['text'])) {
            return ["success" => false, "error" => "Invalid Gemini response: " . $response];
        }

        // Gemini’s raw text (expected JSON string)
        $aiText = $decoded['candidates'][0]['content']['parts'][0]['text'];
        $aiText = preg_replace('/```json|```/', '', $aiText);
        $aiText = trim($aiText);
        // Try to decode Gemini’s JSON
        $json = json_decode($aiText, true);

        if (!$json) {
            return ["success" => false, "error" => "Failed to parse moderation JSON: " . $aiText];
        }

        return ["success" => true, "result" => $json];
    }

    private function buildModerationPrompt($content)
    {
        return "Analyze this user review/content for inappropriate behavior. Provide a JSON response with the following structure:

{
    \"overall_score\": 0-10,
    \"is_inappropriate\": true/false,
    \"categories\": {
        \"toxicity\": 0-10,
        \"hate_speech\": 0-10,
        \"harassment\": 0-10,
        \"spam\": 0-10,
        \"inappropriate_language\": 0-10,
        \"threats\": 0-10
    },
    \"reasoning\": \"Explanation for scores above 5\",
    \"flagged_phrases\": [\"list of specific problematic phrases if any\"],
    \"action_recommended\": \"approve/review/reject\"
}

Content to analyze: \"" . addslashes($content) . "\"

Respond ONLY with valid JSON, no extra commentary.";
    }

    private function callGeminiAPI($prompt)
    {
        $url = $this->baseUrl . $this->model . ':generateContent?key=' . $this->apiKey;

        $data = [
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'temperature' => 0.1,
                'topK' => 1,
                'topP' => 0.1,
                'maxOutputTokens' => 512
            ]
        ];

        $options = [
            'http' => [
                'header' => "Content-Type: application/json\r\n",
                'method' => 'POST',
                'content' => json_encode($data)
            ]
        ];

        $context = stream_context_create($options);
        $result = file_get_contents($url, false, $context);

        return $result ? json_decode($result, true) : null;
    }

    private function parseModerationResult($responseText)
    {
        $cleanText = trim($responseText);
        $cleanText = preg_replace('/```json\s*/', '', $cleanText);
        $cleanText = preg_replace('/\s*```$/', '', $cleanText);

        $result = json_decode($cleanText, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            preg_match('/\{.*\}/s', $cleanText, $matches);
            if (isset($matches[0])) {
                $result = json_decode($matches[0], true);
            }
        }

        if (json_last_error() === JSON_ERROR_NONE) {
            return $this->validateAndNormalizeResult($result);
        }

        return $this->getErrorResponse('Failed to parse API JSON');
    }

    private function validateAndNormalizeResult($result)
    {
        return [
            'overall_score' => (int)($result['overall_score'] ?? 0),
            'is_inappropriate' => (bool)($result['is_inappropriate'] ?? false),
            'categories' => [
                'toxicity' => $result['categories']['toxicity'] ?? 0,
                'hate_speech' => $result['categories']['hate_speech'] ?? 0,
                'harassment' => $result['categories']['harassment'] ?? 0,
                'spam' => $result['categories']['spam'] ?? 0,
                'inappropriate_language' => $result['categories']['inappropriate_language'] ?? 0,
                'threats' => $result['categories']['threats'] ?? 0,
            ],
            'reasoning' => $result['reasoning'] ?? '',
            'flagged_phrases' => $result['flagged_phrases'] ?? [],
            'action_recommended' => $result['action_recommended'] ?? 'review',
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }

    private function getErrorResponse($message)
    {
        return [
            'error' => $message,
            'overall_score' => 0,
            'is_inappropriate' => false,
            'categories' => [
                'toxicity' => 0,
                'hate_speech' => 0,
                'harassment' => 0,
                'spam' => 0,
                'inappropriate_language' => 0,
                'threats' => 0,
            ],
            'reasoning' => '',
            'flagged_phrases' => [],
            'action_recommended' => 'review',
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
}
