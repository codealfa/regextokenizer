<?php

/**
 * JCH Optimize - Performs several front-end optimizations for fast downloads
 *
 *  @package   jchoptimize/core
 *  @author    Samuel Marshall <samuel@jch-optimize.net>
 *  @copyright Copyright (c) 2024 Samuel Marshall / JCH Optimize
 *  @license   GNU/GPLv3, or later. See LICENSE file
 *
 *  If LICENSE file missing, see <http://www.gnu.org/licenses/>.
 */

namespace CodeAlfa\RegexTokenizer\Tests;

use CodeAlfa\RegexTokenizer\Css;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function array_filter;
use function array_map;
use function array_values;
use function file_get_contents;
use function implode;
use function md5;
use function preg_match;
use function preg_match_all;
use function strlen;
use function trim;

class CssTest extends TestCase
{
    use Css;

    public static function cssSelectorListData(): array
    {
        return [
            '.class' => [
                'cssRule' => /** @lang CSS */ '.intro{display:block;}',
                'selector' => '.intro',
                'message' => '.class'
            ],
            '.class1.class2' =>      [
                'cssRule' => /** @lang CSS */ '.name1.name2 /*comment*/ {display:block;}',
                'selector' => '.name1.name2 /*comment*/ ',
                'message' => '.class1.class2'
            ],
            '.class1 .class2' => [
                'cssRule' => /** @lang CSS */ '.name1 .name2 {display:block;}',
                'selector' => '.name1 .name2 ',
                'message' => '.class1 .class2'
            ],
            '#id' => [
                'cssRule' => /** @lang CSS */ '#firstname{display:block;}',
                'selector' => '#firstname',
                'message' => '#id'
            ],
            '*' => [
                'cssRule' => /** @lang CSS */ '* {display:block;}',
                'selector' => '* ',
                'message' => '*'
            ],
            'element' => [
                'cssRule' => /** @lang CSS */ 'p{display:block;}',
                'selector' => 'p',
                'message' => 'element'
            ],
            'element.class' => [
                'cssRule' => /** @lang CSS */ 'p.intro{display:block;}',
                'selector' => 'p.intro',
                'message' => 'element.class'
            ],
            'element,element' => [
                'cssRule' => /** @lang CSS */ 'div, /* comment */ p{display:block;}',
                'selector' => 'div, /* comment */ p',
                'message' => 'element,element'
            ],
            'element element' => [
                'cssRule' => /** @lang CSS */ 'div p{display:block;}',
                'selector' => 'div p',
                'message' => 'element element'
            ],
            'element>element' => [
                'cssRule' => /** @lang CSS */ 'div > p{display:block;}',
                'selector' => 'div > p',
                'message' => 'element>element'
            ],
            'element+element' => [
                'cssRule' => /** @lang CSS */ 'div + p {display:block;}',
                'selector' => 'div + p ',
                'message' => 'element+element'
            ],
            'element~element' => [
                'cssRule' => /** @lang CSS */ 'p ~ ul{display:block;}',
                'selector' => 'p ~ ul',
                'message' => 'element1~element2'
            ],
            '[attribute]' => [
                'cssRule' => /** @lang CSS */ '[target]{display:block;}',
                'selector' => '[target]',
                'message' => '[attribute]'
            ],
            'attribute=value' => [
                'cssRule' => /** @lang CSS */ '[target="_blank"]{display:block;}',
                'selector' => '[target="_blank"]',
                'message' => 'attribute=value'
            ],
            'element~=value' => [
                'cssRule' => /** @lang CSS */ '[title~=\'flower\']{display:block;}',
                'selector' => '[title~=\'flower\']',
                'message' => 'element~=value'
            ],
            'attribute|=value' => [
                'cssRule' => /** @lang CSS */ '[lang|="en"]{display:block;}',
                'selector' => '[lang|="en"]',
                'message' => 'attribute|=value'
            ],
            'attribute^=value' => [
                'cssRule' => /** @lang CSS */ 'a[href^=https]{display:block;}',
                'selector' => 'a[href^=https]',
                'message' => 'attribute^=value'
            ],
            'attribute$=value' => [
                'cssRule' => /** @lang CSS */ 'a[href$=".pdf"]{display:block;}',
                'selector' => 'a[href$=".pdf"]',
                'message' => 'attribute$=value'
            ],
            'attribute*=value' => [
                'cssRule' => /** @lang CSS */ 'a[href*="w3schools"]{display:block;}',
                'selector' => 'a[href*="w3schools"]',
                'message' => 'attribute*=value'
            ],
            ':active' => [
                'cssRule' => /** @lang CSS */ 'a:active{display:block;}',
                'selector' => 'a:active',
                'message' => ':active'
            ],
            '::after' => [
                'cssRule' => /** @lang CSS */ 'p::after{display:block;}',
                'selector' => 'p::after',
                'message' => '::after'
            ],
            ':first-child' => [
                'cssRule' => /** @lang CSS */ 'p:first-child{display:block;}',
                'selector' => 'p:first-child',
                'message' => ':first-child'
            ],
            ':lang(language)' => [
                'cssRule' => /** @lang CSS */ 'p:lang(it){display:block;}',
                'selector' => 'p:lang(it)',
                'message' => ':lang(language)'
            ],
            ':not(p)' => [
                'cssRule' => /** @lang CSS */ ':not(p){display:block;}',
                'selector' => ':not(p)',
                'message' => ':not(selector)'
            ],
            'nth-child(2)' => [
                'cssRule' => /** @lang CSS */ 'p:nth-child(2){display:block;}',
                'selector' => 'p:nth-child(2)',
                'message' => 'nth-child(2)'
            ],
            '#id:target' => [
                'cssRule' => /** @lang CSS */ '#news:target{display:block;}',
                'selector' => '#news:target',
                'message' => '#id:target'
            ],
            'escaped selector' => [
                'cssRule' => /** @lang CSS */ '.foo\:bar{display:block;}',
                'selector' => '.foo\:bar',
                'message' => 'escaped selector'
            ],
            'another escaped selector' => [
                'cssRule' => /** @lang CSS */ '.\31 234{display:block;}',
                'selector' => '.\31 234',
                'message' => 'another escaped selector'
            ],
            'nesting rule' => [
                'cssRule' => /** @lang CSS */ 'label {font-family: system-ui; input{border: blue 2px dashed;}}',
                'selector' => 'label ',
                'message' => 'nesting rule'
            ],
            'nested parentheses' => [
                'cssRule' => /** @lang CSS */ ':is(:not(.a, .b), .c) p, .d{display:block;}',
                'selector' => ':is(:not(.a, .b), .c) p, .d',
                'message' => 'nested parentheses'
            ],
            'braces in an attribute value' => [
                'cssRule' => /** @lang CSS */ '[data-x="{a, b}"], .c{display:block;}',
                'selector' => '[data-x="{a, b}"], .c',
                'message' => 'braces in an attribute value'
            ],
            'escaped bracket and parenthesis' => [
                'cssRule' => /** @lang CSS */ '.w-\\[calc\\(100\\%-1rem\\)\\], .foo\\({display:block;}',
                'selector' => '.w-\\[calc\\(100\\%-1rem\\)\\], .foo\\(',
                'message' => 'escaped bracket and parenthesis'
            ],
            'comment between selectors' => [
                'cssRule' => /** @lang CSS */ '.a /* x, ( */, .c{display:block;}',
                'selector' => '.a /* x, ( */, .c',
                'message' => 'comment between selectors'
            ],
            'trailing comma' => [
                'cssRule' => /** @lang CSS */ '.a,{display:block;}',
                'selector' => '.a,',
                'message' => 'trailing comma'
            ],
            'at-rule prelude without a space' => [
                'cssRule' => /** @lang CSS */ '@media(min-width: 620px){hr.a{width:100%}}',
                'selector' => 'hr.a',
                'message' => 'a fragment of the prelude, `620px)`, is not a selector'
            ],
        ];
    }

    public function testASelectorWithAnUnclosedBracketIsNotMatched(): void
    {
        $selectorsList = self::cssSelectorListToken();

        $this->assertSame(0, preg_match("#{$selectorsList}#ix", '.a:not(.b{display:block;}'));
        $this->assertSame(0, preg_match("#{$selectorsList}#ix", 'a[title{display:block;}'));
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function cssSelectorData(): array
    {
        return [
            'one selector' => ['body', ['body']],
            'top-level commas' => ['.a, .b,.c', ['.a', '.b', '.c']],
            'whitespace and empty selectors' => ["  .a  ,\n .b  ,,", ['.a', '.b']],
            'comma in :is()' => [':is(.a, .b) p, .c', [':is(.a, .b) p', '.c']],
            'comma in :nth-child(of S)' => ['li:nth-child(2n+1 of .x, .y), li', ['li:nth-child(2n+1 of .x, .y)', 'li']],
            'nested parentheses' => [':is(:not(.a, .b), .c) p, .d', [':is(:not(.a, .b), .c) p', '.d']],
            'deeply nested parentheses' => [
                '.x:where(:is(:not(:has(.a, .b), .c), .d), .e) > p, .f',
                ['.x:where(:is(:not(:has(.a, .b), .c), .d), .e) > p', '.f'],
            ],
            'comma in a quoted attribute value' => ['[data-x="a,b"], .c', ['[data-x="a,b"]', '.c']],
            'comma in a single-quoted attribute value' => ["[data-x='a,b'], .c", ["[data-x='a,b']", '.c']],
            'parenthesis in an attribute value inside :is()' => [
                ':is([title=")"], .x) p, .c',
                [':is([title=")"], .x) p', '.c'],
            ],
            'bracket in a quoted attribute value' => ['[title="]"], .c', ['[title="]"]', '.c']],
            'escaped quote in a quoted value' => ['[title="a\\",b"], .c', ['[title="a\\",b"]', '.c']],
            'escaped comma' => ['.a\\,b, .c', ['.a\\,b', '.c']],
            'escaped parenthesis' => ['.foo\\(, .c', ['.foo\\(', '.c']],
            'escaped quotes' => [".content-\\[\\'\\'\\], .c", [".content-\\[\\'\\'\\]", '.c']],
            'hex escape' => ['.\\31 0, .c', ['.\\31 0', '.c']],
            'comma in a comment' => ['.a /* x, y */, .c', ['.a /* x, y */', '.c']],
            'parenthesis in a comment' => ['.a /* ( */, .c', ['.a /* ( */', '.c']],
            'nested rule with &' => ['& > .a, &:hover', ['& > .a', '&:hover']],
        ];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('cssSelectorData')]
    public function testCssSelectorToken(string $selectorList, array $expected): void
    {
        $selector = self::cssSelectorToken();

        preg_match_all("#{$selector}#ix", $selectorList, $matches);
        $selectors = array_values(array_filter(array_map('trim', $matches[0]), fn(string $s): bool => $s !== ''));

        $this->assertSame($expected, $selectors);
    }

    public function testTheSelectorTokenCanBeUsedMoreThanOnceInARegex(): void
    {
        $first = self::cssSelectorToken();
        $second = self::cssSelectorToken();

        $this->assertSame(1, preg_match("#^{$first},{$second}$#", ':is(.a, .b) p,:not(.c, .d)'));
    }

    /**
     * The rules matched in each stylesheet of _data/css, as their count and a hash of their offsets and lengths.
     * Recorded when cssSelectorListToken() was rebuilt on cssSelectorToken(), with the rules the old token matched:
     * the same everywhere but in the minified Vanilla Framework, whose `@media(min-width: 620px){...}` has no space
     * before its parenthesis. The old token matched `620px)` as a selector there, with the whole @media block as its
     * declarations; the new one doesn't, and matches the rules inside instead.
     *
     * @return array<string, array{string, int, string}>
     */
    public static function cssRuleMatchesData(): array
    {
        return [
            'bootstrap' => ['bootstrap.css', 1313, '49f36c5a6f49a822fc83bcc0944a228e'],
            'bulma' => ['bulma.css', 2918, '5654d9d87f52d46ebac7e73c233ac694'],
            'cirrus' => ['cirrus.css', 2530, '881a1b3db8f2da4bff9da1a34614f803'],
            'foundation' => ['foundation.css', 945, '2f0293ed7de7ce4631abb72318f837da'],
            'pico' => ['pico.css', 366, '570697c0a9faec663283c54b4594bd00'],
            'uikit' => ['uikit.css', 1489, '027ef43c64d07b6e7f32046ed85db911'],
            'vanilla-framework' => ['vanilla-framework.css', 1467, '49b45a6c2901eff1f2c50354bd10635e'],
            'bootstrap.min' => ['min/bootstrap.min.css', 1312, '889bbbd5fe71f86f261679e1e5a1b7ee'],
            'bulma.min' => ['min/bulma.min.css', 2893, 'ba85b4a5ab2d3d54d6178b2c7a9cd656'],
            'cirrus.min' => ['min/cirrus.min.css', 1931, '33bce8efc60e894d27529790d7078ca3'],
            'foundation.min' => ['min/foundation.min.css', 945, 'b4389ec3ecc2416877fc01084f47097e'],
            'pico.min' => ['min/pico.min.css', 366, 'a259cf2bea5ecf3652b395cfbd678192'],
            'uikit.min' => ['min/uikit.min.css', 1489, 'c1f615ad044a159200d9997b31aa9ad9'],
            'vanilla-framework.min' => ['min/vanilla-framework.min.css', 1687, '583eb4a2ec900a2d563dbeddcb34a38a'],
        ];
    }

    #[DataProvider('cssRuleMatchesData')]
    public function testTheRulesMatchedInAStylesheet(string $file, int $count, string $signature): void
    {
        $regex = '#' . self::cssSelectorListToken() . self::cssBlockToken() . '#s';

        preg_match_all($regex, file_get_contents(__DIR__ . "/_data/css/{$file}"), $matches, PREG_OFFSET_CAPTURE);

        $this->assertCount($count, $matches[0]);
        $this->assertSame(
            $signature,
            md5(implode(',', array_map(fn(array $m): string => $m[1] . ':' . strlen($m[0]), $matches[0])))
        );
    }

    #[DataProvider('cssSelectorListData')]
    public function testCssSelectorsListToken($cssRule, $selector, $message): void
    {
        $selectorsList = self::cssSelectorListToken();

        preg_match("#{$selectorsList}#ix", $cssRule, $matches);
        $this->assertEquals($selector, $matches[0], $message);
    }

    public static function cssDeclarationsListData(): array
    {
        return [
            [
                'cssRule' => /** @lang CSS */ '#news:target{display:block;}',
                'declaration' => 'display:block;',
                'message' => 'no comment'
            ],
            [
                'cssRule' => /** @lang CSS */ '#news:target{/*comment*/display:block;}',
                'declaration' => '/*comment*/display:block;',
                'message' => 'comment before'
            ],
            [
                'cssRule' => /** @lang CSS */ '#news:target{display: /*comment*/ block;}',
                'declaration' => 'display: /*comment*/ block;',
                'message' => 'comment inside'
            ],
            [
                'cssRule' => /** @lang CSS */ '#news:target{display:block; /*comment*/}',
                'declaration' => 'display:block; /*comment*/',
                'message' => 'comment after'
            ],
            [
                'cssRule' => /** @lang CSS */'p { font-family: \C7 elikfont; }',
                'declaration' => ' font-family: \C7 elikfont; ',
                'message' => 'escaped declaration'
            ],
            [
                'cssRule' => /** @lang CSS */ 'div {border-image: url("/media/diamonds.png") 30 fill / 30px / 30px space;}',
                'declaration' => 'border-image: url("/media/diamonds.png") 30 fill / 30px / 30px space;',
                'message' => 'css url'
            ],
            [
                'cssRule' => /** @lang CSS */ 'div {background: center / contain no-repeat url("../../media/examples/firefox-logo.svg"),
            #eee 35% url("../../media/examples/lizard.png");}',
                'declaration' => 'background: center / contain no-repeat url("../../media/examples/firefox-logo.svg"),
            #eee 35% url("../../media/examples/lizard.png");',
                'message' => 'background'
            ],
            [
                'cssRule' => /** @lang CSS */ 'div {shape-image-threshold: 70%;
shape-image-threshold: 0.7;}',
                'declaration' => 'shape-image-threshold: 70%;
shape-image-threshold: 0.7;',
                'message' => 'shape-image threshold'
            ],
            [
                'cssRule' => /** @lang CSS */ 'div:nth-child(4) {lch(from blue calc(l + 20) c h)}',
                'declaration' => 'lch(from blue calc(l + 20) c h)',
                'message' => 'color'
            ],
            'empty' => [
                'cssRule' => /** @lang CSS */ 'div {}',
                'declaration' => '',
                'message' => 'empty'
            ],
            'starting-style' => [
                'cssRule' => /** @lang CSS */ '#target {
  transition-property: opacity, display;
  transition-duration: 0.5s;
  display: block;
  opacity: 1;
  @starting-style {
    opacity: 0;
  }
}',
                'declaration' => '
  transition-property: opacity, display;
  transition-duration: 0.5s;
  display: block;
  opacity: 1;
  @starting-style {
    opacity: 0;
  }
',
                'message' => 'starting-style'
            ],
            'nesting rule' => [
                'cssRule' => /** @lang CSS */ 'label {font-family: system-ui; input{border: blue 2px dashed;}}',
                'declaration' => 'font-family: system-ui; input{border: blue 2px dashed;}',
                'message' => 'nesting rule'
            ]
        ];
    }

    #[DataProvider('cssDeclarationsListData')]
    public function testCssDeclarationListToken($cssRule, $declaration, $message): void
    {
        $declarationsList = self::cssDeclarationListToken();

        preg_match("#{$declarationsList}#ix", $cssRule, $matches);
        $this->assertEquals($declaration, $matches[0], $message);
    }

    public static function cssRuleData(): array
    {
        return [
            [
                'cssRule' => /** @lang CSS */ 'p {
  color: red;
  text-align: center;
}',
                'message' => 'simple rule'
            ],
            [
                'cssRule' => /** @lang CSS */ 'input[type="search"]::-webkit-search-decoration,
input[type="search"]::-webkit-search-cancel-button {
	-webkit-appearance: none;
}',
                'message' => 'complex rule'
            ],
            [
                'cssRule' => /** @lang */ 'blockquote::after {
  display: block;
  content: \' (source: \' attr(cite) \') \';
  color: hotpink;
}',
                'message' => 'attr'
            ],
            [
                'cssRule' => <<<CSS
label {
    font-family: system-ui; 
    input {
        border: blue 2px dashed;
    }
}
CSS,
            'message' => 'nesting CSS rule'

            ]
        ];
    }

    #[DataProvider('cssRuleData')]
    public function testCssRuleToken($cssRule, $message)
    {
        $cssRuleRegex = self::cssRuleToken();

        preg_match("#{$cssRuleRegex}#ix", $cssRule, $matches);
        $this->assertEquals($cssRule, $matches[0], $message);
    }

    public static function cssRulesTokenData(): array
    {
        return [
            [
                'cssRules' => /** @lang CSS */ 'button,
html input[type="button"],
input[type="reset"],
input[type="submit"] {
	cursor: pointer;
	-webkit-appearance: button;
}

label,
select,
button,
input[type="button"],
input[type="reset"],
input[type="submit"],
input[type="radio"],
input[type="checkbox"] {
	cursor: pointer;
}

input[type="search"] {
	-webkit-box-sizing: content-box;
	-moz-box-sizing: content-box;
	box-sizing: content-box;
	-webkit-appearance: textfield;
}

input[type="search"]::-webkit-search-decoration,
input[type="search"]::-webkit-search-cancel-button {
	-webkit-appearance: none;
}

textarea {
	overflow: auto;
	vertical-align: top;
}',
                'message' => 'css rules'
            ],
                        [
                'cssRules' => /** @lang CSS */ 'button,
html input[type="button"],
input[type="reset"],
input[type="submit"] {
	cursor: pointer;
	-webkit-appearance: button;
}
/**
comment
*/

label,
select, /* comment */
button,
input[type="button"],
input[type="reset"],
input[type="submit"],
input[type="radio"],
input[type="checkbox"] {
	cursor: pointer; /* comment */
}

input[type="search"] {
	-webkit-box-sizing: content-box;
	-moz-box-sizing: content-box;
	box-sizing: content-box;
	/* comment */
	-webkit-appearance: textfield;
}
/* comment */
input[type="search"]::-webkit-search-decoration,
input[type="search"]::-webkit-search-cancel-button {
	-webkit-appearance: none;
}

textarea {
	overflow: auto;
	vertical-align: top;
}',
                'message' => 'with comments'
            ],
        ];
    }

    #[DataProvider('cssRulesTokenData')]
    public function testCssRulesToken(string $cssRules, string $message): void
    {
        $cssRulesListRegex = self::cssRuleListToken();
        $cssString = self::cssStringToken();

        preg_match("#{$cssRulesListRegex}$#ix", $cssRules, $matches);
        $this->assertEquals($cssRules, $matches[0], $message);
    }

    public static function cssRegularAtRulesData(): array
    {
        return [
            'import' => [
                'css' => '@import url("bluish.css") print, screen;',
                'message' => 'import'
            ],
            'namespace' => [
                'css' => '@namespace svg url(http://www.ws.org/200/svg);',
                'message' => 'namespace'
            ],
            'layer' => [
                'css' => '@layer module, state;',
                'message' => 'layer'
            ]
        ];
    }
    #[DataProvider('cssRegularAtRulesData')]
    public function testCssRegularAtRulesToken(string $css, string $message): void
    {
        $atRulesRegex = self::cssRegularAtRulesToken();
        preg_match("#$atRulesRegex#ix", $css, $matches);
        $this->assertEquals($css, $matches[0], $message . '_regular');

        $atNamedRulesRegex = self::cssRegularAtRulesToken($message);
        preg_match("#$atNamedRulesRegex#ix", $css, $matches);
        $this->assertEquals($css, $matches[0], $message . '_named');

        $this->assertEquals(
            1,
            preg_match(
                "#{$atRulesRegex}#ix",
                '@import "common.css" print, screen;'
            ),
            'import with string'
        );

        $this->assertEquals(
            0,
            preg_match(
                "#{$atRulesRegex}#ix",
                '@supports (display: flex) {
  .flex-container > * {
    text-shadow: 0 0 2px blue;
    float: none;
  }

  .flex-container {
    display: flex;
  }
}',
            ),
            'nested rule'
        );
    }

    public static function cssNestedAtRulesData(): array
    {
        return [
            'media' => [
                'css' => /** @lang CSS  */ '@media (400px <= width <= 700px) {
  body {
    line-height: 1.4;
  }
}',
                'message' => 'media'
            ],
            'supports' => [
               'css' => /** @lang CSS */ '@supports (display: flex) {
  @media screen and (min-width: 900px) {
    article {
      display: flex;
    }
  }
}',
            'message' => 'supports'
               ],
            'scope' => [
                'css' => /** @lang CSS */'@scope (.article-body) to (figure) {
  img {
    border: 5px solid black;
    background-color: goldenrod;
  }
}',
                'message' => 'scope'
            ],
            'starting-style' => [
                'css' => /** @lang CSS */ '@starting-style {
  [popover]:popover-open {
    opacity: 0;
    transform: scaleX(0);
  }
}',
                'message' => 'starting-style'
            ],
            'document' => [
                'css' => /** @lang CSS */ '@document url(https://www.example.com/page@2/)
{
  h1 {
    color: green;
  }
}',
                'message' => 'document'
            ],
            'page' => [
                'css' => /** @lang CSS */ '@page :right {
  size: 11in;
  margin-top: 4in;
}',
                'message' => 'page'
            ],
            'font-face' => [
                'css' => /** @lang CSS */ '@font-face {
  font-family: "Trickster";
  src:
    local("Trickster"),
    url("trickster-COLRv1.otf") format("opentype") tech(color-COLRv1),
    url("trickster-outline.otf") format("opentype"),
    url("trickster-outline.woff") format("woff");
}',
               'message' => 'font-face'
            ],
            'keyframes' => [
                'css' =>  /** @lang CSS */ '@keyframes slidein {
  from {
    transform: translateX(0%);
  }

  to {
    transform: translateX(100%);
  }
}',
            'message' => 'keyframes'
            ],
            'counter-style' => [
                'css' => /** @lang CSS */ '@counter-style thumbs {
  system: cyclic;
  symbols: "\1F44D";
  suffix: " ";
}',
                'message' => 'counter-style'
            ],
            'font-feature-values' => [
                'css' => /** @lang CSS */ '@font-feature-values Font One {
  @styleset {
    nice-style: 12;
  }
}',
                'message' => 'font-feature-values'
            ],
            'property' => [
                'css' => /** @lang CSS */ '@property --property-name {
  syntax: "<color>";
  inherits: false;
  initial-value: #c0ffee;
}',
                'message' => 'property'
            ],
            'layer' => [
                'css' =>  /** @lang CSS */ '@layer module {
  .alert {
    border: medium solid violet;
    background-color: yellow;
    color: white;
  }
}',
                'message' => 'layer'
            ]
        ];
    }

    #[DataProvider('cssNestedAtRulesData')]
    public function testCssNestedAtRulesToken(string $css, string $message): void
    {
        $atRulesRegex = self::cssNestingAtRulesToken();

        preg_match("#{$atRulesRegex}#ix", $css, $matches);
        $this->assertEquals($css, $matches[0], $message . '_nested');

        $atNamesRulesRegex = self::cssNestingAtRulesToken($message);

        preg_match("#{$atNamesRulesRegex}#ix", $css, $matches);
        $this->assertEquals($css, $matches[0], $message . '_named');
    }

    public static function cssStringData(): array
    {
        return [
            'bootstrap' => [
                'name' => 'bootstrap'
            ],
            'bulma' => [
                'name' => 'bulma'
            ],
            'foundation' => [
                'name' => 'foundation'
            ],
            'uikit' => [
                'name' => 'uikit'
            ],
            'pico' => [
                'name' => 'pico'
            ],
            'cirrus' => [
                'name' => 'cirrus'
            ],
            'vanilla-framework' => [
                'name' => 'vanilla-framework'
            ]
        ];
    }

    #[DataProvider('cssStringData')]
    public function testCssStringToken(string $name): void
    {
        $cssStringRegex = self::cssStringToken();

        $css = $this->getCss($name);
        preg_match("#^{$cssStringRegex}+$#ix", $css, $matches);
        $this->assertEquals($css, $matches[0], $name . '.css');

        $cssMin = $this->getCssMin($name);
        preg_match("#^{$cssStringRegex}+$#ix", $cssMin, $matches);
        $this->assertEquals($cssMin, $matches[0], $name . '.min.css');
    }

    private function getCss(string $name): string
    {
        return file_get_contents(__DIR__ . "/_data/css/{$name}.css");
    }

    private function getCssMin(string $name): string
    {
        return file_get_contents(__DIR__ . "/_data/css/min/{$name}.min.css");
    }
}
