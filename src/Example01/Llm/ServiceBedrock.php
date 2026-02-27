<?php
namespace PphWorkshop01\Llm;

use Aws\BedrockRuntime\BedrockRuntimeClient;
use Aws\Exception\AwsException;

class ServiceBedrock extends Service
{
    private BedrockRuntimeClient $client;
    private string $modelId;

    /**
     * @param BedrockRuntimeClient|null $client Optionalně injektovaný klient. Pokud není dodán, vytvoří se z env proměnných.
     *  Očekávané proměnné prostředí:
     *   - AWS_REGION (např. eu-central-1)
     *   - BEDROCK_MODEL_ID (např. anthropic.claude-3-5-sonnet-20240620-v1:0)
     */
    public function __construct(?BedrockRuntimeClient $client = null)
    {
        $region = getenv('AWS_REGION') ?: 'eu-central-1';
//        $this->modelId = getenv('BEDROCK_MODEL_ID') ?: 'anthropic.claude-3-haiku-20240307-v1:0';
        $this->modelId = getenv('BEDROCK_MODEL_ID') ?: 'anthropic.claude-3-5-sonnet-20240620-v1:0';
        $credentials = json_decode(file_get_contents(__DIR__ . '/../../../_secret/private.json'), true);
        $this->client = $client ?: new BedrockRuntimeClient([
            'version' => 'latest',
            'region' => $region,
            'credentials' => [
                'key' => $credentials['key'],
                'secret' => $credentials['secret'],
            ],
        ]);
    }

    public function correctTextOnePrompt(string $input, int $maxTokens = 1024): string
    {
        $payload = [
            'anthropic_version' => 'bedrock-2023-05-31',
            'max_tokens' => $maxTokens,
            'messages' => [
                [
                    'role' => 'user',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => $this->getSystemPrompt().$input,
                        ],
                    ],
                ],
            ],
        ];

        try {
            $result = $this->client->invokeModel([
                'modelId' => $this->modelId,
                'contentType' => 'application/json',
                'accept' => 'application/json',
                'body' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            ]);

            $body = (string) $result->get('body');
            $data = json_decode($body, true);

            if (!is_array($data) || !isset($data['content'][0]['text'])) {
                throw new \RuntimeException('Neplatná odpověď z modelu: ' . $body);
            }

            \DebugRegistry::set($data);
            return (string) $data['content'][0]['text'];
        } catch (AwsException $e) {
            \DebugRegistry::set(['_error' => $e->getAwsErrorMessage()]);
            throw new \RuntimeException('Chyba při volání AWS Bedrock: ' . $e->getAwsErrorMessage(), 0, $e);
        } catch (\Throwable $e) {
            \DebugRegistry::set(['_error' => $e->getMessage()]);
            throw new \RuntimeException('Chyba při zpracování odpovědi z AWS Bedrock: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Provede opravu (korekturu) textu pomocí AWS Bedrock LLM (Anthropic Claude).
     *
     * @param string $input Vstupní text v češtině k opravě.
     * @param int $maxTokens Maximální počet tokenů výstupu.
     * @return string Opravený text.
     * @throws \RuntimeException Pokud volání Bedrocku selže nebo je výstup neplatný.
     */
    public function correctText(string $input, int $maxTokens = 1024): string
    {
        $payload = [
            'anthropic_version' => 'bedrock-2023-05-31',
            'max_tokens' => $maxTokens,
            'system' => $this->getSystemPrompt(),
            'messages' => [
                [
                    'role' => 'user',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => $input,
                        ],
                    ],
                ],
            ],
        ];

        try {
            $result = $this->client->invokeModel([
                'modelId' => $this->modelId,
                'contentType' => 'application/json',
                'accept' => 'application/json',
                'body' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            ]);

            $body = (string) $result->get('body');
            $data = json_decode($body, true);

            if (!is_array($data) || !isset($data['content'][0]['text'])) {
                throw new \RuntimeException('Neplatná odpověď z modelu: ' . $body);
            }

            \DebugRegistry::set($data);
            return (string) $data['content'][0]['text'];
        } catch (AwsException $e) {
            \DebugRegistry::set(['_error' => $e->getAwsErrorMessage()]);
            throw new \RuntimeException('Chyba při volání AWS Bedrock: ' . $e->getAwsErrorMessage(), 0, $e);
        } catch (\Throwable $e) {
            \DebugRegistry::set(['_error' => $e->getMessage()]);
            throw new \RuntimeException('Chyba při zpracování odpovědi z AWS Bedrock: ' . $e->getMessage(), 0, $e);
        }
    }
}
