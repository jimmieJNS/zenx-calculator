<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    public static function settingDefs(): array
    {
        return [
            'ZENX_CALC_ENABLED' => ['Calculator Enabled', '1'],
            'ZENX_CALC_HEADING' => ['Flooring Calculator Heading', 'Quantity Calculator'],
            'ZENX_CALC_DEFAULT_WASTE' => ['Default Waste % (flooring)', '0'],
            'ZENX_CALC_COVERAGE_OVERAGE' => ['Default Overage % (thinset/grout/patch)', '10'],
        ];
    }

    private function addKey(string $key, array $properties): void
    {
        if (method_exists($this, 'addConfigurationKey')) {
            $this->addConfigurationKey($key, $properties);
            return;
        }
        global $db;
        $exists = $db->Execute("SELECT configuration_id FROM " . TABLE_CONFIGURATION
            . " WHERE configuration_key = '" . $db->prepare_input($key) . "' LIMIT 1");
        if (!$exists->EOF) return;
        $data = ['configuration_key' => $key, 'date_added' => 'now()'];
        foreach (['configuration_title','configuration_value','configuration_description',
                  'configuration_group_id','sort_order'] as $f) {
            if (isset($properties[$f])) $data[$f] = $properties[$f];
        }
        zen_db_perform(TABLE_CONFIGURATION, $data);
    }

    protected function executeInstall()
    {
        global $db;
        // Per-category calculator mode column (kept on uninstall: it is
        // store data, and the zenX Template reads the same column).
        $col = $db->Execute("SHOW COLUMNS FROM " . TABLE_CATEGORIES_DESCRIPTION . " LIKE 'calculator_mode'");
        if ($col->EOF) {
            $db->Execute("ALTER TABLE " . TABLE_CATEGORIES_DESCRIPTION
                . " ADD calculator_mode int(4) NULL DEFAULT NULL");
        }
        $check = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP
            . " WHERE configuration_group_title = 'zenX Calculator'");
        if ($check->EOF) {
            $db->Execute("INSERT INTO " . TABLE_CONFIGURATION_GROUP
                . " (configuration_group_title, configuration_group_description, sort_order, visible)"
                . " VALUES ('zenX Calculator', 'Product calculator settings (Tools > zenX Calculator)', 920, 0)");
            $groupId = (int)$db->insert_ID();
        } else {
            $groupId = (int)$check->fields['configuration_group_id'];
            $db->Execute("UPDATE " . TABLE_CONFIGURATION_GROUP . " SET visible = 0"
                . " WHERE configuration_group_id = " . $groupId);
        }
        $sort = 10;
        foreach (self::settingDefs() as $key => [$title, $default]) {
            $this->addKey($key, [
                'configuration_title' => $title,
                'configuration_value' => $default,
                'configuration_description' => 'Managed on Tools > zenX Calculator.',
                'configuration_group_id' => $groupId,
                'sort_order' => $sort++,
            ]);
        }
        zen_deregister_admin_pages(['toolsZenxCalculator']);
        zen_register_admin_page('toolsZenxCalculator', 'BOX_TOOLS_ZENX_CALCULATOR',
            'FILENAME_ZENX_CALCULATOR', '', 'tools', 'Y', 920);
        parent::executeInstall();
    }

    protected function executeUpgrade($oldVersion = null)
    {
        $this->executeInstall();
        parent::executeUpgrade($oldVersion);
    }

    protected function executeUninstall()
    {
        global $db;
        zen_deregister_admin_pages(['toolsZenxCalculator']);
        $keys = array_keys(self::settingDefs());
        if (method_exists($this, 'deleteConfigurationKeys')) {
            $this->deleteConfigurationKeys($keys);
        } else {
            $list = implode("','", array_map(static fn($k) => $db->prepare_input($k), $keys));
            $db->Execute("DELETE FROM " . TABLE_CONFIGURATION
                . " WHERE configuration_key IN ('" . $list . "')");
        }
        // Delete the group only when empty; calculator_mode column and
        // category assignments stay (documented in INSTRUCTIONS).
        $db->Execute("DELETE FROM " . TABLE_CONFIGURATION_GROUP
            . " WHERE configuration_group_title = 'zenX Calculator'"
            . " AND NOT EXISTS (SELECT 1 FROM " . TABLE_CONFIGURATION
            . " WHERE " . TABLE_CONFIGURATION . ".configuration_group_id = "
            . TABLE_CONFIGURATION_GROUP . ".configuration_group_id)");
        parent::executeUninstall();
    }
}
