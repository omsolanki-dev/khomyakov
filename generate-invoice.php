<?php
/**
 * Generate PDF Invoice - Ultra Premium Professional Brand Layout
 */
session_start();
require_once 'vendor/autoload.php';
include 'config.php';
include 'includes/gst-helpers.php';

use Dompdf\Dompdf;
use Dompdf\Options;

if (!isset($_SESSION['user_id']) && !isset($_SESSION['is_admin'])) {
    die("Access denied. Please login.");
}

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
if (!$order_id) die("Invalid order.");

// Fetch Order
$order_query = "SELECT o.*, u.name as user_name, u.email as user_email 
                FROM orders o 
                JOIN users u ON o.user_id = u.id 
                WHERE o.id = ?";
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    $order_query .= " AND o.user_id = " . intval($_SESSION['user_id']);
}

$stmt = $conn->prepare($order_query);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) die("Order not found or access denied.");

// Fetch Order Items
$items_query = "SELECT oi.*, p.sku, p.name as product_name, p.hsn_code as prod_hsn, p.gst_rate as prod_gst
                FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = ?";
$stmt = $conn->prepare($items_query);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items_res = $stmt->get_result();

// Settings
$fetch_settings = $conn->query("SELECT setting_key, setting_value FROM site_settings");
$settings = [];
while ($row = $fetch_settings->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$store_state_code = $settings['store_state_code'] ?? '24';
$cust_state_code = $order['customer_state_code'] ?? '24';

// Calculations
$total_taxable = 0;
$total_gst = 0;
$products_total = 0;
$order_items = [];

while ($item = $items_res->fetch_assoc()) {
    if (empty($item['hsn_code'])) $item['hsn_code'] = $item['prod_hsn'] ?? '6109';
    if (empty($item['gst_rate'])) $item['gst_rate'] = $item['prod_gst'] ?? 5;
    
    $gst_data = calculateGST($item['price'], $item['gst_rate']);
    $item['taxable_value'] = $gst_data['taxable'];
    $item['gst_amount'] = $gst_data['gst'];
    
    $split = getTaxSplit($item['gst_amount'], $cust_state_code, $store_state_code);
    $item['cgst'] = $split['cgst'];
    $item['sgst'] = $split['sgst'];
    $item['igst'] = $split['igst'];
    
    $item['line_total'] = $item['price'] * $item['quantity'];
    $products_total += $item['line_total'];
    $total_taxable += $item['taxable_value'] * $item['quantity'];
    $total_gst += $item['gst_amount'] * $item['quantity'];
    $order_items[] = $item;
}

$shipping_inclusive = $order['shipping_price_inclusive'];
$ship_gst_data = calculateGST($shipping_inclusive, 18);
$shipping_taxable = $ship_gst_data['taxable'];
$shipping_gst = $ship_gst_data['gst'];
$ship_split = getTaxSplit($shipping_gst, $cust_state_code, $store_state_code);

$total_taxable += $shipping_taxable;
$total_gst += $shipping_gst;
$grand_total = $order['total_amount'];

// Dompdf Setup
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'DejaVu Sans'); 
$dompdf = new Dompdf($options);

ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 40px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #1a1a1a; line-height: 1.4; }
        
        .header { margin-bottom: 40px; }
        .brand-name { font-size: 28px; font-weight: bold; text-transform: uppercase; letter-spacing: 5px; margin-bottom: 5px; }
        .store-details { font-size: 9px; color: #555; }
        
        .info-grid { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        .info-grid td { vertical-align: top; width: 33.33%; padding: 0 10px 0 0; }
        .info-title { font-weight: bold; text-transform: uppercase; border-bottom: 1px solid #000; padding-bottom: 5px; margin-bottom: 8px; font-size: 10px; }
        
        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        .data-table th { border-bottom: 1px solid #000; padding: 10px 5px; text-align: center; font-size: 9px; font-weight: bold; text-transform: uppercase; }
        .data-table td { border-bottom: 1px solid #eee; padding: 10px 5px; text-align: center; vertical-align: middle; }
        .text-left { text-align: left !important; }
        .text-right { text-align: right !important; }
        
        .section-header { font-weight: bold; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 15px; font-size: 10px; padding-bottom: 5px; border-bottom: 1px solid #eee; }
        
        .tax-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        .tax-table th { border-bottom: 1px solid #ddd; padding: 8px 6px; font-size: 8px; text-transform: uppercase; background: #fafafa; }
        .tax-table td { border-bottom: 1px solid #eee; padding: 8px 6px; text-align: center; font-size: 9px; }
        
        .footer-container { width: 100%; margin-top: 20px; }
        .summary-box { width: 40%; float: right; }
        .summary-table { width: 100%; border-collapse: collapse; }
        .summary-table td { padding: 6px 0; border-bottom: 1px solid #f5f5f5; }
        .summary-table .label { text-align: left; color: #666; }
        .summary-table .value { text-align: right; font-weight: bold; }
        .summary-table .total-row { border-top: 2px solid #000; font-size: 13px; padding-top: 10px; }
        
        .legal-box { width: 55%; float: left; }
        .declaration { font-size: 8px; color: #666; margin-bottom: 40px; line-height: 1.6; }
        
        .sign-area { margin-top: 60px; text-align: center; border-top: 1px solid #000; width: 180px; padding-top: 10px; font-weight: bold; }
        
        .clear { clear: both; }
        .mt-10 { margin-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand-name">KHOMYAKOV</div>
        <div class="store-details">
            <?php echo htmlspecialchars($settings['store_address'] ?? 'Sample Store Address, Gujarat'); ?><br>
            <strong>GSTIN:</strong> <?php echo htmlspecialchars($settings['store_gstin'] ?? '24XXXXXXXXXX'); ?>
        </div>
    </div>

    <table class="info-grid">
        <tr>
            <td>
                <div class="info-title">Invoice Details</div>
                Invoice No: <strong><?php echo htmlspecialchars($order['invoice_number']); ?></strong><br>
                Date: <?php echo date('d/m/Y', strtotime($order['created_at'])); ?><br>
                Place of Supply: <?php echo htmlspecialchars($order['state']); ?> (<?php echo htmlspecialchars($order['customer_state_code']); ?>)
            </td>
            <td>
                <div class="info-title">Bill To</div>
                <strong><?php echo htmlspecialchars($order['user_name']); ?></strong><br>
                <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?><br>
                <?php echo htmlspecialchars($order['city']); ?>, <?php echo htmlspecialchars($order['state']); ?> - <?php echo htmlspecialchars($order['zip_code']); ?>
            </td>
            <td>
                <div class="info-title">Payment Mode</div>
                Method: <?php echo strtoupper(str_replace('_', ' ', $order['payment_method'])); ?><br>
                Status: PAID
            </td>
        </tr>
    </table>

    <div class="section-header">Order Summary (Prices Include GST)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>SKU</th>
                <th class="text-left">Description</th>
                <th>HSN</th>
                <th>Qty</th>
                <th class="text-right">Unit Price</th>
                <th>GST Rate</th>
                <th class="text-right">GST Amount</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($order_items as $item): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['sku'] ?: 'N/A'); ?></td>
                <td class="text-left"><?php echo htmlspecialchars($item['product_name']); ?></td>
                <td><?php echo htmlspecialchars($item['hsn_code']); ?></td>
                <td><?php echo $item['quantity']; ?></td>
                <td class="text-right">₹<?php echo number_format($item['price'], 2); ?></td>
                <td><?php echo $item['gst_rate']; ?>%</td>
                <td class="text-right">₹<?php echo number_format($item['gst_amount'] * $item['quantity'], 2); ?></td>
                <td class="text-right">₹<?php echo number_format($item['line_total'], 2); ?></td>
            </tr>
            <?php endforeach; ?>
            <tr>
                <td>N/A</td>
                <td class="text-left">SHIPPING & LOGISTICS</td>
                <td>9965</td>
                <td>1</td>
                <td class="text-right">₹<?php echo number_format($shipping_inclusive, 2); ?></td>
                <td>18%</td>
                <td class="text-right">₹<?php echo number_format($shipping_gst, 2); ?></td>
                <td class="text-right">₹<?php echo number_format($shipping_inclusive, 2); ?></td>
            </tr>
        </tbody>
    </table>

    <div class="section-header">Tax Breakdown</div>
    <table class="tax-table">
        <thead>
            <tr>
                <th class="text-left">Item Description</th>
                <th>HSN</th>
                <th>Taxable Value</th>
                <?php if ($cust_state_code === $store_state_code): ?>
                    <th>CGST</th>
                    <th>SGST</th>
                <?php else: ?>
                    <th>IGST</th>
                <?php endif; ?>
                <th class="text-right">Total GST</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($order_items as $item): ?>
            <tr>
                <td class="text-left"><?php echo htmlspecialchars($item['product_name']); ?> (<?php echo $item['gst_rate']; ?>%)</td>
                <td><?php echo $item['hsn_code']; ?></td>
                <td>₹<?php echo number_format($item['taxable_value'] * $item['quantity'], 2); ?></td>
                <?php if ($cust_state_code === $store_state_code): ?>
                    <td>₹<?php echo number_format($item['cgst'] * $item['quantity'], 2); ?> (<?php echo $item['gst_rate']/2; ?>%)</td>
                    <td>₹<?php echo number_format($item['sgst'] * $item['quantity'], 2); ?> (<?php echo $item['gst_rate']/2; ?>%)</td>
                <?php else: ?>
                    <td>₹<?php echo number_format($item['igst'] * $item['quantity'], 2); ?> (<?php echo $item['gst_rate']; ?>%)</td>
                <?php endif; ?>
                <td class="text-right">₹<?php echo number_format($item['gst_amount'] * $item['quantity'], 2); ?></td>
            </tr>
            <?php endforeach; ?>
            <tr>
                <td class="text-left">SHIPPING & LOGISTICS (18%)</td>
                <td>9965</td>
                <td>₹<?php echo number_format($shipping_taxable, 2); ?></td>
                <?php if ($cust_state_code === $store_state_code): ?>
                    <td>₹<?php echo number_format($ship_split['cgst'], 2); ?> (9%)</td>
                    <td>₹<?php echo number_format($ship_split['sgst'], 2); ?> (9%)</td>
                <?php else: ?>
                    <td>₹<?php echo number_format($ship_split['igst'], 2); ?> (18%)</td>
                <?php endif; ?>
                <td class="text-right">₹<?php echo number_format($shipping_gst, 2); ?></td>
            </tr>
        </tbody>
    </table>

    <div class="footer-container">
        <div class="legal-box">
            <div class="info-title">Amount in Words</div>
            <div style="font-weight: bold; margin-bottom: 25px;"><?php echo numberToWords($grand_total); ?></div>
            
            <div class="info-title">Declaration</div>
            <div class="declaration">
                We declare that this invoice shows the actual price of the goods described and that all particulars are true and correct. This is a computer generated invoice and does not require a physical signature.
            </div>
            
            <div class="sign-area">Authorized Signatory</div>
        </div>
        
        <div class="summary-box">
            <table class="summary-table">
                <tr>
                    <td class="label">Products Total</td>
                    <td class="value">₹<?php echo number_format($products_total, 2); ?></td>
                </tr>
                <tr>
                    <td class="label">Shipping (Incl. GST)</td>
                    <td class="value">₹<?php echo number_format($shipping_inclusive, 2); ?></td>
                </tr>
                <tr>
                    <td class="label">Total Taxable Value</td>
                    <td class="value">₹<?php echo number_format($total_taxable, 2); ?></td>
                </tr>
                <tr>
                    <td class="label">Total GST Amount</td>
                    <td class="value">₹<?php echo number_format($total_gst, 2); ?></td>
                </tr>
                <tr class="total-row">
                    <td class="label" style="color: #000; font-weight: bold;">GRAND TOTAL</td>
                    <td class="value" style="color: #000; font-size: 15px; font-weight: bold;">₹<?php echo number_format($grand_total, 2); ?></td>
                </tr>
            </table>
        </div>
        <div class="clear"></div>
    </div>
</body>
</html>
<?php
$html = ob_get_clean();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream($order['invoice_number'] . ".pdf", array("Attachment" => 0));
?>
