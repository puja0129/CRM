<?php
ob_start();
date_default_timezone_set('Asia/Kolkata');
include("config.php");
require_once("fpdf/fpdf.php");


class PDF extends FPDF

{
    function RoundedRect($x, $y, $w, $h, $r, $style = '')
    {
        $k = $this->k;
        $hp = $this->h;
        if ($style == 'F')
            $op = 'f';
        elseif ($style == 'FD' || $style == 'DF')
            $op = 'B';
        else
            $op = 'S';

        $MyArc = 4 / 3 * (sqrt(2) - 1);

        $this->_out(sprintf('%.2F %.2F m', ($x + $r) * $k, ($hp - $y) * $k));
        $xc = $x + $w - $r;
        $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - $y) * $k));

        $this->_Arc($xc + $r * $MyArc, $yc - $r, $xc + $r, $yc - $r * $MyArc, $xc + $r, $yc);
        $xc = $x + $w - $r;
        $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - $yc) * $k));
        $this->_Arc($xc + $r, $yc + $r * $MyArc, $xc + $r * $MyArc, $yc + $r, $xc, $yc + $r);
        $xc = $x + $r;
        $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - ($y + $h)) * $k));
        $this->_Arc($xc - $r * $MyArc, $yc + $r, $xc - $r, $yc + $r * $MyArc, $xc - $r, $yc);
        $xc = $x + $r;
        $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', ($x) * $k, ($hp - $yc) * $k));
        $this->_Arc($xc - $r, $yc - $r * $MyArc, $xc - $r * $MyArc, $yc - $r, $xc, $yc - $r);
        $this->_out($op);
    }

    function _Arc($x1, $y1, $x2, $y2, $x3, $y3)
    {
        $h = $this->h;
        $this->_out(sprintf(
            '%.2F %.2F %.2F %.2F %.2F %.2F c ',
            $x1 * $this->k,
            ($h - $y1) * $this->k,
            $x2 * $this->k,
            ($h - $y2) * $this->k,
            $x3 * $this->k,
            ($h - $y3) * $this->k
        ));
    }


    function __construct($generatedFor = '')
    {
        parent::__construct();
        $this->generatedFor = $generatedFor;
    }
    public $accentColor = [0, 0, 0];
    public $grayBorder = [200, 200, 200];
    public $primaryColor = [0, 0, 0];
    public $textDark = [30, 30, 30];
    public $textLight = [100, 100, 100];
    public $generatedFor = '';
    function Header()
    {
        // Shadow box
        $this->SetLineWidth(0.6);
        $this->SetDrawColor(210, 210, 210);
        $this->RoundedRect(5, 5, 200, 287, 6);



        if ($this->PageNo() == 1) {
            if (file_exists("img/logo.png")) {
                $this->Image("img/logo.png", 70, 19, 90, 0);
            }
            $this->Ln(35);


            $this->SetFont("Arial", "", 8);
            $this->SetTextColor(120);
            $this->SetXY(130, 10);
            $this->MultiCell(
                65,
                4,
                "Generated for: " . $this->generatedFor . "\n" .
                    "Date: " . date("d-m-Y H:i"),
                0,
                'R'
            );
            $this->Ln(20);
            $this->SetFont("Arial", "B", 18);



            $this->Ln(5);
            $this->SetFont("Arial", "", 9);
            $this->SetTextColor($this->textLight[0]);
            $this->Cell(0, 5, "Email: sales@vibetechlabs.com | Phone: +91 7490975225 | Website: www.vibetechlabs.com", 0, 1, "C");
            $this->Ln(3);
            $this->SetDrawColor(200, 200, 200);

            $this->Ln(0);
        }
    }

    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont("Arial", "I", 8);
        $this->SetTextColor(150);
        $this->Cell(0, 10, "Page " . $this->PageNo(), 0, 0, "C");
    }

    function SectionHeader($title)
    {
        $this->SetFont("Arial", "B", 15);
        $this->SetTextColor($this->textDark[0]);
        $this->Cell(0, 10, $title, 0, 1, "L");

        $this->SetDrawColor(0, 0, 0);
    }

    function BulletItem($text)
    {
        $this->SetX(20);

        $this->SetTextColor(0, 0, 0);
        $this->Cell(5, 7, chr(149), 0, 0);
        $this->SetTextColor(60, 60, 60);
        $this->SetFont("Arial", "", 10);
        $this->MultiCell(0, 7, trim($text));
    }
}

$qid = isset($_GET['qid']) ? (int)$_GET['qid'] : 0;
if ($qid <= 0) die("Quotation ID missing");

$stmt = $pdo->prepare("SELECT * FROM quotadetail WHERE qid = ?");
$stmt->execute([$qid]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) die("Quotation not found");

$pdf = new PDF($row['person_name'] ?? 'Client');
$pdf->AddPage();

$pdf->SetMargins(15, 15, 15);


$pdf->SetFont("Arial", "B", 10);
$pdf->SetTextColor(0, 0, 0);
// Dynamic Title Logic
$packageType = strtolower($row['p_websitetype']);
if (strpos($packageType, 'social') !== false) {
    $pdf->Cell(0, 10, "Social Media Marketing Quotation", 0, 1);
} else {
    $pdf->Cell(0, 10, "Website Development Quotation", 0, 1);
}
$pdf->SetTextColor(100);
$pdf->Cell(50, 5, "Quotation Number: VTL-" . str_pad($row['qid'], 4, '0', STR_PAD_LEFT), 0, 0);
$pdf->Cell(0, 5, "Date: " . date("d/m/Y"), 0, 1, 'R');
$pdf->Ln(5);


$yPos = $pdf->GetY();

$pdf->SectionHeader("Client Information");
$pdf->Ln(3);
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont("Arial", "B", 10);
$pdf->Cell(25, 6, "Name:");
$pdf->SetFont("Arial", "", 10);
$pdf->Cell(60, 6, $row['person_name'], 0, 1);
$pdf->Ln(2);

$pdf->SetFont("Arial", "B", 10);
$pdf->Cell(25, 6, "Company:");
$pdf->SetFont("Arial", "", 10);
$pdf->Cell(60, 6, $row['company_name'], 0, 1);
$pdf->Ln(2);

if (!empty($row['email'])) {
    $pdf->SetFont("Arial", "B", 10);
    $pdf->Cell(25, 6, "Email:");
    $pdf->SetFont("Arial", "", 10);
    $pdf->Cell(60, 6, $row['email'], 0, 1);
    $pdf->Ln(2);
}

$pdf->SetFont("Arial", "B", 10);
$pdf->Cell(25, 6, "Phone:");
$pdf->SetFont("Arial", "", 10);
$pdf->Cell(60, 6, $row['mobile'], 0, 1);
$pdf->Ln(2);

$pdf->SetFont("Arial", "B", 10);
$pdf->Cell(25, 6, "Address:");
$pdf->SetFont("Arial", "", 10);

$x = $pdf->GetX();
$y = $pdf->GetY();

$pdf->MultiCell(60, 6, $row['meeting_address'], 0, 'L');
$pdf->SetXY($x + 60, $y);

$pdf->Ln(2);

$pdf->SetXY(115, $yPos);
$pdf->SectionHeader("Service Provider");
$pdf->Ln(3);
$pdf->SetX(115);
$pdf->SetFont("Arial", "B", 10);
$pdf->Cell(30, 6, "Company:");
$pdf->SetFont("Arial", "", 10);
$pdf->Cell(0, 6, "Vibe Tech Labs", 0, 1);
$pdf->Ln(2);
$pdf->SetX(115);
$pdf->SetFont("Arial", "B", 10);
$pdf->Cell(30, 6, "Service:");
$pdf->SetFont("Arial", "", 10);
$pdf->Cell(0, 6, "Web Development", 0, 1);
$pdf->Ln(2);
$pdf->SetX(115);
$pdf->SetFont("Arial", "B", 10);
$pdf->Cell(30, 6, "Specialization:");
$pdf->SetFont("Arial", "", 10);
$pdf->Cell(0, 6, "Custom Websites", 0, 1);
$pdf->Ln(2);
$pdf->SetX(115);
$pdf->SetFont("Arial", "B", 10);
$pdf->Cell(30, 6, "Experience:");
$pdf->SetFont("Arial", "", 10);
$pdf->Cell(0, 6, "2+ Years", 0, 1);

$pdf->Ln(2);


$pdf->SetFont("Arial", "B", 15);
$pdf->SetTextColor(0, 0, 0);
$pdf->Ln(15);
$pdf->Cell(0, 8, strtoupper($row['p_websitetype']));
$pdf->SetFont("Arial", "B", 11);
$pdf->SetTextColor(70);
$pdf->Ln(10);
$pdf->Cell(0, 6, "Price: " . $row['p_price']);
$pdf->SetFont("Arial", "", 11);
$pdf->Ln(10);
$pdf->MultiCell(0, 6, "Description: " . $row['p_description']);
$pdf->SetFont("Arial", "B", 11);

$pdf->Ln(2);


$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont("Arial", "B", 15);
$pdf->Ln(2);
$pdf->Cell(0, 8, "Included Features:", 0, 1);
$pdf->Ln(2);
$pdf->SetFont("Arial", "", 15);
$features = explode("\n", $row['p_feature']);
foreach ($features as $f) {
    if (trim($f) != "") $pdf->BulletItem($f);
}



$pdf->Ln(5);



$pdf->SectionHeader("Services & Items");
$pdf->SetFont("Arial", "B", 11);
$pdf->SetTextColor(0);




$pdf->Ln(0);

$pdf->Cell(85, 12, " Description", 1, 0, 'L');
$pdf->Cell(25, 12, "Quantity", 1, 0, 'C');
$pdf->Cell(35, 12, "Rate (Rs)", 1, 0, 'R');
$pdf->Cell(35, 12, "Amount (Rs)", 1, 1, 'R');


$pdf->SetFont("Arial", "", 10);
$pdf->SetTextColor(70);
$x = $pdf->GetX();
$y = $pdf->GetY();
$pdf->MultiCell(85, 6, $row['p_name'] . " - " . $row['p_description'], 1, 'L');
$newY = $pdf->GetY();
$pdf->SetXY($x + 85, $y);
$pdf->Cell(25, ($newY - $y), "1", 1, 0, 'C');
$pdf->Cell(35, ($newY - $y), number_format($row['p_price'], 0), 1, 0, 'R');
$pdf->Cell(35, ($newY - $y), number_format($row['p_price'], 0), 1, 1, 'R');

$pdf->Ln(8);


$addons = [
    "Hosting"     => $row['addon_hosting'],
    "Server"      => $row['addon_server'],
    "Domain"      => $row['addon_domain'],
    "Maintenance" => $row['addon_maintenance'],
    "WP API Integration" => $row['api'],
    "Instagram ads campaigns" => $row['ads']
];


$hasAddon = false;
foreach ($addons as $price) {
    if ($price > 0) {
        $hasAddon = true;
        break;
    }
}

if ($hasAddon) {

    $pdf->SectionHeader("Selected Add-on Services");
    $pdf->Ln(2);

    $pdf->SetFont("Arial", "B", 10);
    $pdf->Cell(130, 8, "Service", 1);
    $pdf->Cell(40, 8, "Amount (INR)", 1, 1, "R");

    $pdf->SetFont("Arial", "", 10);

    foreach ($addons as $name => $price) {
        if ($price > 0) {
            $pdf->Cell(130, 8, $name, 1);
            $pdf->Cell(40, 8, number_format($price, 2), 1, 1, "R");
        }
    }
}



$pdf->SectionHeader("Quotation Summary");
$pdf->SetFont("Arial", "", 10);
$pdf->SetTextColor(50);


$pdf->Cell(145, 8, "Subtotal:", 0, 0, 'L');
$pdf->Cell(35, 8, "Rs " . number_format($row['p_price'], 0), 0, 1, 'R');

$pdf->Cell(145, 8, "Add-on Services:", 0, 0, 'L');
$pdf->Cell(35, 8, "Rs " . number_format($row['addon_total'], 0), 0, 1, 'R');


$pdf->Cell(145, 8, "GST (" . $row['gst_percent'] . "%):", 0, 0, 'L');
$pdf->Cell(35, 8, "Rs " . number_format($row['gst_amount'], 0), 0, 1, 'R');


$pdf->Ln(2);
$pdf->SetFont("Arial", "B", 11);
$pdf->SetTextColor(0);
$pdf->Cell(145, 10, "Total Amount:", 0, 0, 'L');
$pdf->Cell(35, 10, "Rs " . number_format($row['grand_total'], 0), 0, 1, 'R');


$pdf->Ln(10);
$pdf->SectionHeader("Client Requirements for Development");
$pdf->SetFont("Arial", "", 10);
$pdf->SetTextColor(80);
$pdf->MultiCell(0, 10, "To begin the project smoothly, the client is requested to provide the following:");
$pdf->Ln(2);




$packageType = strtolower($row['p_websitetype']);


if (strpos($packageType, 'social') !== false) {
    $reqs = [
        "Business or brand name and contact details.",
        "Company profile or brief business description.",
        "Logo files and brand colors (if available).",
        "Social media account access or page roles.",
        "Content details (services, offers, or topics to post).",
        "Images, videos, or media files (if available).",
        "Target audience and marketing goals.",
        "Preferred posting frequency or content style."
    ];
} 

else {
    $reqs = [
        "Business or brand name, contact details (email, phone, and address).",
        "Company profile and the purpose of the website.",
        "High-resolution logo files and brand colors.",
        "List of desired pages (Home, About, etc.) with content.",
        "Functional requirements like contact forms, booking, etc.",
        "Domain and hosting credentials (if already purchased).",
        "SEO details like target keywords and location."
    ];
}


foreach ($reqs as $r) {
    $pdf->BulletItem($r);
}



$pdf->Ln(5);
$pdf->SectionHeader("Important Information ");
$pdf->SetFont("Arial", "", 4);
$pdf->SetTextColor(80);

$pdf->Ln(2);

$reqs = [

    "Payment Terms: 100% advance payment is required. The remaining balance, if any, will be settled at the time of project delivery.",
    "Timeline: The project timeline will be finalized based on the client's requirements and scope of work.",
    "Support: Free support is provided for 6 months. This includes minor changes in content format, image replacements, and bug fixing.",
    "SSL Certificate: A standard SSL certificate will be provided to ensure website security and data protection."

];
foreach ($reqs as $r) {
    $pdf->BulletItem($r);
}



$pdf->Ln(5);
$pdf->SetFont("Arial", "B", 11);
$pdf->SetTextColor(80, 80, 80);
$pdf->Cell(0, 10, "Thank you for choosing Vibe Tech Labs!", 0, 1, "C");

$mode = $_GET['mode'] ?? 'preview';

$person_name = $row['person_name'] ?? 'Client';

$filename = 'Quotation_'
    . preg_replace('/[^A-Za-z0-9_-]/', '_', $person_name)
    . '.pdf';

if ($mode === 'download') {
    $pdf->Output('D', $filename);
} else {
    $pdf->Output('I', $filename);
}
ob_end_flush();
exit;
