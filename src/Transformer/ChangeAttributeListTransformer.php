<?php
namespace MB\Support\HtmlCleaner\Transformer;

use DOMNode;
use MB\Support\HtmlCleaner\Contracts\TransformerInterface;

class ChangeAttributeListTransformer implements TransformerInterface
{
    /**
     * @var array
     */
    protected array $transformers = [];
    /**
     * @param array<string,string>|array<int,ChangeAttributeTransformer> $attributes
     */
    public function __construct(protected array $attributes)
    {
        foreach ($this->attributes as $attribute => $value) {
            $this->transformers[] =
                $value instanceof ChangeAttributeTransformer
                    ? $value
                    : ChangeAttributeTransformer::make($attribute, $value)
            ;
        }
    }

    public function apply(DOMNode $node): bool
    {
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return true;
        }

        foreach ($this->transformers as $transformer) {
            $transformer->apply($node);
        }

        return true;
    }
}
