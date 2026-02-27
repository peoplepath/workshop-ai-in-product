<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Example 06 - RAG</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php

use DI\Container;
use DI\ContainerBuilder;
use PphWorkshop06\Llm\Service as LlmService;
use PphWorkshop06\Llm\ServiceAzure;
use PphWorkshop06\Llm\ServiceBedrock;
use PphWorkshop06\Llm\ServiceOllama;
use PphWorkshop06\Rag\Service;

require_once __DIR__ . '/vendor/autoload.php';

$timer = microtime(true);
$model = $_GET['model'] ?? 'bedrock';
$message = $_POST['message'] ?? 'Get information about OOP programming';
$searchType = $_POST['searchType'] ?? 'rag_plain';
$promptMode = $_POST['promptMode'] ?? 'default';
$customPrompt = $_POST['customPrompt'] ?? '';
$reasoningEffort = $model === 'azure' ? ($_POST['reasoningEffort'] ?? '') : '';

$versions = match($model) {
    'bedrock' => [
        'anthropic.claude-3-haiku-20240307-v1:0'    => 'Claude 3 Haiku',
        'anthropic.claude-3-5-sonnet-20240620-v1:0' => 'Claude 3.5 Sonnet',
    ],
    'azure' => [
        'pph-gpt-4o-mini'   => 'GPT-4o Mini',
        'pph-gpt-5-nano'    => 'GPT-5 Nano',
        'pph-gpt-5-mini'    => 'GPT-5 Mini',
        'pph-gpt-5-chat'    => 'GPT-5 Chat',
        'pph-gpt-5.1-chat'  => 'GPT-5.1 Chat',
    ],
    'ollama' => [
        'qwen2.5:3b-instruct' => 'Qwen 2.5 3B',
        'llama3.2:3b'         => 'Llama 3.2 3B',
        'llama3.1:8b'         => 'Llama 3.1 8B',
    ],
    default => [],
};
$version = $_POST['version'] ?? array_key_first($versions);

echo '<div class="container">';
echo '<nav class="nav-bar">';
echo '<strong>🤖 Selected Model:</strong> <span class="badge primary">' . strtoupper($model) . '</span>';
echo '<a href="?model=bedrock" ' . ($model === 'bedrock' ? 'class="active"' : '') . '>AWS Bedrock</a>';
echo '<a href="?model=ollama" ' . ($model === 'ollama' ? 'class="active"' : '') . '>Ollama</a>';
echo '<a href="?model=azure" ' . ($model === 'azure' ? 'class="active"' : '') . '>Azure OpenAI</a>';
echo '<a href="index.php" class="back-link">← Back to Index</a>';
echo '</nav>';

echo '<div class="content">';
echo '<h1>Example 06 - RAG (Retrieval Augmented Generation)</h1>';
echo '<p>Pokročilá práce s embeddingy a AWS Knowledge Base. Retrieve a RAG metody pro vyhledávání v dokumentech.</p>';
echo '<hr>';

$isLlmType = in_array($searchType, ['rag_improved', 'retrieve_improved']);
echo '<form class="form-section" method="post" action="?model=' . htmlspecialchars($model) . '">';
echo '<label for="message">Query:</label>';
echo '<input type="text" id="message" name="message" value="' . htmlspecialchars($message) . '">';
echo '<label for="searchType">Search type:</label>';
echo '<select id="searchType" name="searchType">';
echo '<option value="rag_plain"'        . ($searchType === 'rag_plain'        ? ' selected' : '') . '>RAG Plain</option>';
echo '<option value="rag_improved"'     . ($searchType === 'rag_improved'     ? ' selected' : '') . '>RAG Improved (+ LLM)</option>';
echo '<option value="retrieve_plain"'   . ($searchType === 'retrieve_plain'   ? ' selected' : '') . '>Retrieve Plain</option>';
echo '<option value="retrieve_improved"'. ($searchType === 'retrieve_improved'? ' selected' : '') . '>Retrieve Improved (+ LLM)</option>';
echo '</select>';
echo '<div id="modelSection"' . (!$isLlmType ? ' style="display:none"' : '') . '>';
if (count($versions) > 1) {
    echo '<label for="version">Model version:</label>';
    echo '<select id="version" name="version">';
    foreach ($versions as $id => $label) {
        echo '<option value="' . htmlspecialchars($id) . '"' . ($version === $id ? ' selected' : '') . '>' . htmlspecialchars($label) . '</option>';
    }
    echo '</select>';
}
if ($model === 'azure') {
    $effortMap = [
        'pph-gpt-5-nano'   => ['minimal', 'low', 'medium', 'high'],
        'pph-gpt-5-mini'   => ['minimal', 'low', 'medium', 'high'],
        'pph-gpt-5.1-chat' => ['none', 'minimal', 'low', 'medium', 'high'],
    ];
    $currentEfforts = $effortMap[$version] ?? null;
    echo '<label for="reasoningEffort">Reasoning Effort:</label>';
    echo '<select id="reasoningEffort" name="reasoningEffort"' . ($currentEfforts === null ? ' disabled' : '') . '>';
    echo '<option value=""' . ($reasoningEffort === '' ? ' selected' : '') . '>(disabled)</option>';
    foreach (['none', 'minimal', 'low', 'medium', 'high'] as $effort) {
        echo '<option value="' . $effort . '"' . ($reasoningEffort === $effort ? ' selected' : '') . '>' . $effort . '</option>';
    }
    echo '</select>';
}
echo '</div>'; // modelSection
echo '<div class="prompt-section"' . (!$isLlmType ? ' style="display:none"' : '') . ' id="promptSection">';
echo '<label for="promptMode">System Prompt:</label>';
echo '<select id="promptMode" name="promptMode">';
echo '<option value="default"' . ($promptMode === 'default' ? ' selected' : '') . '>Default</option>';
echo '<option value="alternative"' . ($promptMode === 'alternative' ? ' selected' : '') . '>Alternative</option>';
echo '<option value="custom"' . ($promptMode === 'custom' ? ' selected' : '') . '>Custom...</option>';
echo '</select>';
echo '<div class="prompt-section-textarea" id="promptContainer">';
$promptTextareaContent = match($promptMode) {
    'alternative' => \PphWorkshop06\Llm\Service::SYSTEM_PROMPT_ALTERNATIVE,
    'custom'      => $customPrompt,
    default       => \PphWorkshop06\Llm\Service::SYSTEM_PROMPT,
};
$promptReadonly = $promptMode !== 'custom' ? ' readonly' : '';
echo '<textarea id="promptText" name="customPrompt" rows="5"' . $promptReadonly . '>' . htmlspecialchars($promptTextareaContent) . '</textarea>';
echo '</div>';
echo '</div>';
echo '<button type="submit">&#9654; Run</button>';
echo '</form>';
echo '<script>';
echo '(function(){';
echo 'var altPrompt=' . json_encode(\PphWorkshop06\Llm\Service::SYSTEM_PROMPT_ALTERNATIVE) . ';';
echo 'var sel=document.getElementById("promptMode");';
echo 'var ta=document.getElementById("promptText");';
echo 'var defPrompt=' . json_encode(\PphWorkshop06\Llm\Service::SYSTEM_PROMPT) . ';';
echo 'sel.onchange=function(){';
echo '  if(this.value==="default"){ta.value=defPrompt;ta.readOnly=true;}';
echo '  else if(this.value==="alternative"){ta.value=altPrompt;ta.readOnly=true;}';
echo '  else{ta.readOnly=false;}';
echo '};';
echo 'var searchTypeSel=document.getElementById("searchType");';
echo 'var promptSection=document.getElementById("promptSection");';
echo 'var modelSection=document.getElementById("modelSection");';
echo 'var llmTypes=["rag_improved","retrieve_improved"];';
echo 'searchTypeSel.onchange=function(){';
echo '  var isLlm=llmTypes.indexOf(this.value)!==-1;';
echo '  promptSection.style.display=isLlm?"":"none";';
echo '  modelSection.style.display=isLlm?"":"none";';
echo '};';
echo '})();';
if ($model === 'azure') {
    $effortMapJs = [
        'pph-gpt-5-nano'   => ['minimal', 'low', 'medium', 'high'],
        'pph-gpt-5-mini'   => ['minimal', 'low', 'medium', 'high'],
        'pph-gpt-5.1-chat' => ['none', 'minimal', 'low', 'medium', 'high'],
    ];
    echo '(function(){';
    echo 'var effortMap=' . json_encode($effortMapJs) . ';';
    echo 'var verSel=document.getElementById("version");';
    echo 'var effortSel=document.getElementById("reasoningEffort");';
    echo 'function updateEffort(){if(!verSel||!effortSel)return;';
    echo 'var supported=effortMap[verSel.value]||null;';
    echo 'effortSel.disabled=supported===null;';
    echo 'var cur=effortSel.value;';
    echo 'while(effortSel.options.length>0)effortSel.remove(0);';
    echo 'var o=document.createElement("option");o.value="";o.textContent="(disabled)";effortSel.appendChild(o);';
    echo 'if(supported){supported.forEach(function(e){var o=document.createElement("option");o.value=e;o.textContent=e;effortSel.appendChild(o);});}';
    echo 'if(cur&&supported&&supported.indexOf(cur)!==-1)effortSel.value=cur;}';
    echo 'if(verSel)verSel.addEventListener("change",updateEffort);';
    echo 'updateEffort();';
    echo '})();';
}
echo '</script>';

if (!empty($version)) {
    match($model) {
        'bedrock' => putenv('BEDROCK_MODEL_ID=' . $version),
        'azure'   => putenv('AZURE_OPENAI_DEPLOYMENT_ID=' . $version),
        'ollama'  => putenv('OLLAMA_MODEL=' . $version),
        default   => null,
    };
}
if ($model === 'azure' && $reasoningEffort !== '') {
    putenv('AZURE_OPENAI_REASONING_EFFORT=' . $reasoningEffort);
}

match($promptMode) {
    'alternative' => \PphWorkshop06\Llm\Service::setSystemPrompt(\PphWorkshop06\Llm\Service::SYSTEM_PROMPT_ALTERNATIVE),
    'custom'      => \PphWorkshop06\Llm\Service::setSystemPrompt(trim($customPrompt) ?: null),
    default       => \PphWorkshop06\Llm\Service::setSystemPrompt(null),
};

$builder = new ContainerBuilder();
$container = $builder->build();

function output(string $text, bool $headline=false) {
    if (PHP_SAPI === 'cli') {
        if ($headline) {
            echo "\033[1m".$text."\033[0m";
        } else {
            echo $text;
        }
        flush();
        return;
    }

    if ($headline) {
        echo '<div class="output-section headline">' . nl2br(htmlspecialchars($text)) . '</div>';
    } else {
        echo '<div class="output-section">' . nl2br(htmlspecialchars($text)) . '</div>';
    }
    flush();
}

function RagPlain(Container $container, string $message) {
    echo '<h2>🔍 RAG Plain</h2>';
    $rag = $container->get(Service::class);

    echo '<div class="input-display">📝 <strong>Query:</strong> ' . htmlspecialchars($message) . '</div>';

    $result = $rag->getRag($message);

    echo '<h3>Response:</h3>';
    echo \aiDebugHtml($result);
}

function RetrievePlain(Container $container, string $message) {
    echo '<h2>🔍 Retrieve Plain</h2>';
    $rag = $container->get(Service::class);

    echo '<div class="input-display">📝 <strong>Query:</strong> ' . htmlspecialchars($message) . '</div>';

    $result = $rag->getRetrieve($message);

    echo '<h3>Retrieved Documents:</h3>';
    foreach ($result as $index => $item) {
        $score = isset($item['score']) ? round((float)$item['score'], 4) : null;
        echo '<div class="result-box info">';
        echo '<strong>📄 Document ' . ($index + 1) . ':</strong> ' . htmlspecialchars($item['metadata']['title']);
        if ($score !== null) {
            echo ' <span style="margin-left:1em;color:#555;font-size:0.9em;">score: <strong>' . $score . '</strong></span>';
        }
        echo '</div>';
    }
}

function RetrieveImproved(Container $container, string $model = 'bedrock', string $message = 'Get information about OOP programming')
{
    echo '<h2>🔍 Retrieve Improved</h2>';

    switch ($model) {
        case 'ollama':
            $llm = $container->get(ServiceOllama::class);
            break;
        case 'azure':
            $llm = $container->get(ServiceAzure::class);
            break;
        case 'bedrock':
        default:
            $llm = $container->get(ServiceBedrock::class);
            break;
    }

    echo '<div class="input-display">📝 <strong>Original Query:</strong> ' . htmlspecialchars($message) . '</div>';

    $improvedMessage = $llm->getImprovedMessage($message);
    echo '<div class="result-box success"><strong>✨ Improved Query:</strong> ' . nl2br(htmlspecialchars($improvedMessage)) . \aiDebugInlineHtml() . '</div>';

    $rag = $container->get(Service::class);
    $result = $rag->getRetrieve($message);

    echo '<h3>Retrieved Documents:</h3>';
    foreach ($result as $index => $item) {
        $score = isset($item['score']) ? round((float)$item['score'], 4) : null;
        echo '<div class="result-box info">';
        echo '<strong>📄 Document ' . ($index + 1) . ':</strong> ' . htmlspecialchars($item['metadata']['title']);
        if ($score !== null) {
            echo ' <span style="margin-left:1em;color:#555;font-size:0.9em;">score: <strong>' . $score . '</strong></span>';
        }
        echo '</div>';
    }
}

function RagImproved(Container $container, string $model = 'bedrock', string $message = 'Get information about OOP programming') {
    echo '<h2>🔍 RAG Improved</h2>';
    $rag = $container->get(Service::class);

    switch ($model) {
        case 'ollama':
            $llm = $container->get(ServiceOllama::class);
            break;
        case 'azure':
            $llm = $container->get(ServiceAzure::class);
            break;
        case 'bedrock':
        default:
            $llm = $container->get(ServiceBedrock::class);
            break;
    }

    echo '<div class="input-display">📝 <strong>Original Query:</strong> ' . htmlspecialchars($message) . '</div>';

    $improvedMessage = $llm->getImprovedMessage($message);
    echo '<div class="result-box success"><strong>✨ Improved Query:</strong> ' . nl2br(htmlspecialchars($improvedMessage)) . \aiDebugInlineHtml() . '</div>';

    $result = $rag->getRag($message);

    echo '<h3>RAG Response:</h3>';
    echo \aiDebugHtml($result);
}

try {
    match($searchType) {
        'rag_plain'        => RagPlain($container, $message),
        'retrieve_improved'=> RetrieveImproved($container, $model, $message),
        'rag_improved'     => RagImproved($container, $model, $message),
        default            => RetrievePlain($container, $message),
    };

    echo '<div class="execution-time">⏱️ Done in ' . round((microtime(true) - $timer), 2) . ' seconds</div>';

} catch (\Exception $e) {
    echo \aiErrorHtml($e->getMessage());
}

echo '</div>'; // content
echo '</div>'; // container
?>
</body>
</html>
