<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Olah Waktu - Notifikasi Tugas</title>
</head>
@php
    $deadlineFormatted = $task->deadline_at
        ? $task->deadline_at->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d/m/Y, H:i').' WIB'
        : '-';
@endphp
<body style="margin:0;padding:0;background-color:{{ $isHardWarning ? '#f6f1f1' : '#f3f5f4' }};color:#26342f;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;background-color:{{ $isHardWarning ? '#f6f1f1' : '#f3f5f4' }};">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:#ffffff;border:{{ $isHardWarning ? '2px solid #dc2626' : '1px solid #e6ebe8' }};border-radius:16px;overflow:hidden;">
                    @if ($isHardWarning)
                        <tr>
                            <td style="background-color:#b91c1c;padding:22px 28px;color:#ffffff;">
                                <div style="font-size:11px;font-weight:800;letter-spacing:1.5px;color:#fecaca;text-transform:uppercase;">
                                    OLAH WAKTU • PERINGATAN KERAS PRIORITAS TINGGI
                                </div>
                                <h1 style="margin:8px 0 0;font-size:21px;line-height:1.3;color:#ffffff;">
                                    Tugas Prioritas Kamu Gagal Diselesaikan Tepat Waktu!
                                </h1>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding:26px 28px;">
                                <p style="margin:0 0 14px;font-size:14px;line-height:1.65;color:#3d2929;">
                                    Ini adalah <strong>peringatan keras</strong>. Kamu menandai tugas di bawah ini sebagai <strong>Prioritas Tinggi</strong> dan menentukan batas waktunya sendiri, tetapi hingga deadline terlewat tugas ini masih <strong>BELUM SELESAI</strong>.
                                </p>

                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#fff5f5;border:1px solid #fecaca;border-left:5px solid #dc2626;border-radius:10px;margin:18px 0;">
                                    <tr>
                                        <td style="padding:16px 18px;">
                                            <div style="font-size:11px;font-weight:800;color:#b91c1c;text-transform:uppercase;letter-spacing:0.8px;">
                                                ⚠ {{ $overdueSummary }}
                                            </div>
                                            <div style="margin-top:6px;font-size:18px;font-weight:700;color:#241c1c;">
                                                {{ $task->title }}
                                            </div>
                                            @if ($task->description)
                                                <p style="margin:8px 0 0;font-size:13px;line-height:1.55;color:#634747;">
                                                    {{ $task->description }}
                                                </p>
                                            @endif
                                            <div style="margin-top:12px;font-size:13px;font-weight:700;color:#b91c1c;">
                                                Deadline yang dilanggar: {{ $deadlineFormatted }}
                                            </div>
                                        </td>
                                    </tr>
                                </table>

                                <div style="background-color:#261a1a;color:#f9eeee;border-radius:10px;padding:16px 18px;margin:18px 0;">
                                    <div style="font-size:12px;font-weight:700;color:#fca5a5;text-transform:uppercase;letter-spacing:0.8px;">
                                        Jangan Ulangi Kesalahan Ini Lagi!
                                    </div>
                                    <p style="margin:8px 0 0;font-size:13px;line-height:1.6;color:#f5dede;">
                                        Menunda tugas prioritas hanya akan menumpuk beban dan merusak disiplinmu sendiri. Hentikan distraksi sekarang juga, selesaikan tugas ini secepatnya, dan pastikan kejadian ini tidak terulang di deadline berikutnya.
                                    </p>
                                </div>

                                <table role="presentation" cellspacing="0" cellpadding="0" style="margin:22px 0 12px;">
                                    <tr>
                                        <td style="border-radius:10px;background-color:#b91c1c;">
                                            <a href="{{ $completeUrl }}" style="display:inline-block;padding:13px 20px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;">
                                                ✓ Selesaikan &amp; Tandai Tuntas Sekarang
                                            </a>
                                        </td>
                                        <td width="10"></td>
                                        <td style="border-radius:10px;background-color:#f5ecec;border:1px solid #e4cfcf;">
                                            <a href="{{ $tasksUrl }}" style="display:inline-block;padding:12px 16px;font-size:13px;font-weight:600;color:#522a2a;text-decoration:none;">
                                                Buka Olah Waktu
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    @elseif ($isAfternoonPriority)
                        <tr>
                            <td style="background-color:#fff6e5;border-bottom:1px solid #f7dfb2;padding:20px 28px;">
                                <div style="font-size:11px;font-weight:800;letter-spacing:1.4px;color:#b4690e;text-transform:uppercase;">
                                    ⏰ OLAH WAKTU • PENGINGAT SORE (17:50 WIB)
                                </div>
                                <h1 style="margin:8px 0 0;font-size:21px;line-height:1.3;color:#26342f;">
                                    Sudah sore! Apakah tugas prioritas ini sudah selesai?
                                </h1>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding:26px 28px;">
                                <p style="margin:0 0 16px;font-size:14px;line-height:1.65;color:#41524c;">
                                    Kamu punya <strong>tugas prioritas tinggi</strong> dengan deadline <strong>malam ini</strong> yang masih tercatat <strong>belum selesai</strong>. Segera kerjakan sekarang sebelum batas waktunya lewat agar tidak terkena peringatan keras.
                                </p>

                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#fbfcfb;border:1px solid #e6ebe8;border-left:4px solid #d97706;border-radius:10px;margin:18px 0;">
                                    <tr>
                                        <td style="padding:16px 18px;">
                                            <div style="font-size:11px;font-weight:700;color:#b4690e;text-transform:uppercase;letter-spacing:0.8px;">
                                                ★ Tugas Prioritas Tinggi
                                            </div>
                                            <div style="margin-top:6px;font-size:17px;font-weight:700;color:#1f2f2b;">
                                                {{ $task->title }}
                                            </div>
                                            @if ($task->description)
                                                <p style="margin:8px 0 0;font-size:13px;line-height:1.55;color:#5a6b65;">
                                                    {{ $task->description }}
                                                </p>
                                            @endif
                                            <div style="margin-top:12px;font-size:13px;font-weight:600;color:#26342f;">
                                                Deadline malam ini: <span style="color:#b4690e;">{{ $deadlineFormatted }}</span>
                                            </div>
                                        </td>
                                    </tr>
                                </table>

                                <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#41524c;">
                                    <strong>Apakah tugas ini sudah selesai dikerjakan?</strong> Jika sudah tuntas, klik tombol di bawah untuk langsung menandainya selesai.
                                </p>

                                <table role="presentation" cellspacing="0" cellpadding="0" style="margin:0 0 14px;">
                                    <tr>
                                        <td style="border-radius:10px;background-color:#21865f;">
                                            <a href="{{ $completeUrl }}" style="display:inline-block;padding:13px 20px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;">
                                                ✓ Ya, Tandai Sudah Selesai
                                            </a>
                                        </td>
                                        <td width="10"></td>
                                        <td style="border-radius:10px;background-color:#f3f5f4;border:1px solid #dfe5e2;">
                                            <a href="{{ $tasksUrl }}" style="display:inline-block;padding:12px 16px;font-size:13px;font-weight:600;color:#35443d;text-decoration:none;">
                                                Buka Olah Waktu
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    @else
                        <tr>
                            <td style="padding:26px 28px;">
                                <p style="margin:0;color:#bd3945;font-size:12px;font-weight:700;letter-spacing:1.2px;">OLAH WAKTU</p>
                                <h1 style="margin:8px 0 12px;font-size:21px;line-height:1.3;color:#26342f;">
                                    {{ $isOverdue ? 'Deadline tugas sudah terlewat' : 'Deadline tinggal 2 hari' }}
                                </h1>
                                <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#41524c;">
                                    {{ $isOverdue ? 'Tugas ini belum ditandai selesai dan sudah melewati batas waktunya:' : 'Yuk, siapkan tugas yang deadline-nya semakin dekat:' }}
                                </p>
                                <div style="margin:18px 0;padding:16px;border:1px solid #edf0ee;border-left:4px solid #bd3945;border-radius:10px;background-color:#fbfcfb;">
                                    <strong style="font-size:16px;color:#26342f;">{{ $task->title }}</strong>
                                    @if ($task->description)
                                        <p style="margin:6px 0 0;font-size:13px;color:#5a6b65;">{{ $task->description }}</p>
                                    @endif
                                    <p style="margin:10px 0 0;font-size:13px;color:#697770;">
                                        Deadline: <strong>{{ $deadlineFormatted }}</strong>
                                    </p>
                                </div>

                                <table role="presentation" cellspacing="0" cellpadding="0" style="margin:20px 0 10px;">
                                    <tr>
                                        <td style="border-radius:10px;background-color:#bd3945;">
                                            <a href="{{ $completeUrl }}" style="display:inline-block;padding:12px 18px;font-size:13px;font-weight:700;color:#ffffff;text-decoration:none;">
                                                ✓ Tandai Sudah Selesai
                                            </a>
                                        </td>
                                        <td width="10"></td>
                                        <td style="border-radius:10px;background-color:#f3f5f4;border:1px solid #dfe5e2;">
                                            <a href="{{ $tasksUrl }}" style="display:inline-block;padding:11px 16px;font-size:13px;font-weight:600;color:#35443d;text-decoration:none;">
                                                Buka Olah Waktu
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    @endif

                    <tr>
                        <td style="padding:14px 28px;background-color:#fafbfb;border-top:1px solid #edf0ee;font-size:11px;color:#89948e;text-align:center;">
                            Email ini dikirim otomatis oleh Olah Waktu • Tautan konfirmasi selesai berlaku 7 hari.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
