<?php
namespace App\Services;

use App\Core\Database;
use App\Libraries\EmailTemplates;
use App\Libraries\SmtpMailer;

class PaymentService
{
    public static function getSettings(): array
    {
        $pdo = Database::pdo();
        $row = $pdo->query("SELECT * FROM payment_settings WHERE id = 1 LIMIT 1")->fetch();
        return $row ?: [];
    }

    public static function calculateAdvance(float $totalAmount, array $settings): float
    {
        if ($totalAmount <= 0) {
            return 0.0;
        }
        $adv = ($settings['advance_type'] ?? 'percentage') === 'fixed'
            ? (float) ($settings['advance_fixed_amount'] ?? 200)
            : round($totalAmount * ((float) ($settings['advance_percentage'] ?? 30) / 100), 2);
        $min = (float) ($settings['min_advance_amount'] ?? 100);
        $adv = max($adv, $min);
        return min($totalAmount, $adv);
    }

    public static function submitUtrProof(int $appointmentId, string $paymentOption, float $claimedAmount, string $utr, ?string $screenshotFile): array
    {
        if (trim($utr) === '' && empty($screenshotFile)) {
            return ['ok' => false, 'error' => 'Please provide either a UTR/Transaction Reference number or a payment screenshot.'];
        }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare("SELECT * FROM appointments WHERE id = ? LIMIT 1");
        $stmt->execute([$appointmentId]);
        $appt = $stmt->fetch();
        if (!$appt) {
            return ['ok' => false, 'error' => 'Appointment not found.'];
        }

        $ins = $pdo->prepare("
            INSERT INTO payment_submissions (appointment_id, payment_mode, payment_option, claimed_amount, utr_number, screenshot_file, status)
            VALUES (?, 'upi', ?, ?, ?, ?, 'pending')
        ");
        $ins->execute([$appointmentId, $paymentOption, $claimedAmount, trim($utr) ?: null, $screenshotFile]);

        $pdo->prepare("UPDATE appointments SET payment_status = IF(paid_amount > 0, 'partial', 'pending_verification'), appointment_status = IF(appointment_status = 'registered', 'payment_pending', appointment_status) WHERE id = ?")
            ->execute([$appointmentId]);

        NotificationService::create(
            'all',
            'payment_submitted',
            'New UTR Payment Submitted: ' . $appt['appointment_number'],
            'Claimed ' . format_inr($claimedAmount) . ($utr ? " (UTR: $utr)" : '') . ' — awaiting manual verification.',
            'payment-approvals.php'
        );

        return ['ok' => true];
    }

    public static function reviewSubmission(int $submissionId, string $decision, float $verifiedAmount, string $reason, string $notes, string $actorType, int $actorId, string $actorName, bool $sendEmail = true): array
    {
        return Database::transaction(function (\PDO $pdo) use ($submissionId, $decision, $verifiedAmount, $reason, $notes, $actorType, $actorId, $actorName, $sendEmail) {
            $stmt = $pdo->prepare("
                SELECT ps.*, a.appointment_number, a.total_amount, a.paid_amount, a.appointment_date, a.time_slot_label, a.report_access_pin,
                       p.full_name AS patient_name, p.email AS patient_email, p.mobile AS patient_mobile
                FROM payment_submissions ps
                JOIN appointments a ON a.id = ps.appointment_id
                JOIN patients p ON p.id = a.patient_id
                WHERE ps.id = ? FOR UPDATE
            ");
            $stmt->execute([$submissionId]);
            $sub = $stmt->fetch();
            if (!$sub || $sub['status'] !== 'pending') {
                return ['ok' => false, 'error' => 'Payment submission not found or already reviewed.'];
            }

            if ($decision === 'approve') {
                if ($verifiedAmount <= 0) {
                    return ['ok' => false, 'error' => 'Verified amount must be greater than zero.'];
                }
                $pdo->prepare("UPDATE payment_submissions SET status = 'approved', verified_amount = ?, internal_notes = ?, reviewed_by_type = ?, reviewed_by_id = ?, reviewed_at = NOW() WHERE id = ?")
                    ->execute([$verifiedAmount, $notes, $actorType, $actorId, $submissionId]);

                $payRef = 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                $pdo->prepare("INSERT INTO payments (payment_ref, appointment_id, submission_id, amount, payment_method, transaction_ref, payment_type, notes, recorded_by_type, recorded_by_id, paid_at) VALUES (?, ?, ?, ?, ?, ?, 'payment', ?, ?, ?, NOW())")
                    ->execute([$payRef, $sub['appointment_id'], $submissionId, $verifiedAmount, $sub['payment_mode'], $sub['utr_number'], $notes, $actorType, $actorId]);

                self::recalculateAppointmentTotals((int) $sub['appointment_id'], $pdo);

                $updatedAppt = self::fetchApptForEmail((int) $sub['appointment_id'], $pdo);
                $receiptPath = ReceiptService::generate((int) $sub['appointment_id'], $actorType, $actorId);

                audit_log($actorType, $actorId, $actorName, 'payment_approved', 'payment_submissions', $submissionId, "Approved " . format_inr($verifiedAmount) . " for " . $sub['appointment_number']);
                NotificationService::create('all', 'payment_approved', 'Payment Approved: ' . $sub['appointment_number'], format_inr($verifiedAmount) . " verified by $actorName", "appointments.php?id=" . $sub['appointment_id']);

                $emailSent = false;
                $emailError = null;
                if ($sendEmail && !empty($updatedAppt['patient_email']) && SmtpMailer::isConfigured()) {
                    $html = EmailTemplates::paymentApproved($updatedAppt, $verifiedAmount, strtoupper($sub['payment_mode']), $sub['utr_number']);
                    $atts = $receiptPath ? [['path' => $receiptPath, 'name' => $sub['appointment_number'] . '-Receipt.pdf', 'mime' => 'application/pdf']] : [];
                    $res = SmtpMailer::send($updatedAppt['patient_email'], $updatedAppt['patient_name'], 'Payment Approved - ' . $sub['appointment_number'], $html, $atts);
                    $emailSent = $res['ok'];
                    $emailError = $res['error'] ?? null;
                }

                return ['ok' => true, 'email_sent' => $emailSent, 'email_error' => $emailError];
            } else {
                $pdo->prepare("UPDATE payment_submissions SET status = 'rejected', rejection_reason = ?, internal_notes = ?, reviewed_by_type = ?, reviewed_by_id = ?, reviewed_at = NOW() WHERE id = ?")
                    ->execute([$reason ?: 'Transaction could not be verified.', $notes, $actorType, $actorId, $submissionId]);

                $pdo->prepare("UPDATE appointments SET payment_status = IF(paid_amount > 0, 'partial', 'rejected') WHERE id = ?")
                    ->execute([$sub['appointment_id']]);

                audit_log($actorType, $actorId, $actorName, 'payment_rejected', 'payment_submissions', $submissionId, "Rejected UTR " . ($sub['utr_number'] ?: '') . ": $reason");
                NotificationService::create('all', 'payment_rejected', 'Payment Rejected: ' . $sub['appointment_number'], $reason ?: 'Rejected by operator', "appointments.php?id=" . $sub['appointment_id']);

                return ['ok' => true];
            }
        });
    }

    public static function recordDirectPayment(int $appointmentId, float $amount, string $method, ?string $ref, string $notes, string $actorType, int $actorId, string $actorName, bool $sendEmail = true): array
    {
        if ($amount <= 0) {
            return ['ok' => false, 'error' => 'Amount must be greater than zero.'];
        }
        return Database::transaction(function (\PDO $pdo) use ($appointmentId, $amount, $method, $ref, $notes, $actorType, $actorId, $actorName, $sendEmail) {
            $payRef = 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $pdo->prepare("INSERT INTO payments (payment_ref, appointment_id, amount, payment_method, transaction_ref, payment_type, notes, recorded_by_type, recorded_by_id, paid_at) VALUES (?, ?, ?, ?, ?, 'payment', ?, ?, ?, NOW())")
                ->execute([$payRef, $appointmentId, $amount, $method, $ref ?: null, $notes, $actorType, $actorId]);

            self::recalculateAppointmentTotals($appointmentId, $pdo);
            $updatedAppt = self::fetchApptForEmail($appointmentId, $pdo);
            $receiptPath = ReceiptService::generate($appointmentId, $actorType, $actorId);

            audit_log($actorType, $actorId, $actorName, 'direct_payment_recorded', 'appointments', $appointmentId, "Recorded $method " . format_inr($amount));

            $emailSent = false;
            if ($sendEmail && !empty($updatedAppt['patient_email']) && SmtpMailer::isConfigured()) {
                $html = EmailTemplates::paymentApproved($updatedAppt, $amount, strtoupper($method), $ref);
                $atts = $receiptPath ? [['path' => $receiptPath, 'name' => $updatedAppt['appointment_number'] . '-Receipt.pdf', 'mime' => 'application/pdf']] : [];
                $res = SmtpMailer::send($updatedAppt['patient_email'], $updatedAppt['patient_name'], 'Payment Confirmed - ' . $updatedAppt['appointment_number'], $html, $atts);
                $emailSent = $res['ok'];
            }

            return ['ok' => true, 'email_sent' => $emailSent];
        });
    }

    public static function recalculateAppointmentTotals(int $appointmentId, \PDO $pdo): void
    {
        $sumStmt = $pdo->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN payment_type='payment' THEN amount WHEN payment_type='adjustment' THEN amount ELSE 0 END), 0) -
                COALESCE(SUM(CASE WHEN payment_type='refund' THEN amount ELSE 0 END), 0) AS net_paid
            FROM payments WHERE appointment_id = ?
        ");
        $sumStmt->execute([$appointmentId]);
        $netPaid = max(0, (float) $sumStmt->fetchColumn());

        $aStmt = $pdo->prepare("SELECT total_amount, appointment_status FROM appointments WHERE id = ?");
        $aStmt->execute([$appointmentId]);
        $appt = $aStmt->fetch();
        $total = (float) $appt['total_amount'];
        $remaining = max(0, round($total - $netPaid, 2));

        $payStatus = 'unpaid';
        if ($netPaid >= $total && $total > 0) {
            $payStatus = 'paid';
        } elseif ($netPaid > 0) {
            $payStatus = 'partial';
        }

        $newApptStatus = $appt['appointment_status'];
        if (in_array($newApptStatus, ['registered', 'payment_pending'], true) && $netPaid > 0) {
            $newApptStatus = 'payment_verified';
        }

        $pdo->prepare("UPDATE appointments SET paid_amount = ?, remaining_amount = ?, payment_status = ?, appointment_status = ? WHERE id = ?")
            ->execute([$netPaid, $remaining, $payStatus, $newApptStatus, $appointmentId]);
    }

    private static function fetchApptForEmail(int $appointmentId, \PDO $pdo): array
    {
        $stmt = $pdo->prepare("
            SELECT a.*, p.full_name AS patient_name, p.email AS patient_email, p.mobile AS patient_mobile
            FROM appointments a JOIN patients p ON p.id = a.patient_id WHERE a.id = ? LIMIT 1
        ");
        $stmt->execute([$appointmentId]);
        return $stmt->fetch() ?: [];
    }
}
