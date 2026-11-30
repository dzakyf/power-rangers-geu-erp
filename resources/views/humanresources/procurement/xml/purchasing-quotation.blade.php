<?php
//error_reporting(E_ALL ^ E_NOTICE);
error_reporting(0);
ini_set('memory_limit', '-1');

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

if (stristr($_SERVER["HTTP_ACCEPT"], "application/xhtml+xml")) {
    header("Content-type: application/xhtml+xml");
} else {
    header("Content-type: text/xml");
}
echo "<?xml version='1.0' encoding='iso-8859-1'?>\n";

$LSP  = Auth::user()->Location ?? 'GEU-HO';
$Saya = Auth::user()->username ?? 'admin';

echo "<rows>";

// Ambil data dari tabel rfq dan join dengan tabel supplier, kecualikan DRAFT, CANCELLED, dan CANCELED
$kueri = DB::select("
    SELECT r.*, s.Company_Name
    FROM rfq r
    LEFT JOIN supplier s ON r.Supplier_ID = s.Supplier_ID
    WHERE UPPER(TRIM(COALESCE(r.Status, ''))) NOT IN ('DRAFT', 'CANCELLED', 'CANCELED')
    ORDER BY r.ID DESC
");

$nomor = 1;

foreach ($kueri as $Fetch) {
    $statusVal = strtoupper(trim((string) ($Fetch->Status ?? 'SENT')));
    if ($statusVal === '') {
        $statusVal = 'SENT';
    }

    $warna = "";
    if ($statusVal === 'RESPONDED') {
        $warna = "style='background-color:#d4edda'"; // Hijau muda (sudah direspon vendor)
    } elseif ($statusVal === 'AWARDED') {
        $warna = "style='background-color:#dbeafe'"; // Biru muda (terpilih / PO)
    } elseif ($statusVal === 'SENT' || $statusVal === 'SEND') {
        $warna = "style='background-color:#fff3cd'"; // Kuning muda (menunggu penawaran)
    }

    // Nama Vendor (menggunakan Company_Name jika ada, atau fallback ke Supplier_ID)
    $namaVendor = $Fetch->Company_Name
        ? "{$Fetch->Supplier_ID} - {$Fetch->Company_Name}"
        : $Fetch->Supplier_ID;

    // Format Grand Total ke Rupiah
    $grandTotal = number_format((float) ($Fetch->Grand_Total ?? 0), 0, ',', '.');

    echo "<row id=\"" . htmlspecialchars($Fetch->RFQ_No) . "\" $warna>";
        echo "<cell $warna>$nomor</cell>";
        echo "<cell $warna>" . htmlspecialchars($Fetch->RFQ_No) . "</cell>";
        echo "<cell $warna>" . htmlspecialchars($Fetch->PR_No) . "</cell>";
        echo "<cell $warna>" . htmlspecialchars($namaVendor) . "</cell>";
        echo "<cell $warna>" . htmlspecialchars($Fetch->RFQ_Date ?? '-') . "</cell>";
        echo "<cell $warna>" . htmlspecialchars($Fetch->Quotation_No ?? '-') . "</cell>";
        echo "<cell $warna>" . $grandTotal . "</cell>";
        echo "<cell $warna>" . htmlspecialchars($statusVal) . "</cell>";
        echo "<cell $warna>" . htmlspecialchars($Fetch->Created_By ?? '-') . "</cell>";
    echo "</row>";

    $nomor++;
}

echo "</rows>";
?>