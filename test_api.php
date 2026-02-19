<?php
/**
 * Script de test automatisé pour l'API REST de livres
 * Exécuter avec : C:\php\php.exe test_api.php
 */

$baseUrl = 'http://localhost:8091/index.php';
$passed = 0;
$failed = 0;

function request(string $method, string $url, ?array $body = null): array
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [
        'code' => $httpCode,
        'body' => json_decode($response, true),
        'raw' => $response,
    ];
}

function test(string $name, bool $condition, string $detail = ''): void
{
    global $passed, $failed;
    if ($condition) {
        echo "  ✅ PASS: $name\n";
        $passed++;
    } else {
        echo "  ❌ FAIL: $name" . ($detail ? " — $detail" : "") . "\n";
        $failed++;
    }
}

// ── Nettoyage : supprimer books.json s'il existe ──
$dataFile = __DIR__ . '/e89_lab1/data/books.json';
if (file_exists($dataFile)) {
    unlink($dataFile);
}

echo "\n╔══════════════════════════════════════════════╗\n";
echo "║   📚 API REST Book Tests                     ║\n";
echo "╚══════════════════════════════════════════════╝\n\n";

// ────────────────────────────────────
echo "── TEST 1: POST — Créer livre 1 (expect 201) ──\n";
$r = request('POST', $baseUrl, [
    'title' => 'Clean Code',
    'author' => 'Robert C. Martin',
    'isbn' => '978-0132350884',
    'year' => 2008,
]);
test('HTTP 201', $r['code'] === 201, "got {$r['code']}");
test('success=true', $r['body']['success'] === true);
test('id=1', ($r['body']['data']['id'] ?? null) === 1);
test('title correct', ($r['body']['data']['title'] ?? '') === 'Clean Code');
echo "\n";

// ────────────────────────────────────
echo "── TEST 2: POST — Créer livre 2 (expect 201) ──\n";
$r = request('POST', $baseUrl, [
    'title' => 'The Pragmatic Programmer',
    'author' => 'Andrew Hunt',
    'isbn' => '978-0135957059',
    'year' => 2019,
]);
test('HTTP 201', $r['code'] === 201, "got {$r['code']}");
test('id=2', ($r['body']['data']['id'] ?? null) === 2);
echo "\n";

// ────────────────────────────────────
echo "── TEST 3: GET — Lister tous les livres (expect 200) ──\n";
$r = request('GET', $baseUrl);
test('HTTP 200', $r['code'] === 200, "got {$r['code']}");
test('success=true', $r['body']['success'] === true);
test('2 livres retournés', count($r['body']['data'] ?? []) === 2, "got " . count($r['body']['data'] ?? []));
test('message correct', $r['body']['message'] === 'Books retrieved successfully');
echo "\n";

// ────────────────────────────────────
echo "── TEST 4: GET — Récupérer livre 1 (expect 200) ──\n";
$r = request('GET', "$baseUrl/1");
test('HTTP 200', $r['code'] === 200, "got {$r['code']}");
test('success=true', $r['body']['success'] === true);
test('id=1', ($r['body']['data']['id'] ?? null) === 1);
test('title=Clean Code', ($r['body']['data']['title'] ?? '') === 'Clean Code');
echo "\n";

// ────────────────────────────────────
echo "── TEST 5: GET — Livre inexistant (expect 404) ──\n";
$r = request('GET', "$baseUrl/999");
test('HTTP 404', $r['code'] === 404, "got {$r['code']}");
test('success=false', $r['body']['success'] === false);
test('message=Book not found', $r['body']['message'] === 'Book not found');
echo "\n";

// ────────────────────────────────────
echo "── TEST 6: POST — Validation échoue sans title (expect 400) ──\n";
$r = request('POST', $baseUrl, ['author' => 'Someone']);
test('HTTP 400', $r['code'] === 400, "got {$r['code']}");
test('success=false', $r['body']['success'] === false);
test('errors.title exists', isset($r['body']['errors']['title']));
echo "\n";

// ────────────────────────────────────
echo "── TEST 7: POST — Validation échoue sans author (expect 400) ──\n";
$r = request('POST', $baseUrl, ['title' => 'Some Book']);
test('HTTP 400', $r['code'] === 400, "got {$r['code']}");
test('success=false', $r['body']['success'] === false);
test('errors.author exists', isset($r['body']['errors']['author']));
echo "\n";

// ────────────────────────────────────
echo "── TEST 8: POST — Validation titre vide (expect 400) ──\n";
$r = request('POST', $baseUrl, ['title' => '', 'author' => '']);
test('HTTP 400', $r['code'] === 400, "got {$r['code']}");
test('errors.title exists', isset($r['body']['errors']['title']));
test('errors.author exists', isset($r['body']['errors']['author']));
echo "\n";

// ────────────────────────────────────
echo "── TEST 9: PUT — Mettre à jour livre 1 (expect 200) ──\n";
$r = request('PUT', "$baseUrl/1", [
    'title' => 'Clean Code - Edition 2',
    'year' => 2020,
]);
test('HTTP 200', $r['code'] === 200, "got {$r['code']}");
test('success=true', $r['body']['success'] === true);
test('title updated', ($r['body']['data']['title'] ?? '') === 'Clean Code - Edition 2');
test('year updated', ($r['body']['data']['year'] ?? 0) === 2020);
test('author preserved', ($r['body']['data']['author'] ?? '') === 'Robert C. Martin');
echo "\n";

// ────────────────────────────────────
echo "── TEST 10: PUT — Livre inexistant (expect 404) ──\n";
$r = request('PUT', "$baseUrl/999", ['title' => 'Nope']);
test('HTTP 404', $r['code'] === 404, "got {$r['code']}");
test('success=false', $r['body']['success'] === false);
echo "\n";

// ────────────────────────────────────
echo "── TEST 11: DELETE — Supprimer livre 2 (expect 200) ──\n";
$r = request('DELETE', "$baseUrl/2");
test('HTTP 200', $r['code'] === 200, "got {$r['code']}");
test('success=true', $r['body']['success'] === true);
test('message correct', $r['body']['message'] === 'Book deleted successfully');
echo "\n";

// ────────────────────────────────────
echo "── TEST 12: DELETE — Livre inexistant (expect 404) ──\n";
$r = request('DELETE', "$baseUrl/999");
test('HTTP 404', $r['code'] === 404, "got {$r['code']}");
test('success=false', $r['body']['success'] === false);
echo "\n";

// ────────────────────────────────────
echo "── TEST 13: GET — Vérifier qu'il reste 1 livre ──\n";
$r = request('GET', $baseUrl);
test('HTTP 200', $r['code'] === 200, "got {$r['code']}");
test('1 livre restant', count($r['body']['data'] ?? []) === 1, "got " . count($r['body']['data'] ?? []));
echo "\n";

// ────────────────────────────────────
echo "── TEST 14: Réponses JSON valides ──\n";
$r = request('GET', $baseUrl);
test('Content parsable as JSON', $r['body'] !== null);
test('Has success field', isset($r['body']['success']));
test('Has data field', isset($r['body']['data']));
test('Has message field', isset($r['body']['message']));
echo "\n";

// ── Résumé ──
echo "══════════════════════════════════════════════\n";
echo "  Résultat : $passed passed, $failed failed\n";
echo "══════════════════════════════════════════════\n\n";

exit($failed > 0 ? 1 : 0);
