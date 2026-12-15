<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;

/** Journal d'audit : qui a fait quoi, alimenté par les triggers et les procédures. */
final class JournalController extends Controller
{
    private const LIMITE = 200;

    public function index(): void
    {
        $this->exigerAdmin();
        $action = $this->parametre('action');
        $actions = array_column(Database::lignes(
            'SELECT DISTINCT action FROM v_journal_audit ORDER BY action', [], Database::ADMIN), 'action');
        $lignes = in_array($action, $actions, true)
            ? Database::lignes('SELECT * FROM v_journal_audit WHERE action = ? ORDER BY id_audit DESC LIMIT ' . self::LIMITE, [$action], Database::ADMIN)
            : Database::lignes('SELECT * FROM v_journal_audit ORDER BY id_audit DESC LIMIT ' . self::LIMITE, [], Database::ADMIN);
        $this->afficher('admin/journal', [
            'titre' => "Journal d'audit", 'lignes' => $lignes, 'actions' => $actions,
            'action' => in_array($action, $actions, true) ? $action : '', 'limite' => self::LIMITE,
        ]);
    }
}
