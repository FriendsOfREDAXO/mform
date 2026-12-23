<?php

namespace FriendsOfREDAXO\MForm\Api;

use rex;
use rex_api_exception;
use rex_api_function;
use rex_api_result;
use rex_csrf_token;
use rex_response;
use rex_user;

/**
 * Gemeinsame Grundlage aller API-Endpunkte von MForm.
 *
 * - nur im Backend erreichbar ($published = false)
 * - verlangt einen angemeldeten Benutzer, auf Wunsch einen Admin ($adminOnly)
 * - prüft auf Wunsch ein CSRF-Token ($csrfToken)
 *
 * Unterklassen implementieren handle() und bekommen den geprüften Benutzer übergeben.
 * Weitere Rechte, die nur ein Endpunkt braucht, prüft er selbst.
 *
 * @package FriendsOfREDAXO\MForm
 */
abstract class BackendApi extends rex_api_function
{
    /** @var bool Nur im Backend, REDAXO verlangt dort eine Anmeldung */
    protected $published = false;

    /** Nur für Administratoren */
    protected bool $adminOnly = false;

    /** Name des CSRF-Tokens, das gültig sein muss; leer = keine Prüfung */
    protected string $csrfToken = '';

    final public function execute(): rex_api_result
    {
        rex_response::cleanOutputBuffers();

        $user = rex::getUser();
        if (!$user instanceof rex_user) {
            throw new rex_api_exception('Login required.');
        }
        if ($this->adminOnly && !$user->isAdmin()) {
            throw new rex_api_exception('Admin login required.');
        }
        if ('' !== $this->csrfToken && !rex_csrf_token::factory($this->csrfToken)->isValid()) {
            throw new rex_api_exception('Invalid CSRF token.');
        }

        return $this->handle($user);
    }

    /** Eigentliche Verarbeitung; Anmeldung (und ggf. Admin/CSRF) ist hier bereits geprüft. */
    abstract protected function handle(rex_user $user): rex_api_result;
}
