<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogFilterAdvanced\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The ways a filter of an attribute with options can be shown in the layered navigation.
 */
class DisplayType implements OptionSourceInterface
{
    /** one value at a time, as a list of links (Magento's display) */
    public const SINGLE_SELECT = 'single_select';

    /** several values of the attribute at once, as a list with check boxes */
    public const MULTI_SELECT = 'multi_select';

    /** one value at a time, as tiles */
    public const SINGLE_TILE = 'single_tile';

    /** several values of the attribute at once, as tiles */
    public const MULTI_TILE = 'multi_tile';

    /**
     * Returns the display types.
     *
     * @return array
     * @phpstan-return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::SINGLE_SELECT, 'label' => __('Single Select')],
            ['value' => self::MULTI_SELECT, 'label' => __('Multi Select')],
            ['value' => self::SINGLE_TILE, 'label' => __('Single Tile')],
            ['value' => self::MULTI_TILE, 'label' => __('Multi Tile')]
        ];
    }
}
