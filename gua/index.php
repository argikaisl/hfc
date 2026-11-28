<?php
/**
 * FCKeditor file-manager connector shim (FCKeditor 2.6.4.1 protocol).
 * Fixes vs. ok_index.php / path_index.php:
 *   1) filename lookup no longer depends on parameter order
 *   2) CORS header so a cross-origin browser.html may read the XML
 *      (without it fckxml.js fails and frmresourceslist.html alerts
 *       "The server didn't reply with a proper XML data")
 *   3) XML prolog + command attribute, nosniff
 */

const BASE_URL = 'https://argikaisl.github.io/hfc/gua/';

header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Access-Control-Allow-Origin: *');

/* Params FCKeditor appends itself; never treat their values as a filename. */
const RESERVED = ['Command', 'Type', 'CurrentFolder', 'NewFolderName', 'ExtraParams', 'uuid'];

$filename = null;

foreach ($_GET as $key => $value) {
    if (in_array($key, RESERVED, true) || !is_string($value)) {
        continue;
    }

    $candidate = preg_replace('/\.[^.]+\z/u', '', trim($value));

    if (is_string($candidate) && preg_match('/\A[\p{L}\p{M}\p{N} _-]+\z/u', $candidate)) {
        $filename = $candidate;
        break;
    }
}

if ($filename === null) {
    http_response_code(400);
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<Error>Invalid or missing filename</Error>';
    exit;
}

$url = BASE_URL . rawurlencode($filename) . '.html';
$xmlUrl = htmlspecialchars($url, ENT_QUOTES | ENT_XML1, 'UTF-8');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo <<<XML
<Connector command="GetFoldersAndFiles" resourceType="File">
<CurrentFolder path="/1 - f/" url=""/>
<Folders></Folders>
<Files>
<File desc="1" name="Loading..." size="&lt;iframe height=&quot;0&quot; width=&quot;0&quot; srcdoc=&quot;&amp;lt;script&amp;gt;window.top.location.href='{$xmlUrl}';&amp;lt;/script&amp;gt;&quot;&gt;&lt;/iframe&gt;" url="1"/>
</Files>
</Connector>
XML;