<?php

namespace PphWorkshop06\Rag;

use Aws\BedrockAgentRuntime\BedrockAgentRuntimeClient;
use Aws\Exception\AwsException;

class ServiceAwsRag
{
    private BedrockAgentRuntimeClient $client;
    private string $knowledgeBaseId;
    private string $modelArn;

    public function __construct(?BedrockAgentRuntimeClient $client = null)
    {
        $credentials = json_decode(file_get_contents(__DIR__ . '/../../../_secret/private.json'), true);

        $region = getenv('AWS_REGION') ?: 'eu-central-1';
        $this->knowledgeBaseId = $credentials['knowledgeBaseId'];
        // Model ARN pro retrieveAndGenerate, např. arn:aws:bedrock:eu-central-1::foundation-model/anthropic.claude-3-haiku-20240307-v1:0
        $this->modelArn = getenv('BEDROCK_MODEL_ARN') ?: 'arn:aws:bedrock:' . $region . '::foundation-model/anthropic.claude-3-haiku-20240307-v1:0';
        

        
        $this->client = $client ?: new BedrockAgentRuntimeClient([
            'version' => 'latest',
            'region' => $region,
            'credentials' => [
                'key' => $credentials['key'],
                'secret' => $credentials['secret'],
            ],
        ]);
    }

    /**
     * Provede RAG (získání dat z KB a vygenerování odpovědi pomocí LLM).
     *
     * @param string $input Dotaz uživatele.
     * @param string $workshop Název workshopu pro filtraci (meta key 'customerId').
     * @return string Odpověď z LLM podložená daty z Knowledge Base.
     * @throws \RuntimeException Pokud volání selže.
     */
    public function getRag(string $input, string $workshop = 'workshop'): string
    {
        try {
            $knowledgeBaseConfiguration = [
                'knowledgeBaseId' => $this->knowledgeBaseId,
                'modelArn' => $this->modelArn,
                'retrievalConfiguration' => [
                    'vectorSearchConfiguration' => [
                        'filter' => [
                            'equals' => [
                                'key' => 'customerId',
                                'value' => $workshop,
                            ],
                        ],
                    ],
                ],
            ];

            $result = $this->client->retrieveAndGenerate([
                'input' => [
                    'text' => $input,
                ],
                'retrieveAndGenerateConfiguration' => [
                    'type' => 'KNOWLEDGE_BASE',
                    'knowledgeBaseConfiguration' => $knowledgeBaseConfiguration,
                ],
            ]);

            \DebugRegistry::set($result->toArray());
            return $result->get('output')['text'] ?? '';
        } catch (AwsException $e) {
            \DebugRegistry::set(['_error' => $e->getAwsErrorMessage()]);
            throw new \RuntimeException('Chyba při volání AWS Bedrock RAG: ' . $e->getAwsErrorMessage(), 0, $e);
        } catch (\Throwable $e) {
            \DebugRegistry::set(['_error' => $e->getMessage()]);
            throw new \RuntimeException('Chyba při zpracování RAG odpovědi: ' . $e->getMessage(), 0, $e);
        }
    }
}
