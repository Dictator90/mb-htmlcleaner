<?php

use MB\Support\HtmlCleaner\HtmlCleaner;
use MB\Support\HtmlCleaner\Transformer\TransformerFacade;
use PHPUnit\Framework\TestCase;

/**
 * Engine-level behaviour: parsing, encoding, output modes and non-obvious
 * interactions between rules.
 */
final class EngineEdgeCaseTest extends TestCase
{
    public function testEmptyInputReturnsEmptyString(): void
    {
        $this->assertSame('', trim(HtmlCleaner::make()->drop('script')->clean('')));
    }

    public function testPlainTextIsWrappedAsParagraph(): void
    {
        // libxml wraps bare text content into a <p> under NOIMPLIED.
        $this->assertSame('<p>just text</p>', trim(HtmlCleaner::make()->normalizeWhitespace()->clean('just text')));
    }

    public function testTopLevelSiblingsAreNotNested(): void
    {
        // Regression for the NOIMPLIED parsing fix: siblings must stay siblings.
        $this->assertSame(
            '<span>Hello</span><p>World</p>',
            trim(HtmlCleaner::make()->normalizeWhitespace()->clean('<span>Hello</span><p>World</p>'))
        );
    }

    public function testMalformedUnclosedTagsAreRepaired(): void
    {
        $this->assertSame(
            '<p>a<b>bold</b></p>',
            trim(HtmlCleaner::make()->normalizeWhitespace()->clean('<p>a<b>bold</p>'))
        );
    }

    public function testVoidElementsArePreserved(): void
    {
        $this->assertSame(
            '<p>a<br>b<img src="x"></p>',
            trim(HtmlCleaner::make()->normalizeWhitespace()->clean('<p>a<br>b<img src="x"></p>'))
        );
    }

    public function testUnicodeContentIsPreserved(): void
    {
        $this->assertSame(
            '<p>Привет мир</p><p>世界</p>',
            trim(HtmlCleaner::make()->normalizeWhitespace()->clean('<p>Привет   мир</p><p>世界</p>'))
        );
    }

    public function testUnicodeWithExplicitEncoding(): void
    {
        $cleaner = new HtmlCleaner(null, 'utf-8');

        $this->assertSame(
            '<p>Текст</p>',
            trim($cleaner->normalizeWhitespace()->clean('<p>Текст</p>'))
        );
    }

    public function testHtmlEntitiesAreDecodedInOutput(): void
    {
        // Current (intentional) behaviour: named/numeric entities are decoded.
        $this->assertSame(
            '<p>a & b</p>',
            trim(HtmlCleaner::make()->normalizeWhitespace()->clean('<p>a &amp; b</p>'))
        );
    }

    public function testHigherPriorityRuleWins(): void
    {
        $result = trim(
            HtmlCleaner::make()
                ->transform('p', TransformerFacade::changeAttr('a', 'low'), 1)
                ->transform('p', TransformerFacade::changeAttr('a', 'high'), 10)
                ->clean('<p>x</p>')
        );

        // The higher-priority rule runs first; returning true from a transformer
        // stops the rule chain for that node, so the higher-priority value wins.
        $this->assertSame('<p a="high">x</p>', $result);
    }

    public function testRulesPersistAcrossCleanCalls(): void
    {
        $cleaner = HtmlCleaner::make()->drop('script');

        $this->assertSame('<p>1</p>', trim($cleaner->clean('<p>1</p><script>a</script>')));
        $this->assertSame('<div>2</div>', trim($cleaner->clean('<div>2</div><script>b</script>')));
    }

    public function testOutputFragmentStripsDocumentChrome(): void
    {
        $html = '<!DOCTYPE html><html><head><title>t</title></head><body><p>hi</p></body></html>';

        $this->assertSame('<p>hi</p>', trim(HtmlCleaner::make()->outputFragment()->clean($html)));
    }

    public function testOutputDocumentPreservesStructure(): void
    {
        $html = '<!DOCTYPE html><html><body><p>hi</p></body></html>';

        $this->assertSame($html, trim(HtmlCleaner::make()->outputDocument()->clean($html)));
    }

    public function testChainedOperationsApplyTogether(): void
    {
        $html = '<div><!-- x --><p>  </p><p>Keep  me</p><script>bad()</script></div>';

        $result = trim(
            HtmlCleaner::make()
                ->stripComments()
                ->drop('script')
                ->normalizeWhitespace()
                ->stripEmptyTag('p')
                ->clean($html)
        );

        $this->assertSame('<div><p>Keep me</p></div>', $result);
    }

    public function testChildrenOfUnwrappedElementAreStillProcessed(): void
    {
        // <b> must be dropped even though its parent <div> is unwrapped: the
        // depth-first walk processes the subtree before the structural change.
        $this->assertSame('y', trim(HtmlCleaner::make()->unwrap('div')->drop('b')->clean('<div><b>x</b>y</div>')));
    }

    public function testRuleDeclarationOrderDoesNotChangeResult(): void
    {
        $a = trim(HtmlCleaner::make()->drop('b')->unwrap('div')->clean('<div><b>x</b>y</div>'));
        $b = trim(HtmlCleaner::make()->unwrap('div')->drop('b')->clean('<div><b>x</b>y</div>'));

        $this->assertSame('y', $a);
        $this->assertSame($a, $b);
    }

    public function testChildrenOfReplacedElementAreStillProcessed(): void
    {
        $this->assertSame(
            '<article><span data-k="1">x</span></article>',
            trim(HtmlCleaner::make()->replaceTag('section', 'article')->changeAttr('span', 'data-k', '1')->clean('<section><span>x</span></section>'))
        );
    }
}
