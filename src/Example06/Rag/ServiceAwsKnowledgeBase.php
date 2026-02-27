<?php

namespace PphWorkshop06\Rag;

use Aws\BedrockAgentRuntime\BedrockAgentRuntimeClient;
use Aws\Exception\AwsException;

class ServiceAwsKnowledgeBase
{
    private BedrockAgentRuntimeClient $client;
    private string $knowledgeBaseId;

    public function __construct(?BedrockAgentRuntimeClient $client = null)
    {
        $credentials = json_decode(file_get_contents(__DIR__ . '/../../../_secret/private.json'), true);

        $region = getenv('AWS_REGION') ?: 'eu-central-1';
        $this->knowledgeBaseId = $credentials['knowledgeBaseId'];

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
     * Načte dokumenty z AWS Knowledge Base bez LLM.
     *
     * @param string $query Vyhledávací dotaz.
     * @param int $numberOfResults Počet výsledků.
     * @param string $workshop Název workshopu pro filtraci (meta key 'customerId').
     * @return array Seznam nalezených dokumentů/úryvků.
     * @throws \RuntimeException Pokud volání selže.
     */
    public function retrieve(string $query, int $numberOfResults = 5, string $workshop = 'workshop'): array
    {
        try {
            $retrievalConfiguration = [
                'vectorSearchConfiguration' => [
                    'numberOfResults' => $numberOfResults,
                    'filter' => [
                        'equals' => [
                            'key' => 'customerId',
                            'value' => $workshop,
                        ],
                    ],
                ],
            ];

            $result = $this->client->retrieve([
                'knowledgeBaseId' => $this->knowledgeBaseId,
                'retrievalQuery' => [
                    'text' => $query,
                ],
                'retrievalConfiguration' => $retrievalConfiguration,
            ]);

            return $result->get('retrievalResults') ?: [];
        } catch (AwsException $e) {
            throw new \RuntimeException('Chyba při volání AWS Knowledge Base (retrieve): ' . $e->getAwsErrorMessage(), 0, $e);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Chyba při zpracování odpovědi z AWS Knowledge Base: ' . $e->getMessage(), 0, $e);
        }
    }
}
