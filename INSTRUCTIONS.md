# Install — zenX Calculator v1.0.0

1. Copy the `ZenxCalculator` folder into `zc_plugins/` (encapsulated —
   do not copy its catalog/admin trees into the webroot).
2. Admin > Modules > Plugin Manager > zenX Calculator > Install.
   The installer adds a `calculator_mode` column to
   `categories_description` if missing, seeds settings, and registers
   Tools > zenX Calculator.
3. Tools > zenX Calculator: assign a mode to each category that should
   show a calculator. Subcategories inherit the nearest ancestor's mode.
4. For box flooring, set each product's order units (or order minimum)
   to its sq ft per box.

## Uninstall

Plugin Manager > Uninstall removes the settings, configuration group and
admin page. The `calculator_mode` column and category assignments are
kept on purpose (store data; the zenX Template reads the same column).
To purge them too:

    ALTER TABLE categories_description DROP calculator_mode;
