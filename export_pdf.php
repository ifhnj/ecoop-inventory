<?php
require 'dompdf/autoload.inc.php';
use Dompdf\Dompdf;

if (isset($_POST['report_html'])) {
  $html = base64_decode($_POST['report_html']);
  $pdf = new Dompdf();
  $pdf->loadHtml($html);
  $pdf->setPaper('A4', 'portrait');
  $pdf->render();
  $pdf->stream("e-coop-report.pdf");
}
?>
