<?php

use MB\Support\HtmlCleaner\HtmlCleaner;
use MB\Support\HtmlCleaner\Selector\AttributeSelector;
use MB\Support\HtmlCleaner\Selector\SelectorFacade;
use MB\Support\HtmlCleaner\Transformer\TransformerFacade;
use PHPUnit\Framework\TestCase;

/**
 * Coverage for selectors, combinators and the CSS-like query parser.
 */
final class SelectorTest extends TestCase
{
    private function mark(string $query, string $html): string
    {
        return trim(
            HtmlCleaner::make()
                ->changeAttr($query, 'data-hit', '1')
                ->clean($html)
        );
    }

    public function testTagSelectorIsCaseInsensitive(): void
    {
        $this->assertSame(
            '<b>1</b>',
            trim(HtmlCleaner::make()->replaceTag('SPAN', 'b', false)->clean('<SPAN>1</SPAN>'))
        );
    }

    public function testIdSelector(): void
    {
        $this->assertSame(
            '<p id="main" data-hit="1">1</p><p id="other">2</p>',
            $this->mark('#main', '<p id="main">1</p><p id="other">2</p>')
        );
    }

    public function testClassSelectorRequiresEveryClass(): void
    {
        // .a.b must match only the element carrying BOTH classes.
        $this->assertSame(
            '<i class="a b c" data-hit="1">1</i><i class="a">2</i>',
            $this->mark('.a.b', '<i class="a b c">1</i><i class="a">2</i>')
        );
    }

    public function testAttributePresence(): void
    {
        $this->assertSame(
            '<a data-x data-hit="1">1</a><a>2</a>',
            $this->mark('[data-x]', '<a data-x>1</a><a>2</a>')
        );
    }

    public function testAttributeEquals(): void
    {
        $this->assertSame(
            '<input type="text" data-hit="1"><input type="number">',
            $this->mark('[type="text"]', '<input type="text"><input type="number">')
        );
    }

    public function testAttributeStartsWith(): void
    {
        $this->assertSame(
            '<a href="https://a" data-hit="1">1</a><a href="/b">2</a>',
            $this->mark('a[href^="http"]', '<a href="https://a">1</a><a href="/b">2</a>')
        );
    }

    public function testAttributeContains(): void
    {
        $this->assertSame(
            '<a href="/dubai" data-hit="1">1</a><a href="/berlin">2</a>',
            $this->mark('a[href*="dub"]', '<a href="/dubai">1</a><a href="/berlin">2</a>')
        );
    }

    /**
     * Regression: a dot inside an attribute value (e.g. ".pdf") must not be
     * parsed as a ".pdf" class selector.
     */
    public function testAttributeEndsWithDottedValue(): void
    {
        $this->assertSame(
            '<a href="/a.pdf" data-hit="1">1</a><a href="/b.html">2</a>',
            $this->mark('a[href$=".pdf"]', '<a href="/a.pdf">1</a><a href="/b.html">2</a>')
        );
    }

    public function testStyleSelectorByPropertyOnly(): void
    {
        $this->assertSame(
            '<i style="color:red" data-hit="1">1</i><i style="margin:0">2</i>',
            trim(
                HtmlCleaner::make()
                    ->transform(SelectorFacade::style('color'), TransformerFacade::changeAttr('data-hit', '1'))
                    ->clean('<i style="color:red">1</i><i style="margin:0">2</i>')
            )
        );
    }

    public function testStyleSelectorByPropertyAndValue(): void
    {
        $this->assertSame(
            '<i style="color:red" data-hit="1">1</i><i style="color:blue">2</i>',
            trim(
                HtmlCleaner::make()
                    ->transform(SelectorFacade::style('color', 'red'), TransformerFacade::changeAttr('data-hit', '1'))
                    ->clean('<i style="color:red">1</i><i style="color:blue">2</i>')
            )
        );
    }

    public function testChildSelectorMatchesDirectChildOnly(): void
    {
        $this->assertSame(
            '<div><em data-hit="1">1</em><p><em>2</em></p></div>',
            $this->mark('div > em', '<div><em>1</em><p><em>2</em></p></div>')
        );
    }

    public function testDescendantSelectorMatchesAtAnyDepth(): void
    {
        $this->assertSame(
            '<div><p><em data-hit="1">1</em></p></div><em>2</em>',
            $this->mark('div em', '<div><p><em>1</em></p></div><em>2</em>')
        );
    }

    public function testNotSelectorViaQuery(): void
    {
        $this->assertSame(
            '<span data-hit="1">1</span><span class="skip">2</span>',
            $this->mark('span:not(.skip)', '<span>1</span><span class="skip">2</span>')
        );
    }

    public function testNotSelectorViaFacade(): void
    {
        $result = trim(
            HtmlCleaner::make()
                ->transform(
                    SelectorFacade::and(SelectorFacade::tag('span'), SelectorFacade::not(SelectorFacade::classList('x'))),
                    TransformerFacade::changeAttr('data-hit', '1')
                )
                ->clean('<span>1</span><span class="x">2</span>')
        );

        $this->assertSame('<span data-hit="1">1</span><span class="x">2</span>', $result);
    }

    public function testHasSelectorMatchesDeepDescendant(): void
    {
        $this->assertSame(
            '<div data-hit="1"><p><span>1</span></p></div><div><p>2</p></div>',
            $this->mark('div:has(span)', '<div><p><span>1</span></p></div><div><p>2</p></div>')
        );
    }

    public function testHasTextSelectorIsCaseInsensitive(): void
    {
        $this->assertSame(
            '<p data-hit="1">Hello world</p><p>bye</p>',
            $this->mark('p:has-text("HELLO")', '<p>Hello world</p><p>bye</p>')
        );
    }

    public function testOrSelectorViaComma(): void
    {
        $this->assertSame(
            '<h1 data-hit="1">1</h1><h2 data-hit="1">2</h2><h4>3</h4>',
            $this->mark('h1, h2, h3', '<h1>1</h1><h2>2</h2><h4>3</h4>')
        );
    }

    public function testCombinedTagClassAttributeChild(): void
    {
        $this->assertSame(
            '<div class="bold" data-id="5"><span data-hit="1">1</span></div><div class="bold"><span>2</span></div>',
            $this->mark(
                'div[data-id].bold > span',
                '<div class="bold" data-id="5"><span>1</span></div><div class="bold"><span>2</span></div>'
            )
        );
    }

    public function testAnySelectorWithCallback(): void
    {
        $result = trim(
            HtmlCleaner::make()
                ->transform(
                    SelectorFacade::any(fn(DOMNode $n) => $n instanceof DOMElement && $n->tagName === 'b'),
                    TransformerFacade::changeAttr('data-hit', '1')
                )
                ->clean('<b>1</b><i>2</i>')
        );

        $this->assertSame('<b data-hit="1">1</b><i>2</i>', $result);
    }

    public function testEmptyTagSelector(): void
    {
        $result = trim(
            HtmlCleaner::make()
                ->transform(SelectorFacade::emptyTag('td'), TransformerFacade::remove())
                ->clean('<td></td><td>x</td>')
        );

        $this->assertSame('<td>x</td>', $result);
    }

    public function testAttributeSelectorFacadeArgumentOrder(): void
    {
        // Regression: SelectorFacade::attr(name, value, operator) must feed the
        // AttributeSelector in the correct (name, operator, value) order.
        $result = trim(
            HtmlCleaner::make()
                ->transform(
                    SelectorFacade::attr('href', 'mailto:b', AttributeSelector::OP_EQUALS),
                    TransformerFacade::changeAttr('rel', 'nofollow')
                )
                ->clean('<a href="https://a">x</a><a href="mailto:b">y</a>')
        );

        $this->assertSame('<a href="https://a">x</a><a href="mailto:b" rel="nofollow">y</a>', $result);
    }
}
