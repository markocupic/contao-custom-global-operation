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

namespace Markocupic\ContaoCustomGlobalOperation\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Markocupic\ContaoCustomGlobalOperation\MenuBuilder\MenuBuilder;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;

/**
 * Moves the global operations with "custom_glob_op => true" out of the button bar
 * into the custom menus.
 *
 * The content of the list items is taken over exactly as Contao renders it: a link
 * or a form (attributes, icon and label) or, if the operation has been disabled,
 * the greyed out icon and the label.
 */
#[AsHook('parseBackendTemplate', priority: 100)]
class ParseBackendTemplateListener
{
    private const array ANCHORS = [
        '<div class="tl_listing_container',
        '<p class="tl_empty"',
    ];

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly Environment $twig,
        private readonly MenuBuilder $menuBuilder,
    ) {
    }

    public function __invoke(string $buffer, string $template): string
    {
        if ('be_main' !== $template) {
            return $buffer;
        }

        $strTable = (string) $this->requestStack->getCurrentRequest()?->query->get('table');

        if ('' === $strTable || !\is_array($GLOBALS['TL_DCA'][$strTable] ?? null)) {
            return $buffer;
        }

        // Find the list items of the custom global operations. An operation can be
        // rendered twice (in the button bar and in the "more" menu).
        $regexp = '/<li\b[^>]*\s'.LoadDataContainerListener::DATA_ATTRIBUTE.'="([^"]*)"[^>]*>(.*?)<\/li>/si';

        if (!preg_match_all($regexp, $buffer, $matches, PREG_SET_ORDER)) {
            return $buffer;
        }

        // Without a place for the menus the operations stay where Contao rendered
        // them, otherwise they would get lost.
        if (null === ($anchor = $this->findAnchor($buffer))) {
            return $buffer;
        }

        $items = [];

        foreach ($matches as [$html, $name, $content]) {
            $items[$name] ??= $this->cleanUp($content);

            // Remove the original list item from the global operations
            $buffer = str_replace($html, '', $buffer);
        }

        $menus = $this->menuBuilder->buildMenus($GLOBALS['TL_DCA'][$strTable], $items);

        if (!$menus) {
            return $buffer;
        }

        $strMenuContainer = $this->twig->render('@MarkocupicContaoCustomGlobalOperation/be_nav_container.html.twig', [
            'menus' => $menus,
        ]);

        // Only the first occurrence: the anchor could appear again further down
        return substr_replace($buffer, $strMenuContainer.$anchor, strpos($buffer, $anchor), \strlen($anchor));
    }

    /**
     * The menus are placed in front of the listing. A list without records has
     * no listing, there Contao renders the "no records found" paragraph instead.
     */
    private function findAnchor(string $buffer): string|null
    {
        foreach (self::ANCHORS as $anchor) {
            if (str_contains($buffer, $anchor)) {
                return $anchor;
            }
        }

        return null;
    }

    /**
     * The operation is moved out of the operations menu, so the action closing
     * this menu would point to a missing controller.
     */
    private function cleanUp(string $html): string
    {
        return trim(preg_replace('/\s*contao--operations-menu#close/', '', $html) ?? $html);
    }
}
