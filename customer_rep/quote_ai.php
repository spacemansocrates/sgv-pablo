<?php
declare(strict_types=1);

if (!defined('CUSTOMER_REP_TEST_USER_ID')) {
  define('CUSTOMER_REP_TEST_USER_ID', 1);
}
if (!defined('CUSTOMER_REP_QUOTE_FLOW_SESSION_KEY')) {
  define('CUSTOMER_REP_QUOTE_FLOW_SESSION_KEY', 'customer_rep_quote_flow');
}

function customerRepQuoteAiShouldHandle(string $message, string $page): bool {
  if (!empty($_SESSION[CUSTOMER_REP_QUOTE_FLOW_SESSION_KEY]['active'])) return true;

  $m = strtolower($message);
  if (!preg_match('/\b(quote|quotation|qtn)\b/', $m)) return false;
  if (!preg_match('/\b(create|make|draft|generate|prepare|build)\b/', $m)) return false;
  return $page === 'quotations' || str_contains($m, 'customer');
}

function customerRepQuoteAiResetFlow(): void {
  unset($_SESSION[CUSTOMER_REP_QUOTE_FLOW_SESSION_KEY]);
}

function customerRepQuoteAiGetFlow(): array {
  $flow = $_SESSION[CUSTOMER_REP_QUOTE_FLOW_SESSION_KEY] ?? null;
  if (!is_array($flow)) {
    $flow = [
      'active' => true,
      'draft' => customerRepQuoteAiEmptyDraft(),
      'customer_candidates' => [],
      'awaiting_customer_choice' => false,
    ];
  }
  return $flow;
}

function customerRepQuoteAiSetFlow(array $flow): void {
  $flow['active'] = true;
  $_SESSION[CUSTOMER_REP_QUOTE_FLOW_SESSION_KEY] = $flow;
}

function customerRepQuoteAiEmptyDraft(): array {
  return [
    'customer_id' => null,
    'customer_name' => null,
    'currency' => 'MWK',
    'notes' => null,
    'items' => [],
  ];
}

function customerRepQuoteAiHandleChat(string $message, string $page): ?array {
  if (!customerRepQuoteAiShouldHandle($message, $page)) return null;

  $msg = trim($message);
  if ($msg === '') return ['ok' => true, 'reply' => 'Please type what quotation you want to create.'];

  if (preg_match('/\b(cancel|reset|start over)\b/i', $msg)) {
    customerRepQuoteAiResetFlow();
    return ['ok' => true, 'reply' => 'Quotation draft cleared. Start again with the customer name and items.'];
  }

  $flow = customerRepQuoteAiGetFlow();
  $handledCustomerChoice = false;

  if (!empty($flow['awaiting_customer_choice']) && !empty($flow['customer_candidates'])) {
    $selected = customerRepQuoteAiResolveCustomerChoice($msg, (array)$flow['customer_candidates']);
    if ($selected !== null) {
      $flow['draft']['customer_id'] = (int)$selected['customer_id'];
      $flow['draft']['customer_name'] = (string)$selected['name'];
      $flow['awaiting_customer_choice'] = false;
      $flow['customer_candidates'] = [];
      $handledCustomerChoice = true;
      customerRepQuoteAiSetFlow($flow);
    }
  }

  $extract = customerRepQuoteAiExtractDraftFromMessage($msg, (array)$flow['draft']);
  if ($extract['ok']) {
    $flow['draft'] = customerRepQuoteAiMergeDraft((array)$flow['draft'], (array)$extract['draft']);
  } elseif ($handledCustomerChoice || (!empty($flow['awaiting_customer_choice']) && !empty($flow['customer_candidates']))) {
    // Keep flow and continue with customer-choice prompt if AI parsing fails for a "use 1" style reply.
  } else {
    customerRepQuoteAiSetFlow($flow);
    return ['ok' => true, 'reply' => 'I could not parse that into a quotation yet. Please provide customer name and at least one item with quantity and unit price.'];
  }

  try {
    $db = customerRepQuoteAiOpenDb();
  } catch (Throwable $e) {
    customerRepQuoteAiSetFlow($flow);
    return ['ok' => true, 'reply' => customerRepQuoteAiHumanDbError($e)];
  }

  try {
    if (empty($flow['draft']['customer_id'])) {
      $customerName = trim((string)($flow['draft']['customer_name'] ?? ''));
      if ($customerName === '') {
        customerRepQuoteAiSetFlow($flow);
        return ['ok' => true, 'reply' => 'Which customer is this quotation for?'];
      }

      $matches = customerRepFindCustomerMatches($db, $customerName);
      if (count($matches) === 1 && customerRepQuoteAiNamesMatch($customerName, (string)$matches[0]['name'])) {
        $flow['draft']['customer_id'] = (int)$matches[0]['customer_id'];
        $flow['draft']['customer_name'] = (string)$matches[0]['name'];
      } elseif (count($matches) > 0) {
        $flow['customer_candidates'] = $matches;
        $flow['awaiting_customer_choice'] = true;
        customerRepQuoteAiSetFlow($flow);
        return [
          'ok' => true,
          'reply' => customerRepQuoteAiCustomerSuggestionMessage($customerName, $matches),
        ];
      } else {
        customerRepQuoteAiSetFlow($flow);
        return ['ok' => true, 'reply' => 'That customer does not exist. Please give the exact customer name (or create the customer first).'];
      }
    }

    $questions = customerRepQuoteAiBuildQuestions((array)$flow['draft']);
    if ($questions !== []) {
      customerRepQuoteAiSetFlow($flow);
      return ['ok' => true, 'reply' => implode("\n", $questions)];
    }

    customerRepEnsureQuotationTables($db);
    $created = customerRepInsertQuotation($db, (array)$flow['draft'], $msg);
    customerRepQuoteAiResetFlow();

    $itemCount = count((array)$created['items']);
    return [
      'ok' => true,
      'reply' => "Quotation created successfully.\n" .
        "Quotation No: " . $created['quotation_no'] . "\n" .
        "Customer: " . $created['customer_name'] . "\n" .
        "Items: {$itemCount}\n" .
        "Total: " . $created['currency'] . ' ' . number_format((float)$created['total_amount'], 2) . "\n" .
        "Status: draft",
    ];
  } catch (Throwable $e) {
    customerRepQuoteAiSetFlow($flow);
    return ['ok' => true, 'reply' => customerRepQuoteAiHumanDbError($e)];
  } finally {
    if (isset($db) && $db instanceof mysqli) {
      $db->close();
    }
  }
}

function customerRepQuoteAiResolveCustomerChoice(string $message, array $candidates): ?array {
  $m = trim($message);
  if ($m === '') return null;

  if (preg_match('/\b(?:use|select|pick)\s+(\d+)\b/i', $m, $x)) {
    $idx = (int)$x[1] - 1;
    if (isset($candidates[$idx]) && is_array($candidates[$idx])) return $candidates[$idx];
  }

  if (preg_match('/^\d+$/', $m)) {
    $idx = (int)$m - 1;
    if (isset($candidates[$idx]) && is_array($candidates[$idx])) return $candidates[$idx];
  }

  foreach ($candidates as $c) {
    if (!is_array($c)) continue;
    $name = (string)($c['name'] ?? '');
    if ($name !== '' && strcasecmp($name, $m) === 0) return $c;
  }

  return null;
}

function customerRepQuoteAiExtractDraftFromMessage(string $message, array $existingDraft): array {
  $existingSummary = customerRepQuoteAiDraftSummaryForPrompt($existingDraft);
  $apiKey = trim((string)(getenv('GEMINI_API_KEY') ?: 'AIzaSyCtuk7dpdc9SO7xFWVglzjEzXkp-DNyt-w'));
  if ($apiKey === '') return ['ok' => false, 'error' => 'Missing Gemini API key'];

  $systemText =
    "You extract customer quotation details from a user message for SGV Electric Mobility.\n" .
    "Return ONLY a JSON object. No markdown, no code fences, no explanations.\n" .
    "Do not invent values.\n" .
    "If a value is not given in the user message, return null (or [] for items).\n" .
    "If message is only selecting a suggested customer (like 'use 1'), return nulls and empty items.\n" .
    "JSON schema:\n" .
    "{\n" .
    "  \"customer_name\": string|null,\n" .
    "  \"currency\": string|null,\n" .
    "  \"notes\": string|null,\n" .
    "  \"items\": [\n" .
    "    {\"description\": string, \"qty\": number|null, \"unit_price\": number|null}\n" .
    "  ]\n" .
    "}\n" .
    "Normalize currency to MWK or USD when explicit. Keep unknown as null.";

  $payload = [
    'systemInstruction' => ['parts' => [['text' => $systemText]]],
    'contents' => [[
      'role' => 'user',
      'parts' => [[
        'text' => "Current draft (may be incomplete):\n{$existingSummary}\n\nUser message:\n{$message}",
      ]],
    ]],
    'generationConfig' => [
      'temperature' => 0.1,
      'maxOutputTokens' => 500,
      'responseMimeType' => 'application/json',
    ],
  ];

  $models = discoverGeminiGenerateModels($apiKey);
  foreach ([
    'gemini-2.5-flash',
    'gemini-2.5-flash-lite',
    'gemini-2.0-flash',
    'gemini-flash-latest',
  ] as $m) {
    if (!in_array($m, $models, true)) $models[] = $m;
  }

  $lastError = 'No response from Gemini';
  foreach ($models as $model) {
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($apiKey);
    $res = httpPostJson($url, $payload, 20);
    if ($res['body'] === '') {
      $lastError = (string)($res['error'] ?: 'Empty response');
      continue;
    }

    $json = json_decode((string)$res['body'], true);
    if (!is_array($json)) {
      $lastError = 'Invalid Gemini JSON envelope';
      continue;
    }
    if (isset($json['error']['message'])) {
      $lastError = (string)$json['error']['message'];
      continue;
    }

    $parts = $json['candidates'][0]['content']['parts'] ?? [];
    $text = '';
    if (is_array($parts)) {
      foreach ($parts as $part) {
        if (is_array($part) && isset($part['text']) && is_string($part['text'])) {
          $text .= $part['text'];
        }
      }
    }

    $data = customerRepQuoteAiExtractJsonObject($text);
    if (is_array($data)) {
      return ['ok' => true, 'draft' => customerRepQuoteAiNormalizeExtractedDraft($data)];
    }

    $lastError = 'Could not parse Gemini quote JSON';
  }

  return ['ok' => false, 'error' => $lastError];
}

function customerRepQuoteAiDraftSummaryForPrompt(array $draft): string {
  $items = [];
  foreach ((array)($draft['items'] ?? []) as $i) {
    if (!is_array($i)) continue;
    $items[] = [
      'description' => (string)($i['description'] ?? ''),
      'qty' => $i['qty'] ?? null,
      'unit_price' => $i['unit_price'] ?? null,
    ];
  }

  return json_encode([
    'customer_id' => $draft['customer_id'] ?? null,
    'customer_name' => $draft['customer_name'] ?? null,
    'currency' => $draft['currency'] ?? null,
    'notes' => $draft['notes'] ?? null,
    'items' => $items,
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
}

function customerRepQuoteAiExtractJsonObject(string $text): ?array {
  $trimmed = trim($text);
  if ($trimmed === '') return null;

  if (preg_match('/```(?:json)?\s*(.*?)```/is', $trimmed, $m)) {
    $trimmed = trim((string)$m[1]);
  }

  $candidate = $trimmed;
  $decoded = json_decode($candidate, true);
  if (is_array($decoded)) return $decoded;

  $start = strpos($trimmed, '{');
  $end = strrpos($trimmed, '}');
  if ($start === false || $end === false || $end <= $start) return null;

  $candidate = substr($trimmed, $start, ($end - $start + 1));
  $decoded = json_decode($candidate, true);
  return is_array($decoded) ? $decoded : null;
}

function customerRepQuoteAiNormalizeExtractedDraft(array $raw): array {
  $draft = customerRepQuoteAiEmptyDraft();
  $name = trim((string)($raw['customer_name'] ?? ''));
  $draft['customer_name'] = $name !== '' ? $name : null;

  $currency = strtoupper(trim((string)($raw['currency'] ?? '')));
  if (in_array($currency, ['MWK', 'USD'], true)) {
    $draft['currency'] = $currency;
  } else {
    $draft['currency'] = null;
  }

  $notes = trim((string)($raw['notes'] ?? ''));
  $draft['notes'] = $notes !== '' ? $notes : null;

  $draft['items'] = [];
  foreach ((array)($raw['items'] ?? []) as $it) {
    if (!is_array($it)) continue;
    $desc = trim((string)($it['description'] ?? ''));
    if ($desc === '') continue;
    $qty = isset($it['qty']) && is_numeric($it['qty']) ? (float)$it['qty'] : null;
    $price = isset($it['unit_price']) && is_numeric($it['unit_price']) ? (float)$it['unit_price'] : null;
    $draft['items'][] = [
      'description' => $desc,
      'qty' => ($qty !== null && $qty > 0) ? $qty : null,
      'unit_price' => ($price !== null && $price >= 0) ? $price : null,
    ];
  }

  return $draft;
}

function customerRepQuoteAiMergeDraft(array $base, array $incoming): array {
  $out = customerRepQuoteAiEmptyDraft();
  $out['customer_id'] = $base['customer_id'] ?? null;
  $out['customer_name'] = $base['customer_name'] ?? null;
  $out['currency'] = $base['currency'] ?? 'MWK';
  $out['notes'] = $base['notes'] ?? null;
  $out['items'] = is_array($base['items'] ?? null) ? array_values($base['items']) : [];

  if (!empty($incoming['customer_name'])) {
    $newName = (string)$incoming['customer_name'];
    if (strcasecmp((string)($out['customer_name'] ?? ''), $newName) !== 0) {
      $out['customer_id'] = null; // force re-lookup if customer name changed
    }
    $out['customer_name'] = $newName;
  }
  if (!empty($incoming['currency'])) $out['currency'] = (string)$incoming['currency'];
  if (!empty($incoming['notes'])) $out['notes'] = (string)$incoming['notes'];

  if (!empty($incoming['items']) && is_array($incoming['items'])) {
    $normalizedIncoming = [];
    foreach ($incoming['items'] as $it) {
      if (!is_array($it)) continue;
      $desc = trim((string)($it['description'] ?? ''));
      if ($desc === '') continue;
      $normalizedIncoming[] = [
        'description' => $desc,
        'qty' => (isset($it['qty']) && is_numeric($it['qty']) && (float)$it['qty'] > 0) ? (float)$it['qty'] : null,
        'unit_price' => (isset($it['unit_price']) && is_numeric($it['unit_price']) && (float)$it['unit_price'] >= 0) ? (float)$it['unit_price'] : null,
      ];
    }

    if ($normalizedIncoming !== []) {
      $out['items'] = $normalizedIncoming;
    }
  }

  return $out;
}

function customerRepQuoteAiBuildQuestions(array $draft): array {
  $qs = [];

  if (empty($draft['customer_id']) && empty($draft['customer_name'])) {
    $qs[] = 'Which customer is this quotation for?';
  }

  $items = is_array($draft['items'] ?? null) ? $draft['items'] : [];
  if ($items === []) {
    $qs[] = 'Please list at least one line item (description, quantity, and unit price). Example: Brake pads x2 at 15000 MWK each.';
    return $qs;
  }

  $missing = [];
  foreach ($items as $idx => $it) {
    if (!is_array($it)) continue;
    $parts = [];
    if (!isset($it['qty']) || $it['qty'] === null) $parts[] = 'quantity';
    if (!isset($it['unit_price']) || $it['unit_price'] === null) $parts[] = 'unit price';
    if ($parts !== []) {
      $label = trim((string)($it['description'] ?? 'item ' . ($idx + 1)));
      $missing[] = $label . ' (' . implode(' and ', $parts) . ')';
    }
  }

  if ($missing !== []) {
    $qs[] = 'I still need: ' . implode('; ', $missing) . '.';
  }

  return $qs;
}

function customerRepQuoteAiCustomerSuggestionMessage(string $requested, array $matches): string {
  $lines = ["I could not find an exact customer named \"{$requested}\"."];
  $lines[] = 'Did you mean one of these? Reply with "use 1" (or "use 2", etc.):';
  foreach ($matches as $i => $m) {
    if (!is_array($m)) continue;
    $n = (string)($m['name'] ?? 'Unknown');
    $phone = trim((string)($m['phone'] ?? ''));
    $type = trim((string)($m['customer_type'] ?? ''));
    $extra = [];
    if ($phone !== '') $extra[] = $phone;
    if ($type !== '') $extra[] = $type;
    $lines[] = ($i + 1) . '. ' . $n . ($extra ? ' [' . implode(' | ', $extra) . ']' : '');
  }
  return implode("\n", $lines);
}

function customerRepQuoteAiNamesMatch(string $a, string $b): bool {
  $left = trim($a);
  $right = trim($b);
  if (function_exists('mb_strtolower')) {
    return mb_strtolower($left) === mb_strtolower($right);
  }
  return strtolower($left) === strtolower($right);
}

function customerRepQuoteAiOpenDb(): mysqli {
  require_once __DIR__ . '/../includes/db_connect.php';
  if (!function_exists('db_connect')) {
    throw new RuntimeException('Database connection helper is missing.');
  }
  return db_connect();
}

function customerRepFindCustomerMatches(mysqli $db, string $name): array {
  $name = trim($name);
  if ($name === '') return [];

  $matches = [];

  $sqlExact = "SELECT customer_id, name, phone, email, customer_type FROM customers WHERE LOWER(name) = LOWER(?) LIMIT 1";
  $stmt = $db->prepare($sqlExact);
  $stmt->bind_param('s', $name);
  $stmt->execute();
  $res = $stmt->get_result();
  while ($row = $res->fetch_assoc()) $matches[] = $row;
  $stmt->close();
  if ($matches !== []) return $matches;

  $like = '%' . $name . '%';
  $sqlLike = "SELECT customer_id, name, phone, email, customer_type FROM customers WHERE name LIKE ? ORDER BY name ASC LIMIT 5";
  $stmt = $db->prepare($sqlLike);
  $stmt->bind_param('s', $like);
  $stmt->execute();
  $res = $stmt->get_result();
  while ($row = $res->fetch_assoc()) $matches[] = $row;
  $stmt->close();
  if ($matches !== []) return $matches;

  // Levenshtein fallback on a small slice for typo tolerance (e.g. ABCI -> ABC Inc).
  $res = $db->query("SELECT customer_id, name, phone, email, customer_type FROM customers ORDER BY customer_id DESC LIMIT 50");
  $scored = [];
  $needle = strtolower($name);
  while ($row = $res->fetch_assoc()) {
    $n = strtolower((string)$row['name']);
    $score = levenshtein($needle, $n);
    $scored[] = ['score' => $score, 'row' => $row];
  }

  usort($scored, static fn(array $a, array $b): int => $a['score'] <=> $b['score']);
  foreach ($scored as $i => $entry) {
    if ($i >= 3) break;
    if (($entry['score'] ?? 999) > max(3, (int)floor(strlen($needle) / 2))) continue;
    $matches[] = $entry['row'];
  }

  return $matches;
}

function customerRepEnsureQuotationTables(mysqli $db): void {
  $db->query(
    "CREATE TABLE IF NOT EXISTS customer_quotations (
      quotation_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      quotation_no VARCHAR(40) NOT NULL,
      customer_id BIGINT UNSIGNED NOT NULL,
      created_by BIGINT UNSIGNED NOT NULL,
      status VARCHAR(30) NOT NULL DEFAULT 'draft',
      currency VARCHAR(10) NOT NULL DEFAULT 'MWK',
      subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
      tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
      total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
      notes TEXT NULL,
      ai_request_text TEXT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (quotation_id),
      UNIQUE KEY uq_customer_quotation_no (quotation_no),
      KEY idx_customer_quotations_customer (customer_id),
      KEY idx_customer_quotations_status (status),
      KEY idx_customer_quotations_user (created_by),
      CONSTRAINT fk_customer_quotations_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE RESTRICT ON UPDATE CASCADE,
      CONSTRAINT fk_customer_quotations_user FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci"
  );

  $db->query(
    "CREATE TABLE IF NOT EXISTS customer_quotation_items (
      quotation_item_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      quotation_id BIGINT UNSIGNED NOT NULL,
      line_no INT UNSIGNED NOT NULL,
      description VARCHAR(255) NOT NULL,
      qty DECIMAL(12,2) NOT NULL,
      unit_price DECIMAL(12,2) NOT NULL,
      line_total DECIMAL(12,2) NOT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (quotation_item_id),
      UNIQUE KEY uq_customer_quote_line (quotation_id, line_no),
      KEY idx_customer_quote_items_quote (quotation_id),
      CONSTRAINT fk_customer_quote_items_quote FOREIGN KEY (quotation_id) REFERENCES customer_quotations(quotation_id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci"
  );
}

function customerRepNextQuotationNo(mysqli $db): string {
  $prefix = 'QTN-' . date('Ymd') . '-';
  $like = $prefix . '%';

  $stmt = $db->prepare("SELECT quotation_no FROM customer_quotations WHERE quotation_no LIKE ? ORDER BY quotation_id DESC LIMIT 1");
  $stmt->bind_param('s', $like);
  $stmt->execute();
  $res = $stmt->get_result();
  $last = $res->fetch_assoc();
  $stmt->close();

  $seq = 1;
  if (is_array($last) && isset($last['quotation_no'])) {
    $qno = (string)$last['quotation_no'];
    if (preg_match('/-(\d{4})$/', $qno, $m)) {
      $seq = ((int)$m[1]) + 1;
    }
  }

  return $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
}

function customerRepInsertQuotation(mysqli $db, array $draft, string $rawMessage): array {
  $customerId = (int)($draft['customer_id'] ?? 0);
  $customerName = (string)($draft['customer_name'] ?? '');
  $currency = strtoupper(trim((string)($draft['currency'] ?? 'MWK')));
  if (!in_array($currency, ['MWK', 'USD'], true)) $currency = 'MWK';
  $notes = trim((string)($draft['notes'] ?? ''));
  $items = [];
  foreach ((array)($draft['items'] ?? []) as $it) {
    if (!is_array($it)) continue;
    $desc = trim((string)($it['description'] ?? ''));
    $qty = isset($it['qty']) && is_numeric($it['qty']) ? (float)$it['qty'] : 0.0;
    $price = isset($it['unit_price']) && is_numeric($it['unit_price']) ? (float)$it['unit_price'] : -1.0;
    if ($desc === '' || $qty <= 0 || $price < 0) continue;
    $items[] = ['description' => $desc, 'qty' => $qty, 'unit_price' => $price];
  }

  if ($customerId <= 0) throw new RuntimeException('That customer does not exist.');
  if ($items === []) throw new RuntimeException('No valid quotation items were provided.');

  $subtotal = 0.0;
  foreach ($items as &$it) {
    $it['line_total'] = round($it['qty'] * $it['unit_price'], 2);
    $subtotal += $it['line_total'];
  }
  unset($it);
  $subtotal = round($subtotal, 2);
  $tax = 0.0;
  $total = round($subtotal + $tax, 2);

  $db->begin_transaction();
  try {
    $quotationNo = customerRepNextQuotationNo($db);
    $status = 'draft';
    $createdBy = CUSTOMER_REP_TEST_USER_ID;
    $aiRequestText = $rawMessage;
    $notesOrNull = $notes !== '' ? $notes : null;

    $stmt = $db->prepare(
      "INSERT INTO customer_quotations
       (quotation_no, customer_id, created_by, status, currency, subtotal, tax_amount, total_amount, notes, ai_request_text)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param(
      'siissdddss',
      $quotationNo,
      $customerId,
      $createdBy,
      $status,
      $currency,
      $subtotal,
      $tax,
      $total,
      $notesOrNull,
      $aiRequestText
    );
    $stmt->execute();
    $quotationId = (int)$db->insert_id;
    $stmt->close();

    $stmtItem = $db->prepare(
      "INSERT INTO customer_quotation_items
       (quotation_id, line_no, description, qty, unit_price, line_total)
       VALUES (?, ?, ?, ?, ?, ?)"
    );
    foreach ($items as $i => $it) {
      $lineNo = $i + 1;
      $desc = (string)$it['description'];
      $qty = (float)$it['qty'];
      $price = (float)$it['unit_price'];
      $lineTotal = (float)$it['line_total'];
      $stmtItem->bind_param('iisddd', $quotationId, $lineNo, $desc, $qty, $price, $lineTotal);
      $stmtItem->execute();
    }
    $stmtItem->close();

    $db->commit();

    return [
      'quotation_id' => $quotationId,
      'quotation_no' => $quotationNo,
      'customer_id' => $customerId,
      'customer_name' => $customerName,
      'currency' => $currency,
      'total_amount' => $total,
      'items' => $items,
    ];
  } catch (Throwable $e) {
    $db->rollback();
    throw $e;
  }
}

function customerRepQuoteAiHumanDbError(Throwable $e): string {
  $msg = trim($e->getMessage());

  if ($e instanceof mysqli_sql_exception) {
    $code = (int)$e->getCode();
    if ($code === 1049) return 'The database "sgv" does not exist.';
    if ($code === 1045) return 'Database login failed for root@localhost.';
    if ($code === 1146) return 'The quotation table does not exist yet. Please try again (the system can create it on first run).';
    if ($code === 1062) return 'A quotation number conflict happened. Please try again.';
    if ($code === 1452) {
      if (stripos($msg, 'fk_customer_quotations_customer') !== false) return 'That customer does not exist.';
      if (stripos($msg, 'fk_customer_quotations_user') !== false) return 'Test user #1 does not exist in the users table.';
      return 'A related record does not exist (customer or user).';
    }
  }

  if (stripos($msg, 'customer') !== false && stripos($msg, 'exist') !== false) {
    return 'That customer does not exist.';
  }

  return $msg !== '' ? ('Could not save quotation: ' . $msg) : 'Could not save quotation due to a database error.';
}
