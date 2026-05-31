<?php
namespace MB\Support\HtmlCleaner\Engine;

use DOMDocument;
use DOMNode;
use MB\Support\HtmlCleaner\Contracts\{EngineInterface, OutputMode, RuleInterface};

final class DOMDocumentEngine implements EngineInterface
{
    private OutputMode $outputMode = OutputMode::FRAGMENT;

    /** @var array<int,RuleInterface> */
    private array $rules = [];

    public function __construct(protected $encoding = 'utf-8')
    {}

    public function rule(RuleInterface $rule): self
    {
        $this->rules[] = $rule;
        usort($this->rules, fn($a,$b) => $b->priority() <=> $a->priority());
        return $this;
    }

    public function clean(string $html): string
    {
        $dom = new DOMDocument('1.0', strtoupper($this->encoding));
        $dom->substituteEntities = false;

        libxml_use_internal_errors(true);
        // Prepend an XML processing instruction so libxml detects the encoding
        // (replacing the deprecated mb_convert_encoding(..., 'HTML-ENTITIES'))
        // and parses top-level sibling elements correctly under NOIMPLIED.
        $dom->loadHTML(
            '<?xml encoding="' . $this->encoding . '"?>' . $html,
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();

        // Drop the helper processing instruction injected above.
        foreach (iterator_to_array($dom->childNodes) as $child) {
            if ($child->nodeType === XML_PI_NODE) {
                $dom->removeChild($child);
            }
        }

        $this->walk($dom);

        return match ($this->outputMode) {
            OutputMode::FRAGMENT => $this->renderFragment($dom),
            OutputMode::DOCUMENT => $this->renderDocument($dom),
        };
    }

    public function output(OutputMode $mode): self
    {
        $this->outputMode = $mode;
        return $this;
    }

    private function walk(DOMNode $node): void
    {
        // Depth-first, children before the node itself. Processing the subtree
        // first guarantees that structural transforms which relocate or drop a
        // node (unwrap/replace/wrap/remove) cannot make its descendants escape
        // the rule pipeline, regardless of the order rules were declared in.
        foreach (iterator_to_array($node->childNodes) as $child) {
            $this->walk($child);
        }

        foreach ($this->rules as $rule) {
            // A rule returning true has consumed the node: stop offering it to
            // lower-priority rules. Returning false lets the next rule run too.
            if ($rule->supports($node) && $rule->apply($node)) {
                break;
            }
        }
    }

    private function renderFragment(DOMDocument $dom): string
    {
        // Under LIBXML_HTML_NOIMPLIED there is usually no <body>; render the
        // document's top-level nodes directly, falling back to <body> children
        // when a full document was supplied.
        $body = $dom->getElementsByTagName('body')->item(0);
        $container = $body ?? $dom;

        $html = '';

        foreach ($container->childNodes as $child) {
            $html .= $dom->saveHTML($child);
        }

        return $this->normalize($html);
    }

    private function renderDocument(DOMDocument $dom): string
    {
        if (!$dom->doctype) {
            $dom->encoding = $this->encoding;
            $doctype = $dom->implementation->createDocumentType('html');
            $dom->insertBefore($doctype, $dom->firstChild);
        }

        return $this->normalize($dom->saveHTML());
    }

    private function normalize(string $html): string
    {
        // libxml emits non-ASCII characters as numeric entities once the source
        // encoding is known; decode them back to literal UTF-8 for the output.
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, $this->encoding);

        return str_replace(["\n", "\r"], "", $html);
    }
}
