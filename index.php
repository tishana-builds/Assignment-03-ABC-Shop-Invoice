<?php
/*
 * ABC Shop Invoice
 * Assignment: Web Programming - Practical Exam
 * Language: PHP
 *
 * The sample invoice gives 2% discount at quantity 10, so this program
 * uses quantity >= 10 for the 2% tier to match the sample. Quantity > 20
 * receives 10%, and quantity > 50 receives 5 free items for every complete
 * 30 items.
 */

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money($value) {
    return number_format((float)$value, 2);
}

$shopName = $_POST['shop_name'] ?? '';
$address = $_POST['address'] ?? '';
$contact = $_POST['contact'] ?? '';
$email = $_POST['email'] ?? '';

$items = [];
for ($i = 0; $i < 3; $i++) {
    $items[] = [
        'code' => $_POST['code'][$i] ?? '',
        'name' => $_POST['item_name'][$i] ?? '',
        'quantity' => $_POST['quantity'][$i] ?? '',
        'unit_price' => $_POST['unit_price'][$i] ?? ''
    ];
}

$submitted = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_invoice']));
$errors = [];
$invoiceRows = [];
$subtotal = 0;
$totalDiscount = 0;
$grandTotal = 0;

if ($submitted) {
    if (trim($shopName) === '') $errors[] = 'Please enter the shop name.';
    if (trim($address) === '') $errors[] = 'Please enter the shop address.';
    if (trim($contact) === '') $errors[] = 'Please enter the contact number.';
    if (trim($email) === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    foreach ($items as $index => $item) {
        $rowNumber = $index + 1;
        $qtyText = trim((string)$item['quantity']);
        $priceText = trim((string)$item['unit_price']);

        // Ignore a completely empty item row.
        if (trim($item['code']) === '' && trim($item['name']) === '' &&
            $qtyText === '' && $priceText === '') {
            continue;
        }

        if (trim($item['code']) === '' || trim($item['name']) === '') {
            $errors[] = "Please enter item code and item name for row {$rowNumber}.";
            continue;
        }
        if (!filter_var($qtyText, FILTER_VALIDATE_INT) || (int)$qtyText <= 0) {
            $errors[] = "Quantity in row {$rowNumber} must be a positive whole number.";
            continue;
        }
        if (!is_numeric($priceText) || (float)$priceText < 0) {
            $errors[] = "Unit price in row {$rowNumber} must be zero or more.";
            continue;
        }

        $quantity = (int)$qtyText;
        $unitPrice = (float)$priceText;
        $lineDiscount = 0;
        $freeItems = 0;
        $billableQuantity = $quantity;

        if ($quantity > 50) {
            $freeItems = intdiv($quantity, 30) * 5;
            $billableQuantity = max(0, $quantity - $freeItems);
        } elseif ($quantity > 20) {
            $lineDiscount = ($quantity * $unitPrice) * 0.10;
        } elseif ($quantity >= 10) {
            // Use >= 10 to match the sample invoice (quantity 10 gets 2%).
            $lineDiscount = ($quantity * $unitPrice) * 0.02;
        }

        $lineTotalBeforeDiscount = $quantity * $unitPrice;
        if ($quantity > 50) {
            $lineTotal = $billableQuantity * $unitPrice;
            $lineDiscount = $lineTotalBeforeDiscount - $lineTotal;
        } else {
            $lineTotal = $lineTotalBeforeDiscount - $lineDiscount;
        }

        $invoiceRows[] = [
            'code' => $item['code'],
            'name' => $item['name'],
            'quantity' => $quantity,
            'free_items' => $freeItems,
            'unit_price' => $unitPrice,
            'gross' => $lineTotalBeforeDiscount,
            'discount' => $lineDiscount,
            'total' => $lineTotal
        ];

        $subtotal += $lineTotalBeforeDiscount;
        $totalDiscount += $lineDiscount;
        $grandTotal += $lineTotal;
    }

    if (count($invoiceRows) === 0) {
        $errors[] = 'Please enter at least one item.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ABC Shop - Invoice</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f3f5f8;
            color: #222;
            margin: 0;
            padding: 24px 12px;
        }
        .container {
            max-width: 850px;
            margin: auto;
            background: #fff;
            padding: 28px;
            border: 1px solid #d5dbe3;
            border-radius: 8px;
        }
        h1, h2 { text-align: center; margin-top: 0; }
        h1 { font-size: 25px; }
        h2 { font-size: 21px; margin-bottom: 18px; }
        .shop-details, .invoice-header { line-height: 1.8; }
        .section-title { font-weight: bold; margin: 22px 0 10px; }
        .form-grid {
            display: grid;
            grid-template-columns: 160px 1fr;
            gap: 12px;
            align-items: center;
        }
        input {
            width: 100%;
            padding: 9px;
            border: 1px solid #bfc7d1;
            border-radius: 4px;
            font-size: 14px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }
        th, td {
            border: 1px solid #d4d9e0;
            padding: 10px 8px;
            text-align: left;
        }
        th { background: #f0f3f7; }
        .item-table input { border: 0; min-width: 70px; }
        .buttons { margin-top: 20px; display: flex; gap: 12px; }
        button {
            padding: 10px 22px;
            border: 0;
            border-radius: 4px;
            cursor: pointer;
            font-size: 15px;
        }
        .submit { background: #1769aa; color: white; }
        .clear { background: #e5e8ec; color: #222; }
        .errors {
            background: #fff0f0;
            border: 1px solid #e5aaaa;
            color: #8a1515;
            padding: 12px 18px;
            border-radius: 4px;
        }
        .invoice { margin-top: 28px; border: 1px solid #bfc7d1; padding: 20px; }
        .invoice table td.number, .invoice table th.number { text-align: right; }
        .totals { width: 300px; margin-left: auto; }
        .totals td { border: none; padding: 6px 8px; }
        .grand-total { font-weight: bold; border-top: 1px solid #777 !important; }
        .note { font-size: 13px; color: #555; margin-top: 18px; }
        @media (max-width: 600px) {
            .container { padding: 16px; }
            .form-grid { grid-template-columns: 1fr; gap: 6px; }
            table { font-size: 12px; }
            th, td { padding: 6px 4px; }
            .item-table input { padding: 5px 2px; }
        }
        @media print {
            body { background: white; padding: 0; }
            .container { border: 0; }
            .form-section, .buttons, .errors { display: none; }
            .invoice { margin-top: 0; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="form-section">
        <h1>ABC Shop</h1>
        <h2>Invoice Generator</h2>

        <?php if ($errors): ?>
            <div class="errors">
                <strong>Please correct the following:</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <div class="section-title">Shop Details</div>
            <div class="form-grid">
                <label for="shop_name">Shop Name:</label>
                <input id="shop_name" name="shop_name" type="text" value="<?= e($shopName) ?>" required>

                <label for="address">Address:</label>
                <input id="address" name="address" type="text" value="<?= e($address) ?>" required>

                <label for="contact">Contact Number:</label>
                <input id="contact" name="contact" type="text" value="<?= e($contact) ?>" required>

                <label for="email">Email Address:</label>
                <input id="email" name="email" type="email" value="<?= e($email) ?>" required>
            </div>

            <div class="section-title">Item Details</div>
            <table class="item-table">
                <thead>
                <tr>
                    <th>Item Code</th>
                    <th>Item Name</th>
                    <th>Quantity</th>
                    <th>Unit Price (Rs.)</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $i => $item): ?>
                    <tr>
                        <td><input name="code[]" type="text" aria-label="Item code row <?= $i + 1 ?>" value="<?= e($item['code']) ?>"></td>
                        <td><input name="item_name[]" type="text" aria-label="Item name row <?= $i + 1 ?>" value="<?= e($item['name']) ?>"></td>
                        <td><input name="quantity[]" type="number" min="1" step="1" aria-label="Quantity row <?= $i + 1 ?>" value="<?= e($item['quantity']) ?>"></td>
                        <td><input name="unit_price[]" type="number" min="0" step="0.01" aria-label="Unit price row <?= $i + 1 ?>" value="<?= e($item['unit_price']) ?>"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <div class="buttons">
                <button class="submit" type="submit" name="submit_invoice" value="1">Submit</button>
                <button class="clear" type="button" onclick="clearFormFields()">Clear</button>
            </div>
        </form>
    </div>

    <?php if ($submitted && !$errors): ?>
        <div class="invoice" id="invoice">
            <h2><?= e($shopName) ?> - Invoice</h2>
            <div class="invoice-header">
                <strong>Address:</strong> <?= e($address) ?><br>
                <strong>Contact Number:</strong> <?= e($contact) ?><br>
                <strong>Email:</strong> <?= e($email) ?>
            </div>

            <table>
                <thead>
                <tr>
                    <th>Item Code</th>
                    <th>Item Name</th>
                    <th class="number">Quantity</th>
                    <th class="number">Price (Rs.)</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($invoiceRows as $row): ?>
                    <tr>
                        <td><?= e($row['code']) ?></td>
                        <td><?= e($row['name']) ?></td>
                        <td class="number">
                            <?= e($row['quantity']) ?>
                            <?php if ($row['free_items'] > 0): ?>
                                <br><small>(<?= e($row['free_items']) ?> free)</small>
                            <?php endif; ?>
                        </td>
                        <td class="number"><?= money($row['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <table class="totals">
                <tr>
                    <td>Discount</td>
                    <td class="number"><?= money($totalDiscount) ?></td>
                </tr>
                <tr class="grand-total">
                    <td>Total</td>
                    <td class="number"><?= money($grandTotal) ?></td>
                </tr>
            </table>
            <div class="buttons">
                <button class="submit" type="button" onclick="window.print()">Print Invoice</button>
            </div>
        </div>
    <?php endif; ?>
    <p class="note">Assignment practice project. The invoice is generated from the details entered above.</p>
</div>
<script>
function clearFormFields() {
    const form = document.querySelector('form');
    form.querySelectorAll('input').forEach(function (input) {
        if (input.type !== 'submit' && input.type !== 'button') {
            input.value = '';
        }
    });
}
</script>
</body>
</html>
