<?php

namespace FriendsOfREDAXO\MForm\Api;

use FriendsOfRedaxo\MForm\A11y\MediaMetaChecker;
use rex_api_result;
use rex_response;
use rex_user;

use function count;
use function is_array;
use function is_string;

/**
 * API-Endpunkt der A11y-Metadaten-Prüfung (#397).
 *
 * Registrierung in boot.php: rex_api_function::register('mform_a11y_check', self::class)
 * Aufruf (POST/GET): index.php?rex-api-call=mform_a11y_check&files=["a.jpg","b.png"]&rules=[{"field":"med_alt","message":""}]
 * Antwort: {"results": [{filename, exists, is_image, edit_url, issues: [{field, message, languages, code}]}]}
 *
 * Nur für angemeldete Backend-Benutzer (BackendApi). Regeln werden serverseitig erneut normalisiert,
 * damit nur med_*- und mediaplace:-Felder geprüft werden.
 */
class A11yCheckApi extends BackendApi
{
    private const MAX_FILES = 200;

    protected function handle(rex_user $user): rex_api_result
    {
        $files = json_decode(\rex_request('files', 'string', '[]'), true);
        $rules = json_decode(\rex_request('rules', 'string', '[]'), true);

        $filenames = [];
        if (is_array($files)) {
            foreach ($files as $file) {
                if (is_string($file) && '' !== trim($file) && count($filenames) < self::MAX_FILES) {
                    $filenames[] = trim($file);
                }
            }
        }

        $normalized = MediaMetaChecker::normalizeRules(is_array($rules) ? $rules : null);
        if (!MediaMetaChecker::isEnabled() || null === $normalized || [] === $filenames) {
            rex_response::sendJson(['results' => []]);
            exit;
        }

        $checker = new MediaMetaChecker();
        rex_response::sendJson(['results' => $checker->checkMany($filenames, $normalized['required_media_meta'])]);
        exit;
    }
}
