<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Workshop - Rozcestník</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            width: 100%;
        }

        h1 {
            color: white;
            text-align: center;
            margin-bottom: 40px;
            font-size: 3em;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }

        .projects-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .project-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .project-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.3);
        }

        .project-number {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            text-align: center;
            line-height: 50px;
            font-size: 1.5em;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .project-title {
            font-size: 1.5em;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }

        .project-description {
            color: #666;
            line-height: 1.6;
            font-size: 0.95em;
        }

        .footer {
            text-align: center;
            color: white;
            margin-top: 30px;
            padding: 20px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
        }

        .footer a {
            color: white;
            text-decoration: none;
            font-weight: bold;
        }

        .footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🤖 AI Workshop</h1>

        <div class="projects-grid">
            <a href="index01.php" class="project-card">
                <div class="project-number">01</div>
                <div class="project-title">LLM Basics</div>
                <div class="project-description">
                    Základní práce s LLM modely. Ukázka použití Ollama, AWS Bedrock a Azure OpenAI pro korekci textu.
                </div>
            </a>

            <a href="index02.php" class="project-card">
                <div class="project-number">02</div>
                <div class="project-title">LLM Append Text</div>
                <div class="project-description">
                    Rozšiřování textu pomocí LLM. Demonstrace rozdílu mezi one-prompt a system-prompt přístupy včetně prompt injection testů.
                </div>
            </a>

            <a href="index03.php" class="project-card">
                <div class="project-number">03</div>
                <div class="project-title">Prevent Prompt Injection</div>
                <div class="project-description">
                    Ochrana proti prompt injection útokům. Porovnání bezpečnostních metod a validace uživatelského vstupu.
                </div>
            </a>

            <a href="index04.php" class="project-card">
                <div class="project-number">04</div>
                <div class="project-title">Text Matching</div>
                <div class="project-description">
                    Extrakce strukturovaných dat z textu a matching uživatelských profilů s aktivitami pomocí LLM.
                </div>
            </a>

            <a href="index06.php" class="project-card">
                <div class="project-number">06</div>
                <div class="project-title">RAG (Retrieval Augmented Generation)</div>
                <div class="project-description">
                    Pokročilá práce s embeddingy a AWS Knowledge Base. Retrieve a RAG metody pro vyhledávání v dokumentech.
                </div>
            </a>
        </div>

        <div class="footer">
            <p><strong>Autor:</strong> Jiri Stepina | <a href="mailto:jiri.stepina@peoplepath.com">jiri.stepina@peoplepath.com</a></p>
            <p style="margin-top: 10px;">Workshop zaměřený na praktické použití AI a LLM modelů v PHP</p>
        </div>
    </div>
</body>
</html>
