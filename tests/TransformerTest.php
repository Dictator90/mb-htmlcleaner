<?php

use MB\Support\HtmlCleaner\HtmlCleaner;
use MB\Support\HtmlCleaner\Transformer\ReplaceTransformer;
use MB\Support\HtmlCleaner\Transformer\TransformerFacade;
use PHPUnit\Framework\TestCase;

/**
 * Coverage for the individual transformers exposed through the fluent API.
 */
final class TransformerTest extends TestCase
{
    public function testDropRemovesMatchingTags(): void
    {
        $this->assertSame(
            '<p>1</p>',
            trim(HtmlCleaner::make()->drop('script', 'style', 'meta')->clean('<meta><style>x</style><p>1</p><script>y</script>'))
        );
    }

    public function testUnwrapKeepsChildren(): void
    {
        $this->assertSame(
            '<b>x</b>y',
            trim(HtmlCleaner::make()->unwrap('span')->clean('<span><b>x</b>y</span>'))
        );
    }

    public function testUnwrapRemovesEveryNestedMatch(): void
    {
        // Both <font> wrappers are unwrapped: the inner element no longer
        // escapes processing once its parent has been unwrapped.
        $this->assertSame(
            'x',
            trim(HtmlCleaner::make()->unwrap('font')->clean('<font><font>x</font></font>'))
        );
    }

    public function testWrap(): void
    {
        $this->assertSame(
            '<strong><b>1</b></strong><i>2</i>',
            trim(HtmlCleaner::make()->wrap('b', 'strong')->clean('<b>1</b><i>2</i>'))
        );
    }

    public function testWrapBySelector(): void
    {
        $this->assertSame(
            '<noindex><a rel="nofollow" href="/">1</a></noindex><a href="/">2</a>',
            trim(HtmlCleaner::make()->wrap('a[rel="nofollow"]', 'noindex')->clean('<a rel="nofollow" href="/">1</a><a href="/">2</a>'))
        );
    }

    public function testReplaceTagCopiesAttributesByDefault(): void
    {
        $this->assertSame(
            '<strong class="c" style="color:red" data-x="1">1</strong>',
            trim(HtmlCleaner::make()->replaceTag('b', 'strong')->clean('<b class="c" data-x="1" style="color:red">1</b>'))
        );
    }

    public function testReplaceTagWithoutCopyingAttributes(): void
    {
        $this->assertSame(
            '<strong>1</strong>',
            trim(HtmlCleaner::make()->replaceTag('b', 'strong', false)->clean('<b class="c" data-x="1">1</b>'))
        );
    }

    public function testReplaceTagBuilderAddsClassAndStyle(): void
    {
        // Regression: addStyle() must write to the style attribute, not class.
        $this->assertSame(
            '<b style="color:red" class="hl">Hi</b>',
            trim(
                HtmlCleaner::make()
                    ->transform('span', ReplaceTransformer::tag('b')->addClass('hl')->addStyle('color', 'red'))
                    ->clean('<span>Hi</span>')
            )
        );
    }

    public function testOnlyTextStripsChildElements(): void
    {
        $this->assertSame(
            'abc',
            trim(HtmlCleaner::make()->onlyText('div')->clean('<div>a<span>b<b>c</b></span></div>'))
        );
    }

    public function testOnlyTextAppliesToEveryElementWhenNull(): void
    {
        $this->assertSame(
            'abold',
            trim(HtmlCleaner::make()->onlyText(null)->clean('<div>a<b>bold</b></div>'))
        );
    }

    public function testNormalizeWhitespaceCollapsesAllWhitespace(): void
    {
        $this->assertSame(
            '<p>a b</p>',
            trim(HtmlCleaner::make()->normalizeWhitespace()->clean("<p>a\t\n  b</p>"))
        );
    }

    public function testAllowStylesKeepsOnlyListed(): void
    {
        $this->assertSame(
            '<i style="color:red">1</i>',
            trim(HtmlCleaner::make()->allowStyles('color')->clean('<i style="color:red;margin:0;font-size:9px">1</i>'))
        );
    }

    public function testStripStylesRemovesListed(): void
    {
        $this->assertSame(
            '<i style="color:red">1</i>',
            trim(HtmlCleaner::make()->stripStyles('margin')->clean('<i style="color:red;margin:0">1</i>'))
        );
    }

    public function testAllowAttributesKeepsOnlyListed(): void
    {
        // Regression: removing during live-iteration used to skip attributes.
        $this->assertSame(
            '<a href="x">Hi</a>',
            trim(HtmlCleaner::make()->transform('a', TransformerFacade::allowAttrs('href'))->clean('<a href="x" class="c" id="i" data-x="1" title="t">Hi</a>'))
        );
    }

    public function testStripAttributes(): void
    {
        $this->assertSame(
            '<a href="/">1</a>',
            trim(HtmlCleaner::make()->stripAttributes('id', 'onclick')->clean('<a id="x" onclick="e()" href="/">1</a>'))
        );
    }

    public function testChangeAttrAcceptsIntValue(): void
    {
        $this->assertSame(
            '<p data-n="5">1</p>',
            trim(HtmlCleaner::make()->changeAttr('p', 'data-n', 5)->clean('<p>1</p>'))
        );
    }

    public function testChangeAttrAcceptsAttributeList(): void
    {
        $this->assertSame(
            '<a href="/" rel="nofollow" target="_blank">1</a>',
            trim(HtmlCleaner::make()->changeAttr('a', ['rel' => 'nofollow', 'target' => '_blank'])->clean('<a href="/">1</a>'))
        );
    }

    public function testBatchTransformerRunsInOrder(): void
    {
        $this->assertSame(
            '<x><p a="1">1</p></x>',
            trim(
                HtmlCleaner::make()
                    ->transform('p', TransformerFacade::batch(TransformerFacade::changeAttr('a', '1'), TransformerFacade::wrap('x')))
                    ->clean('<p>1</p>')
            )
        );
    }

    public function testStripComments(): void
    {
        $this->assertSame(
            '<p>ab</p>',
            trim(HtmlCleaner::make()->stripComments()->clean('<p>a<!-- note -->b</p>'))
        );
    }

    public function testStripEmptyTagRemovesWhitespaceOnlyElements(): void
    {
        $this->assertSame(
            '<p>x</p>',
            trim(HtmlCleaner::make()->stripEmptyTag('p')->clean('<p></p><p>x</p><p>   </p>'))
        );
    }

    public function testClosureTransformer(): void
    {
        $this->assertSame(
            '<b z="1">1</b>',
            trim(HtmlCleaner::make()->transform('b', fn(DOMNode $n) => (bool) $n->setAttribute('z', '1'))->clean('<b>1</b>'))
        );
    }
}
