<?php

// old plugin docs still exists ? -> delete
$pluginDocs = __DIR__ . '/plugins/docs';
if (file_exists($pluginDocs)) {
    rex_dir::delete($pluginDocs);
}

// Seit 9.2.4 nicht mehr genutzte Dateien entfernen (bleiben sonst in Installation und public/assets liegen)
foreach (['js/alpinejs.js', 'repeater.js'] as $obsoleteAsset) {
    rex_file::delete(rex_path::addon('mform', 'assets/' . $obsoleteAsset));
    rex_file::delete(rex_path::addonAssets('mform', $obsoleteAsset));
}

$addon = rex_addon::get('mform');
$addon->setProperty('successmsg', '<br><strong>' . rex_i18n::msg('mform_change_message') . '</strong>');

// 10.0: Standardwerte der Barrierefreiheits-Prüfung (Einstellungen) nachziehen.
if (null === rex_config::get('mform', 'a11y_check')) {
    rex_config::set('mform', 'a11y_check', true);
}
if (null === rex_config::get('mform', 'a11y_default')) {
    rex_config::set('mform', 'a11y_default', false);
}
