<?php

namespace App\Http\Controllers;

use App\Models\Address;
use Dompdf\Dompdf;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\Response;

class CertificateController extends Controller
{
    public function download(string $digitalAddress): Response
    {
        $address = Address::whereRaw('LOWER(digital_address) = ?', [strtolower($digitalAddress)])->firstOrFail();
        abort_unless($address->status === 'active' && $address->verification_status === 'verified' && $address->verified, 403);

        $publicUrl = url('/a/'.$address->digital_address);
        $qr = (new SvgWriter())->write(new QrCode(data: $publicUrl, size: 180, margin: 8));
        $qrDataUri = $qr->getDataUri();

        $dompdf = new Dompdf(['isRemoteEnabled' => false]);
        $dompdf->loadHtml(view('addresses.certificate', compact('address', 'publicUrl', 'qrDataUri'))->render());
        $dompdf->setPaper('A4');
        $dompdf->render();
        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$address->digital_address.'-certificate.pdf"',
        ]);
    }
}
