<?php
namespace MB\Support\HtmlCleaner\Transformer;

use DOMNode;
use MB\Support\HtmlCleaner\Contracts\TransformerInterface;

class ChangeAttributeTransformer implements TransformerInterface
{
    public static function make(string $attribute, string $value): self
    {
        return new self($attribute, $value);
    }

    public function __construct(
        protected string $attribute,
        protected string $value,
    ) {}

    public function apply(DOMNode $node): bool
    {
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return true;
        }

        $node->setAttribute($this->attribute, $this->value);

        return true;
    }
}
