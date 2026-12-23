<?php
namespace App\Services;

use App\Core\Database;
use App\Libraries\SimplePdf;

class ReceiptService
{
    public static function generate(int $appointmentId, string $actorType = 'patient', ?int $actorId = null): ?string
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare("
            SELECT a.*, p.full_name AS patient_name, p.age AS patient_age, p.mobile AS patient_mobile,
                   p.email AS patient_email, p.address AS patient_address
            FROM appointments a
            JOIN patients p ON p.id = a.patient_id
            WHERE a.id = ? LIMIT 1
        ");
        $stmt->execute([$appointmentId]);
        $appt = $stmt->fetch();
        if (!$appt) {
            return null;
        }

        $svcStmt = $pdo->prepare("SELECT * FROM appointment_services WHERE appointment_id = ? ORDER BY id ASC");
        $svcStmt->execute([$appointmentId]);
        $services = $svcStmt->fetchAll();

        $verStmt = $pdo->prepare("SELECT COALESCE(MAX(version_number), 0) + 1 FROM receipt_versions WHERE appointment_id = ?");
        $verStmt->execute([$appointmentId]);
        $version = (int) $verStmt->fetchColumn();

        $pdf = new SimplePdf();
        $pdf->addPage();

        // Top Blue Accent Bar
        $pdf->setFillColor(23, 105, 170);
        $pdf->rect(0, 0, 595.28, 12, 'F');

        // Header
        $centre = get_setting('business_name', 'Prakash Digital X-Ray & Ultrasound');
        $address = get_setting('address', 'Beside Kotak Mahindra Bank, Opposite Sushil Plaza, B Sector, Phulwari Sharif, Patna, Bihar 801505.');
        $phone = get_setting('phone_primary', '9835455204');

        $pdf->setTextColor(16, 59, 101);
        $pdf->setFont('bold', 16);
        $pdf->text(40, 42, strtoupper($centre));

        $pdf->setTextColor(90, 110, 130);
        $pdf->setFont('regular', 9);
        $y = $pdf->multiLineText(40, 58, $address, 340, 12);
        $pdf->text(40, $y + 2, 'Phone: ' . $phone . ' | Hours: ' . get_setting('opening_hours', '9:00 AM - 9:00 PM'));

        // Right-side Receipt Badge
        $pdf->setFillColor(234, 245, 255);
        $pdf->setDrawColor(23, 105, 170);
        $pdf->setLineWidth(1);
        $pdf->rect(395, 30, 160, 56, 'FD');
        $pdf->setTextColor(23, 105, 170);
        $pdf->setFont('bold', 11);
        $pdf->text(405, 48, 'APPOINTMENT RECEIPT');
        $pdf->setTextColor(24, 50, 75);
        $pdf->setFont('bold', 10);
        $pdf->text(405, 65, $appt['appointment_number']);
        $pdf->setFont('regular', 8.5);
        $pdf->text(405, 78, 'Receipt v' . $version . ' | PIN: ' . $appt['report_access_pin']);

        // Divider
        $pdf->setDrawColor(23, 105, 170);
        $pdf->setLineWidth(1.5);
        $pdf->line(40, 102, 555, 102);

        // Two-Column Patient Info
        $pdf->setFillColor(247, 250, 253);
        $pdf->setDrawColor(215, 228, 242);
        $pdf->setLineWidth(0.75);
        $pdf->rect(40, 115, 515, 92, 'FD');

        $pdf->setTextColor(16, 59, 101);
        $pdf->setFont('bold', 10);
        $pdf->text(52, 133, 'PATIENT DETAILS');
        $pdf->text(310, 133, 'APPOINTMENT & CONTACT');

        $pdf->setTextColor(24, 50, 75);
        $pdf->setFont('regular', 9.5);
        $pdf->text(52, 151, 'Name: ' . $appt['patient_name']);
        $pdf->text(52, 166, 'Age: ' . $appt['patient_age'] . ' yrs');
        $pdf->text(52, 181, 'Date: ' . date('d M Y', strtotime($appt['appointment_date'])));
        $pdf->text(52, 196, 'Time: ' . $appt['time_slot_label']);

        $pdf->text(310, 151, 'Mobile: ' . $appt['patient_mobile']);
        $pdf->text(310, 166, 'Email: ' . ($appt['patient_email'] ?: 'N/A'));
        $pdf->text(310, 181, 'Ref. Doctor: ' . ($appt['referring_doctor'] ?: 'Self / Direct'));
        $pdf->text(310, 196, 'Source: ' . ucfirst($appt['booking_source']) . ($appt['is_instant_booking'] ? ' (Instant)' : ''));

        // Services Table Header
        $tableY = 228;
        $pdf->setFillColor(23, 105, 170);
        $pdf->rect(40, $tableY, 515, 24, 'F');
        $pdf->setTextColor(255, 255, 255);
        $pdf->setFont('bold', 9.5);
        $pdf->text(52, $tableY + 15, 'S.No.');
        $pdf->text(105, $tableY + 15, 'Diagnostic Service');
        $pdf->text(445, $tableY + 15, 'Price (INR)', 'R', 98);

        $rowY = $tableY + 24;
        $pdf->setFont('regular', 9.5);
        $sno = 1;
        foreach ($services as $svc) {
            $pdf->setFillColor($sno % 2 === 0 ? 247 : 255, $sno % 2 === 0 ? 250 : 255, $sno % 2 === 0 ? 253 : 255);
            $pdf->setDrawColor(225, 234, 244);
            $pdf->rect(40, $rowY, 515, 22, 'FD');
            $pdf->setTextColor(24, 50, 75);
            $pdf->text(52, $rowY + 14, (string) $sno);
            $pdf->text(105, $rowY + 14, substr($svc['service_name'], 0, 58));
            $pdf->text(445, $rowY + 14, 'Rs. ' . number_format((float) $svc['unit_price'], 2), 'R', 98);
            $rowY += 22;
            $sno++;
        }

        // Totals Summary Box
        $sumY = $rowY + 16;
        $pdf->setFillColor(247, 250, 253);
        $pdf->setDrawColor(215, 228, 242);
        $pdf->rect(315, $sumY, 240, 126, 'FD');

        $lines = [
            ['Subtotal:', 'Rs. ' . number_format((float) $appt['subtotal'], 2), false],
            ['Coupon (' . ($appt['coupon_code'] ?: 'None') . '):', '- Rs. ' . number_format((float) $appt['discount_amount'], 2), false],
            ['Final Total:', 'Rs. ' . number_format((float) $appt['total_amount'], 2), true],
            ['Verified Paid:', 'Rs. ' . number_format((float) $appt['paid_amount'], 2), true],
            ['Remaining Balance:', 'Rs. ' . number_format((float) $appt['remaining_amount'], 2), true],
        ];
        $ly = $sumY + 20;
        foreach ($lines as [$label, $val, $bold]) {
            $pdf->setFont($bold ? 'bold' : 'regular', 9.5);
            $pdf->setTextColor(24, 50, 75);
            $pdf->text(327, $ly, $label);
            $pdf->text(445, $ly, $val, 'R', 98);
            $ly += 22;
        }

        // Status Box on Left
        $pdf->setFillColor(234, 245, 255);
        $pdf->setDrawColor(190, 218, 245);
        $pdf->rect(40, $sumY, 255, 126, 'FD');
        $pdf->setTextColor(16, 59, 101);
        $pdf->setFont('bold', 10);
        $pdf->text(52, $sumY + 20, 'BOOKING & PAYMENT STATUS');
        $pdf->setFont('regular', 9.5);
        $pdf->setTextColor(24, 50, 75);
        $pdf->text(52, $sumY + 40, 'Payment Status: ' . strtoupper(str_replace('_', ' ', $appt['payment_status'])));
        $pdf->text(52, $sumY + 58, 'Booking Status: ' . strtoupper(str_replace('_', ' ', $appt['appointment_status'])));
        $pdf->setFont('regular', 8.5);
        $pdf->multiLineText(52, $sumY + 80, 'Note: Only centre-verified payments are reflected in Verified Paid. Remaining balance is payable at report collection.', 230, 12);

        // Footer
        $pdf->setDrawColor(23, 105, 170);
        $pdf->line(40, 775, 555, 775);
        $pdf->setTextColor(107, 124, 143);
        $pdf->setFont('regular', 8.5);
        $pdf->text(40, 792, 'Generated on: ' . date('d M Y, h:i A') . ' | ' . $centre);
        $pdf->text(40, 806, 'Check report status online using Appointment No. (' . $appt['appointment_number'] . ') and PIN (' . $appt['report_access_pin'] . ').');

        $dir = STORAGE_PATH . '/receipts';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $filename = $appt['appointment_number'] . '-v' . $version . '.pdf';
        $fullPath = $dir . '/' . $filename;
        file_put_contents($fullPath, $pdf->output());

        $snap = json_encode([
            'total' => $appt['total_amount'],
            'paid' => $appt['paid_amount'],
            'remaining' => $appt['remaining_amount'],
            'payment_status' => $appt['payment_status'],
        ]);
        $ins = $pdo->prepare("INSERT INTO receipt_versions (appointment_id, version_number, file_path, snapshot_json, generated_by_type, generated_by_id) VALUES (?, ?, ?, ?, ?, ?)");
        $ins->execute([$appointmentId, $version, $filename, $snap, $actorType, $actorId]);

        return $fullPath;
    }

    public static function getLatestPath(int $appointmentId): ?string
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare("SELECT file_path FROM receipt_versions WHERE appointment_id = ? ORDER BY version_number DESC LIMIT 1");
        $stmt->execute([$appointmentId]);
        $file = $stmt->fetchColumn();
        if ($file && is_file(STORAGE_PATH . '/receipts/' . $file)) {
            return STORAGE_PATH . '/receipts/' . $file;
        }
        return self::generate($appointmentId);
    }
}
