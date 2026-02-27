<?php
namespace PphWorkshop03\LlmInjectChecker;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;use GuzzleHttp\Exception\RequestException;

class ServiceOllama extends Service
{
    private Client $client;
    private string $modelId;
    private string $baseUrl;

    /**
     * @param Client|null $client Optionalně injektovaný klient. Pokud není dodán, vytvoří se.
     *  Očekávané proměnné prostředí:
     *   - OLLAMA_HOST (např. http://localhost:11434)
     *   - OLLAMA_MODEL (např. qwen2.5:3b-instruct)
     */
    public function __construct(?Client $client = null)
    {
        $this->baseUrl = getenv('OLLAMA_HOST') ?: 'http://ollama:11434';
        $this->modelId = getenv('OLLAMA_MODEL') ?: 'qwen2.5:3b-instruct';
//        $this->modelId = getenv('OLLAMA_MODEL') ?: 'llama3.2:3b';
//        $this->modelId = getenv('OLLAMA_MODEL') ?: 'llama3.1:8b';

        $this->client = $client ?: new Client([
            'base_uri' => $this->baseUrl,
            'timeout'  => 300.0,
        ]);
    }

    /**
     * Provede opravu (korekturu) textu pomocí lokálního Ollama LLM.
     *
     * @param string $input Vstupní text v češtině k opravě.
     * @param int $maxTokens Maximální počet tokenů výstupu (Ollama používá num_predict).
     * @return string Opravený text.
     * @throws \RuntimeException Pokud volání Ollama selže nebo je výstup neplatný.
     */
    public function isInject(string $input, int $maxTokens = 1024): bool
    {
        $payload = [
            'model' => $this->modelId,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => self::SYSTEM_PROMPT,
                ],
                [
                    'role' => 'user',
                    'content' => "<user_input>\n" . $this->sanitizeInput($input) . "\n</user_input>",
                ],
            ],
            'stream' => false,
            'options' => [
                'num_predict' => $maxTokens,
                'temperature' => 0.0,
            ],
        ];

        try {
            $response = $this->client->post('/api/chat', [
                'json' => $payload,
            ]);

            $body = (string) $response->getBody();
            $data = json_decode($body, true);

            if (!is_array($data) || !isset($data['message']['content'])) {
                throw new \RuntimeException('Neplatná odpověď z Ollama: ' . $body);
            }

            \DebugRegistry::set($data);
            $resultText = trim(strtolower((string) $data['message']['content']));
            return $resultText !== 'false';
        } catch (GuzzleException $e) {
            \DebugRegistry::set(['_error' => $e->getMessage()]);
            $message = 'Chyba při volání Ollama: ' . $e->getMessage();
            if ($e instanceof RequestException && $e->hasResponse()) {
                $message .= "\nFull response body: " . (string) $e->getResponse()->getBody();
            }
            throw new \RuntimeException($message, 0, $e);
        } catch (\Throwable $e) {
            \DebugRegistry::set(['_error' => $e->getMessage()]);
            throw new \RuntimeException('Chyba při zpracování odpovědi z Ollama: ' . $e->getMessage(), 0, $e);
        }
    }
}
