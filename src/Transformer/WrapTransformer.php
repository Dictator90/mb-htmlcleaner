<?php
namespace MB\Support\HtmlCleaner\Transformer;

use DOMNode;
use MB\Support\HtmlCleaner\Contracts\TransformerInterface;

class WrapTransformer implements TransformerInterface
{
    public function __construct(protected string $tag) {}

    public static function tag(string $tag): self
    {
        return new self($tag);
    }

    public function apply(DOMNode $node): bool
    {
        $doc = $node->ownerDocument;
        $parent = $node->parentNode;
        if (!$doc || !$parent) {
            return false;
        }

        $wrapper = $doc->createElement($this->tag);
        $parent->replaceChild($wrapper, $node);
        $wrapper->appendChild($node);

        return true;
    }
}
