# Changelog

## 2.1.0

### Added

- Hyvä themes: styles for the display types, and "Expanded in Layered Navigation" opens the filters.
- Filters with the data `infrangible_fixed` keep a single value, for the attributes of landing pages.

## 2.0.0

First version as Infrangible module, based on Tofex Catalog Advanced Filter 1.0.2.

### Added

- Display types in the layered navigation per product attribute: Single Select (Magento's list), Multi Select (several
  values at once, combined with "or"), Single Tile and Multi Tile (styled like the size swatches of configurable
  products).
- Filters with several selectable values stay visible after a value is selected, count their values without their
  own selection, keep selected values without products in their list, and list each selected value in "Now Shopping
  by" to be removed on its own.
- "Expanded in Layered Navigation" per product attribute: the filter starts open in Luma's accordion.

### Breaking changes

- Requires Magento 2.4.6 or newer and PHP 8.1 or newer.
- The settings are stored in the new columns `filter_display_type` and `filter_expanded` of `catalog_eav_attribute`;
  the columns `display_type` and `is_closed` and the category attribute `filter_configuration` of the Tofex module are
  not used. "Closed" is replaced by "Expanded", because Luma starts with all filters closed.
- Removed the data source interface for external search engines and the unused display types (slider, image tiles,
  quick search); they may return in later versions.
