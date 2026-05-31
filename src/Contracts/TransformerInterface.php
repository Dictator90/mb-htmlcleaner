<?php

namespace MB\Support\HtmlCleaner\Contracts;

use DOMNode;

/**
 * Interface for transforming DOM nodes.
 *
 * Implementations apply a transformation to a single node. The boolean return
 * value controls whether the engine keeps offering the same node to other
 * (lower-priority) rules: returning true marks the node as consumed and stops
 * the rule chain for it, while returning false lets subsequent rules run too.
 *
 * @package MB\Support\HtmlCleaner
 */
interface TransformerInterface
{
    /**
     * Applies transformation logic to the given DOM node.
     *
     * @param DOMNode $node The DOM node to transform.
     * @return bool True if the node is consumed and no further rules should be
     *              applied to it; false to allow the remaining rules to run.
     */
    public function apply(DOMNode $node): bool;
}