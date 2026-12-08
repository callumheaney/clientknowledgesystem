<?php

namespace App\Support\Markdown;

use InvalidArgumentException;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use Tempest\Highlight\Highlighter;
use Throwable;

/**
 * Code blocks with syntax highlighting, an optional title and a copy button.
 */
class CodeBlockRenderer implements NodeRendererInterface
{
    private const LANGUAGE_LABELS = [
        'php' => 'PHP', 'js' => 'JavaScript', 'javascript' => 'JavaScript', 'ts' => 'TypeScript',
        'typescript' => 'TypeScript', 'json' => 'JSON', 'html' => 'HTML', 'css' => 'CSS', 'bash' => 'Bash',
        'sh' => 'Shell', 'shell' => 'Shell', 'sql' => 'SQL', 'yaml' => 'YAML', 'yml' => 'YAML', 'xml' => 'XML',
        'blade' => 'Blade', 'twig' => 'Twig', 'md' => 'Markdown', 'markdown' => 'Markdown', 'txt' => 'Text',
        'text' => 'Text', 'python' => 'Python', 'py' => 'Python',
    ];

    public function __construct(private ?Highlighter $highlighter = null)
    {
        $this->highlighter ??= new Highlighter;
    }

    public function render(Node $node, ChildNodeRendererInterface $childRenderer): string
    {
        if (! $node instanceof FencedCode) {
            throw new InvalidArgumentException('Block must be instance of '.FencedCode::class);
        }

        $info = trim((string) $node->getInfo());
        $language = strtolower(preg_split('/\s+/', $info)[0] ?? '') ?: 'txt';
        $language = preg_replace('/[^a-z0-9+#-]/', '', $language) ?: 'txt';

        $title = null;
        if (preg_match('/title\s*=\s*"([^"]+)"/', $info, $m) || preg_match("/title\s*=\s*'([^']+)'/", $info, $m)) {
            $title = $m[1];
        }

        try {
            $code = $this->highlighter->parse($node->getLiteral(), $language === 'sh' ? 'bash' : $language);
        } catch (Throwable) {
            $code = e($node->getLiteral());
        }

        $label = $title ?? (self::LANGUAGE_LABELS[$language] ?? strtoupper($language));

        return '<div class="kb-code">'
            .'<div class="kb-code-header"><span class="kb-code-title">'.e($label).'</span>'
            .'<button type="button" class="kb-code-copy" data-copy-code aria-label="Copy code">Copy</button></div>'
            .'<pre data-lang="'.e($language).'"><code>'.rtrim($code).'</code></pre>'
            .'</div>';
    }
}
