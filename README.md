# zenX Calculator v1.0.0

Product-page quantity calculators for flooring and installation-materials
stores, packaged as a standalone encapsulated Zen Cart plugin. Works with
any template; if the zenX Template already renders a calculator on the
page, this plugin steps aside so there is never a duplicate box.

## Modes (set per category, inherited by subcategories)

1. **Carpet** — area sq ft → total to order, sq yards, pad rolls (30 yd).
2. **Hard surface by the box** — area + waste % → boxes needed, total
   coverage, underlayment rolls. Sq ft per box comes from the product's
   order units, else its order minimum.
6. **Sheet vinyl** — area sq ft → total to order, sq yards.
3. **Thinset / mortar** — area + trowel notch + overage → bags.
4. **Grout** — area + tile length/width/thickness + joint width + overage
   → bags/kits/gallons (volume math).
5. **Patch / self-leveler** — area + pour thickness + overage → bags.

The calculator fills the Add to Cart quantity (sq ft for flooring modes,
bags/units for materials modes) and shows an estimated total unless the
product is call-for-price.

Coverage profiles use manufacturer Technical Data Sheet low ends
(MAPEI, ARDEX, SGM, XL Brands, Bostik). Per-product overrides: JSON in
`product_extra_fields.extra_field`, e.g.
`{"calc":{"profile":"thinset-lft-50"}}` or explicit `notches`,
`density`, `unit_lb`, `unit_label`, `yield_sqft_at_1_8`, `min_in`,
`max_in`, `note`. Profile names: thinset-std-50, thinset-unmod-50,
thinset-lft-50, thinset-lft-40, thinset-lightweight-30,
thinset-keraflex-44, thinset-glass-43, grout-sanded, grout-sanded-rapid,
grout-unsanded, grout-ready, grout-epoxy, leveler-std-50,
leveler-deep-50, leveler-50-deep, patch-25, patch-40, skimcoat-10.

## Settings

Tools > zenX Calculator: enable/disable, flooring heading, default
waste %, default overage %, and per-category mode assignment.

Requires Zen Cart 2.0.0–2.2.3. GPL-2.0.
