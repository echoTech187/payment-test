<?php
$zip = new ZipArchive;
if ($zip->open('c:/laragon/www/payment-test/technical-test-php.docx') === TRUE) {
    if (($index = $zip->locateName('word/document.xml')) !== false) {
        $data = $zip->getFromIndex($index);
        $zip->close();
        
        $dom = new DOMDocument;
        $dom->loadXML($data, LIBXML_NOENT | LIBXML_XINCLUDE | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        
        $output = "";
        foreach ($xpath->query('//w:p') as $p) {
            $text = '';
            foreach ($xpath->query('.//w:t', $p) as $t) {
                $text .= $t->nodeValue;
            }
            $output .= $text . "\n";
        }
        file_put_contents('c:/laragon/www/payment-test/technical-test.txt', $output);
        echo "Done!";
    }
}
