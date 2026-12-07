<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\StockManager;

class ExportController extends Controller
{
    /** GET index.php?route=export/csv : télécharge inventaire_AAAA-MM-JJ.csv */
    public function csv(): void
    {
        $this->requireLogin();

        (new StockManager())->exporterStockCSV('inventaire_' . date('Y-m-d') . '.csv');
        exit;   // rien d'autre ne doit être envoyé après le fichier
    }
}