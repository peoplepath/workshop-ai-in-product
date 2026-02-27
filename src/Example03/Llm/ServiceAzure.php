<?php
namespace PphWorkshop03\Llm;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;use GuzzleHttp\Exception\RequestException;

class ServiceAzure extends Service
{
    private Client $client;
    private string $endpoint;
    private string $deploymentId;
    private string $apiKey;
    private string $apiVersion;
    private string $reasoningEffort;

    /**
     * Models that support reasoning_effort and their allowed values.
     * Source: https://learn.microsoft.com/en-us/azure/ai-foundry/openai/how-to/reasoning
     */
    private const REASONING_EFFORT_MODELS = [
        'pph-gpt-5-nano'   => ['minimal', 'low', 'medium', 'high'],
        'pph-gpt-5-mini'   => ['minimal', 'low', 'medium', 'high'],
        'pph-gpt-5.1-chat' => ['none', 'minimal', 'low', 'medium', 'high'],
    ];

    /**
     * @param Client|null $client Optionalně injektovaný klient. Pokud není dodán, vytvoří se.
     *  Očekávané proměnné prostředí:
     *   - AZURE_OPENAI_ENDPOINT (např. https://vase-resurce.openai.azure.com/)
     *   - AZURE_OPENAI_DEPLOYMENT_ID (např. gpt-4o)
     *   - AZURE_OPENAI_API_KEY
     *   - AZURE_OPENAI_API_VERSION (např. 2024-02-01)
     */
    public function __construct(?Client $client = null)
    {
        $this->endpoint = getenv('AZURE_OPENAI_ENDPOINT') ?: 'https://pph-azure-openai-test-004.openai.azure.com/';
//        $this->deploymentId = getenv('AZURE_OPENAI_DEPLOYMENT_ID') ?: 'pph-gpt-5-nano';
//        $this->deploymentId = getenv('AZURE_OPENAI_DEPLOYMENT_ID') ?: 'pph-gpt-5-mini';
//        $this->deploymentId = getenv('AZURE_OPENAI_DEPLOYMENT_ID') ?: 'pph-gpt-5-chat';
//        $this->deploymentId = getenv('AZURE_OPENAI_DEPLOYMENT_ID') ?: 'pph-gpt-5.1-chat';
        $this->deploymentId = getenv('AZURE_OPENAI_DEPLOYMENT_ID') ?: 'pph-gpt-4o-mini';
        $credentials = json_decode(file_get_contents(__DIR__ . '/../../../_secret/private.json'), true);
        $this->apiKey = getenv('AZURE_OPENAI_API_KEY') ?: $credentials['azureKey'];
        $this->apiVersion = getenv('AZURE_OPENAI_API_VERSION') ?: '2024-02-01';

        $this->reasoningEffort = getenv('AZURE_OPENAI_REASONING_EFFORT') ?: '';
        $this->client = $client ?: new Client();
    }

    /**
     * Provede opravu (korekturu) textu pomocí Azure OpenAI.
     *
     * @param string $input Vstupní text v češtině k opravě.
     * @param int $maxTokens Maximální počet tokenů výstupu.
     * @return string Opravený text.
     * @throws \RuntimeException Pokud volání Azure OpenAI selže nebo je výstup neplatný.
     */
    public function correctText(string $input, int $maxTokens = 1024): string
    {
        return $this->callAzureOpenAi([
            [
                'role' => 'system',
                'content' => $this->getSystemPrompt(),
            ],
            [
                'role' => 'user',
                'content' => "<user_input>\n" . $input . "\n</user_input>",
            ],
        ], $maxTokens);
    }

    public function correctTextOnePrompt(string $input, int $maxTokens = 1024): string
    {
        return $this->callAzureOpenAi([
            [
                'role' => 'user',
                'content' => $this->getSystemPrompt() . "\n<user_input>\n" . $input . "\n</user_input>",
            ],
        ], $maxTokens);
    }

    private function callAzureOpenAi(array $messages, int $maxTokens): string
    {
        $url = sprintf(
            '%sopenai/deployments/%s/chat/completions?api-version=%s',
            rtrim($this->endpoint, '/') . '/',
            $this->deploymentId,
            $this->apiVersion
        );

        $payload = [
            'messages' => $messages,
            'max_completion_tokens' => $maxTokens,
            'temperature' => 1,
        ];

        $supportedEfforts = self::REASONING_EFFORT_MODELS[$this->deploymentId] ?? null;
        if ($supportedEfforts !== null && $this->reasoningEffort !== '' && in_array($this->reasoningEffort, $supportedEfforts, true)) {
            $payload['reasoning_effort'] = $this->reasoningEffort;
        }

        try {
            $response = $this->client->post($url, [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'api-key' => $this->apiKey,
                ],
                'json' => $payload,
            ]);

            $body = (string) $response->getBody();
            $data = json_decode($body, true);

            if (!is_array($data) || !isset($data['choices'][0]['message']['content'])) {
                throw new \RuntimeException('Neplatná odpověď z Azure OpenAI: ' . $body);
            }

            \DebugRegistry::set($data);
            return (string) $data['choices'][0]['message']['content'];
        } catch (GuzzleException $e) {
            \DebugRegistry::set(['_error' => $e->getMessage()]);
            $message = 'Chyba při volání Azure OpenAI: ' . $e->getMessage();
            if ($e instanceof RequestException && $e->hasResponse()) {
                $message .= "\nFull response body: " . (string) $e->getResponse()->getBody();
            }
            throw new \RuntimeException($message, 0, $e);
        } catch (\Throwable $e) {
            \DebugRegistry::set(['_error' => $e->getMessage()]);
            throw new \RuntimeException('Chyba při zpracování odpovědi z Azure OpenAI: ' . $e->getMessage(), 0, $e);
        }
    }
}
