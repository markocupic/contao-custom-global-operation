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
use Contao\CoreBundle\String\HtmlAttributes;

/**
 * Marks the global operations with "custom_glob_op => true", so that the
 * ParseBackendTemplateListener finds them in the rendered button bar.
 */
#[AsHook('loadDataContainer', priority: 100)]
class LoadDataContainerListener
{
    public const DATA_ATTRIBUTE = 'data-customglobop';

    public function __invoke(string $table): void
    {
        foreach (($GLOBALS['TL_DCA'][$table]['list']['global_operations'] ?? []) as $name => $operation) {
            if (!\is_array($operation) || true !== ($operation['custom_glob_op'] ?? null)) {
                continue;
            }

            $name = (string) $name;

            // The link
            $operation['attributes'] = $this->addDataAttribute($operation['attributes'] ?? null, $name);

            // The list item: a disabled operation ($operation->disable()) is rendered
            // without a link, as list item with a greyed out icon and the label.
            $operation['listAttributes'] = $this->addDataAttribute($operation['listAttributes'] ?? null, $name);

            // Contao renders an operation without a link only in the button bar, not in
            // the "more" menu. Operations that are not primary are only rendered in the
            // "more" menu, so a disabled operation would get lost.
            $operation['primary'] ??= true;

            $GLOBALS['TL_DCA'][$table]['list']['global_operations'][$name] = $operation;
        }
    }

    /**
     * The attributes can be defined as string, as array or as HtmlAttributes object.
     */
    private function addDataAttribute(mixed $attributes, string $name): mixed
    {
        if ($attributes instanceof HtmlAttributes) {
            return $attributes->set(self::DATA_ATTRIBUTE, $name);
        }

        if (\is_array($attributes)) {
            $attributes[self::DATA_ATTRIBUTE] = $name;

            return $attributes;
        }

        return trim(\sprintf('%s %s="%s"', (string) $attributes, self::DATA_ATTRIBUTE, $name));
    }
}
