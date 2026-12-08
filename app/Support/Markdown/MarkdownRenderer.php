<?php

namespace App\Support\Markdown;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\StringContainerHelper;

/**
 * Renders guide Markdown to HTML, GitBook style.
 *
 * Besides GitHub-flavoured Markdown it understands:
 *  - GitBook blocks: {% hint style="info|success|warning|danger" %}, {% tabs %}/{% tab title="" %},
 *    {% stepper %}/{% step %}, {% embed url="" %} (YouTube, Vimeo and Loom play inline)
 *  - GitHub alerts: > [!NOTE], > [!TIP], > [!IMPORTANT], > [!WARNING], > [!CAUTION]
 *  - Code fences with a title: ```php title="routes/web.php"
 *
 * Raw HTML in the Markdown is escaped, so content created over MCP can't inject scripts.
 */
class MarkdownRenderer
{
    private const HINT_STYLES = ['info', 'success', 'warning', 'danger'];

    private const ALERT_MAP = [
        'note' => 'info',
        'info' => 'info',
        'important' => 'info',
        'tip' => 'success',
        'success' => 'success',
        'warning' => 'warning',
        'caution' => 'danger',
        'danger' => 'danger',
    ];

    /** @var array<string, string> */
    private array $blocks = [];

    private string $token = '';

    /**
     * @return array{html: string, toc: list<array{id: string, text: string, level: int}>}
     */
    public function render(string $markdown): array
    {
        $this->blocks = [];
        $this->token = 'KBX'.bin2hex(random_bytes(4));

        $toc = [];
        $html = $this->renderFragment($markdown, $toc);

        // Placeholders can nest (a hint inside a tab), so substitute until stable.
        for ($i = 0; $i < 5 && str_contains($html, $this->token); $i++) {
            $html = preg_replace_callback(
                '/(?:<p>)?('.$this->token.'\d+X)(?:<\/p>)?/',
                fn ($m) => $this->blocks[$m[1]] ?? '',
                $html,
            );
        }

        return ['html' => trim($html), 'toc' => $toc];
    }

    /**
     * @param  list<array{id: string, text: string, level: int}>|null  $toc
     */
    private function renderFragment(string $markdown, ?array &$toc = null): string
    {
        $markdown = str_replace(["\r\n", "\r"], "\n", $markdown);
        $markdown = $this->extractTabs($markdown);
        $markdown = $this->extractSteppers($markdown);
        $markdown = $this->extractHints($markdown);
        $markdown = $this->extractAlerts($markdown);
        $markdown = $this->extractEmbeds($markdown);

        $headings = [];
        $converter = $this->converter($headings);
        $html = (string) $converter->convert($markdown);

        if ($toc !== null) {
            $toc = $headings;
        }

        return $html;
    }

    /**
     * @param  list<array{id: string, text: string, level: int}>  $headings
     */
    private function converter(array &$headings): MarkdownConverter
    {
        $environment = new Environment([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 50,
            'heading_permalink' => [
                'html_class' => 'heading-anchor',
                'id_prefix' => '',
                'fragment_prefix' => '',
                'apply_id_to_heading' => true,
                'insert' => 'after',
                'symbol' => '#',
                'title' => 'Link to this section',
            ],
            'table' => [
                // Wrapped so the box can scroll sideways on phones while the table fills its width.
                'wrap' => ['enabled' => true, 'tag' => 'div', 'attributes' => ['class' => 'kb-table']],
            ],
            'external_link' => [
                'internal_hosts' => [parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost'],
                'open_in_new_window' => true,
                'noopener' => 'external',
                'noreferrer' => 'external',
            ],
        ]);

        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new GithubFlavoredMarkdownExtension);
        $environment->addExtension(new HeadingPermalinkExtension);
        $environment->addExtension(new ExternalLinkExtension);
        $environment->addRenderer(FencedCode::class, new CodeBlockRenderer, 10);

        $environment->addEventListener(DocumentParsedEvent::class, function (DocumentParsedEvent $event) use (&$headings) {
            foreach ($event->getDocument()->iterator() as $node) {
                if (! $node instanceof Heading || $node->getLevel() < 2 || $node->getLevel() > 3) {
                    continue;
                }

                $id = $node->data->get('attributes/id', null);
                $text = trim(StringContainerHelper::getChildText($node));

                if ($id && $text !== '' && $text !== '#') {
                    $headings[] = ['id' => (string) $id, 'text' => rtrim($text, '#'), 'level' => $node->getLevel()];
                }
            }
        }, -500);

        return new MarkdownConverter($environment);
    }

    private function placeholder(string $html): string
    {
        $key = $this->token.count($this->blocks).'X';
        $this->blocks[$key] = $html;

        return "\n\n".$key."\n\n";
    }

    private function extractTabs(string $markdown): string
    {
        return preg_replace_callback('/\{%\s*tabs\s*%\}(.*?)\{%\s*endtabs\s*%\}/s', function ($m) {
            preg_match_all('/\{%\s*tab\s+title="([^"]*)"\s*%\}(.*?)\{%\s*endtab\s*%\}/s', $m[1], $tabs, PREG_SET_ORDER);

            if ($tabs === []) {
                return $m[0];
            }

            $buttons = '';
            $panels = '';

            foreach ($tabs as $i => $tab) {
                $title = e(trim($tab[1]));
                $active = $i === 0 ? ' data-active' : '';
                $buttons .= '<button type="button" class="kb-tab" data-tab="'.$i.'"'.$active.'>'.$title.'</button>';
                $panels .= '<div class="kb-tab-panel" data-panel="'.$i.'"'.$active.'>'.$this->renderFragment($this->dedent($tab[2])).'</div>';
            }

            return $this->placeholder('<div class="kb-tabs"><div class="kb-tab-list" role="tablist">'.$buttons.'</div>'.$panels.'</div>');
        }, $markdown) ?? $markdown;
    }

    private function extractSteppers(string $markdown): string
    {
        return preg_replace_callback('/\{%\s*stepper\s*%\}(.*?)\{%\s*endstepper\s*%\}/s', function ($m) {
            preg_match_all('/\{%\s*step\s*%\}(.*?)\{%\s*endstep\s*%\}/s', $m[1], $steps, PREG_SET_ORDER);

            if ($steps === []) {
                return $m[0];
            }

            $html = '<ol class="kb-stepper">';
            foreach ($steps as $i => $step) {
                $html .= '<li class="kb-step"><span class="kb-step-number">'.($i + 1).'</span><div class="kb-step-body">'
                    .$this->renderFragment($this->dedent($step[1])).'</div></li>';
            }

            return $this->placeholder($html.'</ol>');
        }, $markdown) ?? $markdown;
    }

    private function extractHints(string $markdown): string
    {
        return preg_replace_callback('/\{%\s*hint\s+style="(\w+)"\s*%\}(.*?)\{%\s*endhint\s*%\}/s', function ($m) {
            $style = in_array($m[1], self::HINT_STYLES, true) ? $m[1] : 'info';

            return $this->placeholder($this->hint($style, $this->renderFragment($this->dedent($m[2]))));
        }, $markdown) ?? $markdown;
    }

    /**
     * GitHub style alerts: a blockquote whose first line is [!TYPE].
     */
    private function extractAlerts(string $markdown): string
    {
        return preg_replace_callback('/^>[ \t]*\[!(\w+)\][ \t]*(.*)\n((?:>.*(?:\n|$))*)/m', function ($m) {
            $type = strtolower($m[1]);

            if (! isset(self::ALERT_MAP[$type])) {
                return $m[0];
            }

            $body = preg_replace('/^>[ \t]?/m', '', $m[3]);
            $body = trim($m[2]) !== '' ? '**'.trim($m[2])."**\n\n".$body : $body;

            return $this->placeholder($this->hint(self::ALERT_MAP[$type], $this->renderFragment((string) $body)));
        }, $markdown) ?? $markdown;
    }

    private function extractEmbeds(string $markdown): string
    {
        return preg_replace_callback('/\{%\s*embed\s+url="([^"]+)"\s*%\}(?:\s*\{%\s*endembed\s*%\})?/', function ($m) {
            $url = $m[1];

            if (! preg_match('#^https?://#i', $url)) {
                return '';
            }

            if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([\w-]{6,})#', $url, $yt)) {
                return $this->placeholder('<div class="kb-embed kb-embed-video"><iframe src="https://www.youtube-nocookie.com/embed/'.e($yt[1]).'" title="YouTube video" loading="lazy" allowfullscreen allow="accelerometer; clipboard-write; encrypted-media; picture-in-picture"></iframe></div>');
            }

            if (preg_match('#loom\.com/(?:share|embed)/([a-f0-9]{16,64})#i', $url, $lm)) {
                return $this->placeholder('<div class="kb-embed kb-embed-video"><iframe src="https://www.loom.com/embed/'.e($lm[1]).'?hide_owner=true&hide_share=true&hideEmbedTopBar=true" title="Loom video" loading="lazy" allowfullscreen allow="fullscreen; picture-in-picture"></iframe></div>');
            }

            if (preg_match('#vimeo\.com/(\d+)#', $url, $vm)) {
                return $this->placeholder('<div class="kb-embed kb-embed-video"><iframe src="https://player.vimeo.com/video/'.e($vm[1]).'" title="Vimeo video" loading="lazy" allowfullscreen></iframe></div>');
            }

            $host = parse_url($url, PHP_URL_HOST) ?: $url;

            return $this->placeholder('<a class="kb-embed kb-embed-link" href="'.e($url).'" target="_blank" rel="noopener noreferrer"><span class="kb-embed-host">'.e($host).'</span><span class="kb-embed-url">'.e($url).'</span></a>');
        }, $markdown) ?? $markdown;
    }

    private function hint(string $style, string $innerHtml): string
    {
        return '<div class="kb-hint kb-hint-'.$style.'" role="note"><span class="kb-hint-icon" aria-hidden="true"></span><div class="kb-hint-body">'.$innerHtml.'</div></div>';
    }

    /**
     * Remove common leading indentation so indented block content isn't treated as a code block.
     */
    private function dedent(string $text): string
    {
        $lines = explode("\n", trim($text, "\n"));
        $indents = [];

        foreach ($lines as $line) {
            if (trim($line) !== '') {
                $indents[] = strlen($line) - strlen(ltrim($line, " \t"));
            }
        }

        $min = $indents === [] ? 0 : min($indents);

        return implode("\n", array_map(fn ($l) => substr($l, min($min, strlen($l))), $lines));
    }
}
