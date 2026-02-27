<?php

namespace PphWorkshop06\Rag;

class Service
{
    public function __construct(private ServiceAwsRag $_ragService, private ServiceAwsKnowledgeBase $_knowledgeBaseService)
    {
    }

    public function getRag(string $message, string $workshop = 'workshop'): string
    {
        return $this->_ragService->getRag($message, $workshop);
    }

    public function getRetrieve(string $message, string $workshop = 'workshop'): array
    {
        return $this->_knowledgeBaseService->retrieve($message, workshop: $workshop);
    }

}
