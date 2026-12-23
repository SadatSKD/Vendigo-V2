<?php

/*
| The browser only ever talks to this file. It adds the secret key and forwards to the Vendigo machine API.
|   GET  proxy.php?action=machines                 → list of machines for the picker
|   GET  proxy.php?action=machine&code=VND-0001    → slots with product, price, quantity
|   POST proxy.php?action=buy  code, slot_code     → the atomic purchase
*/

require __DIR__.'/../src/bootstrap.php';

$action = $_GET['action'] ?? '';
$code = preg_match('/^[A-Z0-9-]{3,20}$/', $_REQUEST['code'] ?? '') ? $_REQUEST['code'] : null;

if ($action === 'machines') {
    $r = vendigo_api('GET', '/api/public/machines', [], false);
    sim_json($r['status'], $r['body']);
}

if (! $code) {
    sim_json(422, ['error' => ['code' => 'bad_machine', 'message' => 'Pick a machine first.']]);
}

if ($action === 'machine' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $r = vendigo_api('GET', "/api/v1/machines/{$code}");
    sim_json($r['status'], $r['body']);
}

if ($action === 'buy' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // A cart: items[] = [{slot_code, quantity}], or the old single slot_code.
    $cart = [];
    foreach ((array) ($_POST['items'] ?? [['slot_code' => $_POST['slot_code'] ?? '']]) as $i) {
        $slot = preg_match('/^[A-Z0-9]{1,10}$/', $i['slot_code'] ?? '') ? $i['slot_code'] : null;
        $qty = max(1, min(10, (int) ($i['quantity'] ?? 1)));
        if ($slot) {
            $cart[] = ['slot_code' => $slot, 'quantity' => $qty];
        }
    }
    if (! $cart) {
        sim_json(422, ['error' => ['code' => 'bad_slot', 'message' => 'Pick a slot.']]);
    }
    $r = vendigo_api('POST', "/api/v1/machines/{$code}/purchase", ['items' => $cart]);
    sim_json($r['status'], $r['body']);
}

sim_json(404, ['error' => ['code' => 'unknown_action', 'message' => 'Unknown action.']]);
