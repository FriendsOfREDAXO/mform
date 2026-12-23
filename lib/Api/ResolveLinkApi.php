<?php

namespace FriendsOfREDAXO\MForm\Api;

use rex;
use rex_api_result;
use rex_response;
use rex_user;
use rex_var_custom_link;
use rex_yform_manager_table;
use rex_yform_manager_table_perm_edit;
use rex_yform_manager_table_perm_view;

/**
 * API-Endpunkt zum Auflösen eines Custom-Link-Wertes in einen Anzeigenamen
 * (Aufruf aus customlink.js und list-widget.js).
 *
 * Registrierung in boot.php: rex_api_function::register('mform_resolve_link', self::class)
 * Aufruf (Backend): index.php?rex-api-call=mform_resolve_link&value=8
 *
 * Datensätze (rex-tabelle://ID) löst er nur für YForm-Tabellen auf, für die der Benutzer
 * Rechte hat, andere Tabellen nur für Admins. Sonst kommt der Wert unverändert zurück.
 *
 * @package FriendsOfREDAXO\MForm
 */
class ResolveLinkApi extends BackendApi
{
    protected function handle(rex_user $user): rex_api_result
    {
        $value = \rex_request('value', 'string', '');

        if ('' === $value || !self::mayResolve($user, $value)) {
            rex_response::sendJson(['text' => $value]);
            exit;
        }

        rex_response::sendJson(['text' => rex_var_custom_link::getCustomLinkText($value)]);
        exit;
    }

    private static function mayResolve(rex_user $user, string $value): bool
    {
        if (1 !== preg_match('/^(rex-[a-z0-9-]+):\/\/\d+$/i', $value, $m)) {
            return true;
        }

        $table = str_replace('-', '_', strtolower($m[1]));

        // Benutzerkonten (Backend und YCom) werden nie aufgelöst, auch nicht für Admins.
        if (rex::getTable('user') === $table || str_starts_with($table, rex::getTablePrefix() . 'ycom_')) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }
        if (!class_exists(rex_yform_manager_table::class) || null === rex_yform_manager_table::get($table)) {
            return false;
        }
        $view = $user->getComplexPerm('yform_manager_table_view');
        $edit = $user->getComplexPerm('yform_manager_table_edit');

        return ($view instanceof rex_yform_manager_table_perm_view && $view->hasPerm($table))
            || ($edit instanceof rex_yform_manager_table_perm_edit && $edit->hasPerm($table));
    }
}
