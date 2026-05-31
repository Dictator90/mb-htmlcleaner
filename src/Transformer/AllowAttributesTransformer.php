<?php
namespace MB\Support\HtmlCleaner\Transformer;

use DOMNode;
use MB\Support\HtmlCleaner\Contracts\TransformerInterface;

class AllowAttributesTransformer implements TransformerInterface
{
    public function __construct(
        protected array $attributes = []
    ) {}

    public function apply(DOMNode $node): bool
    {
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return true;
        }

        // Collect names first: removing while iterating the live attribute map
        // shifts its indices and skips attributes.
        $names = [];
        foreach ($node->attributes as $attrName => $attrNode) {
            $names[] = $attrName;
        }

        foreach ($names as $attrName) {
            if (!in_array($attrName, $this->attributes, true)) {
                $node->removeAttribute($attrName);
            }
        }

        return true;
    }
}
