<?php
namespace MB\Support\HtmlCleaner;

use Closure;
use MB\Support\{HtmlCleaner\Contracts\EngineInterface,
    HtmlCleaner\Contracts\OutputMode,
    HtmlCleaner\Contracts\SelectorInterface,
    HtmlCleaner\Contracts\TransformerInterface,
    HtmlCleaner\Engine\DOMDocumentEngine,
    HtmlCleaner\Rule\Rule,
    HtmlCleaner\Selector\AndSelector,
    HtmlCleaner\Selector\SelectorFacade,
    HtmlCleaner\Transformer\AllowStylesTransformer,
    HtmlCleaner\Transformer\BatchTransformer,
    HtmlCleaner\Transformer\ChangeAttributeTransformer,
    HtmlCleaner\Transformer\ChangeAttributeListTransformer,
    HtmlCleaner\Transformer\NormalizeWhitespaceTransformer,
    HtmlCleaner\Transformer\OnlyTextTransformer,
    HtmlCleaner\Transformer\RemoveTransformer,
    HtmlCleaner\Transformer\ReplaceTransformer,
    HtmlCleaner\Transformer\StripAttributesTransformer,
    HtmlCleaner\Transformer\StripStylesTransformer,
    HtmlCleaner\Transformer\UnwrapTransformer,
    HtmlCleaner\Transformer\WrapTransformer};

/**
 * Class HtmlCleaner
 *
 * A fluent interface for cleaning and transforming HTML content based on defined rules.
 * It uses an underlying engine (by default DOMDocumentEngine) to apply transformations
 * such as stripping tags, attributes, styles, or rewriting parts of the document.
 *
 * Example usage:
 * <code>
 * use MB\Support\HtmlCleaner\HtmlCleaner;
 *
 * $cleaner = new HtmlCleaner();
 * $result =
 *     $cleaner
 *         ->unwrap('p')
 *         ->clean('<p><b>Hello</b> <i>world</i>!</p>')
 *  ;
 *  //<b>Hello</b> <i>world</i>!
 * </code>
 *
 * @package MB\Support\HtmlCleaner
 */
final class HtmlCleaner
{
    private EngineInterface $engine;

    public static function make(?EngineInterface $engine = null, $encoding = 'utf-8'): self
    {
        return new self($engine, $encoding);
    }

    /**
     * Create a new HtmlCleaner instance.
     *
     * @param EngineInterface|null $engine The engine used for HTML manipulation. Uses DOMDocumentEngine by default.
     */
    public function __construct(?EngineInterface $engine = null, $encoding = 'utf-8')
    {
        $this->engine = $engine ?: new DOMDocumentEngine($encoding);
    }

    /**
     * Transform elements selected by the provided selectors using a TransformerInterface.
     *
     * @param SelectorInterface[] | SelectorInterface $selectors One or more selectors to match elements.
     * @param TransformerInterface | Closure | array<TransformerInterface|Closure> $transformer Transformer defining how to replace matched elements.
     * @param int $priority Rule priority.
     * @return $this
     */
    public function transform(string|array|SelectorInterface $selectors, TransformerInterface|Closure|array $transformer, int $priority = 0): self
    {
        if (!is_array($selectors)) {
            $selectors = [$selectors];
        }

        foreach ((array)$selectors as $selector) {
            $this->engine->rule(
                Rule::when($this->normalizeSelector($selector))
                    ->transform(is_array($transformer) ? new BatchTransformer($transformer) : $transformer, $priority));
        }

        return $this;
    }

    /**
     * @param SelectorInterface[] $selectors
     */
    public function transformAnd(array $selectors, TransformerInterface|Closure|array $transformer, int $priority = 0): self
    {
        $selectors = array_map(fn($selector) => $this->normalizeSelector($selector), $selectors);
        $this->engine->rule(
            Rule::when(AndSelector::make(...$selectors))
                ->transform(is_array($transformer) ? new BatchTransformer($transformer) : $transformer, $priority)
        );
        return $this;
    }

    /**
     * @param SelectorInterface[]|string[] $selectors
     */
    public function transformOr(
        array $selectors,
        TransformerInterface|Closure|array $transformer,
        int $priority = 0
    ): self
    {
        $selectors = array_map(fn($selector) => $this->normalizeSelector($selector), $selectors);
        $this->engine->rule(
            Rule::when(SelectorFacade::or(...$selectors))
                ->transform(is_array($transformer) ? new BatchTransformer($transformer) : $transformer, $priority)
        );
        return $this;
    }

    /**
     * Keep only text content of specified tags, removing all child elements.
     *
     * @param string|null ...$tags Tag names to process. If null, applies to all elements.
     * @return $this
     */
    public function onlyText(...$tags): self
    {
        if ($tags[0] === null) {
            $this->transform(SelectorFacade::any(), new OnlyTextTransformer(), 999);
        } else {
            $this->transformOr($tags, new OnlyTextTransformer(), 999);
        }

        return $this;
    }

    /**
     * RemoveTransformer entire elements matching the given tag names.
     *
     * @param string ...$tags Tag names to remove from HTML.
     * @return $this
     */
    public function drop(...$tags): self
    {
        $this->transformOr($tags, new ReplaceTransformer(null), 100);

        return $this;
    }

    /**
     * UnwrapTransformer elements (remove the tag but keep its children) matching the given tag names.
     *
     * @param string ...$tags Tag names to unwrap.
     * @return $this
     */
    public function unwrap(...$tags): self
    {
        $this->transformOr($tags, new UnwrapTransformer(), -100);
        return $this;
    }

    public function wrap(SelectorInterface|array|string $tags, string $newTag): self
    {
        $this->transformOr(is_array($tags) ? $tags : [$tags], new WrapTransformer($newTag), 90);

        return $this;
    }

    /**
     * Allow only specific inline styles on elements.
     *
     * @param string ...$styles List of allowed style properties (e.g., 'color', 'font-weight').
     * @return $this
     */
    public function allowStyles(...$styles)
    {
        $this->transform(SelectorFacade::any(), new AllowStylesTransformer($styles));
        return $this;
    }

    /**
     * Strip specific inline styles from all elements.
     *
     * @param string ...$styles List of style properties to remove (e.g., 'background', 'margin').
     * @return $this
     */
    public function stripStyles(...$styles)
    {
        $this->transform(SelectorFacade::any(), new StripStylesTransformer($styles));
        return $this;
    }

    /**
     * RemoveTransformer specified attributes from all elements.
     *
     * @param string ...$attributes Attribute names to strip (e.g., 'class', 'id', 'onclick').
     * @return $this
     */
    public function stripAttributes(...$attributes): self
    {
        $this->transform(SelectorFacade::any(), new StripAttributesTransformer($attributes));
        return $this;
    }

    public function stripEmptyTag(...$tags): self
    {
        if ($tags[0] === null) {
            $this->transform(
                SelectorFacade::any(
                    fn(\DOMNode $node) => $node instanceof \DOMElement && !trim($node->nodeValue)
                ),
                new RemoveTransformer(),
                90
            );
        } else {
            $selectors = array_map(fn($tag) => SelectorFacade::emptyTag($tag), $tags);
            $this->transformOr($selectors, new RemoveTransformer(), 90);
        }
        return $this;
    }

    /**
     * @param string[] $tags
     * @param string $attr
     * @param string|int $value
     * @return $this
     */
    public function changeAttr(SelectorInterface|array|string $tags, string|array $attr, string|int|null $value = null): self
    {
        $this->transformOr(
            is_array($tags) ? $tags : [$tags],
            is_array($attr) ? new ChangeAttributeListTransformer($attr) : new ChangeAttributeTransformer($attr, $value)
        );
        return $this;
    }

    /**
     * @param array<int, string> $tags
     * @param string $tag
     * @param bool $copyAttrs
     * @return self
     */
    public function replaceTag(SelectorInterface|array|string $tags, string $tag, $copyAttrs = true): self
    {
        $replace = new ReplaceTransformer($tag);
        if ($copyAttrs) {
            $replace->copyStyles()->copyClassList()->copyAttrs();
        }

        $this->transformOr(is_array($tags) ? $tags : [$tags], $replace, 100);
        return $this;
    }

    /**
     * Normalize whitespace within text nodes (collapse multiple spaces, trim).
     *
     * @return $this
     */
    public function normalizeWhitespace(): self
    {
        $this->transform(SelectorFacade::any(), new NormalizeWhitespaceTransformer(), 100);
        return $this;
    }

    public function stripComments()
    {
        $this->transform(SelectorFacade::comment(), new RemoveTransformer());
        return $this;
    }

    /**
     * Set output mode to return only an HTML fragment (no <html>, <body> etc.).
     *
     * @return $this
     */
    public function outputFragment(): self
    {
        $this->engine->output(OutputMode::FRAGMENT);
        return $this;
    }

    /**
     * Set output mode to return a full HTML document.
     *
     * @return $this
     */
    public function outputDocument(): self
    {
        $this->engine->output(OutputMode::DOCUMENT);
        return $this;
    }

    /**
     * Clean the provided HTML string according to the configured rules.
     *
     * @param string $html The input HTML to clean.
     * @return string The cleaned HTML.
     */
    public function clean(string $html): string
    {
        return $this->engine->clean($html);
    }

    private function normalizeSelector(string|SelectorInterface $selector): SelectorInterface
    {
        return is_string($selector)
            ? SelectorFacade::query($selector)
            : $selector;
    }
}