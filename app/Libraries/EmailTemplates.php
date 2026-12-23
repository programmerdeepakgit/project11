<?php
namespace App\Libraries;

/**
 * Branded Blue & White Medical Theme Email Templates
 */
class EmailTemplates
{
    public static function wrapLayout(string $title, string $badgeText, string $bodyHtml): string
    {
        $centre = e(get_setting('business_name', 'Prakash Digital X-Ray & Ultrasound'));
        $address = e(get_setting('address', 'Beside Kotak Mahindra Bank, Opposite Sushil Plaza, B Sector, Phulwari Sharif, Patna, Bihar 801505.'));
        $phone = e(get_setting('phone_primary', '9835455204'));
        $hours = e(get_setting('opening_hours', '9:00 AM – 9:00 PM'));
        $siteUrl = e(base_url());

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$title}</title>
</head>
<body style="margin:0;padding:0;background-color:#F7FAFD;font-family:'Segoe UI',Arial,sans-serif;color:#18324B;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F7FAFD;padding:28px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="620" cellspacing="0" cellpadding="0" style="max-width:620px;width:100%;background:#FFFFFF;border-radius:16px;overflow:hidden;border:1px solid #DCE8F5;box-shadow:0 8px 28px rgba(16,59,101,0.08);">
          <tr>
            <td style="background:linear-gradient(135deg,#103B65 0%,#1769AA 60%,#2589D8 100%);padding:26px 30px;color:#FFFFFF;">
              <div style="font-size:11px;letter-spacing:1.2px;text-transform:uppercase;background:rgba(255,255,255,0.16);display:inline-block;padding:4px 12px;border-radius:999px;margin-bottom:10px;">{$badgeText}</div>
              <h1 style="margin:0;font-size:21px;font-weight:700;line-height:1.3;color:#FFFFFF;">{$centre}</h1>
              <p style="margin:6px 0 0;font-size:13px;color:#DCEEFF;">Digital X-Ray &bull; Ultrasound &bull; CT Scan &bull; Pathology</p>
            </td>
          </tr>
          <tr>
            <td style="padding:28px 30px;font-size:15px;line-height:1.65;color:#18324B;">
              {$bodyHtml}
            </td>
          </tr>
          <tr>
            <td style="background:#EAF5FF;padding:18px 30px;border-top:1px solid #D4E7FA;font-size:12.5px;color:#415E7A;">
              <strong style="color:#103B65;">{$centre}</strong><br>
              {$address}<br>
              Phone: <a href="tel:{$phone}" style="color:#1769AA;text-decoration:none;font-weight:600;">{$phone}</a> &bull; Hours: {$hours}<br>
              <a href="{$siteUrl}" style="color:#1769AA;text-decoration:none;">Visit Patient Portal</a>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
    }

    public static function paymentApproved(array $appt, float $verifiedAmount, string $method, ?string $utr = null): string
    {
        $name = e($appt['patient_name']);
        $apptNo = e($appt['appointment_number']);
        $date = e(date('d M Y', strtotime($appt['appointment_date'])));
        $slot = e($appt['time_slot_label']);
        $total = format_inr($appt['total_amount']);
        $paid = format_inr($appt['paid_amount']);
        $rem = format_inr($appt['remaining_amount']);
        $ver = format_inr($verifiedAmount);
        $utrRow = $utr ? "<tr><td style='padding:8px 0;color:#6B7C8F;'>Transaction / UTR</td><td style='padding:8px 0;font-weight:600;text-align:right;'>" . e($utr) . "</td></tr>" : '';
        $checkUrl = e(base_url('check-report.php'));

        $body = <<<HTML
<p style="margin-top:0;">Dear <strong>{$name}</strong>,</p>
<p>Your payment of <strong style="color:#16865B;">{$ver}</strong> ({$method}) for your diagnostic appointment has been <strong>verified and approved</strong>. Your updated PDF receipt is attached to this email.</p>
<table width="100%" cellspacing="0" cellpadding="0" style="background:#F7FAFD;border:1px solid #DCE8F5;border-radius:10px;padding:14px 18px;margin:18px 0;font-size:14px;">
  <tr><td style="padding:8px 0;color:#6B7C8F;">Appointment No.</td><td style="padding:8px 0;font-weight:700;color:#1769AA;text-align:right;">{$apptNo}</td></tr>
  <tr><td style="padding:8px 0;color:#6B7C8F;">Date &amp; Time</td><td style="padding:8px 0;font-weight:600;text-align:right;">{$date}, {$slot}</td></tr>
  {$utrRow}
  <tr><td style="padding:8px 0;color:#6B7C8F;">Total Bill</td><td style="padding:8px 0;font-weight:600;text-align:right;">{$total}</td></tr>
  <tr><td style="padding:8px 0;color:#6B7C8F;">Total Verified Paid</td><td style="padding:8px 0;font-weight:700;color:#16865B;text-align:right;">{$paid}</td></tr>
  <tr><td style="padding:8px 0;color:#6B7C8F;">Remaining Balance</td><td style="padding:8px 0;font-weight:700;color:#103B65;text-align:right;">{$rem}</td></tr>
</table>
<p style="margin-bottom:22px;">You can track your appointment and report status anytime using your Appointment Number and Report Access PIN: <strong>{$appt['report_access_pin']}</strong>.</p>
<p style="text-align:center;margin:0;"><a href="{$checkUrl}" style="display:inline-block;background:#1769AA;color:#FFFFFF;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:600;">Check Appointment &amp; Report Status</a></p>
HTML;
        return self::wrapLayout("Payment Approved - {$apptNo}", 'Payment Verified', $body);
    }

    public static function reportReady(array $appt, string $statusLabel, ?string $customMessage = null, bool $hasPdfAttachment = false, ?string $externalUrl = null): string
    {
        $name = e($appt['patient_name']);
        $apptNo = e($appt['appointment_number']);
        $pin = e($appt['report_access_pin']);
        $checkUrl = e(base_url('check-report.php'));
        $msgBlock = $customMessage ? '<div style="background:#EAF5FF;border-left:4px solid #1769AA;padding:12px 16px;border-radius:6px;margin:16px 0;color:#103B65;">' . nl2br(e($customMessage)) . '</div>' : '';
        $attNote = $hasPdfAttachment
            ? '<p style="color:#16865B;font-weight:600;">Your diagnostic report PDF is attached directly to this email for your convenience.</p>'
            : '';
        $extBtn = $externalUrl
            ? '<p style="text-align:center;margin:14px 0;"><a href="' . e($externalUrl) . '" style="display:inline-block;background:#16865B;color:#FFFFFF;text-decoration:none;padding:11px 22px;border-radius:8px;font-weight:600;">Open Report Link</a></p>'
            : '';

        $body = <<<HTML
<p style="margin-top:0;">Dear <strong>{$name}</strong>,</p>
<p>There is an update regarding your diagnostic report for Appointment <strong>{$apptNo}</strong>:</p>
<p style="font-size:16px;font-weight:700;color:#1769AA;">Status: {$statusLabel}</p>
{$msgBlock}
{$attNote}
{$extBtn}
<table width="100%" cellspacing="0" cellpadding="0" style="background:#F7FAFD;border:1px solid #DCE8F5;border-radius:10px;padding:14px 18px;margin:18px 0;font-size:14px;">
  <tr><td style="padding:6px 0;color:#6B7C8F;">Appointment Number</td><td style="padding:6px 0;font-weight:700;color:#1769AA;text-align:right;">{$apptNo}</td></tr>
  <tr><td style="padding:6px 0;color:#6B7C8F;">Private Access PIN</td><td style="padding:6px 0;font-weight:700;color:#103B65;text-align:right;">{$pin}</td></tr>
</table>
<p style="text-align:center;margin:0;"><a href="{$checkUrl}" style="display:inline-block;background:#1769AA;color:#FFFFFF;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:600;">Access Private Report Portal</a></p>
HTML;
        return self::wrapLayout("Report Update - {$apptNo}", 'Diagnostic Report Update', $body);
    }

    public static function announcement(string $subject, string $bodyText, string $unsubscribeUrl): string
    {
        $safeBody = nl2br(e($bodyText));
        $unsub = e($unsubscribeUrl);
        $body = <<<HTML
<div style="font-size:15px;line-height:1.7;color:#18324B;">{$safeBody}</div>
<hr style="border:none;border-top:1px solid #E5EEF7;margin:24px 0;">
<p style="font-size:12px;color:#6B7C8F;margin:0;">You received this announcement because you subscribed to updates. <a href="{$unsub}" style="color:#1769AA;">Unsubscribe</a></p>
HTML;
        return self::wrapLayout(e($subject), 'Centre Announcement', $body);
    }
}
