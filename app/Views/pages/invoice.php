<?php
$invoiceMid = is_array($transaksi['data_mid'] ?? null) ? $transaksi['data_mid'] : [];
$isEnglish = service('request')->getLocale() === 'en';
$invoiceMonths = $isEnglish ? ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'] : $bulan;
$invoiceItems = is_array($transaksi['items'] ?? null) ? $transaksi['items'] : [];
$invoiceCourier = is_array($transaksi['kurir'] ?? null) ? $transaksi['kurir'] : [];
$transactionTimestamp = strtotime((string)($invoiceMid['transaction_time'] ?? '')) ?: 0;
$courierName = trim((string)($invoiceCourier['nama'] ?? ''));
$courierService = trim((string)($invoiceCourier['deskripsi'] ?? ''));
$courierPending = $courierName === '' || strcasecmp($courierName, 'Menunggu pengiriman') === 0;
$courierDisplay = $courierPending ? ($isEnglish ? 'Awaiting shipment' : 'Menunggu pengiriman') : $courierName;
if (!$courierPending && $courierService !== '') {
    $namePrefix = preg_quote($courierName, '/');
    $serviceAlreadyIncludesName = preg_match('/^' . $namePrefix . '(?:\b|$)/iu', $courierService) === 1;
    $courierDisplay = $serviceAlreadyIncludesName ? $courierService : strtoupper($courierName) . ' ' . $courierService;
}
$grossAmount = isset($invoiceMid['gross_amount']) ? (int)$invoiceMid['gross_amount'] : null;
$invoiceStatus = (string)($transaksi['status'] ?? '');
$paymentType = strtolower((string)($invoiceMid['payment_type'] ?? ''));
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8" />
    <meta content="width=device-width, initial-scale=1" name="viewport" />
    <title><?= esc($isEnglish ? 'Invoice' : $title); ?> | Ilena Furniture</title>
    <link href="/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="/css/style_pdf.css" />
</head>

<body>
    <a class="invoice-download no-print" href="<?= esc(ilena_store_path('/invoice/' . rawurlencode((string)($transaksi['id_midtrans'] ?? '')) . '/pdf')); ?>"><?= $isEnglish ? 'Download PDF' : 'Unduh PDF'; ?></a>
    <main class="print ilena-invoice">
        <?php if ($transaksi['status'] == 'Proses' || $transaksi['status'] == 'Dikirim' || $transaksi['status'] == 'Selesai') { ?>
        <div class="print-lunas">
            <p><?= $isEnglish ? 'P A I D' : 'L U N A S'; ?></p>
        </div>
        <?php } else if ($transaksi['status'] == 'Menunggu Pembayaran') {
        } else { ?>
        <div class="print-lunas">
            <p><?= $isEnglish ? 'F A I L E D' : 'G A G A L'; ?></p>
        </div>
        <?php } ?>
        <div class="d-flex justify-content-between mb-2 invoice-head">
            <img src="<?= esc(base_url('img/LogoIlena.png')); ?>" class="logo" alt="Ilena Furniture" />
            <div class="d-flex flex-column align-items-end">
                <p class="mb-0">INVOICE</p>
                <p class="mb-0"><?= $transactionTimestamp ? date('dmY', $transactionTimestamp) : '—' ?>/CBM/<?= esc($transaksi['invoice_number'] ?? '—'); ?></p>
            </div>
        </div>
        <div class="d-flex justify-content-between mb-2 invoice-parties">
            <div class="w-100">
                <p class="fw-bold mb-0"><?= $isEnglish ? 'ISSUED BY' : 'DITERBITKAN ATAS NAMA'; ?></p>
                <p class="mb-0"><?= $isEnglish ? 'Seller' : 'Penjual'; ?> : <b>Ilena Furniture</b></p>
                <p class="mb-0"><?= $isEnglish ? 'Order number' : 'No. pesanan'; ?>: <?= esc($transaksi['id_midtrans'] ?? '—'); ?></p>
            </div>
            <div class="w-100">
                <p class="fw-bold mb-0"><?= $isEnglish ? 'BILL TO' : 'PENERIMA'; ?></p>
                <div class="w-100">
                    <div class="w-100 d-flex">
                        <div style="flex: 2.7">
                            <p class="mb-0"><?= $isEnglish ? 'Buyer' : 'Pembeli'; ?></p>
                        </div>
                        <div style="flex: 0.4">
                            <p class="text-center mb-0">:</p>
                        </div>
                        <div style="flex: 5">
                            <p class="mb-0"><?= esc($transaksi['nama'] ?? '—'); ?></p>
                        </div>
                    </div>
                    <?php if (!empty($transaksi['email'])): ?><div class="w-100 d-flex"><div style="flex:2.7"><p class="mb-0">Email</p></div><div style="flex:.4"><p class="text-center mb-0">:</p></div><div style="flex:5"><p class="mb-0"><?= esc($transaksi['email']); ?></p></div></div><?php endif; ?>
                    <?php if (!empty($transaksi['nohp'])): ?><div class="w-100 d-flex"><div style="flex:2.7"><p class="mb-0"><?= $isEnglish ? 'Phone' : 'Telepon'; ?></p></div><div style="flex:.4"><p class="text-center mb-0">:</p></div><div style="flex:5"><p class="mb-0"><?= esc($transaksi['nohp']); ?></p></div></div><?php endif; ?>
                    <div class="w-100 d-flex">
                        <div style="flex: 2.7">
                            <p class="mb-0"><?= $isEnglish ? 'Purchase date' : 'Tanggal Pembelian'; ?></p>
                        </div>
                        <div style="flex: 0.4">
                            <p class="text-center mb-0">:</p>
                        </div>
                        <div style="flex: 5">
                            <p class="mb-0"><?= $transactionTimestamp ? date('d', $transactionTimestamp) . ' ' . esc($invoiceMonths[(int)date('m', $transactionTimestamp) - 1]) . ' ' . date('Y', $transactionTimestamp) : ($isEnglish ? 'Date unavailable' : 'Tanggal tidak tersedia') ?></p>
                        </div>
                    </div>
                    <div class="w-100 d-flex">
                        <div style="flex: 2.7">
                            <p class="mb-0"><?= $isEnglish ? 'Shipping address' : 'Alamat Pengiriman'; ?></p>
                        </div>
                        <div style="flex: 0.4">
                            <p class="text-center mb-0">:</p>
                        </div>
                        <div style="flex: 5">
                            <p class="mb-0">
                                <?= nl2br(esc($transaksi['alamat'] ?? '')); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Container List Barang -->
        <div class="w-100 border-bottom pb-2 invoice-items">
            <div class="w-100 d-flex border-bottom border-top border-dark py-2 invoice-items__head">
                <div style="flex: 2.9">
                    <p class="mb-0 fw-bold"><?= $isEnglish ? 'PRODUCT DETAILS' : 'INFO PRODUK'; ?></p>
                </div>
                <div style="flex: 1">
                    <p class="text-center mb-0 fw-bold"><?= $isEnglish ? 'QUANTITY' : 'KUANTITAS'; ?></p>
                </div>
                <div style="flex: 1">
                    <p class="text-center mb-0 fw-bold"><?= $isEnglish ? 'UNIT PRICE' : 'HARGA SATUAN'; ?></p>
                </div>
                <div style="flex: 1">
                    <p class="text-center mb-0 fw-bold"><?= $isEnglish ? 'AMOUNT' : 'JUMLAH'; ?></p>
                </div>
            </div>
            <?php
            $totalHarga = 0;
            $diskonProduk = 0;
            $biayaOngkir = 0;
            $biayaAdmin = 0;
            $diskonVoucher = 0;
            $diskonVoucherOngkir = 0;
            $diskonFlash = 0;
            $voucherCodes = [];
            $voucherShippingCodes = [];
            $hasBiayaOngkir = false;
            foreach ($invoiceItems as $item) {
                $itemName = strtolower((string)($item['name'] ?? $item['id'] ?? ''));
                if ($itemName == 'biaya ongkir') {
                    $biayaOngkir += (int)$item['price'];
                    $hasBiayaOngkir = true;
                    continue;
                }
                if ($itemName == 'biaya admin') {
                    $biayaAdmin += (int)$item['price'];
                    continue;
                }
                if ($itemName == 'voucher' || $itemName == 'voucher ongkir') {
                    if ($itemName === 'voucher ongkir') $diskonVoucherOngkir += abs((int)$item['price']);
                    else $diskonVoucher += abs((int)$item['price']);
                    $voucherCode = trim((string)($item['id'] ?? ''));
                    if ($voucherCode !== '' && strcasecmp($voucherCode, 'voucher') !== 0) {
                        if ($itemName === 'voucher ongkir') $voucherShippingCodes[] = $voucherCode;
                        else $voucherCodes[] = $voucherCode;
                    }
                    continue;
                }
                if ($itemName == 'flash sale') {
                    $diskonFlash += abs((int)$item['price']);
                    continue;
                }
                $quantity = max(0, (int)($item['quantity'] ?? 0));
                $unitPrice = max(0, (int)($item['price'] ?? 0));
                $originalPrice = max($unitPrice, (int)($item['original_price'] ?? $unitPrice));
                $totalHarga += $originalPrice * $quantity;
                $diskonProduk += ($originalPrice - $unitPrice) * $quantity;
            ?>
            <?php
            $dimensions = is_array($item['dimensions'] ?? null) ? $item['dimensions'] : [];
            $dimensionParts = [];
            foreach (['panjang' => 'P', 'lebar' => 'L', 'tinggi' => 'T'] as $dimensionKey => $dimensionLabel) {
                $dimensionValue = trim((string)($dimensions[$dimensionKey] ?? ''));
                if ($dimensionValue !== '' && $dimensionValue !== '-') $dimensionParts[] = $dimensionLabel . ' ' . $dimensionValue . ' mm';
            }
            $collectionLabel = trim((string)($item['collection'] ?? ''));
            $collectionLabel = $collectionLabel !== '' ? mb_convert_case($collectionLabel, MB_CASE_TITLE, 'UTF-8') : '';
            $variantLabel = trim((string)($item['variant'] ?? ''));
            $variantLabel = $variantLabel !== '' ? mb_convert_case($variantLabel, MB_CASE_TITLE, 'UTF-8') : '';
            $weightLabel = trim((string)($item['weight_kg'] ?? ''));
            ?>
            <div class="w-100 d-flex invoice-items__row">
                <div style="flex: 3">
                    <p class="product-title"><?= esc($item['product_name'] ?? $item['name'] ?? $item['id'] ?? 'Produk'); ?></p>
                    <p class="product-meta"><?= $isEnglish ? 'Code' : 'Kode'; ?>: <?= esc($item['id'] ?? '—'); ?><?= $collectionLabel !== '' ? ' · ' . ($isEnglish ? 'Collection: ' : 'Koleksi: ') . esc($collectionLabel) : '' ?></p>
                    <?php if ($variantLabel !== ''): ?><p class="product-meta"><?= $isEnglish ? 'Variant' : 'Varian'; ?>: <?= esc($variantLabel); ?></p><?php endif; ?>
                    <?php if ($dimensionParts || ($weightLabel !== '' && $weightLabel !== '-')): ?><p class="product-meta"><?= $isEnglish ? 'Dimensions' : 'Dimensi'; ?>: <?= $dimensionParts ? esc(implode(' × ', $dimensionParts)) : '—' ?><?= $weightLabel !== '' && $weightLabel !== '-' ? ' · ' . ($isEnglish ? 'Weight: ' : 'Berat: ') . esc($weightLabel) . ' kg' : '' ?></p><?php endif; ?>
                </div>
                <div style="flex: 1">
                    <p class="text-center mb-0"><?= number_format($quantity); ?></p>
                </div>
                <div style="flex: 1">
                    <p class="text-center mb-0">
                        <?php if ($originalPrice > $unitPrice): ?><del class="price-before">Rp <?= number_format($originalPrice, 0, ',', '.'); ?></del><br><?php endif; ?>
                        Rp <?= number_format($unitPrice, 0, ',', '.'); ?>
                    </p>
                </div>
                <div style="flex: 1">
                    <p class="text-end mb-0">Rp <?= number_format($unitPrice * $quantity, 0, ',', '.'); ?>
                    </p>
                </div>
            </div>
            <?php } ?>
            <?php if (!$invoiceItems): ?><div class="invoice-items__row"><p class="mb-0"><?= $isEnglish ? 'Product details are unavailable.' : 'Rincian produk tidak tersedia.'; ?></p></div><?php endif; ?>
        </div>

        <!-- Container perhitungan -->
        <div class="w-100 d-flex mt-auto border-bottom invoice-totals">
            <div class="flex-grow-1 w-100"></div>
            <div class="flex-grow-1 w-100">
                <div class="w-100 py-2">
                    <div class="w-100 d-flex">
                        <div style="flex: 2">
                            <p class="mb-0 fw-bold"><?= $isEnglish ? 'PRODUCT SUBTOTAL' : 'SUBTOTAL PRODUK'; ?></p>
                        </div>
                        <div style="flex: 1">
                            <p class="text-end mb-0 fw-bold">
                                Rp <?= number_format($totalHarga, 0, ',', '.'); ?>
                            </p>
                        </div>
                    </div>
                    <?php if ($diskonProduk > 0) { ?>
                    <div class="w-100 d-flex">
                        <div style="flex: 2"><p class="mb-0"><?= $isEnglish ? 'Product discount' : 'Diskon Produk'; ?></p></div>
                        <div style="flex: 1"><p class="text-end mb-0 invoice-discount"><span class="invoice-discount-sign">-</span> Rp <?= number_format($diskonProduk, 0, ',', '.'); ?></p></div>
                    </div>
                    <?php } ?>
                    <?php if ($diskonVoucher > 0) { ?>
                    <div class="w-100 d-flex">
                        <div style="flex: 2">
                            <p class="mb-0"><?= $isEnglish ? 'Voucher discount' : 'Diskon Voucher'; ?><?= $voucherCodes ? ' (' . esc(implode(', ', array_unique($voucherCodes))) . ')' : '' ?></p>
                        </div>
                        <div style="flex: 1">
                            <p class="text-end mb-0 invoice-discount"><span class="invoice-discount-sign">-</span> Rp <?= number_format($diskonVoucher, 0, ",", "."); ?></p>
                        </div>
                    </div>
                    <?php } ?>
                    <?php if ($diskonFlash > 0) { ?>
                    <div class="w-100 d-flex">
                        <div style="flex: 2">
                            <p class="mb-0">Flash Sale</p>
                        </div>
                        <div style="flex: 1">
                            <p class="text-end mb-0 invoice-discount"><span class="invoice-discount-sign">-</span> Rp <?= number_format($diskonFlash, 0, ",", "."); ?></p>
                        </div>
                    </div>
                    <?php } ?>
                    <?php if ($diskonVoucherOngkir > 0) { ?>
                    <div class="w-100 d-flex"><div style="flex: 2"><p class="mb-0"><?= $isEnglish ? 'Shipping voucher discount' : 'Potongan voucher ongkir'; ?><?= $voucherShippingCodes ? ' (' . esc(implode(', ', array_unique($voucherShippingCodes))) . ')' : '' ?></p></div><div style="flex: 1"><p class="text-end mb-0 invoice-discount"><span class="invoice-discount-sign">-</span> Rp <?= number_format($diskonVoucherOngkir, 0, ',', '.'); ?></p></div></div>
                    <?php } ?>
                    <?php if ($hasBiayaOngkir) { ?>
                    <div class="w-100 d-flex">
                        <div style="flex: 2">
                            <p class="mb-0"><?= $isEnglish ? 'Shipping' : 'Biaya Pengiriman'; ?></p>
                        </div>
                        <div style="flex: 1">
                            <p class="text-end mb-0"><?= $biayaOngkir > 0 ? 'Rp ' . number_format($biayaOngkir, 0, ',', '.') : ($isEnglish ? 'Free' : 'Gratis') ?></p>
                        </div>
                    </div>
                    <?php } ?>
                    <?php if ($biayaAdmin > 0) { ?>
                    <div class="w-100 d-flex">
                        <div style="flex: 2">
                            <p class="mb-0"><?= $isEnglish ? 'Service fee' : 'Biaya layanan'; ?></p>
                        </div>
                        <div style="flex: 1">
                            <p class="text-end mb-0">Rp <?= number_format($biayaAdmin, 0, ',', '.'); ?></p>
                        </div>
                    </div>
                    <?php } ?>
                    <div class="w-100 d-flex">
                        <div style="flex: 2">
                            <p class="mb-0 fw-bold"><?= $isEnglish ? 'ORDER TOTAL' : 'TOTAL PESANAN'; ?></p>
                        </div>
                        <div style="flex: 1">
                            <p class="text-end mb-0 fw-bold">
                                Rp <?= number_format($grossAmount ?? ($totalHarga - $diskonProduk - $diskonVoucher - $diskonVoucherOngkir - $diskonFlash + $biayaOngkir + $biayaAdmin), 0, ',', '.'); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Container footer -->
        <div class="w-100 d-flex py-2 invoice-fulfillment">
            <div class="w-100">
                <p class="mb-0 text-black-50"><?= $isEnglish ? 'Expedition' : 'Ekspedisi'; ?></p>
                <p class="mb-0 fw-bold"><?= esc($courierDisplay); ?></p>
                <?php $trackingNumber = trim((string)($transaksi['resi'] ?? '')); ?>
                <?php if (!$courierPending && $trackingNumber !== '' && strcasecmp($trackingNumber, 'Menunggu pengiriman') !== 0): ?><p class="mb-0"><?= $isEnglish ? 'Tracking number' : 'No. resi'; ?>: <strong><?= esc($trackingNumber); ?></strong></p><?php endif; ?>
                <?php $shipmentLetterNumber = trim((string)($invoiceCourier['nomor_surat_jalan'] ?? '')); ?>
                <?php if ($shipmentLetterNumber !== ''): ?><p class="mb-0"><?= $isEnglish ? 'Delivery note number' : 'No. surat jalan'; ?>: <strong><?= esc($shipmentLetterNumber); ?></strong></p><?php endif; ?>
            </div>
            <div class="w-100">
                <p class="mb-0 text-black-50"><?= $isEnglish ? 'Payment method' : 'Metode Pembayaran'; ?></p>
                <p class="mb-0">
                    <?php
                    switch ($paymentType) {
                        case 'credit_card':
                            echo esc('Credit Card');
                            $cardDetails = trim(strtoupper((string)($invoiceMid['bank'] ?? '')) . ' ' . ucfirst((string)($invoiceMid['card_type'] ?? '')));
                            if ($cardDetails !== '') echo '<br>' . esc($cardDetails);
                            break;
                        case 'echannel':
                            switch ((string)($invoiceMid['biller_code'] ?? '')) {
                                case '70012':
                                    echo "Mandiri Bill";
                                    break;
                                default:
                                    echo "EChannel";
                                    break;
                            }
                            break;
                        case 'bank_transfer':
                            if (isset($invoiceMid['va_numbers'][0]['bank']))
                                echo esc(strtoupper((string)$invoiceMid['va_numbers'][0]['bank']) . ' VA');
                            else if (isset($invoiceMid['permata_va_number']))
                                echo "Bank Permata VA";
                            else if (isset($invoiceMid['bca_va_number']))
                                echo "BCA VA";
                            else
                                echo 'Bank transfer';
                            break;
                        case 'permata':
                            echo 'Bank Permata VA';
                            break;
                        case 'gopay':
                            echo 'GoPay';
                            break;
                        case 'qris':
                            echo 'QRIS';
                            break;
                        case 'shopeepay':
                            echo 'ShopeePay';
                            break;
                        case 'admin':
                            echo $isEnglish ? 'Manual payment' : 'Pembayaran manual';
                            break;
                        case 'market':
                        case 'toko':
                            echo $isEnglish ? 'Marketplace payment' : 'Pembayaran marketplace';
                            break;
                        default:
                            echo esc($invoiceMid['payment_type'] ?? ($isEnglish ? 'Method unavailable' : 'Metode tidak tersedia'));
                            break;
                    }
                    ?></p>
            </div>
        </div>
        <div class="w-100 d-flex py-2 justify-content-between align-items-end invoice-note">
            <div style="width: 50%">
                <p class="mb-0">
                    <?= $isEnglish ? 'This invoice is valid and system-generated.' : 'Invoice ini sah dan diproses oleh sistem'; ?><br />
                    <?= $isEnglish ? 'Please contact' : 'Silakan hubungi'; ?>
                    <a style="color: var(--merahLogo)"
                        class="link-offset-2 link-underline-opacity-0 link-underline-opacity-100-hover">Ilena Furniture <?= $isEnglish ? 'Support' : 'CS'; ?></a>
                    <?= $isEnglish ? 'if you need assistance.' : 'apabila kamu membutuhkan bantuan.'; ?>
                </p>
            </div>
            <div>
                <p class="mb-0 text-black-50">
                    <?= $isEnglish ? 'Last updated:' : 'Terakhir diupdate:'; ?> <?php
                                        echo $transactionTimestamp ? date("d", $transactionTimestamp) . " " . esc($invoiceMonths[(int)date("m", $transactionTimestamp) - 1]) . " " . date("Y", $transactionTimestamp) . " " . date("H:i:s", $transactionTimestamp) : ($isEnglish ? 'Time unavailable' : 'Waktu tidak tersedia')
                                        ?> WIB
                </p>
            </div>
        </div>
    </main>
</body>
<?php if (in_array($invoiceStatus, ['Proses', 'Dikirim', 'Selesai', 'Menunggu Pembayaran'], true)) { ?>
<script>
window.print();
</script>
<?php } ?>

</html>
