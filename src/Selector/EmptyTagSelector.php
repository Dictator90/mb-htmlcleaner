<?php
namespace MB\Support\HtmlCleaner\Selector;

use DOMNode;

class EmptyTagSelector extends TagSelector
{
    public function matches(DOMNode $node): bool
    {
        return parent::matches($node) && !trim($node->nodeValue);
    }
}