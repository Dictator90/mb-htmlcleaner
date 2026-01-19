<?php
namespace MB\Support\HtmlCleaner\Transformer;

use MB\Support\HtmlCleaner\Contracts\TransformerInterface;

class TransformerFacade
{
    public static function null(): NullTransformer
    {
        return new NullTransformer();
    }

    public static function batch(TransformerInterface ...$transformers): BatchTransformer
    {
        return new BatchTransformer($transformers);
    }

    public static function replace(null|string $tag = null): ReplaceTransformer
    {
        return new ReplaceTransformer($tag);
    }

    public static function remove(): RemoveTransformer
    {
        return new RemoveTransformer();
    }

    public static function wrap(string $tag): WrapTransformer
    {
        return new WrapTransformer($tag);
    }

    public static function unwrap(): UnwrapTransformer
    {
        return new UnwrapTransformer();
    }

    public static function normalizeWhitespace(): NormalizeWhitespaceTransformer
    {
        return new NormalizeWhitespaceTransformer();
    }

    public static function onlyText(): OnlyTextTransformer
    {
        return new OnlyTextTransformer();
    }

    public static function allowStyles(string ...$styles): AllowStylesTransformer
    {
        return new AllowStylesTransformer($styles);
    }

    public static function dropStyles(string ...$styles): StripStylesTransformer
    {
        return new StripStylesTransformer($styles);
    }

    public static function allowAttrs(string ...$attributes): AllowAttributesTransformer
    {
        return new AllowAttributesTransformer($attributes ?: []);
    }

    public static function changeAttr(string $attribute, string $value): ChangeAttributeTransformer
    {
        return new ChangeAttributeTransformer($attribute, $value);
    }

    public static function dropAttrs(string ...$attributes): StripAttributesTransformer
    {
        return new StripAttributesTransformer($attributes);
    }
}