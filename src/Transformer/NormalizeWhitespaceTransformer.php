<?php
namespace MB\Support\HtmlCleaner\Transformer;

use DOMNode;
use MB\Support\HtmlCleaner\Contracts\TransformerInterface;

class NormalizeWhitespaceTransformer implements TransformerInterface
{
    public function apply(DOMNode $node): bool
    {
        // Operate on the text node itself so the result does not depend on the
        // order siblings/parents are visited in: collapse runs of whitespace
        // (including non-breaking spaces under /u) and drop nodes that hold
        // nothing but whitespace.
        if ($node->nodeType !== XML_TEXT_NODE) {
            return false;
        }

        $collapsed = preg_replace('/\s+/u', ' ', $node->nodeValue);

        if (trim($collapsed) === '') {
            $node->remove();
            return false;
        }

        $node->nodeValue = $collapsed;

        return false;
    }
}
