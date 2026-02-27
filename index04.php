<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Example 04 - Text Matching</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php

use DI\Container;
use DI\ContainerBuilder;
use PphWorkshop04\HobbyExporter\ServiceAzure;
use PphWorkshop04\HobbyExporter\ServiceBedrock;
use PphWorkshop04\HobbyExporter\ServiceOllama;

require_once __DIR__ . '/vendor/autoload.php';

$timer = microtime(true);
$model = $_GET['model'] ?? 'bedrock';
$linuxDescription = $_POST['linuxDescription'] ?? file_get_contents(__DIR__ . '/data/linux.txt');
$userDescription = $_POST['userDescription'] ?? file_get_contents(__DIR__ . '/data/joedoe.txt');
$promptMode = $_POST['promptMode'] ?? 'default';
$customPrompt = $_POST['customPrompt'] ?? '';
$exporterPromptMode = $_POST['exporterPromptMode'] ?? 'default';
$exporterCustomPrompt = $_POST['exporterCustomPrompt'] ?? '';
$userMatchPromptMode = $_POST['userMatchPromptMode'] ?? 'default';
$userMatchCustomPrompt = $_POST['userMatchCustomPrompt'] ?? '';
$runMode = $_POST['runMode'] ?? 'direct';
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
echo '<h1>Example 04 - Text Matching</h1>';
echo '<p>Extrakce strukturovaných dat z textu a matching uživatelských profilů s aktivitami pomocí LLM.</p>';
echo '<hr>';

echo '<form class="form-section" method="post" action="?model=' . htmlspecialchars($model) . '">';
echo '<div class="form-row">';
echo '<div class="form-group"><label for="linuxDescription">Activity description:</label>';
echo '<textarea id="linuxDescription" name="linuxDescription" rows="8">' . htmlspecialchars($linuxDescription) . '</textarea></div>';
echo '<div class="form-group"><label for="userDescription">User description:</label>';
echo '<textarea id="userDescription" name="userDescription" rows="8">' . htmlspecialchars($userDescription) . '</textarea></div>';
echo '</div>';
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
echo '<label for="runMode">Run mode:</label>';
echo '<select id="runMode" name="runMode">';
echo '<option value="direct"'   . ($runMode === 'direct'   ? ' selected' : '') . '>Direct Hobby Matching</option>';
echo '<option value="exporter"' . ($runMode === 'exporter' ? ' selected' : '') . '>HobbyExporter + HobbyUserMatch</option>';
echo '<option value="both"'     . ($runMode === 'both'     ? ' selected' : '') . '>Both</option>';
echo '</select>';

// HobbyDirectMatch prompt — skrytý jen při runMode=exporter
$promptTextareaContent = match($promptMode) {
    'alternative' => \PphWorkshop04\HobbyDirectMatch\Service::SYSTEM_PROMPT_ALTERNATIVE,
    'custom'      => $customPrompt,
    default       => \PphWorkshop04\HobbyDirectMatch\Service::SYSTEM_PROMPT,
};
$promptReadonly = $promptMode !== 'custom' ? ' readonly' : '';
$directStyle = $runMode === 'exporter' ? ' style="display:none"' : '';
echo '<div class="prompt-section" id="promptSectionDirect"' . $directStyle . '>';
echo '<label for="promptMode">System Prompt <small>(HobbyDirectMatch)</small>:</label>';
echo '<select id="promptMode" name="promptMode">';
echo '<option value="default"'     . ($promptMode === 'default'     ? ' selected' : '') . '>Default</option>';
echo '<option value="alternative"' . ($promptMode === 'alternative' ? ' selected' : '') . '>Alternative</option>';
echo '<option value="custom"'      . ($promptMode === 'custom'      ? ' selected' : '') . '>Custom...</option>';
echo '</select>';
echo '<div class="prompt-section-textarea">';
echo '<textarea id="promptText" name="customPrompt" rows="6"' . $promptReadonly . '>' . htmlspecialchars($promptTextareaContent) . '</textarea>';
echo '</div>';
echo '</div>';

// HobbyExporter prompt — skrytý jen při runMode=direct
$exporterPromptContent = $exporterPromptMode === 'custom' ? $exporterCustomPrompt : \PphWorkshop04\HobbyExporter\Service::SYSTEM_PROMPT;
$exporterReadonly = $exporterPromptMode !== 'custom' ? ' readonly' : '';
$exporterStyle = $runMode === 'direct' ? ' style="display:none"' : '';
echo '<div class="prompt-section" id="promptSectionExporter"' . $exporterStyle . '>';
echo '<label for="exporterPromptMode">System Prompt <small>(HobbyExporter)</small>:</label>';
echo '<select id="exporterPromptMode" name="exporterPromptMode">';
echo '<option value="default"' . ($exporterPromptMode === 'default' ? ' selected' : '') . '>Default</option>';
echo '<option value="custom"'  . ($exporterPromptMode === 'custom'  ? ' selected' : '') . '>Custom...</option>';
echo '</select>';
echo '<div class="prompt-section-textarea">';
echo '<textarea id="exporterPromptText" name="exporterCustomPrompt" rows="6"' . $exporterReadonly . '>' . htmlspecialchars($exporterPromptContent) . '</textarea>';
echo '</div>';
echo '</div>';

// HobbyUserMatch prompt — skrytý jen při runMode=direct
$userMatchPromptContent = $userMatchPromptMode === 'custom' ? $userMatchCustomPrompt : \PphWorkshop04\HobbyUserMatch\Service::SYSTEM_PROMPT;
$userMatchReadonly = $userMatchPromptMode !== 'custom' ? ' readonly' : '';
echo '<div class="prompt-section" id="promptSectionUserMatch"' . $exporterStyle . '>';
echo '<label for="userMatchPromptMode">System Prompt <small>(HobbyUserMatch)</small>:</label>';
echo '<select id="userMatchPromptMode" name="userMatchPromptMode">';
echo '<option value="default"' . ($userMatchPromptMode === 'default' ? ' selected' : '') . '>Default</option>';
echo '<option value="custom"'  . ($userMatchPromptMode === 'custom'  ? ' selected' : '') . '>Custom...</option>';
echo '</select>';
echo '<div class="prompt-section-textarea">';
echo '<textarea id="userMatchPromptText" name="userMatchCustomPrompt" rows="6"' . $userMatchReadonly . '>' . htmlspecialchars($userMatchPromptContent) . '</textarea>';
echo '</div>';
echo '</div>';

echo '<button type="submit">&#9654; Run</button>';
echo '</form>';
echo '<script>';
echo '(function(){';
echo 'function bindPrompt(selId,taId,def,alt){';
echo '  var sel=document.getElementById(selId),ta=document.getElementById(taId);';
echo '  sel.onchange=function(){';
echo '    if(this.value==="default"){ta.value=def;ta.readOnly=true;}';
echo '    else if(this.value==="alternative"&&alt){ta.value=alt;ta.readOnly=true;}';
echo '    else{ta.readOnly=false;}';
echo '  };';
echo '}';
echo 'bindPrompt("promptMode","promptText",';
echo json_encode(\PphWorkshop04\HobbyDirectMatch\Service::SYSTEM_PROMPT) . ',';
echo json_encode(\PphWorkshop04\HobbyDirectMatch\Service::SYSTEM_PROMPT_ALTERNATIVE) . ');';
echo 'bindPrompt("exporterPromptMode","exporterPromptText",' . json_encode(\PphWorkshop04\HobbyExporter\Service::SYSTEM_PROMPT) . ',null);';
echo 'bindPrompt("userMatchPromptMode","userMatchPromptText",' . json_encode(\PphWorkshop04\HobbyUserMatch\Service::SYSTEM_PROMPT) . ',null);';
echo 'var direct=document.getElementById("promptSectionDirect");';
echo 'var exporter=document.getElementById("promptSectionExporter");';
echo 'var userMatch=document.getElementById("promptSectionUserMatch");';
echo 'document.getElementById("runMode").onchange=function(){';
echo '  var v=this.value;';
echo '  direct.style.display=v==="exporter"?"none":"";';
echo '  exporter.style.display=v==="direct"?"none":"";';
echo '  userMatch.style.display=v==="direct"?"none":"";';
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

if ($runMode !== 'exporter') {
    match($promptMode) {
        'alternative' => \PphWorkshop04\HobbyDirectMatch\Service::setSystemPrompt(\PphWorkshop04\HobbyDirectMatch\Service::SYSTEM_PROMPT_ALTERNATIVE),
        'custom'      => \PphWorkshop04\HobbyDirectMatch\Service::setSystemPrompt(trim($customPrompt) ?: null),
        default       => \PphWorkshop04\HobbyDirectMatch\Service::setSystemPrompt(null),
    };
}
if ($runMode !== 'direct') {
    \PphWorkshop04\HobbyExporter\Service::setSystemPrompt(
        $exporterPromptMode === 'custom' ? (trim($exporterCustomPrompt) ?: null) : null
    );
    \PphWorkshop04\HobbyUserMatch\Service::setSystemPrompt(
        $userMatchPromptMode === 'custom' ? (trim($userMatchCustomPrompt) ?: null) : null
    );
}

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

function hobbyExporter(Container $container, string $model = 'bedrock', string $linuxDescription = '', string $userDescription = '') {
    switch ($model) {
        case 'ollama':
            $HobbyExporter = $container->get(ServiceOllama::class);
            $hobbyUserMatch = $container->get(PphWorkshop04\HobbyUserMatch\ServiceOllama::class);
            break;
        case 'azure':
            $HobbyExporter = $container->get(ServiceAzure::class);
            $hobbyUserMatch = $container->get(PphWorkshop04\HobbyUserMatch\ServiceAzure::class);
            break;
        case 'bedrock':
        default:
            $HobbyExporter = $container->get(ServiceBedrock::class);
            $hobbyUserMatch = $container->get(PphWorkshop04\HobbyUserMatch\ServiceBedrock::class);
            break;
    }

    $hobbyData = $HobbyExporter->getHobbyData($linuxDescription);
    $hobbyData = explode("\n", $hobbyData);
    $result = [];
    foreach ($hobbyData as $item) {
        $item = trim($item);
        if ($item === '') {
            continue;
        }

        $input = 'Activity data: ' . $item . "\n\n" . 'User data: ' . $userDescription;
        $result[$item] = (int) (trim($hobbyUserMatch->isMatch($input)) === 'true');
    }

    echo '<h2>🔗 HobbyExporter + HobbyUserMatch</h2>';
    echo '<h3>Extracted Hobbies &amp; Match Results:</h3>';
    echo '<table class="result-table">';
    echo '<thead><tr><th>Hobby / Activity</th><th>Match</th></tr></thead>';
    echo '<tbody>';
    foreach ($result as $hobby => $match) {
        $badge = $match ? '<span class="badge success">✔ match</span>' : '<span class="badge error">✘ no match</span>';
        echo '<tr><td>' . htmlspecialchars($hobby) . '</td><td>' . $badge . '</td></tr>';
    }
    echo '</tbody></table>';
}

function hobbyDirectMatch(Container $container, string $model = 'bedrock', string $linuxDescription = '', string $userDescription = '')
{
    switch ($model) {
        case 'ollama':
            $HobbyExporter = $container->get(\PphWorkshop04\HobbyDirectMatch\ServiceOllama::class);
            break;
        case 'azure':
            $HobbyExporter = $container->get(\PphWorkshop04\HobbyDirectMatch\ServiceAzure::class);
            break;
        case 'bedrock':
        default:
            $HobbyExporter = $container->get(\PphWorkshop04\HobbyDirectMatch\ServiceBedrock::class);
            break;
    }

    echo '<h2>📊 Direct Hobby Matching</h2>';

    $inputText = 'Activity data: ' . $linuxDescription . "\n\n" . 'Joe Doe data: ' . $userDescription;
    $matchedData = $HobbyExporter->getMatchedData($inputText);

    echo '<h3>Raw Response:</h3>';
    echo \aiDebugHtml($matchedData);

    echo '<h3>Parsed JSON:</h3>';
    $decoded = json_decode($matchedData, true);
    if ($decoded) {
        echo '<pre>';
        echo htmlspecialchars(json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        echo '</pre>';
    } else {
        echo '<div class="result-box error">Failed to parse JSON</div>';
    }
}

if (in_array($runMode, ['direct', 'both'])) {
    try {
        hobbyDirectMatch($container, $model, $linuxDescription, $userDescription);
    } catch (\Exception $e) {
        echo \aiErrorHtml('HobbyDirectMatch: ' . $e->getMessage());
    }
}

if ($runMode === 'both') {
    echo '<hr>';
}

if (in_array($runMode, ['exporter', 'both'])) {
    try {
        hobbyExporter($container, $model, $linuxDescription, $userDescription);
    } catch (\Exception $e) {
        echo \aiErrorHtml('HobbyExporter: ' . $e->getMessage());
    }
}

echo '<div class="execution-time">⏱️ Done in ' . round((microtime(true) - $timer), 2) . ' seconds</div>';

echo '</div>'; // content
echo '</div>'; // container
?>
</body>
</html>
