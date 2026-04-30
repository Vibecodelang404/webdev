<?php
require_once __DIR__ . '/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'];
$data = input_data();
$xmlPath = __DIR__ . '/../data/announcements.xml';

function load_bulletin_doc(string $xmlPath): DOMDocument
{
    $doc = new DOMDocument('1.0', 'UTF-8');
    $doc->formatOutput = true;
    if (file_exists($xmlPath)) {
        $doc->load($xmlPath);
    } else {
        $doc->appendChild($doc->createElement('campus_updates'));
    }
    return $doc;
}

function bulletin_list(string $xmlPath): array
{
    if (!file_exists($xmlPath)) {
        return [];
    }
    $xml = simplexml_load_file($xmlPath);
    $items = [];
    foreach ($xml->announcement as $item) {
        $items[] = [
            'id' => (string)$item->id,
            'category' => (string)$item->category,
            'title' => (string)$item->title,
            'date' => (string)$item->date,
            'description' => (string)$item->description,
        ];
    }
    return $items;
}

if ($method === 'GET') {
    respond(['success' => true, 'bulletins' => bulletin_list($xmlPath)]);
}

require_admin();

if ($method === 'POST') {
    require_fields($data, ['category', 'title', 'description']);
    $doc = load_bulletin_doc($xmlPath);
    $node = $doc->createElement('announcement');
    $node->append(
        $doc->createElement('id', (string)time()),
        $doc->createElement('category', htmlspecialchars((string)$data['category'])),
        $doc->createElement('title', htmlspecialchars((string)$data['title'])),
        $doc->createElement('date', date('Y-m-d')),
        $doc->createElement('description', htmlspecialchars((string)$data['description']))
    );
    $doc->documentElement->appendChild($node);
    $doc->save($xmlPath);
    respond(['success' => true, 'message' => 'Bulletin created.'], 201);
}

if (in_array($method, ['PUT', 'PATCH'], true)) {
    require_fields($data, ['id', 'category', 'title', 'description']);
    $doc = load_bulletin_doc($xmlPath);
    $xp = new DOMXPath($doc);
    $updated = false;
    foreach ($xp->query("//announcement[id='{$data['id']}']") as $node) {
        $xp->query('category', $node)->item(0)->nodeValue = htmlspecialchars((string)$data['category']);
        $xp->query('title', $node)->item(0)->nodeValue = htmlspecialchars((string)$data['title']);
        $xp->query('description', $node)->item(0)->nodeValue = htmlspecialchars((string)$data['description']);
        $updated = true;
    }
    if (!$updated) fail('Bulletin not found.', 404);
    $doc->save($xmlPath);
    respond(['success' => true, 'message' => 'Bulletin updated.']);
}

if ($method === 'DELETE') {
    $id = (string)($data['id'] ?? ($_GET['id'] ?? ''));
    if ($id === '') fail('Bulletin id is required.', 422);
    $doc = load_bulletin_doc($xmlPath);
    $removed = false;
    foreach ((new DOMXPath($doc))->query("//announcement[id='{$id}']") as $node) {
        $node->parentNode->removeChild($node);
        $removed = true;
    }
    if (!$removed) fail('Bulletin not found.', 404);
    $doc->save($xmlPath);
    respond(['success' => true, 'message' => 'Bulletin deleted.']);
}

fail('Method not allowed.', 405);
