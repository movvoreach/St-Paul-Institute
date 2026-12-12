<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>Your new password</title>
</head>
{{-- Email clients ignore <style> blocks and scripts, so everything is inline and table-based. --}}
<body style="margin:0; padding:0; background:#f3f6fa; font-family:'Battambang','Segoe UI',Arial,sans-serif; color:#0f172a;">
<div style="display:none; max-height:0; overflow:hidden;">ពាក្យសម្ងាត់ថ្មីរបស់អ្នកនៅខាងក្នុង · Your new password is inside</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6fa; padding:32px 12px;">
  <tr><td align="center">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px; background:#ffffff; border:1px solid #e6eaf0; border-radius:16px; overflow:hidden;">

      {{-- Header --}}
      <tr><td style="background:#0c1e5b; padding:22px 28px;">
        <table role="presentation" cellpadding="0" cellspacing="0"><tr>
          <td style="padding-right:12px;"><img src="{{ $message->embed(public_path('backend/dist/img/spilogo.png')) }}" width="44" height="44" alt="SPI" style="display:block; border-radius:8px;"></td>
          <td style="color:#ffffff; font-size:16px; font-weight:bold; line-height:1.3;">វិទ្យាស្ថាន សន្តប៉ូល<br><span style="font-size:13px; font-weight:normal; color:#a9d6ef;">St. Paul Institute</span></td>
        </tr></table>
      </td></tr>

      {{-- Body --}}
      <tr><td style="padding:28px;">
        <p style="margin:0 0 6px; font-size:18px; font-weight:bold;">សួស្តី {{ $name }}</p>
        <p style="margin:0 0 20px; font-size:14px; color:#64748b;">Hello {{ $name }},</p>
        <p style="margin:0 0 4px; font-size:15px; line-height:1.7;">យើងបានបង្កើតពាក្យសម្ងាត់ថ្មីសម្រាប់គណនីរបស់អ្នក។</p>
        <p style="margin:0 0 20px; font-size:14px; line-height:1.6; color:#64748b;">We have created a new password for your account.</p>

        {{-- Password box: one solid word (no dashes) so a double-click / long-press selects all of it. --}}
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 8px;">
          <tr><td align="center" style="background:#eef7fc; border:2px dashed #6fbbe4; border-radius:12px; padding:18px 12px;">
            <p style="margin:0 0 8px; font-size:12px; color:#045280; font-weight:bold; letter-spacing:.5px;">ពាក្យសម្ងាត់ថ្មី · NEW PASSWORD</p>
            <p style="margin:0; font-family:Consolas,'Courier New',monospace; font-size:28px; font-weight:bold; letter-spacing:4px; color:#0c1e5b; user-select:all; -webkit-user-select:all;">{{ $password }}</p>
          </td></tr>
        </table>
        <p style="margin:0 0 24px; font-size:12px; color:#64748b; text-align:center;">
          📋 ចុចពីរដង (ឬចុចឱ្យជាប់លើទូរស័ព្ទ) លើពាក្យសម្ងាត់ដើម្បីចម្លង<br>
          Double-click (or press and hold on a phone) the password to copy it.<br>
          <span style="color:#94a3b8;">អក្សរធំ និងតូចខុសគ្នា · Upper and lower case matter.</span>
        </p>

        {{-- Button --}}
        <table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:0 auto 24px;">
          <tr><td align="center" style="background:#0568a0; border-radius:10px;">
            <a href="{{ $loginUrl }}" target="_blank" style="display:inline-block; padding:13px 28px; font-size:15px; font-weight:bold; color:#ffffff; text-decoration:none;">ចូលប្រព័ន្ធ (Sign in) →</a>
          </td></tr>
        </table>

        {{-- Steps --}}
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc; border-radius:12px;">
          <tr><td style="padding:16px 18px; font-size:14px; line-height:1.8; color:#334155;">
            <b>១.</b> ចម្លងពាក្យសម្ងាត់ខាងលើ · Copy the password above<br>
            <b>២.</b> ចូលប្រព័ន្ធជាមួយអ៊ីមែល <b>{{ $email }}</b> · Sign in with your email<br>
            <b>៣.</b> ជ្រើសរើសពាក្យសម្ងាត់ផ្ទាល់ខ្លួន · Choose your own password
          </td></tr>
        </table>

        <p style="margin:20px 0 0; padding:12px 14px; border-left:3px solid #f59e0b; background:#fffbeb; font-size:13px; line-height:1.6; color:#92400e;">
          ប្រសិនបើអ្នកមិនបានស្នើសុំទេ សូមចូលដោយប្រើពាក្យសម្ងាត់នេះ ហើយប្តូរវាភ្លាមៗ។<br>
          If you did not ask for this, sign in with this password and change it right away.
        </p>
      </td></tr>

      {{-- Footer --}}
      <tr><td style="padding:16px 28px; border-top:1px solid #eef2f6; font-size:12px; line-height:1.6; color:#94a3b8;">
        ប៊ូតុងមិនដំណើរការ? Button not working? Open: <a href="{{ $loginUrl }}" style="color:#0568a0;">{{ $loginUrl }}</a><br>
        © {{ date('Y') }} St. Paul Institute
      </td></tr>
    </table>
  </td></tr>
</table>
</body>
</html>
