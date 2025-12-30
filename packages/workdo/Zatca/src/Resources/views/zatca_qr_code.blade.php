@php
    $displayQRCodeAsBase64 = \Workdo\Zatca\Entities\Zatca::QRCODE($invoice_id);
@endphp
<img src={{ $displayQRCodeAsBase64 }} alt="QR Code" style="width: 130px;height: 130px;margin-right: -15px;margin-top: -15px;" />