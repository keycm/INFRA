<?php
// CRITICAL: Turn off error reporting to screen so warnings don't break the DOCX file structure
error_reporting(0);
ob_start();

// 1. DATABASE CONNECTION
$conn = new mysqli('localhost', 'root', '', 'infra_monitoring');
if ($conn->connect_error) { 
    ob_clean(); // Clean buffer so the error displays as text, not a broken zip
    die("Connection failed: " . $conn->connect_error); 
}

// --- XML HELPER FUNCTIONS ---

// Function 1: Body Images (3.6" x 2.17")
function getImageXml($rId, $picId) {
    return '<w:p>
        <w:pPr><w:jc w:val="center"/><w:spacing w:after="100"/></w:pPr>
        <w:r>
            <w:drawing>
                <wp:inline distT="0" distB="0" distL="0" distR="0">
                    <wp:extent cx="3291840" cy="1984248"/> 
                    <wp:effectExtent l="0" t="0" r="0" b="0"/>
                    <wp:docPr id="' . $picId . '" name="Img' . $picId . '"/>
                    <wp:cNvGraphicFramePr><a:graphicFrameLocks xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" noChangeAspect="1"/></wp:cNvGraphicFramePr>
                    <a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">
                        <a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">
                            <pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">
                                <pic:nvPicPr>
                                    <pic:cNvPr id="' . $picId . '" name="Img' . $picId . '"/>
                                    <pic:cNvPicPr/>
                                </pic:nvPicPr>
                                <pic:blipFill>
                                    <a:blip r:embed="' . $rId . '"/>
                                    <a:stretch><a:fillRect/></a:stretch>
                                </pic:blipFill>
                                <pic:spPr>
                                    <a:xfrm><a:off x="0" y="0"/><a:ext cx="3291840" cy="1984248"/></a:xfrm>
                                    <a:prstGeom prst="rect"><a:avLst/></a:prstGeom>
                                </pic:spPr>
                            </pic:pic>
                        </a:graphicData>
                    </a:graphic>
                </wp:inline>
            </w:drawing>
        </w:r>
    </w:p>';
}

// Function 2: Header Logos (1.74" x 1.74")
function getLogoXml($rId, $picId) {
    // Returns ONLY the <w:r> block, not wrapped in <w:p>
    return '<w:r>
            <w:drawing>
                <wp:inline distT="0" distB="0" distL="0" distR="0">
                    <wp:extent cx="1999990" cy="1999990"/> 
                    <wp:effectExtent l="0" t="0" r="0" b="0"/>
                    <wp:docPr id="' . $picId . '" name="Logo' . $picId . '"/>
                    <wp:cNvGraphicFramePr><a:graphicFrameLocks xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" noChangeAspect="1"/></wp:cNvGraphicFramePr>
                    <a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">
                        <a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">
                            <pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">
                                <pic:nvPicPr>
                                    <pic:cNvPr id="' . $picId . '" name="Logo' . $picId . '"/>
                                    <pic:cNvPicPr/>
                                </pic:nvPicPr>
                                <pic:blipFill>
                                    <a:blip r:embed="' . $rId . '"/>
                                    <a:stretch><a:fillRect/></a:stretch>
                                </pic:blipFill>
                                <pic:spPr>
                                    <a:xfrm><a:off x="0" y="0"/><a:ext cx="1999990" cy="1999990"/></a:xfrm>
                                    <a:prstGeom prst="rect"><a:avLst/></a:prstGeom>
                                </pic:spPr>
                            </pic:pic>
                        </a:graphicData>
                    </a:graphic>
                </wp:inline>
            </w:drawing>
        </w:r>';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // 2. CAPTURE DATA
    $name = htmlspecialchars($_POST['owner_name'] ?? '');
    $infra = htmlspecialchars($_POST['infra_no'] ?? '');
    $brgy = htmlspecialchars($_POST['barangay'] ?? '');
    $obs = htmlspecialchars($_POST['observation'] ?? '');
    $visitL = htmlspecialchars($_POST['visit_left'] ?? '');
    $rawDateL = $_POST['date_left'] ?? '';
    $dateL = $rawDateL ? date("F j, Y", strtotime($rawDateL)) : '';
    $visitR = htmlspecialchars($_POST['visit_right'] ?? '');
    $rawDateR = $_POST['date_right'] ?? '';
    $dateR = $rawDateR ? date("F j, Y", strtotime($rawDateR)) : '';

    // 3. SAVE TO DB
    $stmt = $conn->prepare("INSERT INTO reports (owner_name, infra_no, barangay, visit_left, date_left, visit_right, date_right, observation) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssss", $name, $infra, $brgy, $visitL, $rawDateL, $visitR, $rawDateR, $obs);
    $stmt->execute();
    $report_id = $stmt->insert_id;
    $stmt->close();

    // 4. CREATE ZIP
    $zip = new ZipArchive();
    $filename = "Report_" . preg_replace('/[^A-Za-z0-9]/', '_', $name) . ".docx";
    
    if ($zip->open($filename, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
        
        $globalImgCount = 0;
        $relsString = "";
        
        // --- PROCESS BODY IMAGES ---
        $leftCellContent = "";
        if (isset($_FILES['photo_left']['name']) && is_array($_FILES['photo_left']['name'])) {
            $countL = count($_FILES['photo_left']['name']);
            for($i=0; $i < $countL && $i < 4; $i++) {
                if(!empty($_FILES['photo_left']['tmp_name'][$i])) {
                    $globalImgCount++;
                    $rId = "rIdImg" . $globalImgCount;
                    $imgData = file_get_contents($_FILES['photo_left']['tmp_name'][$i]);
                    $zip->addFromString("word/media/image{$globalImgCount}.jpg", $imgData);
                    $relsString .= '<Relationship Id="' . $rId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/image' . $globalImgCount . '.jpg"/>';
                    $leftCellContent .= getImageXml($rId, $globalImgCount);
                }
            }
        }

        $rightCellContent = "";
        if (isset($_FILES['photo_right']['name']) && is_array($_FILES['photo_right']['name'])) {
            $countR = count($_FILES['photo_right']['name']);
            for($i=0; $i < $countR && $i < 4; $i++) {
                if(!empty($_FILES['photo_right']['tmp_name'][$i])) {
                    $globalImgCount++;
                    $rId = "rIdImg" . $globalImgCount;
                    $imgData = file_get_contents($_FILES['photo_right']['tmp_name'][$i]);
                    $zip->addFromString("word/media/image{$globalImgCount}.jpg", $imgData);
                    $relsString .= '<Relationship Id="' . $rId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/image' . $globalImgCount . '.jpg"/>';
                    $rightCellContent .= getImageXml($rId, $globalImgCount);
                }
            }
        }

        // --- LOGOS ---
        $logoLeftData = file_exists('logo_left.png') ? file_get_contents('logo_left.png') : null;
        $logoRightData = file_exists('logo_right.png') ? file_get_contents('logo_right.png') : null;
        
        $headerRels = "";
        // FIX: Defaults are now simple Run tags with empty text, not paragraphs
        $logoLeftXml = '<w:r><w:t></w:t></w:r>'; 
        $logoRightXml = '<w:r><w:t></w:t></w:r>';

        if ($logoLeftData) {
            $zip->addFromString("word/media/logo_left.png", $logoLeftData);
            $headerRels .= '<Relationship Id="rIdLogoL" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/logo_left.png"/>';
            $logoLeftXml = getLogoXml('rIdLogoL', '901');
        }
        if ($logoRightData) {
            $zip->addFromString("word/media/logo_right.png", $logoRightData);
            $headerRels .= '<Relationship Id="rIdLogoR" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/logo_right.png"/>';
            $logoRightXml = getLogoXml('rIdLogoR', '902');
        }

        // --- STYLES ---
        $fontSpec = '<w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman" w:cs="Times New Roman"/>';
        $styleHeader = '<w:rPr>' . $fontSpec . '<w:b/><w:sz w:val="22"/><w:szCs w:val="22"/></w:rPr>'; 
        $styleObs    = '<w:rPr>' . $fontSpec . '<w:sz w:val="24"/><w:szCs w:val="24"/></w:rPr>';

        // --- DOCUMENT XML ---
        $docXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
        <w:document xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">
            <w:body>
                <w:p><w:pPr><w:jc w:val="left"/></w:pPr><w:r>' . $styleHeader . '<w:t>' . $name . ' (Infra no. ' . $infra . ') - ' . $brgy . '</w:t></w:r></w:p>
                <w:tbl>
                    <w:tblPr><w:tblW w:w="5000" w:type="pct"/><w:tblBorders><w:top w:val="nil"/><w:left w:val="nil"/><w:bottom w:val="nil"/><w:right w:val="nil"/><w:insideH w:val="nil"/><w:insideV w:val="nil"/></w:tblBorders></w:tblPr>
                    <w:tblGrid><w:gridCol w:w="4500"/><w:gridCol w:w="4500"/></w:tblGrid>
                    <w:tr>
                        <w:tc><w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r>' . $styleHeader . '<w:t>' . $visitL . '</w:t></w:r></w:p></w:tc>
                        <w:tc><w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r>' . $styleHeader . '<w:t>' . $visitR . '</w:t></w:r></w:p></w:tc>
                    </w:tr>
                    <w:tr>
                        <w:tc><w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r>' . $styleHeader . '<w:t>Photo Taken on ' . $dateL . '</w:t></w:r></w:p></w:tc>
                        <w:tc><w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r>' . $styleHeader . '<w:t>Photo Taken on ' . $dateR . '</w:t></w:r></w:p></w:tc>
                    </w:tr>
                    <w:tr>
                        <w:tc>' . $leftCellContent . '</w:tc>
                        <w:tc>' . $rightCellContent . '</w:tc>
                    </w:tr>
                </w:tbl>
                <w:p><w:r><w:br/></w:r></w:p>
                <w:p><w:r>' . $styleObs . '<w:t>Observation: ' . $obs . '</w:t></w:r></w:p>
                <w:sectPr>
                    <w:headerReference w:type="default" r:id="rIdHeader"/>
                    <w:footerReference w:type="default" r:id="rIdFooter"/>
                    <w:pgSz w:w="12240" w:h="18720"/>
                    <w:pgMar w:top="720" w:right="720" w:bottom="720" w:left="720" w:header="360" w:footer="708" w:gutter="0"/>
                </w:sectPr>
            </w:body>
        </w:document>';

        // --- HEADER XML ---
        $headerXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
        <w:hdr xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">
            <w:tbl>
                <w:tblPr>
                    <w:tblW w:w="12240" w:type="dxa"/>
                    <w:tblInd w:w="-720" w:type="dxa"/>
                    <w:tblBorders>
                        <w:top w:val="nil"/>
                        <w:left w:val="nil"/>
                        <w:bottom w:val="single" w:sz="48" w:space="0" w:color="800000"/>
                        <w:right w:val="nil"/>
                        <w:insideH w:val="nil"/>
                        <w:insideV w:val="nil"/>
                    </w:tblBorders>
                </w:tblPr>
                <w:tblGrid><w:gridCol w:w="2600"/><w:gridCol w:w="7040"/><w:gridCol w:w="2600"/></w:tblGrid>
                <w:tr>
                    <w:tc>
                        <w:tcPr><w:vAlign w:val="center"/></w:tcPr>
                        <w:p>
                            <w:pPr><w:ind w:left="720"/><w:jc w:val="left"/><w:spacing w:after="0"/></w:pPr>
                            ' . $logoLeftXml . '
                        </w:p>
                    </w:tc>
                    
                    <w:tc>
                        <w:tcPr><w:vAlign w:val="center"/></w:tcPr>
                        <w:p>
                            <w:pPr><w:jc w:val="center"/><w:spacing w:after="0"/></w:pPr>
                            <w:r>
                                <w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/><w:b/><w:sz w:val="24"/><w:szCs w:val="24"/></w:rPr>
                                <w:t>Department of Environment and Natural Resources</w:t>
                            </w:r>
                        </w:p>
                        <w:p>
                            <w:pPr><w:jc w:val="center"/><w:spacing w:after="0"/></w:pPr>
                            <w:r>
                                <w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/><w:b/><w:sz w:val="24"/><w:szCs w:val="24"/></w:rPr>
                                <w:t>Provincial Environment and Natural Resources Office, Pampanga</w:t>
                            </w:r>
                        </w:p>
                    </w:tc>

                    <w:tc>
                        <w:tcPr><w:vAlign w:val="center"/></w:tcPr>
                        <w:p>
                            <w:pPr><w:ind w:right="720"/><w:jc w:val="right"/><w:spacing w:after="0"/></w:pPr>
                            ' . $logoRightXml . '
                        </w:p>
                    </w:tc>
                </w:tr>
            </w:tbl>
        </w:hdr>';

        $headerRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $headerRels . '</Relationships>';
        $footerXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:ftr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/><w:sz w:val="18"/></w:rPr><w:t>“Malinis na Kapaligiran at Mayamang Kaliksan para sa Buong Sambayanan.”
Brgy. San Antonio, Guagua, Pampanga, 2003
Landline | PENRO Hotline: (045) 436 5779 | Email: penropampanga@denr.gov.ph
www.r3.denr.gov.ph
</w:t></w:r></w:p></w:ftr>';
        $fullRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rIdHeader" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/header" Target="header1.xml"/><Relationship Id="rIdFooter" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer1.xml"/>' . $relsString . '</Relationships>';
        $typesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="jpg" ContentType="image/jpeg"/><Default Extension="png" ContentType="image/png"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/><Override PartName="/word/header1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.header+xml"/><Override PartName="/word/footer1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/></Types>';

        // --- ZIP ---
        $zip->addFromString("word/document.xml", $docXml);
        $zip->addFromString("word/_rels/document.xml.rels", $fullRels);
        $zip->addFromString("[Content_Types].xml", $typesXml);
        $zip->addFromString("word/header1.xml", $headerXml);
        $zip->addFromString("word/_rels/header1.xml.rels", $headerRelsXml);
        $zip->addFromString("word/footer1.xml", $footerXml);
        $zip->addFromString("_rels/.rels", '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        
        $zip->close();
        ob_end_clean(); // Important to clear buffer before download
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filename));
        readfile($filename);
        unlink($filename);
        exit;
    }
}
?>