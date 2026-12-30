<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */

/**
 * zenX Calculator: product-page quantity calculators.
 *
 * Modes (categories_description.calculator_mode, set in
 * Tools > zenX Calculator, inherited from the nearest ancestor category):
 *   1 carpet, 2 hard surface by the box, 6 sheet vinyl,
 *   3 thinset (trowel notch), 4 grout (tile/joint), 5 patch/self-leveler.
 *
 * Rendered at NOTIFY_FOOTER_END as a self-contained script that builds
 * the calculator box above the Add to Cart quantity on any template.
 * If the page already contains a [data-zenx-calculator] box (the zenX
 * Template renders its own), the script steps aside — never two boxes.
 */
class ZenxCalculatorManager
{
    public static function setting(string $key, string $default = ''): string
    {
        return defined($key) ? (string)constant($key) : $default;
    }

    private static function ancestors(int $catId): array
    {
        global $db;
        $ids = []; $cur = $catId; $guard = 0;
        while ($cur > 0 && $guard++ < 12) {
            $ids[] = $cur;
            $r = $db->Execute("SELECT parent_id FROM " . TABLE_CATEGORIES
                . " WHERE categories_id = " . (int)$cur . " LIMIT 1");
            if ($r->EOF) break;
            $cur = (int)$r->fields['parent_id'];
        }
        return $ids;
    }

    private static function hasColumn(string $table, string $column): bool
    {
        global $db;
        $r = $db->Execute("SHOW COLUMNS FROM " . $table . " LIKE '" . $db->prepare_input($column) . "'");
        return !$r->EOF;
    }

    public static function modeForProduct(array $row): int
    {
        global $db;
        if (!self::hasColumn(TABLE_CATEGORIES_DESCRIPTION, 'calculator_mode')) return 0;
        $ancestors = self::ancestors((int)($row['master_categories_id'] ?? 0));
        if (!$ancestors) return 0;
        $r = $db->Execute("SELECT categories_id, calculator_mode FROM " . TABLE_CATEGORIES_DESCRIPTION
            . " WHERE categories_id IN (" . implode(',', array_map('intval', $ancestors)) . ")"
            . " AND language_id = " . (int)($_SESSION['languages_id'] ?? 1));
        $modes = [];
        while (!$r->EOF) { $modes[(int)$r->fields['categories_id']] = (int)$r->fields['calculator_mode']; $r->MoveNext(); }
        foreach ($ancestors as $catId) {
            $mode = $modes[$catId] ?? 0;
            if ($mode >= 1 && $mode <= 6) return $mode;
        }
        return 0;
    }

    /** Sq ft per box/carton: order units when set, else the order minimum. */
    public static function coverage(array $row): float
    {
        $units = (float)($row['products_quantity_order_units'] ?? 0);
        $min = (float)($row['products_quantity_order_min'] ?? 0);
        if ($units > 1) return $units;
        return $min > 0 ? $min : 1.0;
    }

    /** Per-product coverage override: product_extra_fields JSON {"calc":{...}}. */
    public static function overrideFor(int $productsId): ?array
    {
        global $db;
        $r = $db->Execute("SHOW TABLES LIKE 'product_extra_fields'");
        if ($r->EOF) return null;
        $r = $db->Execute("SELECT extra_field FROM product_extra_fields WHERE products_id = "
            . (int)$productsId . " LIMIT 1");
        if ($r->EOF || empty($r->fields['extra_field'])) return null;
        $data = json_decode((string)$r->fields['extra_field'], true);
        return (is_array($data) && isset($data['calc']) && is_array($data['calc'])) ? $data['calc'] : null;
    }

    public static function render(): string
    {
        global $db, $currencies;
        if (self::setting('ZENX_CALC_ENABLED', '1') !== '1') return '';
        $page = $GLOBALS['current_page_base'] ?? ($_GET['main_page'] ?? '');
        if ($page !== 'product_info') return '';
        $pid = (int)($_GET['products_id'] ?? 0);
        if ($pid <= 0) return '';
        $r = $db->Execute("SELECT products_id, master_categories_id, products_price, product_is_call,"
            . " product_is_free, products_quantity_order_min, products_quantity_order_units"
            . " FROM " . TABLE_PRODUCTS . " WHERE products_id = " . $pid . " AND products_status = 1 LIMIT 1");
        if ($r->EOF) return '';
        $row = $r->fields;
        $mode = self::modeForProduct($row);
        if ($mode === 0) return '';
        $price = function_exists('zen_get_products_actual_price')
            ? (float)zen_get_products_actual_price($pid) : (float)$row['products_price'];
        // Call-for-price: never advertise a price through calculator data.
        $cfp = (int)$row['product_is_call'] === 1
            || ($price <= 0 && (int)$row['product_is_free'] !== 1);
        $config = [
            'mode' => $mode,
            'coverage' => self::coverage($row),
            'price' => $cfp ? 0 : $price,
            'min' => max(1.0, (float)$row['products_quantity_order_min']),
            'cfp' => $cfp ? 1 : 0,
            'waste' => max(0, min(50, (int)self::setting('ZENX_CALC_DEFAULT_WASTE', '0'))),
            'overage' => max(0, min(25, (int)self::setting('ZENX_CALC_COVERAGE_OVERAGE', '10'))),
            'heading' => self::setting('ZENX_CALC_HEADING', 'Quantity Calculator'),
            'override' => ($mode >= 3 && $mode <= 5) ? self::overrideFor($pid) : null,
        ];
        $jsFile = __DIR__ . '/zenx_calculator.js';
        $js = is_readable($jsFile) ? (string)file_get_contents($jsFile) : '';
        if ($js === '') return '';
        return '<script>window.ZenxCalculatorConfig = '
            . json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>' . "\n"
            . '<script>' . "\n" . $js . "\n</script>\n";
    }
}
