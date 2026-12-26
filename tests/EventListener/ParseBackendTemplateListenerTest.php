<?php

declare(strict_types=1);

/*
 * This file is part of Contao Custom Global Operation.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 * For the full copyright and license information,
 * please view the LICENSE file that was distributed with this source code.
 * @link https://github.com/markocupic/contao-custom-global-operation
 */

namespace Markocupic\ContaoCustomGlobalOperation\Tests\EventListener;

use Markocupic\ContaoCustomGlobalOperation\EventListener\ParseBackendTemplateListener;
use Markocupic\ContaoCustomGlobalOperation\MenuBuilder\MenuBuilder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

class ParseBackendTemplateListenerTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['TL_DCA']['tl_test']['list']['global_operations'] = [
            'all' => ['href' => 'act=select'],
            'export' => ['href' => 'key=export', 'custom_glob_op' => true, 'custom_glob_op_options' => ['add_to_menu_group' => 'tools', 'sorting' => 20]],
            'import' => ['href' => 'key=import', 'custom_glob_op' => true, 'custom_glob_op_options' => ['add_to_menu_group' => 'tools', 'sorting' => 10]],
            'report' => ['href' => 'key=report', 'custom_glob_op' => true, 'custom_glob_op_options' => ['add_to_menu_group' => 'reports']],
        ];
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['TL_DCA']['tl_test']);
    }

    public function testMovesTheOperationsIntoTheMenus(): void
    {
        // The operations are rendered twice: in the button bar and in the "more" menu
        $export = '<a class="export has-icon" data-customglobop="export" data-action=" contao--operations-menu#close" href="contao?do=test&amp;key=export"><img src="export.svg" alt=""> Export</a>';
        $import = '<a class="import" data-customglobop="import" data-action=" contao--operations-menu#close" href="contao?do=test&amp;key=import"> Import</a>';

        $buffer = '<div class="operations" id="tl_buttons"><ul>'
            .'<li><a class="all" href="contao?do=test&amp;act=select">Edit multiple</a></li>'
            .'<li data-customglobop="import">'.$import.'</li>'
            .'<li data-customglobop="export">'.$export.'</li>'
            .'<li class="operations-menu-container is-hidden"><ul class="operations-menu">'
            .'<li><a class="all" href="contao?do=test&amp;act=select">Edit multiple</a></li>'
            .'<li data-customglobop="import">'.$import.'</li>'
            .'<li data-customglobop="export" class="separator">'.$export.'</li>'
            .'</ul></li>'
            .'</ul></div><div class="tl_listing_container list_view"></div>';

        $result = $this->createListener()($buffer, 'be_main');

        $this->assertSame(1, substr_count($result, 'key=export'));
        $this->assertSame(1, substr_count($result, 'key=import'));
        $this->assertSame(2, substr_count($result, 'act=select'), 'Other operations are not touched');
        $this->assertStringNotContainsString('<li data-customglobop', $result);
        $this->assertStringNotContainsString('contao--operations-menu#close', $result);
        $this->assertStringNotContainsString('&amp;amp;', $result);
        $this->assertStringContainsString('<img src="export.svg" alt=""> Export</a>', $result);
        $this->assertMatchesRegularExpression('/<ul data-name="tools">.*key=export.*key=import.*<\/ul>/s', $result, 'Sorted by the "sorting" option (higher values first)');
        $this->assertMatchesRegularExpression('/<\/div><div class="nav">.*<\/div><div class="tl_listing_container list_view">/s', $result, 'The menus are placed in front of the listing');
        $this->assertStringNotContainsString('class="disabled"', $result);
    }

    public function testMovesADisabledOperationIntoTheMenu(): void
    {
        // $operation->disable(): Contao renders no link, but the greyed out icon and the label
        $buffer = '<div class="operations" id="tl_buttons"><ul>'
            .'<li><a class="all" href="contao?do=test&amp;act=select">Edit multiple</a></li>'
            .'<li data-customglobop="report"> <img src="report--disabled.svg" alt=""> Report </li>'
            .'<li data-customglobop="export"><a data-customglobop="export" href="contao?do=test&amp;key=export">Export</a></li>'
            .'</ul></div><div class="tl_listing_container list_view"></div>';

        $result = $this->createListener()($buffer, 'be_main');

        $this->assertSame(1, substr_count($result, 'report--disabled.svg'));
        $this->assertStringContainsString('<ul data-name="reports"><li data-name="report" class="disabled"><img src="report--disabled.svg" alt=""> Report</li></ul>', $result);
        $this->assertStringContainsString('<li data-name="export"><a data-customglobop="export"', $result);
        $this->assertStringContainsString('<div class="operations" id="tl_buttons"><ul><li><a class="all" href="contao?do=test&amp;act=select">Edit multiple</a></li></ul></div>', $result);
    }

    public function testMovesAnOperationWithAFormIntoTheMenu(): void
    {
        // Operations with "method => POST" are rendered as form
        $form = '<form action="contao?do=test&amp;key=export" method="POST"><button type="submit" class="export">Export</button></form>';

        $buffer = '<div id="tl_buttons"><ul><li data-customglobop="export">'.$form.'</li></ul></div><div class="tl_listing_container list_view"></div>';

        $result = $this->createListener()($buffer, 'be_main');

        $this->assertStringContainsString('<li data-name="export">'.$form.'</li>', $result);
        $this->assertStringContainsString('<div id="tl_buttons"><ul></ul></div>', $result);
    }

    public function testPlacesTheMenusInFrontOfTheEmptyMessageOfAListWithoutRecords(): void
    {
        // A list without records has no listing container
        $buffer = '<div id="tl_buttons"><ul>'
            .'<li><a class="header_back" href="contao?do=test">Back</a></li>'
            .'<li data-customglobop="export"><a data-customglobop="export" href="contao?do=test&amp;key=export">Export</a></li>'
            .'</ul></div><p class="tl_empty">No records found.</p>';

        $result = $this->createListener()($buffer, 'be_main');

        $this->assertSame(1, substr_count($result, 'key=export'));
        $this->assertStringNotContainsString('<li data-customglobop', $result);
        $this->assertMatchesRegularExpression('/<\/div><div class="nav">.*key=export.*<\/div><p class="tl_empty">/s', $result);
    }

    public function testKeepsTheOperationsIfThereIsNoPlaceForTheMenus(): void
    {
        $buffer = '<div id="tl_buttons"><ul><li data-customglobop="export"><a data-customglobop="export" href="contao?do=test&amp;key=export">Export</a></li></ul></div><div class="unknown"></div>';

        $this->assertSame($buffer, $this->createListener()($buffer, 'be_main'));
    }

    public function testDoesNotChangeTheBufferWithoutCustomOperations(): void
    {
        $buffer = '<div id="tl_buttons"><ul><li><a class="all" href="contao?do=test&amp;act=select">Edit multiple</a></li></ul></div><div class="tl_listing_container list_view"></div>';

        $this->assertSame($buffer, $this->createListener()($buffer, 'be_main'));
    }

    public function testIgnoresOtherTemplates(): void
    {
        $buffer = '<ul><li data-customglobop="export"><a href="x">Export</a></li></ul><div class="tl_listing_container"></div>';

        $this->assertSame($buffer, $this->createListener()($buffer, 'be_login'));
    }

    private function createListener(): ParseBackendTemplateListener
    {
        $requestStack = new RequestStack();
        $requestStack->push(new Request(['table' => 'tl_test']));

        // The original template uses the attrs() function of Contao
        $template = '<div class="nav">'
            .'{% for group, items in menus %}<ul data-name="{{ group }}">'
            .'{% for item in items %}<li data-name="{{ item.name }}"{% if item.disabled %} class="disabled"{% endif %}>{{ item.html|raw }}</li>{% endfor %}'
            .'</ul>{% endfor %}'
            .'</div>';

        $twig = new Environment(new ArrayLoader([
            '@MarkocupicContaoCustomGlobalOperation/be_nav_container.html.twig' => $template,
        ]));

        return new ParseBackendTemplateListener($requestStack, $twig, new MenuBuilder());
    }
}
