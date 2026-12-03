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

// Hanya tampilkan RFQ dengan status DRAFT atau SENT (termasuk fallback jika Status kosong/SEND)
$kueri = DB::select("
    SELECT r.*, s.Company_Name
    FROM rfq r
    LEFT JOIN supplier s ON r.Supplier_ID = s.Supplier_ID
    WHERE UPPER(TRIM(COALESCE(r.Status, 'DRAFT'))) IN ('DRAFT', 'SENT', 'SEND')
    ORDER BY r.ID DESC
");

$nomor = 1;

foreach ($kueri as $Fetch) {
    $rawStatus = strtoupper(trim((string) ($Fetch->Status ?? 'DRAFT')));
    if ($rawStatus === '') {
        $rawStatus = 'DRAFT';
    }

    $warna = "";
    if ($rawStatus === 'SENT' || $rawStatus === 'SEND') {
        $warna = "style='background-color:#fff3cd'"; // Kuning muda (sudah dikirim / menunggu penawaran)
    } elseif ($rawStatus === 'DRAFT') {
        $warna = "style='background-color:#e2e8f0'"; // Abu-abu muda (draft)
    }

    $namaVendor = $Fetch->Company_Name
        ? "{$Fetch->Supplier_ID} - {$Fetch->Company_Name}"
        : $Fetch->Supplier_ID;

    $grandTotal = number_format((float) ($Fetch->Grand_Total ?? 0), 0, ',', '.');

    echo "<row id=\"" . htmlspecialchars($Fetch->RFQ_No) . "\" $warna>";
        echo "<cell $warna>$nomor</cell>";
        echo "<cell $warna>" . htmlspecialchars($Fetch->RFQ_No) . "</cell>";
        echo "<cell $warna>" . htmlspecialchars($Fetch->PR_No) . "</cell>";
        echo "<cell $warna>" . htmlspecialchars($namaVendor) . "</cell>";
        echo "<cell $warna>" . htmlspecialchars($Fetch->RFQ_Date ?? '-') . "</cell>";
        echo "<cell $warna>" . htmlspecialchars($Fetch->Quotation_No ?? '-') . "</cell>";
        echo "<cell $warna>" . $grandTotal . "</cell>";
        echo "<cell $warna>" . htmlspecialchars($rawStatus) . "</cell>";
        echo "<cell $warna>" . htmlspecialchars($Fetch->Created_By ?? '-') . "</cell>";
    echo "</row>";

    $nomor++;
}

echo "</rows>";
?>