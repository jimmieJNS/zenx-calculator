<?php
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
require('includes/application_top.php');

$modes = [
    0 => 'None',
    1 => 'Carpet (sq ft / sq yd / pad)',
    2 => 'Hard surface by the box (sq ft per box from order units/minimum)',
    6 => 'Sheet vinyl (sq ft / sq yd)',
    3 => 'Thinset / mortar (trowel notch)',
    4 => 'Grout (tile + joint size)',
    5 => 'Patch / self-leveler (pour thickness)',
];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_settings'])) {
        $values = [
            'ZENX_CALC_ENABLED' => !empty($_POST['enabled']) ? '1' : '0',
            'ZENX_CALC_HEADING' => trim((string)($_POST['heading'] ?? 'Quantity Calculator')) ?: 'Quantity Calculator',
            'ZENX_CALC_DEFAULT_WASTE' => (string)max(0, min(50, (int)($_POST['waste'] ?? 0))),
            'ZENX_CALC_COVERAGE_OVERAGE' => (string)max(0, min(25, (int)($_POST['overage'] ?? 10))),
        ];
        foreach ($values as $key => $value) {
            $db->Execute("UPDATE " . TABLE_CONFIGURATION
                . " SET configuration_value = '" . $db->prepare_input($value) . "'"
                . " WHERE configuration_key = '" . $db->prepare_input($key) . "'");
        }
        $message = 'Settings saved.';
    } elseif (isset($_POST['save_mode'])) {
        $catId = (int)($_POST['categories_id'] ?? 0);
        $mode = (int)($_POST['calculator_mode'] ?? 0);
        if ($catId > 0 && array_key_exists($mode, $modes)) {
            $db->Execute("UPDATE " . TABLE_CATEGORIES_DESCRIPTION
                . " SET calculator_mode = " . ($mode === 0 ? 'NULL' : $mode)
                . " WHERE categories_id = " . $catId);
            $message = 'Category calculator mode saved. Subcategories inherit it unless they set their own.';
        }
    }
}

$setting = static function (string $key, string $default = '') use ($db): string {
    $r = $db->Execute("SELECT configuration_value FROM " . TABLE_CONFIGURATION
        . " WHERE configuration_key = '" . $db->prepare_input($key) . "' LIMIT 1");
    return $r->EOF ? $default : (string)$r->fields['configuration_value'];
};
$e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$categories = [];
$r = $db->Execute("SELECT c.categories_id, c.parent_id, cd.categories_name, cd.calculator_mode"
    . " FROM " . TABLE_CATEGORIES . " c JOIN " . TABLE_CATEGORIES_DESCRIPTION . " cd"
    . " ON cd.categories_id = c.categories_id AND cd.language_id = " . (int)$_SESSION['languages_id']
    . " ORDER BY cd.categories_name");
while (!$r->EOF) { $categories[] = $r->fields; $r->MoveNext(); }
$assigned = array_filter($categories, static fn($c) => (int)($c['calculator_mode'] ?? 0) > 0);
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<meta charset="<?php echo CHARSET; ?>">
<title><?php echo TITLE; ?> - zenX Calculator</title>
<link rel="stylesheet" href="includes/stylesheet.css">
</head>
<body>
<?php require(DIR_WS_INCLUDES . 'header.php'); ?>
<div class="container-fluid">
  <h1>zenX Calculator</h1>
  <p>Product-page quantity calculators. Set a mode on a category and every
     product in it (and its subcategories, unless they set their own) shows
     the calculator above Add to Cart; it fills the cart quantity.
     If your template already renders a calculator, this plugin steps aside.</p>
  <?php if ($message !== '') { ?><div class="alert alert-success"><?php echo $e($message); ?></div><?php } ?>

  <h2>Settings</h2>
  <?php echo zen_draw_form('zenx_calc_settings', FILENAME_ZENX_CALCULATOR, '', 'post'); ?>
    <p><label><input type="checkbox" name="enabled" value="1"<?php echo $setting('ZENX_CALC_ENABLED', '1') === '1' ? ' checked' : ''; ?>> Calculator enabled</label></p>
    <p><label>Flooring heading<br>
      <input type="text" name="heading" size="40" value="<?php echo $e($setting('ZENX_CALC_HEADING', 'Quantity Calculator')); ?>"></label></p>
    <p><label>Default waste % (flooring, 0-50)<br>
      <input type="number" name="waste" min="0" max="50" value="<?php echo $e($setting('ZENX_CALC_DEFAULT_WASTE', '0')); ?>"></label></p>
    <p><label>Default overage % (thinset/grout/patch, 0-25)<br>
      <input type="number" name="overage" min="0" max="25" value="<?php echo $e($setting('ZENX_CALC_COVERAGE_OVERAGE', '10')); ?>"></label></p>
    <p><button type="submit" name="save_settings" value="1" class="btn btn-primary">Save settings</button></p>
  </form>

  <h2>Category modes</h2>
  <?php echo zen_draw_form('zenx_calc_mode', FILENAME_ZENX_CALCULATOR, '', 'post'); ?>
    <p><label>Category<br>
      <select name="categories_id">
      <?php foreach ($categories as $c) { ?>
        <option value="<?php echo (int)$c['categories_id']; ?>"><?php echo $e($c['categories_name']); ?> (#<?php echo (int)$c['categories_id']; ?>)<?php echo (int)($c['calculator_mode'] ?? 0) > 0 ? ' — ' . $e($modes[(int)$c['calculator_mode']] ?? '') : ''; ?></option>
      <?php } ?>
      </select></label></p>
    <p><label>Calculator mode<br>
      <select name="calculator_mode">
      <?php foreach ($modes as $value => $label) { ?>
        <option value="<?php echo $value; ?>"><?php echo $e($label); ?></option>
      <?php } ?>
      </select></label></p>
    <p><button type="submit" name="save_mode" value="1" class="btn btn-primary">Save category mode</button></p>
  </form>

  <h3>Categories with a calculator (<?php echo count($assigned); ?>)</h3>
  <table class="table table-striped">
    <tr><th>Category</th><th>ID</th><th>Mode</th></tr>
    <?php foreach ($assigned as $c) { ?>
    <tr><td><?php echo $e($c['categories_name']); ?></td><td><?php echo (int)$c['categories_id']; ?></td>
        <td><?php echo $e($modes[(int)$c['calculator_mode']] ?? (string)$c['calculator_mode']); ?></td></tr>
    <?php } ?>
  </table>
  <p>Per-product coverage overrides (thinset/grout/patch): store JSON in
     <code>product_extra_fields.extra_field</code> as
     <code>{"calc":{"profile":"thinset-lft-50"}}</code> or with explicit
     <code>notches</code> / <code>density</code> / <code>unit_lb</code> /
     <code>yield_sqft_at_1_8</code> values. See README for profile names.</p>
</div>
<?php require(DIR_WS_INCLUDES . 'footer.php'); ?>
</body>
</html>
<?php require(DIR_WS_INCLUDES . 'application_bottom.php'); ?>
