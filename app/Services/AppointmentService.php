<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Validator;

class AppointmentService
{
    public static function getAvailableSlots(string $date): array
    {
        if (!Validator::isValidDate($date)) {
            return ['ok' => false, 'error' => 'Invalid date.', 'slots' => []];
        }
        $pdo = Database::pdo();

        // Check holiday
        $hol = $pdo->prepare("SELECT reason FROM holidays WHERE holiday_date = ? LIMIT 1");
        $hol->execute([$date]);
        if ($reason = $hol->fetchColumn()) {
            return ['ok' => false, 'error' => "Centre closed for holiday: $reason", 'slots' => []];
        }

        // Check whole-day block
        $blk = $pdo->prepare("SELECT reason FROM blocked_slots WHERE blocked_date = ? AND time_slot_id IS NULL LIMIT 1");
        $blk->execute([$date]);
        if ($reason = $blk->fetchColumn()) {
            return ['ok' => false, 'error' => "Bookings blocked for this date: " . ($reason ?: 'Unavailable'), 'slots' => []];
        }

        // Check working day
        $workingDays = explode(',', get_setting('working_days', 'Mon,Tue,Wed,Thu,Fri,Sat,Sun'));
        $dayName = date('D', strtotime($date));
        if (!in_array($dayName, $workingDays, true)) {
            return ['ok' => false, 'error' => "Centre is closed on $dayName.", 'slots' => []];
        }

        $slots = $pdo->query("SELECT * FROM time_slots WHERE is_active = 1 ORDER BY display_order ASC, start_time ASC")->fetchAll();
        $blockedIds = $pdo->prepare("SELECT time_slot_id FROM blocked_slots WHERE blocked_date = ? AND time_slot_id IS NOT NULL");
        $blockedIds->execute([$date]);
        $blockedSet = array_flip(array_map('intval', $blockedIds->fetchAll(\PDO::FETCH_COLUMN)));

        $countsStmt = $pdo->prepare("SELECT time_slot_id, COUNT(*) AS cnt FROM appointments WHERE appointment_date = ? AND appointment_status != 'cancelled' AND time_slot_id IS NOT NULL GROUP BY time_slot_id");
        $countsStmt->execute([$date]);
        $counts = [];
        foreach ($countsStmt->fetchAll() as $r) {
            $counts[(int) $r['time_slot_id']] = (int) $r['cnt'];
        }

        $isToday = ($date === date('Y-m-d'));
        $nowTime = date('H:i:s');
        $result = [];

        foreach ($slots as $s) {
            $id = (int) $s['id'];
            if (isset($blockedSet[$id])) {
                continue;
            }
            if ($isToday && $s['end_time'] <= $nowTime) {
                continue;
            }
            $booked = $counts[$id] ?? 0;
            $remaining = max(0, (int) $s['max_bookings'] - $booked);
            $result[] = [
                'id' => $id,
                'label' => $s['slot_label'],
                'available' => $remaining > 0,
                'remaining' => $remaining,
            ];
        }

        return ['ok' => true, 'slots' => $result];
    }

    public static function validateCoupon(string $code, float $subtotal, array $serviceIds, string $patientMobile = ''): array
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            return ['ok' => false, 'error' => 'Please enter a coupon code.'];
        }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$code]);
        $c = $stmt->fetch();
        if (!$c) {
            return ['ok' => false, 'error' => 'Invalid or inactive coupon code.'];
        }
        $today = date('Y-m-d');
        if ($today < $c['start_date'] || $today > $c['expiry_date']) {
            return ['ok' => false, 'error' => 'This coupon has expired or is not active yet.'];
        }
        if ($c['max_usage'] !== null && (int) $c['used_count'] >= (int) $c['max_usage']) {
            return ['ok' => false, 'error' => 'Coupon usage limit has been reached.'];
        }
        if ($subtotal < (float) $c['min_booking_amount']) {
            return ['ok' => false, 'error' => 'Minimum booking amount of ' . format_inr($c['min_booking_amount']) . ' is required.'];
        }
        if ($patientMobile !== '' && (int) $c['per_patient_limit'] > 0) {
            $uStmt = $pdo->prepare("SELECT COUNT(*) FROM coupon_redemptions WHERE coupon_id = ? AND patient_mobile = ?");
            $uStmt->execute([$c['id'], Validator::normalizeMobile($patientMobile)]);
            if ((int) $uStmt->fetchColumn() >= (int) $c['per_patient_limit']) {
                return ['ok' => false, 'error' => 'You have already reached the usage limit for this coupon.'];
            }
        }
        if (!empty($c['applicable_service_ids'])) {
            $allowed = json_decode($c['applicable_service_ids'], true) ?: [];
            $intersect = array_intersect(array_map('intval', $serviceIds), array_map('intval', $allowed));
            if (empty($intersect)) {
                return ['ok' => false, 'error' => 'This coupon is not applicable to the selected services.'];
            }
        }

        $discount = 0.0;
        if ($c['discount_type'] === 'percentage') {
            $discount = round($subtotal * ((float) $c['discount_value'] / 100), 2);
            if ($c['max_discount'] !== null && (float) $c['max_discount'] > 0) {
                $discount = min($discount, (float) $c['max_discount']);
            }
        } else {
            $discount = min($subtotal, (float) $c['discount_value']);
        }

        return [
            'ok' => true,
            'coupon_id' => (int) $c['id'],
            'code' => $c['code'],
            'discount' => $discount,
            'final_total' => max(0, round($subtotal - $discount, 2)),
        ];
    }

    public static function createBooking(array $input, string $actorType = 'patient', ?int $actorId = null): array
    {
        $serviceIds = array_values(array_unique(array_filter(array_map('intval', $input['service_ids'] ?? []))));
        if (empty($serviceIds)) {
            return ['ok' => false, 'error' => 'Please select at least one diagnostic service.'];
        }

        $name = trim((string) ($input['patient_name'] ?? ''));
        $age = (int) ($input['patient_age'] ?? 0);
        $mobile = Validator::normalizeMobile((string) ($input['patient_mobile'] ?? ''));
        $email = trim((string) ($input['patient_email'] ?? ''));
        $address = trim((string) ($input['patient_address'] ?? ''));
        $isInstant = !empty($input['is_instant_booking']) ? 1 : 0;
        $date = $isInstant ? date('Y-m-d') : trim((string) ($input['appointment_date'] ?? ''));
        $slotId = $isInstant ? null : (int) ($input['time_slot_id'] ?? 0);

        if ($name === '' || $age <= 0 || $age > 120) {
            return ['ok' => false, 'error' => 'Please enter a valid patient name and age.'];
        }
        if (!Validator::isIndianMobile($mobile)) {
            return ['ok' => false, 'error' => 'Please enter a valid 10-digit Indian mobile number.'];
        }
        if (!Validator::isValidEmail($email)) {
            return ['ok' => false, 'error' => 'Please enter a valid email address.'];
        }
        if (!Validator::isValidDate($date)) {
            return ['ok' => false, 'error' => 'Please select a valid appointment date.'];
        }
        if ($isInstant && $actorType === 'patient' && get_setting('instant_booking_enabled', '1') !== '1') {
            return ['ok' => false, 'error' => 'Instant walk-in booking is currently disabled.'];
        }
        if ($actorType === 'patient' && empty($input['consent_accepted'])) {
            return ['ok' => false, 'error' => 'Please accept the patient privacy and appointment consent.'];
        }

        return Database::transaction(function (\PDO $pdo) use ($input, $serviceIds, $name, $age, $mobile, $email, $address, $isInstant, $date, $slotId, $actorType, $actorId) {
            // Fetch services securely from DB
            $ph = implode(',', array_fill(0, count($serviceIds), '?'));
            $svcStmt = $pdo->prepare("SELECT * FROM services WHERE id IN ($ph) AND deleted_at IS NULL");
            $svcStmt->execute($serviceIds);
            $services = $svcStmt->fetchAll();
            if (count($services) !== count($serviceIds)) {
                return ['ok' => false, 'error' => 'One or more selected services are unavailable.'];
            }

            $subtotal = 0.0;
            foreach ($services as $s) {
                $price = ($s['show_offer_price'] && $s['offer_price'] !== null && (float) $s['offer_price'] > 0)
                    ? (float) $s['offer_price']
                    : (float) $s['original_price'];
                $subtotal += $price;
            }

            // Slot lock check
            $slotLabel = 'Instant Walk-In (' . date('h:i A') . ')';
            if (!$isInstant) {
                $sStmt = $pdo->prepare("SELECT * FROM time_slots WHERE id = ? AND is_active = 1 FOR UPDATE");
                $sStmt->execute([$slotId]);
                $slot = $sStmt->fetch();
                if (!$slot) {
                    return ['ok' => false, 'error' => 'Selected time slot is invalid.'];
                }
                $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE appointment_date = ? AND time_slot_id = ? AND appointment_status != 'cancelled' FOR UPDATE");
                $cntStmt->execute([$date, $slotId]);
                if ((int) $cntStmt->fetchColumn() >= (int) $slot['max_bookings']) {
                    return ['ok' => false, 'error' => 'Selected time slot just filled up. Please choose another slot.'];
                }
                $slotLabel = $slot['slot_label'];
            }

            // Coupon validation
            $couponId = null;
            $couponCode = null;
            $discount = 0.0;
            $rawCoupon = trim((string) ($input['coupon_code'] ?? ''));
            if ($rawCoupon !== '') {
                $cRes = self::validateCoupon($rawCoupon, $subtotal, $serviceIds, $mobile);
                if (!$cRes['ok']) {
                    return $cRes;
                }
                $couponId = $cRes['coupon_id'];
                $couponCode = $cRes['code'];
                $discount = $cRes['discount'];
            }

            $total = max(0, round($subtotal - $discount, 2));

            // Create or reuse patient record
            $pStmt = $pdo->prepare("INSERT INTO patients (full_name, age, gender, mobile, email, address) VALUES (?, ?, ?, ?, ?, ?)");
            $pStmt->execute([$name, $age, $input['gender'] ?? null, $mobile, $email ?: null, $address ?: null]);
            $patientId = (int) $pdo->lastInsertId();

            // Generate unique appointment number: PRX-YYYYMMDD-0001
            $prefix = strtoupper(preg_replace('/[^A-Z0-9]/', '', get_setting('appointment_prefix', 'PRX')) ?: 'PRX');
            $datePart = date('Ymd', strtotime($date));
            $seqStmt = $pdo->prepare("SELECT COUNT(*) + 1 FROM appointments WHERE appointment_number LIKE ?");
            $seqStmt->execute(["$prefix-$datePart-%"]);
            $seq = (int) $seqStmt->fetchColumn();
            $apptNumber = sprintf('%s-%s-%04d', $prefix, $datePart, $seq);
            while (true) {
                $chk = $pdo->prepare("SELECT id FROM appointments WHERE appointment_number = ?");
                $chk->execute([$apptNumber]);
                if (!$chk->fetchColumn()) {
                    break;
                }
                $seq++;
                $apptNumber = sprintf('%s-%s-%04d', $prefix, $datePart, $seq);
            }

            $pin = (string) random_int(100000, 999999);
            $source = ($actorType === 'patient') ? 'online' : 'offline';

            $ins = $pdo->prepare("
                INSERT INTO appointments (
                    appointment_number, patient_id, appointment_date, time_slot_id, time_slot_label,
                    is_instant_booking, booking_source, reason_for_test, referring_doctor, referral_info,
                    prescription_file, consent_accepted, subtotal, coupon_id, coupon_code, discount_amount,
                    total_amount, paid_amount, remaining_amount, payment_status, appointment_status,
                    report_access_pin, created_by_type, created_by_id
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, 0.00, ?, 'unpaid', 'registered', ?, ?, ?)
            ");
            $ins->execute([
                $apptNumber, $patientId, $date, $slotId, $slotLabel,
                $isInstant, $source, $input['reason_for_test'] ?? null, $input['referring_doctor'] ?? null,
                $input['referral_info'] ?? null, $input['prescription_file'] ?? null,
                $subtotal, $couponId, $couponCode, $discount, $total, $total,
                $pin, $actorType, $actorId
            ]);
            $apptId = (int) $pdo->lastInsertId();

            // Appointment services
            $asIns = $pdo->prepare("INSERT INTO appointment_services (appointment_id, service_id, service_name, unit_price) VALUES (?, ?, ?, ?)");
            foreach ($services as $s) {
                $price = ($s['show_offer_price'] && $s['offer_price'] !== null && (float) $s['offer_price'] > 0)
                    ? (float) $s['offer_price']
                    : (float) $s['original_price'];
                $asIns->execute([$apptId, $s['id'], $s['name'], $price]);
            }

            // Queue number for the appointment date
            $qStmt = $pdo->prepare("SELECT COALESCE(MAX(queue_number), 0) + 1 FROM appointment_queue WHERE queue_date = ?");
            $qStmt->execute([$date]);
            $queueNum = (int) $qStmt->fetchColumn();
            $pdo->prepare("INSERT INTO appointment_queue (appointment_id, queue_date, queue_number, queue_status) VALUES (?, ?, ?, 'waiting')")
                ->execute([$apptId, $date, $queueNum]);

            // Coupon redemption
            if ($couponId) {
                $pdo->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE id = ?")->execute([$couponId]);
                $pdo->prepare("INSERT INTO coupon_redemptions (coupon_id, appointment_id, patient_mobile, discount_amount) VALUES (?, ?, ?, ?)")
                    ->execute([$couponId, $apptId, $mobile, $discount]);
            }

            // Status history
            $pdo->prepare("INSERT INTO appointment_status_history (appointment_id, old_status, new_status, note, changed_by_type, changed_by_id) VALUES (?, NULL, 'registered', 'Appointment created', ?, ?)")
                ->execute([$apptId, $actorType, $actorId]);

            // Generate initial PDF receipt
            ReceiptService::generate($apptId, $actorType, $actorId);

            NotificationService::create(
                'all',
                'new_appointment',
                "New " . ucfirst($source) . " Appointment: $apptNumber",
                "$name ($mobile) booked for $date ($slotLabel) — Total " . format_inr($total),
                "appointments.php?id=$apptId"
            );

            return [
                'ok' => true,
                'appointment_id' => $apptId,
                'appointment_number' => $apptNumber,
                'report_access_pin' => $pin,
                'queue_number' => $queueNum,
            ];
        });
    }
}
